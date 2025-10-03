<?php
/**
* Plugin Name: Oxygen and Simplia Branding 
* Plugin URI: https://laxroute53.com
* Description: This plugin Is Branding Tweaks for Simplia
* Version: 1.0.0
* Author: Lotus Interworks
* Author URI: https://lotusinterworks.com
* License:  © 2010-2021 Lotus Interworks Inc.
*/
////////////// General Branding Changes ////////////////
//replace the wp branding and make it look like simplia
// replace wp logo of admin bar

add_action( 'wp_head', 'global_init' );
add_action( 'wp_footer', 'global_footer_init' );

function global_init() {
    $site_url = str_replace('http:', 'https:', WP_SITEURL);
    echo "<script> var SITE_URL_TOP = '$site_url'</script>";
}
function global_footer_init() {
    
    echo "";
}
    function wpb_custom_logo() {
        $url = plugin_dir_url(__FILE__);
        echo '
        <style type="text/css">
        #wp-admin-bar-wp-logo {display: none;}
        .login h1 a {background-image: none,url(' . $url . 'simplia-logo.png) !important;}
        </style>
        ';
    }
     
    //hook into the administrative header output
    add_action('wp_before_admin_bar_render', 'wpb_custom_logo');
// replace wp logo at login
    function oxy_login_logo() {
        $url = plugin_dir_url(__FILE__);
        ?>
        <style type="text/css">
            body.login div#login h1 a {
                background-image: url(<?php echo $url;?>simplia-logo.png);
                /*padding-bottom: 2px;*/
                width:100%;
                background-size: contain;
                height: <?php echo $rwp_added_logo_height ?>px;
            }
        </style>
  <?php }
  add_action( 'login_enqueue_scripts', 'oxy_login_logo' );
// Add admin color scheme for Simplia
    function additional_admin_color_schemes() {
        //Get the theme directory
        $plug_dir = plugin_dir_url( __FILE__ );
        //
        wp_admin_css_color( 'simplia', __( 'Simplia' ),
        $plug_dir . 'admin.colors.css',
        array( '#0071c5', '#D2D2D2', '#F7F7F7', '#222' )
        );
    }
    add_action('admin_init', 'additional_admin_color_schemes');
// make simplia defult color scheme
    function set_default_admin_color($user_id) {
        $args = array(
        'ID' => $user_id,
        'admin_color' => 'simplia'
        );
        wp_update_user( $args );
    }
    add_action('user_register', 'set_default_admin_color');
// Collapse admin menu by default
    function custom_admin_js() {
    echo "<script type='text/javascript'> 
    document.body.className+=' folded';   
    //move the home icon to vertical menu 
    //jQuery('#adminmenu').prepend(jQuery('#wp-admin-bar-site-name'));  
               
    </script>";
    echo '
      <script>
      jQuery(document).ready(() => {
        if (window.self == window.top) return
        jQuery("#toplevel_page_sb-instagram-feed a").attr("target", "_blank")
        jQuery("#toplevel_page_cff-top a").attr("target", "_blank")
        jQuery("#toplevel_page_youtube-feed a").attr("target", "_blank")
      });
      </script>
    ';

    }
    add_action('admin_footer', 'custom_admin_js');

// Admin footer remove thank you for creating with wp
    function remove_footer_admin () {
        echo "<span id='footer-thankyou'>Thank you for Using <a href='http://www.simplia.com' target='_blank'>Simplia.</a></span>";
    }
add_filter('admin_footer_text', 'remove_footer_admin');
// Admin wp update notice on top and footer
    add_action('admin_menu','hide_update_message');
    function hide_update_message() {
    remove_action( 'admin_notices', 'update_nag', 3 );
    remove_filter( 'update_footer', 'core_update_footer' );
    }
// Clean Dashboard widgets for boss role
function remove_dashboard_meta() {
    remove_meta_box( 'dashboard_incoming_links', 'dashboard', 'normal' );
    remove_meta_box( 'dashboard_plugins', 'dashboard', 'normal' );
    remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
    remove_meta_box( 'dashboard_secondary', 'dashboard', 'normal' );
    remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
    remove_meta_box( 'dashboard_recent_drafts', 'dashboard', 'side' );
    remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
    remove_meta_box( 'dashboard_right_now', 'dashboard', 'normal' );
    remove_meta_box( 'dashboard_activity', 'dashboard', 'normal');//since 3.8
}
add_action('admin_init', 'remove_dashboard_meta' );
// Clean Dashboard noticess for boss role
function dsourc_hide_notices(){
	$user = wp_get_current_user();
	if (!($user->roles[0] == 'administrator')) {
		remove_all_actions( 'admin_notices' );
    }
}
add_action( 'admin_head', 'dsourc_hide_notices', 1 );
// Coming soon page codes heres
// if( !is_admin() && $GLOBALS['pagenow'] !== "wp-login.php"){
//     //not admin nor login nor register
//     header('HTTP/1.0 503 Service Unavailable');
//     include_once("maintenance.php");
//     exit();
// }
// Show Welcome dashboard widget for the boss role
add_filter('user_has_cap', 'se_119694_user_has_cap');
 function se_119694_user_has_cap($capabilities){
 global $pagenow;
      if ($pagenow == 'index.php')
           $capabilities['edit_theme_options'] = 1;
      return $capabilities;
 }
add_action( 'load-index.php', 'show_welcome_panel' );

function show_welcome_panel() {
    $user_id = get_current_user_id();

    if ( 1 != get_user_meta( $user_id, 'show_welcome_panel', true ) )
        update_user_meta( $user_id, 'show_welcome_panel', 1 );
}

$PrivateRole = get_role('re_boss');
if (is_null($PrivateRole) === false) {
  $PrivateRole -> add_cap('read_private_pages');
}

// Add Custom css for branding clean Up
//$is_re_boss=wp_get_current_user()->roles;
//if (in_array('re_boss',  $is_re_boss)) {
add_action('admin_head', 'jk_admin_custom_css');
//}
function jk_admin_custom_css() {
  echo '<style>
  /* Hide help menu top righ corner */
#screen-meta-links #contextual-help-link-wrap #contextual-help-link {display: none !important;}
/* CleanUp Bookly Branding */
.bookly-support-panel #bookly-help-btn, .bookly-support-panel #bookly-contact-us-btn, .bookly-support-panel #bookly-feedback-btn {display: none !important;}
.bookly-support-panel button[data-action="feature-request"] {display: none !important;}
/* Removing Facebook feed Branding */
.cff_quickstart p:last-child {
  display: none !important;
}
.cff_quickstart + hr + p {
  display: none !important;
}
.cff_quickstart + hr + p + p {
  display: none !important;
}
.cff_quickstart + hr + p + p + hr {
  display: none !important;
}
.cff_quickstart + hr + p + p + hr + h3 {
  display: none !important;
}
#cff-admin > div + form + hr + h3 {display: none !important;}
#cff-admin-show-share-links {display: none;}
#cff-admin .nav-tab-wrapper a:nth-child(3) , #cff-admin .nav-tab-wrapper a:last-child {
  display: none !important;
}
/* Remove Youtube feed Branding */
#sbspf_admin .nav-tab-wrapper a:nth-child(4), #sbspf_admin .nav-tab-wrapper a:nth-child(5)
{display: none !important;}
.sbspf-quick-start p:last-child {display: none !important;}
.sbspf_footer_help {display: none !important;}
.sbspf_shortcode_table + p {display: none !important;}
/* Remove Twitter Feed Branding */
#ctf-admin .nav-tab-wrapper a:nth-child(5), #ctf-admin .nav-tab-wrapper a:nth-child(6) {display: none !important;}
#ctf_config a.ctf-tooltip-link {display: none !important;}
.ctf-quick-start p:last-child {display: none !important;}
.ctf-footnote {display: none !important;}
#ctf-admin form + p + p {display: none !important;}
.ctf_shortcode_table + p {display: none !important;}
.ctf_shortcode_table + p + p {display: none !important;}
/* remove Instagram feed Brannding */
#sbi_admin .nav-tab-wrapper a:nth-child(4), #sbi_admin .nav-tab-wrapper a:nth-child(5) {
  display: none !important;
}
.sbi_admin_btn + a {display: none;}
.sbi_quickstart p:last-child {display: none !important;}
.sbi_quickstart + hr + p {display: none !important;}
.sbi_quickstart + hr + p + p {display: none !important;}
.sbi_quickstart + hr + p + p + p {display: none !important;} 
#sbi_admin form + p {display: none !important;}
#sbi_admin form + p + p {display: none !important;}
.sbi_shortcode_table + p {display: none !important;}
/* Smashbaloon Deep link Cleanup */
a[href^="https://smashballoon.com"] {
  display: none;
}
a[href^="https://support.booking-wp-plugin.com"] {
  display: none;
}
/* Web stories branding cleanup */
.web-stories-dashboard-app-container ul li a[aria-label="Support"] {
  display: none;
}
/* Hide Original wp welcome dash widget */
#welcome-panel.welcome-panel .welcome-panel-content {display: none;}
.cff-fb-header-right {
  display: none;
}
/* Hide wp update version ballon */
.welcome-panel::before {
  display: none;
}
  </style>';
}
// Add Custom JS for Simplia access
add_action('admin_head', 'jkbd_admin_custom_js');

function jkbd_admin_custom_js() {
  $site_url = str_replace('http:', 'https:', WP_SITEURL);
  echo "<script> var SITE_URL_TOP = '$site_url'</script>";
    echo '<script>

    function getCookie (str) {
      var cookie = document.cookie
      var val = "";
      var a = cookie.split(";");
      for(var i = 0; i < a.length; i++){
          var b = a[i].split("=");
          if(b[0].length > 1 && b[1]){
              let key = b[0].trim();
              if (key ==  str) {
                  val = b[1].trim().replace("%40", "@");
                  break;
              }
          }
      }
      return val;
    }
    async function getAttribution() {
        let email = getCookie("userEmail")
        if (!email) return
        const response = await fetch(
          "/as/_FFFFFFFFFFFFFF20170326103602132008_/at/_FFFFFFFFFFFFFF20170326103602132008_/module/attribution/api/get",
          {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
            },
            body: JSON.stringify({
              email
            }),
          }
        );
        const result = await response.json();
      
        const account = result.find((a) => a.AccountType == "BusinessAccount");
        window.UserBusinessAccountID = account.GatewayRightID
        window.UserBusinessAccountPE = account.GatewayPE
      }
      window.addEventListener("DOMContentLoaded", function() {
        getAttribution()
      })
      
      function openPEInbox() {
        window.top.LivingScript_0070.globalContext["ScreenManager-0086"].openPEInbox(window.UserBusinessAccountPE);
      
      }
      function openAccounting() {
        window.top.LivingScript_0070.globalContext["ScreenManager-0086"].openAccountOxygenAccounting(window.UserBusinessAccountID);
      
      }
    </script>';

}
////////////// Plan/Template Specific Changes ////////////////
