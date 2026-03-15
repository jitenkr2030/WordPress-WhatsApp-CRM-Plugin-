<?php
/**
 * Template: Lead Details Modal
 *
 * @package WW_CRM_Plugin
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get lead data
$lead_id = isset($_GET['lead_id']) ? intval($_GET['lead_id']) : 0;
$lead = WW_CRM_Database::get_lead_by_id($lead_id);

if (!$lead) {
    wp_die('Lead not found');
}
?>

<div class="ww-crm-lead-details">
    <div class="lead-header">
        <h2><?php echo esc_html($lead->name); ?></h2>
        <div class="lead-meta">
            <span class="status-badge status-<?php echo esc_attr($lead->status); ?>">
                <?php echo esc_html(ucfirst($lead->status)); ?>
            </span>
            <span class="source-badge">
                <?php echo esc_html($lead->source); ?>
            </span>
        </div>
    </div>

    <div class="lead-info">
        <div class="info-grid">
            <div class="info-item">
                <label><?php _e('Phone Number', 'ww-crm'); ?></label>
                <span><?php echo esc_html($lead->phone); ?></span>
            </div>
            <?php if ($lead->email): ?>
            <div class="info-item">
                <label><?php _e('Email', 'ww-crm'); ?></label>
                <span><?php echo esc_html($lead->email); ?></span>
            </div>
            <?php endif; ?>
            <div class="info-item">
                <label><?php _e('Created', 'ww-crm'); ?></label>
                <span><?php echo date('M j, Y H:i', strtotime($lead->created_at)); ?></span>
            </div>
            <div class="info-item">
                <label><?php _e('Last Updated', 'ww-crm'); ?></label>
                <span><?php echo date('M j, Y H:i', strtotime($lead->updated_at)); ?></span>
            </div>
        </div>
    </div>

    <?php if ($lead->message): ?>
    <div class="lead-message">
        <h3><?php _e('Initial Message', 'ww-crm'); ?></h3>
        <p><?php echo esc_html($lead->message); ?></p>
    </div>
    <?php endif; ?>

    <?php if ($lead->notes): ?>
    <div class="lead-notes">
        <h3><?php _e('Internal Notes', 'ww-crm'); ?></h3>
        <p><?php echo esc_html($lead->notes); ?></p>
    </div>
    <?php endif; ?>

    <div class="lead-actions">
        <button class="ww-crm-send-message" 
                data-phone="<?php echo esc_attr($lead->phone); ?>"
                data-message="<?php echo esc_attr(sprintf(__('Hello %s! How can we help you today?', 'ww-crm'), $lead->name)); ?>">
            <span class="dashicons dashicons-whatsapp"></span>
            <?php _e('Send WhatsApp Message', 'ww-crm'); ?>
        </button>
        
        <button class="ww-crm-edit-lead" data-lead-id="<?php echo $lead->id; ?>">
            <span class="dashicons dashicons-edit"></span>
            <?php _e('Edit Lead', 'ww-crm'); ?>
        </button>
        
        <button class="ww-crm-delete-lead" data-lead-id="<?php echo $lead->id; ?>">
            <span class="dashicons dashicons-trash"></span>
            <?php _e('Delete Lead', 'ww-crm'); ?>
        </button>
    </div>
</div>

<style>
.ww-crm-lead-details {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.lead-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #e9ecef;
}

.lead-header h2 {
    margin: 0;
    color: #2c3e50;
}

.lead-meta {
    display: flex;
    gap: 10px;
}

.status-badge, .source-badge {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.85em;
    font-weight: 500;
}

.source-badge {
    background: #e9ecef;
    color: #495057;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.info-item {
    display: flex;
    flex-direction: column;
}

.info-item label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 5px;
}

.info-item span {
    color: #2c3e50;
}

.lead-message, .lead-notes {
    margin-bottom: 30px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 8px;
}

.lead-message h3, .lead-notes h3 {
    margin-top: 0;
    margin-bottom: 10px;
    color: #2c3e50;
}

.lead-actions {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.lead-actions button {
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
    transition: all 0.2s;
}

.ww-crm-send-message {
    background: #25D366;
    color: white;
}

.ww-crm-send-message:hover {
    background: #128C7E;
}

.ww-crm-edit-lead {
    background: #0073aa;
    color: white;
}

.ww-crm-edit-lead:hover {
    background: #005a87;
}

.ww-crm-delete-lead {
    background: #dc3545;
    color: white;
}

.ww-crm-delete-lead:hover {
    background: #c82333;
}
</style>