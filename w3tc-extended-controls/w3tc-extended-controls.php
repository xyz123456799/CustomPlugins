<?php
/**
 * Plugin Name: W3TC Extended Controls
 * Description: Automatically clears W3 Total Cache on content changes, clears CloudFront Cache, and adds Dev mode option - which disables CSS and JS minification and caching.
 * Author: Akshay Pachouri - Simplia Team
 * Author URI: https://simplia.com
 * Requires at least: 4.7
 * Tested up to: 6.2
 * Version: 2.34
 */

// Hook into various actions that indicate content changes
add_action('save_post', 'w3tc_extended_controls_clear_cache');
add_action('deleted_post', 'w3tc_extended_controls_clear_cache');
add_action('edit_post', 'w3tc_extended_controls_clear_cache');
add_action('wp_update_nav_menu', 'w3tc_extended_controls_clear_cache');

/**
 * Function to clear W3TC cache
 */
function w3tc_extended_controls_clear_cache() {
    $messages = [];

    // Check if W3 Total Cache is active and flush caches
    if (function_exists('w3tc_flush_all')) {
        w3tc_flush_all();
        $messages[] = 'All caches cleared successfully.';
    }

    if (function_exists('w3tc_pgcache_flush')) {
        w3tc_pgcache_flush();
        $messages[] = 'Page cache cleared successfully.';
    }

    if (function_exists('w3tc_dbcache_flush')) {
        w3tc_dbcache_flush();
        $messages[] = 'Database cache cleared successfully.';
    }

    if (function_exists('w3tc_minify_flush')) {
        w3tc_minify_flush();
        $messages[] = 'Minify cache cleared successfully.';
    }

    if (function_exists('w3tc_objectcache_flush')) {
        w3tc_objectcache_flush();
        $messages[] = 'Object cache cleared successfully.';
    }

    if (function_exists('w3tc_fragmentcache_flush')) {
        w3tc_fragmentcache_flush();
        $messages[] = 'Fragment cache cleared successfully.';
    }

    if (function_exists('w3tc_browsercache_flush')) {
        w3tc_browsercache_flush();
        $messages[] = 'Browser cache cleared successfully.';
    }

    // Store messages in a transient
    if (!empty($messages)) {
        set_transient('w3tc_cache_clear_messages', $messages, 30);
    }
}

// Hook to add admin notices to display the transient messages
add_action('admin_notices', 'w3tc_extended_controls_display_cache_clear_messages');
function w3tc_extended_controls_display_cache_clear_messages() {
    // Retrieve messages from the transient
    $messages = get_transient('w3tc_cache_clear_messages');
    if ($messages !== false) {
        foreach ($messages as $message) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($message) . '</p></div>';
        }
        // Delete the transient after displaying messages
        delete_transient('w3tc_cache_clear_messages');
    }
}

// Hook to add admin bar menu items
add_action('admin_bar_menu', 'w3tc_extended_controls_add_admin_bar_items', 100);

/**
 * Add items to the admin bar
 */
function w3tc_extended_controls_add_admin_bar_items($wp_admin_bar) {
    if (!is_super_admin() || !is_admin_bar_showing()) {
        return;
    }

    // Check the current status of the dev mode
    $is_dev_mode_enabled = get_option('w3tc_dev_mode_enabled', false);

    // Add the dev mode toggle button
    $wp_admin_bar->add_node([
        'id'    => 'w3tc_dev_mode_toggle',
        'title' => $is_dev_mode_enabled ? 'Dev Mode: ON' : 'Dev Mode: OFF',
        'href'  => '#',
        'meta'  => [
            'class' => $is_dev_mode_enabled ? 'w3tc-dev-mode-on' : 'w3tc-dev-mode-off',
            'onclick' => 'w3tcToggleDevMode(); return false;'
        ]
    ]);

    // Add the clear server-side cache button
    $wp_admin_bar->add_node([
        'id'    => 'w3tc_clear_server_cache',
        'title' => 'Clear Server Cache',
        'href'  => '#',
        'meta'  => [
            'class' => 'w3tc-clear-server-cache',
            'onclick' => 'clearServerCache(); return false;'
        ]
    ]);
}

// Enqueue the JavaScript file
add_action('admin_enqueue_scripts', 'w3tc_extended_controls_enqueue_scripts');
function w3tc_extended_controls_enqueue_scripts() {
    wp_enqueue_script('w3tc-extended-controls', plugin_dir_url(__FILE__) . 'w3tc-extended-controls-plugin.js', array( 'jquery'), '2.33', true);
    wp_localize_script('w3tc-extended-controls', 'w3tcExtendedControls', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('w3tc_extended_controls_nonce')
    ]);
}

// AJAX handler for toggling dev mode
add_action('wp_ajax_w3tc_toggle_dev_mode', 'w3tc_extended_controls_handle_dev_mode_toggle');
function w3tc_extended_controls_handle_dev_mode_toggle() {
    check_ajax_referer('w3tc_extended_controls_nonce', 'nonce');

    // Ensure the user has the right capability
    if (!current_user_can('manage_options')) {
        wp_send_json_error('You do not have permission to perform this action.');
    }

    // Check if W3 Total Cache is active
    if (function_exists('w3_instance') && class_exists('W3_Config')) {
        // Get the W3TC config instance
        $config = w3_instance('W3_Config');

        $is_dev_mode_enabled = get_option('w3tc_dev_mode_enabled', false);

        if (!$is_dev_mode_enabled) {
            // Save current settings
            $original_settings = [
                'pgcache.enabled' => $config->get_boolean('pgcache.enabled'),
                'dbcache.enabled' => $config->get_boolean('dbcache.enabled'),
                'objectcache.enabled' => $config->get_boolean('objectcache.enabled'),
                'fragmentcache.enabled' => $config->get_boolean('fragmentcache.enabled'),
                'minify.enabled' => $config->get_boolean('minify.enabled'),
            ];
            update_option('w3tc_original_settings', $original_settings);
            update_option('w3tc_dev_mode_enabled', true);

            // Disable all caching
            $config->set('pgcache.enabled', false);
            $config->set('dbcache.enabled', false);
            $config->set('objectcache.enabled', false);
            $config->set('fragmentcache.enabled', false);
            $config->set('minify.enabled', false);

            $message = 'Dev mode enabled, all caching disabled.';
        } else {
            // Restore original settings
            $original_settings = get_option('w3tc_original_settings', []);
            if (!empty($original_settings)) {
                foreach ($original_settings as $key => $value) {
                    $config->set($key, $value);
                }
                $config->save();
                delete_option('w3tc_original_settings');
            }
            update_option('w3tc_dev_mode_enabled', false);

            $message = 'Dev mode disabled, original caching settings restored.';
        }

        // Save the configuration
        $config->save();

        // Clear the cache to apply changes immediately
        w3tc_extended_controls_clear_cache();

        wp_send_json_success($message);
        clear_server_cache();
    } else {
        wp_send_json_error('W3 Total Cache is not active.');
    }
}

// AJAX handler for clearing server cache
add_action('wp_ajax_clear_server_cache', 'clear_server_cache');
function clear_server_cache() {
    check_ajax_referer('w3tc_extended_controls_nonce', 'nonce');

    // Ensure the user has the right capability
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'You do not have permission to perform this action.']);
    }
 
    // Get the current domain name
    $domain_name = parse_url(site_url(), PHP_URL_HOST);

    // Get wp_name from the external service
    $service_url = 'https://debianlargeserver-0050-sirajul-0034.laxroute53.com/OxygenFileServices-0070/companion/get-name?domainName=' . $domain_name;
    $response = wp_remote_get($service_url, array('sslverify' => FALSE));
    if (is_wp_error($response)) {
        wp_send_json_error(array( 'message' =>'Failed to retrieve wp_name.' , 'error' => $response ));
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    if (json_last_error() !== JSON_ERROR_NONE || !isset($data['wpName'])) {
        wp_send_json_error(['message' => 'Invalid response received for wp_name.']);
    }

    $wp_name = $data['wpName'];

    // Clear W3TC cache on multiple load balancers
    $w3tc_urls = [
        'https://debianlargeserver-0050-wordpress-0099.laxroute53.com/OxygenCoreWordPress/wp-json/oxygen/clear-cache?wpname=' . $wp_name,
        'https://debianlargeserver-0050-wordpress-0100.laxroute53.com/OxygenCoreWordPress/wp-json/oxygen/clear-cache?wpname=' . $wp_name,
        'https://debianlargeserver-0050-wordpress-0101.laxroute53.com/OxygenCoreWordPress/wp-json/oxygen/clear-cache?wpname=' . $wp_name,
    ];

    $w3tc_responses = [];
    $w3tc_erros = [];
    $count = 1;
    foreach ($w3tc_urls as $w3tc_url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $w3tc_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $w3tc_response = curl_exec($ch);
        if (curl_errno($ch)) {
            $w3tc_erros[] = $w3tc_response;
            $w3tc_responses[] = 'Error clearing W3TC cache on Server ' . $count . ' : ' . curl_error($ch);
        } else {
            $w3tc_responses[] = 'W3TC cache cleared on Server  ' . $count.' ';
        }
        $count++;
        curl_close($ch);
    }

    // Clear the CloudFront cache using cURL
    $cloudfront_url = 'https://simplia.com/CommonServices-0025/CloudFront/Invalidate';
    $cloudfront_data = json_encode(['DomainName' => $domain_name, 'Path' => '/*']);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $cloudfront_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $cloudfront_data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    $cloudfront_response = curl_exec($ch);
    if (curl_errno($ch)) {
        $cloudfront_message = 'Error clearing CloudFront cache: ' . curl_error($ch);
    } else {
        $cloudfront_message = 'CloudFront cache cleared successfully.';
    }
    curl_close($ch);

    $response_message = [
        'message' => implode("\n", array_merge($w3tc_responses, [$cloudfront_message])),
        'error'       => implode("\n", $w3tc_erros),
    ];

    wp_send_json_success($response_message);
}

