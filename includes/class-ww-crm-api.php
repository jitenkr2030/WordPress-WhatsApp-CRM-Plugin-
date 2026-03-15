<?php
/**
 * API handlers class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WW_CRM_API {
    
    /**
     * Register API routes
     */
    public function register_api_routes() {
        // Register REST API routes
        register_rest_route('ww-crm/v1', '/leads', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_leads'),
                'permission_callback' => array($this, 'check_permissions')
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'create_lead'),
                'permission_callback' => array($this, 'check_permissions')
            )
        ));
        
        register_rest_route('ww-crm/v1', '/leads/(?P<id>\d+)', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_lead'),
                'permission_callback' => array($this, 'check_permissions')
            ),
            array(
                'methods' => 'PUT',
                'callback' => array($this, 'update_lead'),
                'permission_callback' => array($this, 'check_permissions')
            ),
            array(
                'methods' => 'DELETE',
                'callback' => array($this, 'delete_lead'),
                'permission_callback' => array($this, 'check_permissions')
            )
        ));
        
        register_rest_route('ww-crm/v1', '/conversations', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_conversations'),
            'permission_callback' => array($this, 'check_permissions')
        ));
        
        register_rest_route('ww-crm/v1', '/send-message', array(
            'methods' => 'POST',
            'callback' => array($this, 'send_message'),
            'permission_callback' => array($this, 'check_permissions')
        ));
        
        register_rest_route('ww-crm/v1', '/analytics', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_analytics'),
            'permission_callback' => array($this, 'check_permissions')
        ));
    }
    
    /**
     * Check API permissions
     */
    public function check_permissions() {
        return current_user_can('manage_options');
    }
    
    /**
     * Get leads
     */
    public function get_leads($request) {
        $page = $request->get_param('page') ?: 1;
        $per_page = $request->get_param('per_page') ?: 20;
        $status = $request->get_param('status') ?: 'all';
        $search = $request->get_param('search') ?: '';
        
        $result = WW_CRM_Database::get_leads($page, $per_page, $status, $search);
        
        return new WP_REST_Response($result, 200);
    }
    
    /**
     * Create lead
     */
    public function create_lead($request) {
        $data = $request->get_params();
        
        // Validate required fields
        if (empty($data['name']) || empty($data['phone'])) {
            return new WP_Error(
                'missing_fields',
                'Name and phone are required fields',
                array('status' => 400)
            );
        }
        
        // Validate phone number
        if (!WW_CRM_WhatsApp::validate_phone_number($data['phone'])) {
            return new WP_Error(
                'invalid_phone',
                'Invalid phone number format',
                array('status' => 400)
            );
        }
        
        $lead_id = WW_CRM_Database::add_lead($data);
        
        if ($lead_id) {
            $lead = $this->get_lead_by_id($lead_id);
            
            // Trigger automation for new lead
            do_action('ww_crm_new_lead_created', $lead_id, $data);
            
            return new WP_REST_Response($lead, 201);
        } else {
            return new WP_Error(
                'creation_failed',
                'Failed to create lead',
                array('status' => 500)
            );
        }
    }
    
    /**
     * Get single lead
     */
    public function get_lead($request) {
        $lead_id = $request->get_param('id');
        $lead = $this->get_lead_by_id($lead_id);
        
        if ($lead) {
            return new WP_REST_Response($lead, 200);
        } else {
            return new WP_Error(
                'lead_not_found',
                'Lead not found',
                array('status' => 404)
            );
        }
    }
    
    /**
     * Update lead
     */
    public function update_lead($request) {
        $lead_id = $request->get_param('id');
        $data = $request->get_params();
        
        global $wpdb;
        $leads_table = $wpdb->prefix . 'ww_crm_leads';
        
        $result = $wpdb->update(
            $leads_table,
            $data,
            array('id' => $lead_id)
        );
        
        if ($result !== false) {
            $lead = $this->get_lead_by_id($lead_id);
            
            // Trigger automation for lead update
            do_action('ww_crm_lead_updated', $lead_id, $data);
            
            return new WP_REST_Response($lead, 200);
        } else {
            return new WP_Error(
                'update_failed',
                'Failed to update lead',
                array('status' => 500)
            );
        }
    }
    
    /**
     * Delete lead
     */
    public function delete_lead($request) {
        $lead_id = $request->get_param('id');
        
        global $wpdb;
        $leads_table = $wpdb->prefix . 'ww_crm_leads';
        
        $result = $wpdb->delete(
            $leads_table,
            array('id' => $lead_id)
        );
        
        if ($result) {
            // Trigger automation for lead deletion
            do_action('ww_crm_lead_deleted', $lead_id);
            
            return new WP_REST_Response(
                array('message' => 'Lead deleted successfully'),
                200
            );
        } else {
            return new WP_Error(
                'delete_failed',
                'Failed to delete lead',
                array('status' => 500)
            );
        }
    }
    
    /**
     * Get conversations
     */
    public function get_conversations($request) {
        $lead_id = $request->get_param('lead_id');
        
        global $wpdb;
        $conversations_table = $wpdb->prefix . 'ww_crm_conversations';
        
        $where = '';
        if ($lead_id) {
            $where = $wpdb->prepare('WHERE lead_id = %d', $lead_id);
        }
        
        $conversations = $wpdb->get_results(
            "SELECT * FROM $conversations_table $where ORDER BY sent_at DESC"
        );
        
        return new WP_REST_Response($conversations, 200);
    }
    
    /**
     * Send WhatsApp message
     */
    public function send_message($request) {
        $phone = $request->get_param('phone');
        $message = $request->get_param('message');
        $message_type = $request->get_param('message_type') ?: 'text';
        
        if (empty($phone) || empty($message)) {
            return new WP_Error(
                'missing_fields',
                'Phone and message are required',
                array('status' => 400)
            );
        }
        
        $whatsapp = new WW_CRM_WhatsApp();
        $result = $whatsapp->send_message($phone, $message, $message_type);
        
        if (is_wp_error($result)) {
            return new WP_Error(
                'send_failed',
                $result->get_error_message(),
                array('status' => 500)
            );
        }
        
        return new WP_REST_Response($result, 200);
    }
    
    /**
     * Get analytics data
     */
    public function get_analytics($request) {
        $period = $request->get_param('period') ?: '30';
        
        global $wpdb;
        $leads_table = $wpdb->prefix . 'ww_crm_leads';
        $conversations_table = $wpdb->prefix . 'ww_crm_conversations';
        
        // Get date range
        $end_date = current_time('Y-m-d');
        $start_date = date('Y-m-d', strtotime("-{$period} days"));
        
        // Total leads
        $total_leads = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $leads_table WHERE created_at >= %s",
            $start_date
        ));
        
        // Leads by status
        $leads_by_status = $wpdb->get_results($wpdb->prepare(
            "SELECT status, COUNT(*) as count FROM $leads_table WHERE created_at >= %s GROUP BY status",
            $start_date
        ));
        
        // Leads by source
        $leads_by_source = $wpdb->get_results($wpdb->prepare(
            "SELECT source, COUNT(*) as count FROM $leads_table WHERE created_at >= %s GROUP BY source",
            $start_date
        ));
        
        // Daily leads (last 7 days)
        $daily_leads = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) as date, COUNT(*) as count 
             FROM $leads_table 
             WHERE created_at >= %s 
             GROUP BY DATE(created_at) 
             ORDER BY date ASC",
            date('Y-m-d', strtotime('-7 days'))
        ));
        
        // Total conversations
        $total_conversations = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $conversations_table WHERE sent_at >= %s",
            $start_date
        ));
        
        // Conversations by direction
        $conversations_by_direction = $wpdb->get_results($wpdb->prepare(
            "SELECT direction, COUNT(*) as count FROM $conversations_table WHERE sent_at >= %s GROUP BY direction",
            $start_date
        ));
        
        return new WP_REST_Response(array(
            'total_leads' => (int) $total_leads,
            'total_conversations' => (int) $total_conversations,
            'leads_by_status' => $leads_by_status,
            'leads_by_source' => $leads_by_source,
            'daily_leads' => $daily_leads,
            'conversations_by_direction' => $conversations_by_direction,
            'period' => $period,
            'start_date' => $start_date,
            'end_date' => $end_date
        ), 200);
    }
    
    /**
     * AJAX: Save lead
     */
    public function save_lead() {
        check_ajax_referer('ww_crm_public_nonce', 'nonce');
        
        $data = array(
            'name' => sanitize_text_field($_POST['name']),
            'phone' => sanitize_text_field($_POST['phone']),
            'email' => isset($_POST['email']) ? sanitize_email($_POST['email']) : '',
            'message' => isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '',
            'source' => isset($_POST['source']) ? sanitize_text_field($_POST['source']) : 'website',
            'source_url' => isset($_POST['source_url']) ? esc_url($_POST['source_url']) : ''
        );
        
        $lead_id = WW_CRM_Database::add_lead($data);
        
        if ($lead_id) {
            wp_send_json_success(array(
                'lead_id' => $lead_id,
                'message' => __('Lead saved successfully!', 'ww-crm')
            ));
        } else {
            wp_send_json_error(array(
                'message' => __('Failed to save lead. Please try again.', 'ww-crm')
            ));
        }
    }
    
    /**
     * AJAX: Send message
     */
    public function send_message_ajax() {
        check_ajax_referer('ww_crm_admin_nonce', 'nonce');
        
        $phone = sanitize_text_field($_POST['phone']);
        $message = sanitize_textarea_field($_POST['message']);
        $message_type = isset($_POST['message_type']) ? sanitize_text_field($_POST['message_type']) : 'text';
        
        $whatsapp = new WW_CRM_WhatsApp();
        $result = $whatsapp->send_message($phone, $message, $message_type);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array(
                'message' => $result->get_error_message()
            ));
        } else {
            wp_send_json_success(array(
                'message' => __('Message sent successfully!', 'ww-crm'),
                'result' => $result
            ));
        }
    }
    
    /**
     * Get lead by ID
     */
    private function get_lead_by_id($lead_id) {
        global $wpdb;
        $leads_table = $wpdb->prefix . 'ww_crm_leads';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $leads_table WHERE id = %d",
            $lead_id
        ));
    }
}