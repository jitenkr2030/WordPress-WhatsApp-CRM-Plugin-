<?php
/**
 * Automation engine class
 */

if (!defined('ABSPATH')) {
    exit;
}

class WW_CRM_Automation {
    
    /**
     * Available trigger types
     */
    private $trigger_types = array(
        'new_lead' => 'When a new lead is created',
        'lead_status_changed' => 'When lead status changes',
        'incoming_message' => 'When a WhatsApp message is received',
        'form_submission' => 'When a contact form is submitted',
        'woocommerce_order' => 'When a WooCommerce order is placed',
        'abandoned_cart' => 'When cart is abandoned',
        'birthday' => 'On lead birthday',
        'time_based' => 'Time-based trigger'
    );
    
    /**
     * Available action types
     */
    private $action_types = array(
        'send_whatsapp_message' => 'Send WhatsApp message',
        'send_email' => 'Send email notification',
        'assign_lead' => 'Assign lead to agent',
        'change_status' => 'Change lead status',
        'add_tag' => 'Add tag to lead',
        'delay' => 'Wait before next action',
        'webhook' => 'Call webhook URL',
        'create_task' => 'Create task for agent'
    );
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('ww_crm_new_lead_created', array($this, 'trigger_new_lead'), 10, 2);
        add_action('ww_crm_lead_updated', array($this, 'trigger_lead_updated'), 10, 2);
        add_action('ww_crm_new_lead_captured', array($this, 'trigger_lead_captured'), 10, 2);
        add_action('woocommerce_new_order', array($this, 'trigger_woocommerce_order'), 10, 1);
        add_action('ww_crm_daily_cleanup', array($this, 'check_time_based_triggers'));
    }
    
    /**
     * Get trigger types
     */
    public function get_trigger_types() {
        return $this->trigger_types;
    }
    
    /**
     * Get action types
     */
    public function get_action_types() {
        return $this->action_types;
    }
    
    /**
     * Create automation rule
     */
    public function create_rule($data) {
        global $wpdb;
        $automation_table = $wpdb->prefix . 'ww_crm_automation';
        
        $result = $wpdb->insert(
            $automation_table,
            array(
                'name' => sanitize_text_field($data['name']),
                'trigger_type' => sanitize_text_field($data['trigger_type']),
                'trigger_data' => json_encode($data['trigger_data']),
                'action_type' => sanitize_text_field($data['action_type']),
                'action_data' => json_encode($data['action_data']),
                'is_active' => isset($data['is_active']) ? 1 : 0
            )
        );
        
        if ($result) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Update automation rule
     */
    public function update_rule($rule_id, $data) {
        global $wpdb;
        $automation_table = $wpdb->prefix . 'ww_crm_automation';
        
        $update_data = array();
        
        if (isset($data['name'])) {
            $update_data['name'] = sanitize_text_field($data['name']);
        }
        if (isset($data['trigger_type'])) {
            $update_data['trigger_type'] = sanitize_text_field($data['trigger_type']);
        }
        if (isset($data['trigger_data'])) {
            $update_data['trigger_data'] = json_encode($data['trigger_data']);
        }
        if (isset($data['action_type'])) {
            $update_data['action_type'] = sanitize_text_field($data['action_type']);
        }
        if (isset($data['action_data'])) {
            $update_data['action_data'] = json_encode($data['action_data']);
        }
        if (isset($data['is_active'])) {
            $update_data['is_active'] = $data['is_active'] ? 1 : 0;
        }
        
        return $wpdb->update(
            $automation_table,
            $update_data,
            array('id' => $rule_id)
        );
    }
    
    /**
     * Delete automation rule
     */
    public function delete_rule($rule_id) {
        global $wpdb;
        $automation_table = $wpdb->prefix . 'ww_crm_automation';
        
        return $wpdb->delete(
            $automation_table,
            array('id' => $rule_id)
        );
    }
    
    /**
     * Get automation rules
     */
    public function get_rules($active_only = false) {
        global $wpdb;
        $automation_table = $wpdb->prefix . 'ww_crm_automation';
        
        $where = '';
        if ($active_only) {
            $where = 'WHERE is_active = 1';
        }
        
        return $wpdb->get_results("SELECT * FROM $automation_table $where ORDER BY created_at DESC");
    }
    
    /**
     * Get single automation rule
     */
    public function get_rule($rule_id) {
        global $wpdb;
        $automation_table = $wpdb->prefix . 'ww_crm_automation';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $automation_table WHERE id = %d",
            $rule_id
        ));
    }
    
    /**
     * Trigger automation rules
     */
    public function trigger_automation($trigger_type, $data) {
        $rules = $this->get_matching_rules($trigger_type, $data);
        
        foreach ($rules as $rule) {
            $this->execute_rule($rule, $data);
        }
    }
    
    /**
     * Get matching automation rules
     */
    private function get_matching_rules($trigger_type, $data) {
        global $wpdb;
        $automation_table = $wpdb->prefix . 'ww_crm_automation';
        
        $rules = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $automation_table WHERE trigger_type = %s AND is_active = 1",
            $trigger_type
        ));
        
        $matching_rules = array();
        
        foreach ($rules as $rule) {
            $trigger_data = json_decode($rule->trigger_data, true);
            
            // Check if rule conditions match
            if ($this->evaluate_conditions($trigger_data, $data)) {
                $matching_rules[] = $rule;
            }
        }
        
        return $matching_rules;
    }
    
    /**
     * Evaluate rule conditions
     */
    private function evaluate_conditions($conditions, $data) {
        if (empty($conditions)) {
            return true; // No conditions means always match
        }
        
        foreach ($conditions as $key => $value) {
            if (isset($data[$key])) {
                if (is_array($value)) {
                    // Handle array conditions (like multiple values)
                    if (!in_array($data[$key], $value)) {
                        return false;
                    }
                } else {
                    // Handle simple value comparison
                    if ($data[$key] != $value) {
                        return false;
                    }
                }
            } else {
                // Required condition not found in data
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Execute automation rule
     */
    private function execute_rule($rule, $data) {
        $action_data = json_decode($rule->action_data, true);
        
        switch ($rule->action_type) {
            case 'send_whatsapp_message':
                $this->action_send_whatsapp_message($action_data, $data);
                break;
                
            case 'send_email':
                $this->action_send_email($action_data, $data);
                break;
                
            case 'assign_lead':
                $this->action_assign_lead($action_data, $data);
                break;
                
            case 'change_status':
                $this->action_change_status($action_data, $data);
                break;
                
            case 'add_tag':
                $this->action_add_tag($action_data, $data);
                break;
                
            case 'delay':
                $this->action_delay($action_data, $data);
                break;
                
            case 'webhook':
                $this->action_webhook($action_data, $data);
                break;
                
            case 'create_task':
                $this->action_create_task($action_data, $data);
                break;
        }
        
        // Log automation execution
        $this->log_automation_execution($rule->id, $data);
    }
    
    /**
     * Action: Send WhatsApp message
     */
    private function action_send_whatsapp_message($action_data, $data) {
        $phone = $this->extract_phone_from_data($data);
        $message = $this->parse_message_template($action_data['message'], $data);
        
        if ($phone && $message) {
            $whatsapp = new WW_CRM_WhatsApp();
            $whatsapp->send_message($phone, $message);
        }
    }
    
    /**
     * Action: Send email
     */
    private function action_send_email($action_data, $data) {
        $to = $this->parse_message_template($action_data['to'], $data);
        $subject = $this->parse_message_template($action_data['subject'], $data);
        $message = $this->parse_message_template($action_data['message'], $data);
        
        if ($to && $subject && $message) {
            wp_mail($to, $subject, $message);
        }
    }
    
    /**
     * Action: Assign lead
     */
    private function action_assign_lead($action_data, $data) {
        if (isset($data['lead_id']) && isset($action_data['agent_id'])) {
            global $wpdb;
            $leads_table = $wpdb->prefix . 'ww_crm_leads';
            
            $wpdb->update(
                $leads_table,
                array('assigned_to' => $action_data['agent_id']),
                array('id' => $data['lead_id'])
            );
        }
    }
    
    /**
     * Action: Change lead status
     */
    private function action_change_status($action_data, $data) {
        if (isset($data['lead_id']) && isset($action_data['status'])) {
            global $wpdb;
            $leads_table = $wpdb->prefix . 'ww_crm_leads';
            
            $wpdb->update(
                $leads_table,
                array('status' => $action_data['status']),
                array('id' => $data['lead_id'])
            );
        }
    }
    
    /**
     * Action: Add tag to lead
     */
    private function action_add_tag($action_data, $data) {
        // Implementation would depend on tags system
        // This is a placeholder for tag functionality
    }
    
    /**
     * Action: Delay execution
     */
    private function action_delay($action_data, $data) {
        if (isset($action_data['minutes'])) {
            // Schedule delayed execution
            wp_schedule_single_event(
                time() + ($action_data['minutes'] * 60),
                'ww_crm_delayed_automation',
                array($data, $action_data['next_action'])
            );
        }
    }
    
    /**
     * Action: Call webhook
     */
    private function action_webhook($action_data, $data) {
        if (isset($action_data['url'])) {
            $payload = array_merge($data, $action_data['payload'] ?? array());
            
            wp_remote_post($action_data['url'], array(
                'body' => json_encode($payload),
                'headers' => array(
                    'Content-Type' => 'application/json'
                ),
                'timeout' => 30
            ));
        }
    }
    
    /**
     * Action: Create task
     */
    private function action_create_task($action_data, $data) {
        // Implementation would depend on task management system
        // This is a placeholder for task creation
    }
    
    /**
     * Parse message template
     */
    private function parse_message_template($template, $data) {
        foreach ($data as $key => $value) {
            if (!is_array($value)) {
                $template = str_replace('{' . $key . '}', $value, $template);
            }
        }
        
        return $template;
    }
    
    /**
     * Extract phone from data
     */
    private function extract_phone_from_data($data) {
        if (isset($data['phone'])) {
            return $data['phone'];
        }
        
        if (isset($data['lead_id'])) {
            global $wpdb;
            $leads_table = $wpdb->prefix . 'ww_crm_leads';
            
            return $wpdb->get_var($wpdb->prepare(
                "SELECT phone FROM $leads_table WHERE id = %d",
                $data['lead_id']
            ));
        }
        
        return null;
    }
    
    /**
     * Log automation execution
     */
    private function log_automation_execution($rule_id, $data) {
        // Log to database or file for debugging
        error_log("WW CRM Automation: Rule {$rule_id} executed with data: " . print_r($data, true));
    }
    
    /**
     * Trigger: New lead created
     */
    public function trigger_new_lead($lead_id, $data) {
        $this->trigger_automation('new_lead', array_merge($data, array('lead_id' => $lead_id)));
    }
    
    /**
     * Trigger: Lead updated
     */
    public function trigger_lead_updated($lead_id, $data) {
        $this->trigger_automation('lead_status_changed', array_merge($data, array('lead_id' => $lead_id)));
    }
    
    /**
     * Trigger: Lead captured from form
     */
    public function trigger_lead_captured($lead_id, $data) {
        $this->trigger_automation('form_submission', array_merge($data, array('lead_id' => $lead_id)));
    }
    
    /**
     * Trigger: WooCommerce order
     */
    public function trigger_woocommerce_order($order_id) {
        $order = wc_get_order($order_id);
        
        $this->trigger_automation('woocommerce_order', array(
            'order_id' => $order_id,
            'customer_name' => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
            'customer_phone' => $order->get_billing_phone(),
            'customer_email' => $order->get_billing_email(),
            'order_total' => $order->get_total(),
            'order_status' => $order->get_status()
        ));
    }
    
    /**
     * Check time-based triggers
     */
    public function check_time_based_triggers() {
        $rules = $this->get_rules(true);
        
        foreach ($rules as $rule) {
            if ($rule->trigger_type === 'time_based') {
                $trigger_data = json_decode($rule->trigger_data, true);
                
                if ($this->should_execute_time_based_trigger($trigger_data)) {
                    $this->execute_rule($rule, $trigger_data);
                }
            }
        }
    }
    
    /**
     * Check if time-based trigger should execute
     */
    private function should_execute_time_based_trigger($trigger_data) {
        if (!isset($trigger_data['schedule'])) {
            return false;
        }
        
        $schedule = $trigger_data['schedule'];
        $now = current_time('timestamp');
        
        switch ($schedule['type']) {
            case 'daily':
                $execution_time = strtotime($schedule['time] . ' today');
                return ($now >= $execution_time) && ($now < $execution_time + 300); // Within 5 minutes
                
            case 'weekly':
                $day_of_week = date('N', $now);
                if ($day_of_week == $schedule['day']) {
                    $execution_time = strtotime($schedule['time] . ' today');
                    return ($now >= $execution_time) && ($now < $execution_time + 300);
                }
                break;
                
            case 'monthly':
                $current_day = date('j', $now);
                if ($current_day == $schedule['day']) {
                    $execution_time = strtotime($schedule['time] . ' today');
                    return ($now >= $execution_time) && ($now < $execution_time + 300);
                }
                break;
        }
        
        return false;
    }
}