<?php
/*
Plugin Name: Update Path Fixer
Version: 1.0
Author: Gautam Dheer
*/

add_action('rest_api_init', function () {
    register_rest_route('oxygen/v1', '/update-paths', [
        'methods' => 'POST',
        'callback' => 'update_paths_rest_callback',
        'permission_callback' => function () {
            return current_user_can('manage_options'); // admin-only
        }
    ]);
});

add_action('admin_init', function () {
    register_setting('general', 'custom_old_url', [
        'type' => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default' => '',
    ]);

    add_settings_field(
        'custom_site_name',
        'Custom SiteName for URL',
        function () {
            $value = get_option('custom_old_url', '');
        echo "<input type='text' id='custom_old_url' name='custom_old_url' value='" . esc_attr($value) . "' class='regular-text' />";
        echo "<p class='description'>Enter the full old URL to be replaced (e.g., https://www.oldexample.com/wp-content/).</p>";
            echo "<br><button type='button' id='trigger_update_paths' class='button button-primary'>Update Paths Now</button>";
            echo "<div id='update_paths_result' style='margin-top: 10px;'></div>";
        },
        'general'
    );
});

add_action('admin_footer-options-general.php', function () {
    ?>
    <script type="text/javascript">
        document.getElementById('trigger_update_paths')?.addEventListener('click', function () {
            const oldUrl = document.getElementById('custom_old_url').value;
            const resultDiv = document.getElementById('update_paths_result');
            if (!oldUrl) {
                alert('Please enter the oldUrl before proceeding.');
                return;
            }

            resultDiv.innerHTML = '🔄 Updating paths...';

            fetch('<?php echo esc_url(rest_url('oxygen/v1/update-paths')); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
                },
                body: JSON.stringify({ old_url: oldUrl })
            }).then(response => response.json())
              .then(data => {
                  if (data.success) {
                      resultDiv.innerHTML = '<span style="color: green;">✅ ' + data.message + '</span>';
                  } else {
                      resultDiv.innerHTML = '<span style="color: red;">❌ ' + data.message + '</span>';
                  }
              }).catch(() => {
                  resultDiv.innerHTML = '<span style="color: red;">❌ Request failed.</span>';
              });
        });
    </script>
    <?php
});

function update_paths_rest_callback(WP_REST_Request $request) {
    global $wpdb;

    $old_base = trailingslashit(esc_url_raw($request->get_param('old_url')));
    if (empty($old_base)) {
        return new WP_REST_Response([
            'success' => false,
            'message' => 'SiteName is missing in the request.'
        ], 400);
    }

    // $old_base = "https://www.finjanbeans.com/OxygenWordPress-0046/Organizations/{$site_name}/wp-content/";
    $new_base = trailingslashit(home_url('/wp-content/'));

    $posts = $wpdb->get_results("SELECT ID, post_content FROM {$wpdb->posts} WHERE post_content LIKE '%$old_base%'");
    foreach ($posts as $post) {
        $updated = replace_url_variants($post->post_content, $old_base, $new_base);
        if ($updated !== $post->post_content) {
            $wpdb->update($wpdb->posts, ['post_content' => $updated], ['ID' => $post->ID]);
        }
    }

    $metas = $wpdb->get_results("SELECT meta_id, meta_value FROM {$wpdb->postmeta} WHERE meta_value LIKE '%$old_base%'");
    foreach ($metas as $meta) {
        $original_value = maybe_unserialize($meta->meta_value);
        $updated_value = is_array($original_value) || is_object($original_value)
            ? serialize_recursive_replace($old_base, $new_base, $original_value)
            : replace_url_variants($original_value, $old_base, $new_base);

        if ($original_value !== $updated_value) {
            $wpdb->update(
                $wpdb->postmeta,
                ['meta_value' => maybe_serialize($updated_value)],
                ['meta_id' => $meta->meta_id]
            );
        }
    }

    return rest_ensure_response([
        'success' => true,
        'message' =>"✅ Updated paths successfully from '{$old_base}' to '{$new_base}'."

    ]);
}

function replace_url_variants($content, $old_base, $new_base) {
    // Fix common malformed URLs before replacing
    $fix_patterns = [
        // Fix missing "h" in https
        '/\bttps:\/\//' => 'https://',

        // Remove duplicate domains
        '/(https?:\/\/[a-zA-Z0-9\.-]+)(\1)+/i' => '$1',

        // Collapse multiple wp-content or uploads
        '/(\/wp-content\/)+(wp-content\/)?/i' => '/wp-content/',
        '/(\/uploads\/)+(uploads\/)?/i' => '/uploads/',

        // Collapse multiple slashes except after http(s):
        '/(?<!:)\/\/+/' => '/',
    ];
    foreach ($fix_patterns as $pattern => $replacement) {
        $content = preg_replace($pattern, $replacement, $content);
    }

    // More robust patterns for background-image variants
    $patterns = [
        // CSS url(...) with double or single quotes
        '/background-image\s*:\s*url\(\s*"' . preg_quote($old_base, '/') . '(.*?)"\s*\)/i' => 'background-image: url("' . $new_base . '$1")',
        '/background-image\s*:\s*url\(\s*\'' . preg_quote($old_base, '/') . '(.*?)\'\s*\)/i' => 'background-image: url(\'' . $new_base . '$1\')',
        '/background-image\s*:\s*url\(\s*' . preg_quote($old_base, '/') . '(.*?)\s*\)/i' => 'background-image: url(' . $new_base . '$1)',

        // Generic url(...) (not just background-image)
        '/url\(\s*"' . preg_quote($old_base, '/') . '(.*?)"\s*\)/i' => 'url("' . $new_base . '$1")',
        '/url\(\s*\'' . preg_quote($old_base, '/') . '(.*?)\'\s*\)/i' => 'url(\'' . $new_base . '$1\')',
        '/url\(\s*' . preg_quote($old_base, '/') . '(.*?)\s*\)/i' => 'url(' . $new_base . '$1)',

        // Direct string replacement as fallback
        '/' . preg_quote($old_base, '/') . '/' => $new_base,
    ];

    foreach ($patterns as $pattern => $replacement) {
        $content = preg_replace($pattern, $replacement, $content);
    }

    return $content;
}


function serialize_recursive_replace($search, $replace, $data) {
    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $data[$key] = serialize_recursive_replace($search, $replace, $value);
        }
    } elseif (is_object($data)) {
        foreach ($data as $key => $value) {
            $data->$key = serialize_recursive_replace($search, $replace, $value);
        }
    } elseif (is_string($data)) {
        $data = replace_url_variants($data, $search, $replace);
    }
    return $data;
}
?>
