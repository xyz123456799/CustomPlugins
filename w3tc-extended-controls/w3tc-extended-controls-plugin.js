jQuery(document).ready(function($) {
    window.w3tcToggleDevMode = function() {
        $.post(w3tcExtendedControls.ajax_url, {
            action: 'w3tc_toggle_dev_mode',
            nonce: w3tcExtendedControls.nonce
        }, function(response) {
            if (response.success) {
                alert(response.data);
                location.reload();
            } else {
                console.log(response.data);
                alert(response.data);
            }
        });
    };

    window.clearServerCache = function() {
        $.post(w3tcExtendedControls.ajax_url, {
            action: 'clear_server_cache',
            nonce: w3tcExtendedControls.nonce
        }, function(response) {
            if (response.success) {
                alert(response.data.message);
            } else {
                console.log(response.data.error);
                alert(response.data.message);
            }
        });
    };
});
