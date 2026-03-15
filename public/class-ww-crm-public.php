<?php
/**
 * Public-facing class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WW_CRM_Public {
    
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
     * Register public styles
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            $this->plugin_name . '-public',
            WW_CRM_PLUGIN_URL . 'assets/css/public.css',
            array(),
            $this->version
        );
    }
    
    /**
     * Register public scripts
     */
    public function enqueue_scripts() {
        wp_enqueue_script(
            $this->plugin_name . '-public',
            WW_CRM_PLUGIN_URL . 'assets/js/public.js',
            array('jquery'),
            $this->version,
            true
        );
        
        // Localize script
        wp_localize_script(
            $this->plugin_name . '-public',
            'ww_crm_public',
            array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ww_crm_public_nonce'),
                'settings' => array(
                    'widget_position' => WW_CRM_Database::get_setting('chat_widget_position', 'bottom-right'),
                    'primary_color' => WW_CRM_Database::get_setting('chat_widget_primary_color', '#25D366'),
                    'text_color' => WW_CRM_Database::get_setting('chat_widget_text_color', '#FFFFFF'),
                    'welcome_message' => WW_CRM_Database::get_setting('welcome_message', 'Hello! How can we help you today?'),
                    'auto_capture' => WW_CRM_Database::get_setting('auto_capture_leads', '1') === '1'
                )
            )
        );
    }
    
    /**
     * Render chat widget
     */
    public function render_chat_widget() {
        if (WW_CRM_Database::get_setting('whatsapp_api_key')) {
            include_once WW_CRM_PLUGIN_DIR . 'public/partials/chat-widget.php';
        }
    }
    
    /**
     * Chat shortcode
     */
    public function chat_shortcode($atts) {
        $atts = shortcode_atts(array(
            'phone' => '',
            'message' => '',
            'position' => 'bottom-right',
            'button_text' => 'Chat with us',
            'show_on_mobile' => 'true'
        ), $atts, 'ww_crm_chat');
        
        if (empty($atts['phone'])) {
            $atts['phone'] = WW_CRM_Database::get_setting('whatsapp_business_number');
        }
        
        if (empty($atts['phone'])) {
            return '<!-- WW CRM: No phone number configured -->';
        }
        
        ob_start();
        include_once WW_CRM_PLUGIN_DIR . 'public/partials/chat-shortcode.php';
        return ob_get_clean();
    }
    
    /**
     * Capture form submissions
     */
    public function capture_form_submission($form_data) {
        if (WW_CRM_Database::get_setting('auto_capture_leads', '1') !== '1') {
            return;
        }
        
        $lead_data = array(
            'name' => $this->extract_name_from_form($form_data),
            'phone' => $this->extract_phone_from_form($form_data),
            'email' => $this->extract_email_from_form($form_data),
            'message' => $this->extract_message_from_form($form_data),
            'source' => 'contact_form',
            'source_url' => $_SERVER['HTTP_REFERER'] ?? ''
        );
        
        // Only create lead if we have at least name and phone
        if (!empty($lead_data['name']) && !empty($lead_data['phone'])) {
            $lead_id = WW_CRM_Database::add_lead($lead_data);
            
            // Trigger automation for new lead
            do_action('ww_crm_new_lead_captured', $lead_id, $lead_data);
        }
    }
    
    /**
     * Extract name from form data
     */
    private function extract_name_from_form($form_data) {
        $name_fields = array('name', 'full_name', 'first_name', 'your_name', 'contact_name');
        
        foreach ($name_fields as $field) {
            if (isset($form_data[$field]) && !empty($form_data[$field])) {
                return sanitize_text_field($form_data[$field]);
            }
        }
        
        // Try to combine first and last name
        if (isset($form_data['first_name']) && isset($form_data['last_name'])) {
            return sanitize_text_field($form_data['first_name'] . ' ' . $form_data['last_name']);
        }
        
        return '';
    }
    
    /**
     * Extract phone from form data
     */
    private function extract_phone_from_form($form_data) {
        $phone_fields = array('phone', 'mobile', 'telephone', 'contact_phone', 'your_phone');
        
        foreach ($phone_fields as $field) {
            if (isset($form_data[$field]) && !empty($form_data[$field])) {
                return sanitize_text_field($form_data[$field]);
            }
        }
        
        return '';
    }
    
    /**
     * Extract email from form data
     */
    private function extract_email_from_form($form_data) {
        $email_fields = array('email', 'email_address', 'your_email', 'contact_email');
        
        foreach ($email_fields as $field) {
            if (isset($form_data[$field]) && !empty($form_data[$field])) {
                return sanitize_email($form_data[$field]);
            }
        }
        
        return '';
    }
    
    /**
     * Extract message from form data
     */
    private function extract_message_from_form($form_data) {
        $message_fields = array('message', 'comments', 'your_message', 'inquiry', 'details');
        
        foreach ($message_fields as $field) {
            if (isset($form_data[$field]) && !empty($form_data[$field])) {
                return sanitize_textarea_field($form_data[$field]);
            }
        }
        
        return '';
    }
}