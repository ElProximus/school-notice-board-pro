<?php
/*
Plugin Name: School Notice Board Pro
Description: School notice board with PDF notices. [latest_notice], [all_notices] and [notice_subscribe] shortcodes, a media-library PDF picker, dynamic layouts, search, sorting, color palettes, animated badges, opt-in email alerts, responsive mobile views, and a full settings panel with a live preview.
Version: 3.2
Text Domain: snbp
Requires at least: 5.0
Requires PHP: 7.0
Update URI: false
*/

if (!defined('ABSPATH')) exit;

if (version_compare(PHP_VERSION, '7.0', '<')) {
    add_action('admin_notices', function () {
        echo '<div class="notice notice-error"><p><strong>School Notice Board Pro</strong> requires PHP 7.0 or newer. '
            . 'You are running PHP ' . esc_html(PHP_VERSION) . '. Please update PHP, then reactivate the plugin.</p></div>';
    });
    return;
}

if (class_exists('SNBP')) {
    add_action('admin_notices', function () {
        echo '<div class="notice notice-error"><p><strong>School Notice Board Pro</strong>: another copy of this plugin is already active. '
            . 'Please deactivate and delete the older copy, then keep only this one.</p></div>';
    });
    return;
}

define('SNBP_VERSION', '3.2');
define('SNBP_FILE', __FILE__);
define('SNBP_DIR', plugin_dir_path(__FILE__));
define('SNBP_URL', plugin_dir_url(__FILE__));

require_once SNBP_DIR . 'includes/trait-settings.php';
require_once SNBP_DIR . 'includes/trait-post-type.php';
require_once SNBP_DIR . 'includes/trait-admin.php';
require_once SNBP_DIR . 'includes/trait-rendering.php';
require_once SNBP_DIR . 'includes/trait-subscribers.php';
require_once SNBP_DIR . 'includes/trait-assets.php';

class SNBP {
    use SNBP_Settings;
    use SNBP_Post_Type;
    use SNBP_Admin;
    use SNBP_Rendering;
    use SNBP_Subscribers;
    use SNBP_Assets;

    private $cache = null;
    private $settings_hook = '';

    public function __construct() {
        add_action('init',                 [$this, 'cpt']);
        add_action('add_meta_boxes',        [$this, 'meta']);
        add_action('save_post_notice',      [$this, 'save']);
        add_action('admin_menu',            [$this, 'settings_menu']);
        add_action('admin_init',            [$this, 'settings_init']);
        add_action('admin_enqueue_scripts', [$this, 'admin_assets']);
        add_action('template_redirect',     [$this, 'redirect_single']);
        add_action('wp_enqueue_scripts',    [$this, 'css']);
        add_action('init',                  [$this, 'maybe_upgrade']);
        add_action('init',                  [$this, 'handle_actions']);
        add_action('admin_post_nopriv_snbp_subscribe', [$this, 'handle_subscribe']);
        add_action('admin_post_snbp_subscribe',        [$this, 'handle_subscribe']);
        add_action('transition_post_status', [$this, 'on_publish'], 10, 3);
        add_action('snbp_send_batch',        [$this, 'send_batch'], 10, 2);
        add_shortcode('latest_notice',      [$this, 'latest']);
        add_shortcode('all_notices',        [$this, 'all_notices']);
        add_shortcode('notice_subscribe',   [$this, 'subscribe_form']);
        register_activation_hook(__FILE__,  [$this, 'activate']);
    }
}

new SNBP();
