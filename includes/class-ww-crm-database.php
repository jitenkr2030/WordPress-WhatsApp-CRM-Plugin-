<?php
/**
 * Database operations and schema management
 */

if (!defined('ABSPATH')) {
    exit;
}

class WW_CRM_Database {
    
    /**
     * Plugin database version
     */
    private static $db_version = '1.0.0';
    
    /**
     * Create database tables on plugin activation
     */
    public static function activate() {
        global $wpdb;
        
        // Create leads table
        $leads_table = $wpdb->prefix . 'ww_crm_leads';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $leads_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            phone varchar(20) NOT NULL,
            email varchar(255) DEFAULT NULL,
            message text DEFAULT NULL,
            source varchar(100) DEFAULT 'website',
            source_url varchar(500) DEFAULT NULL,
            status varchar(50) DEFAULT 'new',
            assigned_to bigint(20) DEFAULT NULL,
            notes text DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY phone (phone),
            KEY status (status),
            KEY assigned_to (assigned_to),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Create conversations table
        $conversations_table = $wpdb->prefix . 'ww_crm_conversations';
        $sql .= "CREATE TABLE $conversations_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            lead_id bigint(20) NOT NULL,
            message_type varchar(50) DEFAULT 'text',
            message text NOT NULL,
            direction varchar(20) DEFAULT 'incoming',
            whatsapp_message_id varchar(255) DEFAULT NULL,
            sent_at datetime DEFAULT CURRENT_TIMESTAMP,
            read_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY lead_id (lead_id),
            KEY direction (direction),
            KEY sent_at (sent_at),
            FOREIGN KEY (lead_id) REFERENCES $leads_table(id) ON DELETE CASCADE
        ) $charset_collate;";
        
        // Create automation rules table
        $automation_table = $wpdb->prefix . 'ww_crm_automation';
        $sql .= "CREATE TABLE $automation_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            trigger_type varchar(100) NOT NULL,
            trigger_data text DEFAULT NULL,
            action_type varchar(100) NOT NULL,
            action_data text NOT NULL,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY trigger_type (trigger_type),
            KEY is_active (is_active)
        ) $charset_collate;";
        
        // Create team members table
        $team_table = $wpdb->prefix . 'ww_crm_team';
        $sql .= "CREATE TABLE $team_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            role varchar(50) DEFAULT 'agent',
            whatsapp_number varchar(20) DEFAULT NULL,
            permissions text DEFAULT NULL,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_id (user_id),
            KEY role (role),
            KEY is_active (is_active)
        ) $charset_collate;";
        
        // Create settings table
        $settings_table = $wpdb->prefix . 'ww_crm_settings';
        $sql .= "CREATE TABLE $settings_table (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            setting_key varchar(255) NOT NULL,
            setting_value longtext DEFAULT NULL,
            setting_type varchar(50) DEFAULT 'string',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY setting_key (setting_key)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // Update database version
        update_option('ww_crm_db_version', self::$db_version);
        
        // Set default settings
        self::set_default_settings();
        
        // Create default team member (admin user)
        self::create_default_team_member();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Set default plugin settings
     */
    private static function set_default_settings() {
        global $wpdb;
        $settings_table = $wpdb->prefix . 'ww_crm_settings';
        
        $default_settings = array(
            'whatsapp_api_key' => '',
            'whatsapp_phone_number_id' => '',
            'whatsapp_business_account_id' => '',
            'whatsapp_webhook_verify_token' => '',
            'chat_widget_position' => 'bottom-right',
            'chat_widget_primary_color' => '#25D366',
            'chat_widget_text_color' => '#FFFFFF',
            'auto_capture_leads' => '1',
            'welcome_message' => 'Hello! How can we help you today?',
            'business_hours' => '{"monday":{"open":"09:00","close":"18:00"},"tuesday":{"open":"09:00","close":"18:00"},"wednesday":{"open":"09:00","close":"18:00"},"thursday":{"open":"09:00","close":"18:00"},"friday":{"open":"09:00","close":"18:00"},"saturday":{"closed":true},"sunday":{"closed":true}}',
            'default_assigned_agent' => '0',
            'lead_source_tracking' => '1',
            'woocommerce_integration' => '0',
            'abandoned_cart_recovery' => '0',
            'order_notifications' => '0'
        );
        
        foreach ($default_settings as $key => $value) {
            $wpdb->insert(
                $settings_table,
                array(
                    'setting_key' => $key,
                    'setting_value' => $value,
                    'setting_type' => is_numeric($value) ? 'integer' : (is_array($value) || is_object($value) ? 'json' : 'string')
                )
            );
        }
    }
    
    /**
     * Create default team member
     */
    private static function create_default_team_member() {
        global $wpdb;
        $team_table = $wpdb->prefix . 'ww_crm_team';
        
        // Get admin user
        $admin_users = get_users(array('role' => 'administrator', 'number' => 1));
        
        if (!empty($admin_users)) {
            $admin_user = $admin_users[0];
            
            $wpdb->insert(
                $team_table,
                array(
                    'user_id' => $admin_user->ID,
                    'role' => 'admin',
                    'permissions' => json_encode(array('all')),
                    'is_active' => 1
                )
            );
        }
    }
    
    /**
     * Plugin deactivation
     */
    public static function deactivate() {
        // Clear scheduled tasks
        wp_clear_scheduled_hook('ww_crm_daily_cleanup');
        wp_clear_scheduled_hook('ww_crm_abandoned_cart_check');
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin uninstall - clean up database
     */
    public static function uninstall() {
        global $wpdb;
        
        // Remove all plugin tables
        $tables = array(
            $wpdb->prefix . 'ww_crm_leads',
            $wpdb->prefix . 'ww_crm_conversations',
            $wpdb->prefix . 'ww_crm_automation',
            $wpdb->prefix . 'ww_crm_team',
            $wpdb->prefix . 'ww_crm_settings'
        );
        
        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS $table");
        }
        
        // Remove plugin options
        delete_option('ww_crm_db_version');
        delete_option('ww_crm_install_date');
        delete_option('ww_crm_activation_redirect');
        
        // Clear transients
        $wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE '_transient_ww_crm_%'");
        $wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE '_transient_timeout_ww_crm_%'");
    }
    
    /**
     * Get setting value
     */
    public static function get_setting($key, $default = null) {
        global $wpdb;
        $settings_table = $wpdb->prefix . 'ww_crm_settings';
        
        $value = $wpdb->get_var($wpdb->prepare(
            "SELECT setting_value FROM $settings_table WHERE setting_key = %s",
            $key
        ));
        
        if ($value === null) {
            return $default;
        }
        
        // Parse based on type
        $type = $wpdb->get_var($wpdb->prepare(
            "SELECT setting_type FROM $settings_table WHERE setting_key = %s",
            $key
        ));
        
        switch ($type) {
            case 'integer':
                return (int) $value;
            case 'boolean':
                return (bool) $value;
            case 'json':
                return json_decode($value, true);
            default:
                return $value;
        }
    }
    
    /**
     * Update setting value
     */
    public static function update_setting($key, $value, $type = 'string') {
        global $wpdb;
        $settings_table = $wpdb->prefix . 'ww_crm_settings';
        
        // Convert value to string for storage
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value);
            $type = 'json';
        }
        
        return $wpdb->replace(
            $settings_table,
            array(
                'setting_key' => $key,
                'setting_value' => $value,
                'setting_type' => $type
            )
        );
    }
    
    /**
     * Add new lead
     */
    public static function add_lead($data) {
        global $wpdb;
        $leads_table = $wpdb->prefix . 'ww_crm_leads';
        
        // Check if lead already exists
        $existing_lead = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $leads_table WHERE phone = %s",
            $data['phone']
        ));
        
        if ($existing_lead) {
            // Update existing lead
            $wpdb->update(
                $leads_table,
                array(
                    'name' => $data['name'],
                    'email' => isset($data['email']) ? $data['email'] : null,
                    'message' => isset($data['message']) ? $data['message'] : null,
                    'source' => isset($data['source']) ? $data['source'] : 'website',
                    'source_url' => isset($data['source_url']) ? $data['source_url'] : null,
                    'updated_at' => current_time('mysql')
                ),
                array('phone' => $data['phone'])
            );
            
            return $existing_lead;
        } else {
            // Insert new lead
            $wpdb->insert(
                $leads_table,
                array(
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'email' => isset($data['email']) ? $data['email'] : null,
                    'message' => isset($data['message']) ? $data['message'] : null,
                    'source' => isset($data['source']) ? $data['source'] : 'website',
                    'source_url' => isset($data['source_url']) ? $data['source_url'] : null,
                    'status' => 'new',
                    'assigned_to' => self::get_setting('default_assigned_agent', 0)
                )
            );
            
            return $wpdb->insert_id;
        }
    }
    
    /**
     * Get leads with pagination
     */
    public static function get_leads($page = 1, $per_page = 20, $status = 'all', $search = '') {
        global $wpdb;
        $leads_table = $wpdb->prefix . 'ww_crm_leads';
        
        $offset = ($page - 1) * $per_page;
        $where = array();
        $where_sql = '';
        
        if ($status !== 'all') {
            $where[] = $wpdb->prepare("status = %s", $status);
        }
        
        if (!empty($search)) {
            $where[] = $wpdb->prepare(
                "(name LIKE %s OR phone LIKE %s OR email LIKE %s)",
                '%' . $wpdb->esc_like($search) . '%',
                '%' . $wpdb->esc_like($search) . '%',
                '%' . $wpdb->esc_like($search) . '%'
            );
        }
        
        if (!empty($where)) {
            $where_sql = 'WHERE ' . implode(' AND ', $where);
        }
        
        $leads = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $leads_table $where_sql ORDER BY created_at DESC LIMIT %d OFFSET %d",
            $per_page,
            $offset
        ));
        
        $total = $wpdb->get_var("SELECT COUNT(*) FROM $leads_table $where_sql");
        
        return array(
            'leads' => $leads,
            'total' => (int) $total,
            'pages' => ceil($total / $per_page),
            'current_page' => $page
        );
    }
}