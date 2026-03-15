<?php
/**
 * Plugin initialization class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WW_CRM_Init {
    
    /**
     * Initialize the plugin
     */
    public function __construct() {
        // Schedule cron jobs
        add_action('wp', array($this, 'schedule_cron_jobs'));
        
        // Handle webhook verification
        add_action('init', array($this, 'handle_webhook'));
        
        // Register widgets
        add_action('widgets_init', array($this, 'register_widgets'));
        
        // Add plugin links
        add_filter('plugin_action_links_' . WW_CRM_PLUGIN_BASENAME, array($this, 'add_plugin_links'));
        
        // Add meta boxes
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        
        // Handle WooCommerce integration
        if (class_exists('WooCommerce')) {
            $this->init_woocommerce_integration();
        }
    }
    
    /**
     * Schedule cron jobs
     */
    public function schedule_cron_jobs() {
        // Daily cleanup
        if (!wp_next_scheduled('ww_crm_daily_cleanup')) {
            wp_schedule_event(time(), 'daily', 'ww_crm_daily_cleanup');
        }
        
        // Abandoned cart check (if enabled)
        if (WW_CRM_Database::get_setting('abandoned_cart_recovery', '0') === '1') {
            if (!wp_next_scheduled('ww_crm_abandoned_cart_check')) {
                wp_schedule_event(time(), 'hourly', 'ww_crm_abandoned_cart_check');
            }
        }
    }
    
    /**
     * Handle webhook verification
     */
    public function handle_webhook() {
        if (isset($_GET['ww_crm_webhook']) && $_GET['ww_crm_webhook'] === 'verify') {
            $verify_token = WW_CRM_Database::get_setting('whatsapp_webhook_verify_token');
            
            if ($verify_token && isset($_GET['hub_verify_token']) && $_GET['hub_verify_token'] === $verify_token) {
                echo $_GET['hub_challenge'];
                exit;
            }
        }
        
        if (isset($_GET['ww_crm_webhook']) && $_GET['whatsapp_webhook'] === 'receive') {
            $this->process_webhook_data();
            exit;
        }
    }
    
    /**
     * Process webhook data from WhatsApp
     */
    private function process_webhook_data() {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (isset($data['entry'][0]['changes'][0]['value']['messages'])) {
            foreach ($data['entry'][0]['changes'][0]['value']['messages'] as $message) {
                $this->process_incoming_message($message);
            }
        }
    }
    
    /**
     * Process incoming WhatsApp message
     */
    private function process_incoming_message($message) {
        global $wpdb;
        $conversations_table = $wpdb->prefix . 'ww_crm_conversations';
        
        $phone_number = str_replace('+', '', $message['from']);
        
        // Find or create lead
        $lead_id = WW_CRM_Database::add_lead(array(
            'phone' => $phone_number,
            'name' => isset($message['contact']['name']) ? $message['contact']['name'] : 'Unknown',
            'source' => 'whatsapp'
        ));
        
        // Save conversation
        $message_text = isset($message['text']['body']) ? $message['text']['body'] : 
                       (isset($message['image']['caption']) ? $message['image']['caption'] : 'Media message');
        
        $wpdb->insert(
            $conversations_table,
            array(
                'lead_id' => $lead_id,
                'message_type' => isset($message['text']) ? 'text' : 'media',
                'message' => $message_text,
                'direction' => 'incoming',
                'whatsapp_message_id' => $message['id'],
                'sent_at' => date('Y-m-d H:i:s', $message['timestamp'])
            )
        );
        
        // Trigger automation rules
        $this->trigger_automation_rules('incoming_message', array(
            'lead_id' => $lead_id,
            'message' => $message_text,
            'phone' => $phone_number
        ));
    }
    
    /**
     * Trigger automation rules
     */
    private function trigger_automation_rules($trigger_type, $data) {
        global $wpdb;
        $automation_table = $wpdb->prefix . 'ww_crm_automation';
        
        $rules = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $automation_table WHERE trigger_type = %s AND is_active = 1",
            $trigger_type
        ));
        
        foreach ($rules as $rule) {
            $this->execute_automation_rule($rule, $data);
        }
    }
    
    /**
     * Execute automation rule
     */
    private function execute_automation_rule($rule, $data) {
        $action_data = json_decode($rule->action_data, true);
        
        switch ($rule->action_type) {
            case 'send_whatsapp_message':
                $this->send_whatsapp_message($data['phone'], $action_data['message']);
                break;
                
            case 'assign_lead':
                $this->assign_lead($data['lead_id'], $action_data['agent_id']);
                break;
                
            case 'add_tag':
                $this->add_lead_tag($data['lead_id'], $action_data['tag']);
                break;
                
            case 'send_email':
                $this->send_email_notification($action_data['to'], $action_data['subject'], $action_data['message']);
                break;
        }
    }
    
    /**
     * Send WhatsApp message
     */
    private function send_whatsapp_message($phone, $message) {
        $whatsapp = new WW_CRM_WhatsApp();
        return $whatsapp->send_message($phone, $message);
    }
    
    /**
     * Assign lead to agent
     */
    private function assign_lead($lead_id, $agent_id) {
        global $wpdb;
        $leads_table = $wpdb->prefix . 'ww_crm_leads';
        
        return $wpdb->update(
            $leads_table,
            array('assigned_to' => $agent_id),
            array('id' => $lead_id)
        );
    }
    
    /**
     * Add tag to lead
     */
    private function add_lead_tag($lead_id, $tag) {
        // Implementation for lead tagging
        // This would require a separate tags table
    }
    
    /**
     * Send email notification
     */
    private function send_email_notification($to, $subject, $message) {
        wp_mail($to, $subject, $message);
    }
    
    /**
     * Register widgets
     */
    public function register_widgets() {
        register_widget('WW_CRM_Chat_Widget');
    }
    
    /**
     * Add plugin links
     */
    public function add_plugin_links($links) {
        $plugin_links = array(
            '<a href="' . admin_url('admin.php?page=ww-crm-dashboard') . '">Dashboard</a>',
            '<a href="' . admin_url('admin.php?page=ww-crm-settings') . '">Settings</a>',
            '<a href="https://ww-crm.com/docs/" target="_blank">Documentation</a>'
        );
        
        return array_merge($plugin_links, $links);
    }
    
    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        // Add lead meta box to contact forms if supported
        add_meta_box('ww_crm_lead_info', 'CRM Lead Info', array($this, 'lead_info_meta_box'), 'page', 'side', 'default');
    }
    
    /**
     * Lead info meta box
     */
    public function lead_info_meta_box($post) {
        // Display lead information for this page
        $leads = WW_CRM_Database::get_leads(1, 10, 'all', get_permalink($post->ID));
        
        if (!empty($leads['leads'])) {
            echo '<div class="ww-crm-lead-info">';
            foreach ($leads['leads'] as $lead) {
                echo '<p><strong>' . esc_html($lead->name) . '</strong><br>';
                echo esc_html($lead->phone) . '<br>';
                echo '<small>' . esc_html($lead->created_at) . '</small></p>';
            }
            echo '</div>';
        } else {
            echo '<p>No leads captured from this page yet.</p>';
        }
    }
    
    /**
     * Initialize WooCommerce integration
     */
    private function init_woocommerce_integration() {
        // Order status changes
        add_action('woocommerce_order_status_changed', array($this, 'woocommerce_order_status_changed'), 10, 4);
        
        // New order
        add_action('woocommerce_new_order', array($this, 'woocommerce_new_order'));
        
        // Abandoned cart
        add_action('woocommerce_cart_updated', array($this, 'woocommerce_cart_updated'));
    }
    
    /**
     * WooCommerce order status changed
     */
    public function woocommerce_order_status_changed($order_id, $old_status, $new_status, $order) {
        if (WW_CRM_Database::get_setting('order_notifications', '0') !== '1') {
            return;
        }
        
        $customer_phone = $order->get_billing_phone();
        $customer_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
        
        // Create or update lead
        $lead_id = WW_CRM_Database::add_lead(array(
            'name' => $customer_name,
            'phone' => $customer_phone,
            'email' => $order->get_billing_email(),
            'source' => 'woocommerce_order',
            'source_url' => get_edit_post_link($order_id),
            'status' => 'customer'
        ));
        
        // Send WhatsApp notification
        $message = $this->get_order_status_message($new_status, $order);
        $this->send_whatsapp_message($customer_phone, $message);
    }
    
    /**
     * WooCommerce new order
     */
    public function woocommerce_new_order($order_id) {
        $order = wc_get_order($order_id);
        $this->woocommerce_order_status_changed($order_id, '', 'pending', $order);
    }
    
    /**
     * WooCommerce cart updated (for abandoned cart)
     */
    public function woocommerce_cart_updated() {
        if (WW_CRM_Database::get_setting('abandoned_cart_recovery', '0') !== '1') {
            return;
        }
        
        // Implementation for abandoned cart tracking
        // This would require session tracking and scheduled checks
    }
    
    /**
     * Get order status message
     */
    private function get_order_status_message($status, $order) {
        $messages = array(
            'pending' => 'Your order #' . $order->get_order_number() . ' has been received and is pending payment.',
            'processing' => 'Your order #' . $order->get_order_number() . ' is now being processed!',
            'completed' => 'Your order #' . $order->get_order_number() . ' has been completed. Thank you for your purchase!',
            'cancelled' => 'Your order #' . $order->get_order_number() . ' has been cancelled.',
            'refunded' => 'Your order #' . $order->get_order_number() . ' has been refunded.',
            'failed' => 'Your order #' . $order->get_order_number() . ' payment has failed. Please try again.'
        );
        
        return isset($messages[$status]) ? $messages[$status] : 'Order status updated: ' . $status;
    }
}