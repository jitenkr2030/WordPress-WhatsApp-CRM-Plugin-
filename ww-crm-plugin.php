<?php
/**
 * Plugin Name:       WW CRM Plugin - WhatsApp CRM for WordPress
 * Plugin URI:        https://ww-crm.com
 * Description:       Complete WhatsApp CRM solution for WordPress. Capture leads, automate conversations, manage customer relationships - all through WhatsApp.
 * Version:           1.0.0
 * Author:            WW CRM Team
 * Author URI:        https://ww-crm.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ww-crm
 * Domain Path:       /languages
 * Requires at least: 5.0
 * Requires PHP:      7.4
 * Network:           false
 * Update URI:        https://ww-crm.com/update/
 * Tags:              whatsapp, crm, lead, chat, customer, support, woocommerce, automation
 */

// Prevent direct file access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('WW_CRM_VERSION', '1.0.0');
define('WW_CRM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WW_CRM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WW_CRM_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Include core files
require_once WW_CRM_PLUGIN_DIR . 'includes/class-ww-crm-loader.php';
require_once WW_CRM_PLUGIN_DIR . 'includes/class-ww-crm-init.php';
require_once WW_CRM_PLUGIN_DIR . 'admin/class-ww-crm-admin.php';
require_once WW_CRM_PLUGIN_DIR . 'public/class-ww-crm-public.php';
require_once WW_CRM_PLUGIN_DIR . 'includes/class-ww-crm-api.php';
require_once WW_CRM_PLUGIN_DIR . 'includes/class-ww-crm-database.php';
require_once WW_CRM_PLUGIN_DIR . 'includes/class-ww-crm-whatsapp.php';
require_once WW_CRM_PLUGIN_DIR . 'includes/class-ww-crm-automation.php';

/**
 * Main plugin class
 */
class WW_CRM_Plugin {
    
    /**
     * The single instance of the plugin
     */
    private static $instance = null;
    
    /**
     * Plugin loader
     */
    private $loader;
    
    /**
     * Get plugin instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->define_api_hooks();
    }
    
    /**
     * Load dependencies
     */
    private function load_dependencies() {
        $this->loader = new WW_CRM_Loader();
    }
    
    /**
     * Set locale
     */
    private function set_locale() {
        add_action('plugins_loaded', array($this, 'load_plugin_textdomain'));
    }
    
    /**
     * Load plugin textdomain
     */
    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'ww-crm',
            false,
            dirname(WW_CRM_PLUGIN_BASENAME) . '/languages/'
        );
    }
    
    /**
     * Define admin hooks
     */
    private function define_admin_hooks() {
        $plugin_admin = new WW_CRM_Admin($this->get_plugin_name(), $this->get_version());
        
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
        $this->loader->add_action('admin_menu', $plugin_admin, 'add_plugin_admin_menu');
        $this->loader->add_action('admin_init', $plugin_admin, 'register_settings');
        $this->loader->add_action('admin_notices', $plugin_admin, 'admin_notices');
    }
    
    /**
     * Define public hooks
     */
    private function define_public_hooks() {
        $plugin_public = new WW_CRM_Public($this->get_plugin_name(), $this->get_version());
        
        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_styles');
        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_scripts');
        $this->loader->add_action('wp_footer', $plugin_public, 'render_chat_widget');
        $this->loader->add_shortcode('ww_crm_chat', $plugin_public, 'chat_shortcode');
    }
    
    /**
     * Define API hooks
     */
    private function define_api_hooks() {
        $plugin_api = new WW_CRM_API();
        
        $this->loader->add_action('rest_api_init', $plugin_api, 'register_api_routes');
        $this->loader->add_action('wp_ajax_ww_crm_save_lead', $plugin_api, 'save_lead');
        $this->loader->add_action('wp_ajax_nopriv_ww_crm_save_lead', $plugin_api, 'save_lead');
        $this->loader->add_action('wp_ajax_ww_crm_send_message', $plugin_api, 'send_message');
    }
    
    /**
     * Get plugin name
     */
    private function get_plugin_name() {
        return 'ww-crm';
    }
    
    /**
     * Get plugin version
     */
    private function get_version() {
        return WW_CRM_VERSION;
    }
    
    /**
     * Run the plugin
     */
    public function run() {
        $this->loader->run();
    }
}

/**
 * Activation hook
 */
register_activation_hook(__FILE__, array('WW_CRM_Database', 'activate'));

/**
 * Deactivation hook
 */
register_deactivation_hook(__FILE__, array('WW_CRM_Database', 'deactivate'));

/**
 * Uninstall hook
 */
register_uninstall_hook(__FILE__, array('WW_CRM_Database', 'uninstall'));

/**
 * Begin plugin execution
 */
function ww_crm_run() {
    return WW_CRM_Plugin::get_instance();
}

// Let's go!
ww_crm_run()->run();