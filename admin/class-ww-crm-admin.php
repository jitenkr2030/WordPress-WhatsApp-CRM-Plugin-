<?php
/**
 * Admin dashboard class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WW_CRM_Admin {
    
    /**
     * Plugin name
     */
    private $plugin_name;
    
    /**
     * Plugin version
     */
    private $version;
    
    /**
     * Constructor
     */
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }
    
    /**
     * Register admin styles
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            $this->plugin_name . '-admin',
            WW_CRM_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            $this->version
        );
        
        // Enqueue DataTables for leads table
        wp_enqueue_style('datatables', 'https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css');
        
        // Enqueue select2 for dropdowns
        wp_enqueue_style('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css');
    }
    
    /**
     * Register admin scripts
     */
    public function enqueue_scripts() {
        wp_enqueue_script(
            $this->plugin_name . '-admin',
            WW_CRM_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'wp-ajax-response'),
            $this->version,
            true
        );
        
        // Enqueue DataTables
        wp_enqueue_script('datatables', 'https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js', array('jquery'));
        
        // Enqueue select2
        wp_enqueue_script('select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', array('jquery'));
        
        // Enqueue Chart.js for analytics
        wp_enqueue_script('chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', array());
        
        // Localize script
        wp_localize_script(
            $this->plugin_name . '-admin',
            'ww_crm_admin',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ww_crm_admin_nonce'),
                'strings' => array(
                    'confirm_delete' => __('Are you sure you want to delete this lead?', 'ww-crm'),
                    'confirm_send' => __('Are you sure you want to send this message?', 'ww-crm'),
                    'no_leads_selected' => __('Please select at least one lead to perform this action.', 'ww-crm'),
                    'message_sent' => __('Message sent successfully!', 'ww-crm'),
                    'error_occurred' => __('An error occurred. Please try again.', 'ww-crm')
                )
            )
        );
    }
    
    /**
     * Add plugin admin menu
     */
    public function add_plugin_admin_menu() {
        // Main dashboard
        add_menu_page(
            __('WW CRM Dashboard', 'ww-crm'),
            __('WW CRM', 'ww-crm'),
            'manage_options',
            'ww-crm-dashboard',
            array($this, 'display_plugin_dashboard'),
            'dashicons-whatsapp',
            25
        );
        
        // Leads submenu
        add_submenu_page(
            'ww-crm-dashboard',
            __('Leads', 'ww-crm'),
            __('Leads', 'ww-crm'),
            'manage_options',
            'ww-crm-leads',
            array($this, 'display_leads_page')
        );
        
        // Conversations submenu
        add_submenu_page(
            'ww-crm-dashboard',
            __('Conversations', 'ww-crm'),
            __('Conversations', 'ww-crm'),
            'manage_options',
            'ww-crm-conversations',
            array($this, 'display_conversations_page')
        );
        
        // Automation submenu
        add_submenu_page(
            'ww-crm-dashboard',
            __('Automation', 'ww-crm'),
            __('Automation', 'ww-crm'),
            'manage_options',
            'ww-crm-automation',
            array($this, 'display_automation_page')
        );
        
        // Team submenu
        add_submenu_page(
            'ww-crm-dashboard',
            __('Team', 'ww-crm'),
            __('Team', 'ww-crm'),
            'manage_options',
            'ww-crm-team',
            array($this, 'display_team_page')
        );
        
        // Settings submenu
        add_submenu_page(
            'ww-crm-dashboard',
            __('Settings', 'ww-crm'),
            __('Settings', 'ww-crm'),
            'manage_options',
            'ww-crm-settings',
            array($this, 'display_settings_page')
        );
    }
    
    /**
     * Display plugin dashboard
     */
    public function display_plugin_dashboard() {
        include_once WW_CRM_PLUGIN_DIR . 'admin/partials/dashboard.php';
    }
    
    /**
     * Display leads page
     */
    public function display_leads_page() {
        include_once WW_CRM_PLUGIN_DIR . 'admin/partials/leads.php';
    }
    
    /**
     * Display conversations page
     */
    public function display_conversations_page() {
        include_once WW_CRM_PLUGIN_DIR . 'admin/partials/conversations.php';
    }
    
    /**
     * Display automation page
     */
    public function display_automation_page() {
        include_once WW_CRM_PLUGIN_DIR . 'admin/partials/automation.php';
    }
    
    /**
     * Display team page
     */
    public function display_team_page() {
        include_once WW_CRM_PLUGIN_DIR . 'admin/partials/team.php';
    }
    
    /**
     * Display settings page
     */
    public function display_settings_page() {
        include_once WW_CRM_PLUGIN_DIR . 'admin/partials/settings.php';
    }
    
    /**
     * Register plugin settings
     */
    public function register_settings() {
        // WhatsApp API Settings
        register_setting('ww_crm_whatsapp_settings', 'ww_crm_whatsapp_api_key');
        register_setting('ww_crm_whatsapp_settings', 'ww_crm_whatsapp_phone_number_id');
        register_setting('ww_crm_whatsapp_settings', 'ww_crm_whatsapp_business_account_id');
        register_setting('ww_crm_whatsapp_settings', 'ww_crm_whatsapp_webhook_verify_token');
        
        // Chat Widget Settings
        register_setting('ww_crm_widget_settings', 'ww_crm_widget_position');
        register_setting('ww_crm_widget_settings', 'ww_crm_widget_primary_color');
        register_setting('ww_crm_widget_settings', 'ww_crm_widget_text_color');
        register_setting('ww_crm_widget_settings', 'ww_crm_welcome_message');
        
        // Lead Capture Settings
        register_setting('ww_crm_lead_settings', 'ww_crm_auto_capture_leads');
        register_setting('ww_crm_lead_settings', 'ww_crm_lead_source_tracking');
        register_setting('ww_crm_lead_settings', 'ww_crm_default_assigned_agent');
        
        // WooCommerce Settings
        register_setting('ww_crm_woocommerce_settings', 'ww_crm_woocommerce_integration');
        register_setting('ww_crm_woocommerce_settings', 'ww_crm_abandoned_cart_recovery');
        register_setting('ww_crm_woocommerce_settings', 'ww_crm_order_notifications');
    }
    
    /**
     * Display admin notices
     */
    public function admin_notices() {
        // Check if WhatsApp API is configured
        if (empty(WW_CRM_Database::get_setting('whatsapp_api_key'))) {
            ?>
            <div class="notice notice-warning is-dismissible">
                <p>
                    <strong><?php _e('WW CRM Plugin:', 'ww-crm'); ?></strong>
                    <?php _e('Please configure your WhatsApp API settings to start using the plugin.', 'ww-crm'); ?>
                    <a href="<?php echo admin_url('admin.php?page=ww-crm-settings'); ?>">
                        <?php _e('Configure Now', 'ww-crm'); ?>
                    </a>
                </p>
            </div>
            <?php
        }
        
        // Show success message for settings saved
        if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') {
            ?>
            <div class="notice notice-success is-dismissible">
                <p>
                    <strong><?php _e('Success!', 'ww-crm'); ?></strong>
                    <?php _e('Settings have been saved successfully.', 'ww-crm'); ?>
                </p>
            </div>
            <?php
        }
        
        // Check WooCommerce integration
        if (class_exists('WooCommerce') && WW_CRM_Database::get_setting('woocommerce_integration', '0') === '0') {
            ?>
            <div class="notice notice-info is-dismissible">
                <p>
                    <strong><?php _e('WW CRM + WooCommerce:', 'ww-crm'); ?></strong>
                    <?php _e('We detected WooCommerce on your site. Enable WooCommerce integration to automate order notifications and abandoned cart recovery.', 'ww-crm'); ?>
                    <a href="<?php echo admin_url('admin.php?page=ww-crm-settings'); ?>">
                        <?php _e('Enable Integration', 'ww-crm'); ?>
                    </a>
                </p>
            </div>
            <?php
        }
    }
}