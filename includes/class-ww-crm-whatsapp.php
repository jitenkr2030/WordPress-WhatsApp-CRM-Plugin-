<?php
/**
 * WhatsApp API integration class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WW_CRM_WhatsApp {
    
    /**
     * API base URL
     */
    private $api_base_url = 'https://graph.facebook.com/v18.0';
    
    /**
     * Access token
     */
    private $access_token;
    
    /**
     * Phone number ID
     */
    private $phone_number_id;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->access_token = WW_CRM_Database::get_setting('whatsapp_api_key');
        $this->phone_number_id = WW_CRM_Database::get_setting('whatsapp_phone_number_id');
    }
    
    /**
     * Send WhatsApp message
     */
    public function send_message($phone_number, $message, $message_type = 'text') {
        if (empty($this->access_token) || empty($this->phone_number_id)) {
            return new WP_Error('missing_config', 'WhatsApp API not configured');
        }
        
        $url = $this->api_base_url . '/' . $this->phone_number_id . '/messages';
        
        $payload = array(
            'messaging_product' => 'whatsapp',
            'to' => $phone_number,
            'type' => $message_type
        );
        
        switch ($message_type) {
            case 'text':
                $payload['text'] = array('body' => $message);
                break;
                
            case 'template':
                $payload['template'] = $message;
                break;
                
            case 'image':
                $payload['image'] = array(
                    'link' => $message,
                    'caption' => isset($message['caption']) ? $message['caption'] : ''
                );
                break;
                
            case 'document':
                $payload['document'] = array(
                    'link' => $message,
                    'caption' => isset($message['caption']) ? $message['caption'] : ''
                );
                break;
        }
        
        $response = $this->make_api_request($url, 'POST', $payload);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        // Log the message
        $this->log_message($phone_number, $message, 'outgoing', $response);
        
        return $response;
    }
    
    /**
     * Send template message
     */
    public function send_template_message($phone_number, $template_name, $language_code = 'en_US', $components = array()) {
        $template = array(
            'name' => $template_name,
            'language' => array('code' => $language_code),
            'components' => $components
        );
        
        return $this->send_message($phone_number, $template, 'template');
    }
    
    /**
     * Mark message as read
     */
    public function mark_as_read($message_id) {
        if (empty($this->access_token) || empty($this->phone_number_id)) {
            return new WP_Error('missing_config', 'WhatsApp API not configured');
        }
        
        $url = $this->api_base_url . '/' . $this->phone_number_id . '/messages';
        
        $payload = array(
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => $message_id
        );
        
        return $this->make_api_request($url, 'POST', $payload);
    }
    
    /**
     * Get message status
     */
    public function get_message_status($message_id) {
        if (empty($this->access_token)) {
            return new WP_Error('missing_config', 'WhatsApp API not configured');
        }
        
        $url = $this->api_base_url . '/' . $message_id;
        
        return $this->make_api_request($url, 'GET');
    }
    
    /**
     * Upload media
     */
    public function upload_media($file_path, $media_type) {
        if (empty($this->access_token)) {
            return new WP_Error('missing_config', 'WhatsApp API not configured');
        }
        
        $url = $this->api_base_url . '/' . $this->phone_number_id . '/media';
        
        $payload = array(
            'file' => new CURLFile($file_path),
            'messaging_product' => 'whatsapp',
            'type' => $media_type
        );
        
        return $this->make_api_request($url, 'POST', $payload, true);
    }
    
    /**
     * Get business profile
     */
    public function get_business_profile() {
        if (empty($this->access_token)) {
            return new WP_Error('missing_config', 'WhatsApp API not configured');
        }
        
        $business_account_id = WW_CRM_Database::get_setting('whatsapp_business_account_id');
        if (empty($business_account_id)) {
            return new WP_Error('missing_config', 'Business account ID not configured');
        }
        
        $url = $this->api_base_url . '/' . $business_account_id;
        
        return $this->make_api_request($url, 'GET');
    }
    
    /**
     * Verify webhook
     */
    public function verify_webhook($hub_verify_token, $hub_challenge) {
        $stored_token = WW_CRM_Database::get_setting('whatsapp_webhook_verify_token');
        
        if ($hub_verify_token === $stored_token) {
            return $hub_challenge;
        }
        
        return new WP_Error('invalid_token', 'Webhook verification failed');
    }
    
    /**
     * Make API request
     */
    private function make_api_request($url, $method = 'GET', $data = array(), $is_file_upload = false) {
        $args = array(
            'method' => $method,
            'timeout' => 30,
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->access_token,
                'Content-Type' => $is_file_upload ? 'multipart/form-data' : 'application/json'
            )
        );
        
        if ($method === 'POST' && !empty($data)) {
            if ($is_file_upload) {
                $args['body'] = $data;
            } else {
                $args['body'] = json_encode($data);
            }
        }
        
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['error'])) {
            return new WP_Error('api_error', $data['error']['error_message'], $data['error']);
        }
        
        return $data;
    }
    
    /**
     * Log message to database
     */
    private function log_message($phone_number, $message, $direction, $api_response = null) {
        global $wpdb;
        $conversations_table = $wpdb->prefix . 'ww_crm_conversations';
        
        // Find lead by phone number
        $lead_id = $this->find_lead_by_phone($phone_number);
        
        if (!$lead_id) {
            // Create new lead
            $lead_id = WW_CRM_Database::add_lead(array(
                'phone' => $phone_number,
                'name' => 'Unknown',
                'source' => 'whatsapp'
            ));
        }
        
        $message_id = null;
        if (isset($api_response['messages'][0]['id'])) {
            $message_id = $api_response['messages'][0]['id'];
        }
        
        $wpdb->insert(
            $conversations_table,
            array(
                'lead_id' => $lead_id,
                'message_type' => 'text',
                'message' => is_array($message) ? json_encode($message) : $message,
                'direction' => $direction,
                'whatsapp_message_id' => $message_id,
                'sent_at' => current_time('mysql')
            )
        );
    }
    
    /**
     * Find lead by phone number
     */
    private function find_lead_by_phone($phone_number) {
        global $wpdb;
        $leads_table = $wpdb->prefix . 'ww_crm_leads';
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $leads_table WHERE phone = %s",
            $phone_number
        ));
    }
    
    /**
     * Format phone number for WhatsApp
     */
    public static function format_phone_number($phone) {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Remove leading zeros
        $phone = ltrim($phone, '0');
        
        // Add country code if not present (assuming India for demo)
        if (strlen($phone) === 10) {
            $phone = '91' . $phone;
        }
        
        return '+' . $phone;
    }
    
    /**
     * Validate phone number
     */
    public static function validate_phone_number($phone) {
        // Basic validation for Indian phone numbers
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Check if it's 10 digits (without country code) or 12 digits (with country code)
        return (strlen($phone) === 10 || strlen($phone) === 12);
    }
    
    /**
     * Get WhatsApp share link
     */
    public static function get_share_link($phone, $message = '') {
        $phone = self::format_phone_number($phone);
        $phone = str_replace('+', '', $phone);
        
        if (!empty($message)) {
            $message = urlencode($message);
            return "https://wa.me/{$phone}?text={$message}";
        }
        
        return "https://wa.me/{$phone}";
    }
}