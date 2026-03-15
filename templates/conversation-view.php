<?php
/**
 * Template: Conversation View
 *
 * @package WW_CRM_Plugin
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get lead and conversation data
$lead_id = isset($_GET['lead_id']) ? intval($_GET['lead_id']) : 0;
$lead = WW_CRM_Database::get_lead_by_id($lead_id);

if (!$lead) {
    wp_die('Lead not found');
}

// Get conversations
global $wpdb;
$conversations_table = $wpdb->prefix . 'ww_crm_conversations';
$conversations = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM $conversations_table WHERE lead_id = %d ORDER BY sent_at ASC",
    $lead_id
));
?>

<div class="ww-crm-conversation-view">
    <div class="conversation-header">
        <div class="lead-info">
            <h2><?php echo esc_html($lead->name); ?></h2>
            <div class="contact-details">
                <span class="phone"><?php echo esc_html($lead->phone); ?></span>
                <?php if ($lead->email): ?>
                <span class="email"><?php echo esc_html($lead->email); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="conversation-actions">
            <button class="ww-crm-send-message" 
                    data-phone="<?php echo esc_attr($lead->phone); ?>"
                    data-message="<?php echo esc_attr(sprintf(__('Hello %s! How can we help you today?', 'ww-crm'), $lead->name)); ?>">
                <span class="dashicons dashicons-whatsapp"></span>
                <?php _e('Send Message', 'ww-crm'); ?>
            </button>
        </div>
    </div>

    <div class="conversation-messages">
        <?php if (empty($conversations)): ?>
            <div class="no-conversations">
                <p><?php _e('No conversations yet. Start a conversation by sending a WhatsApp message.', 'ww-crm'); ?></p>
            </div>
        <?php else: ?>
            <?php foreach ($conversations as $conversation): ?>
                <div class="message message-<?php echo esc_attr($conversation->direction); ?>">
                    <div class="message-content">
                        <div class="message-bubble">
                            <?php echo esc_html($conversation->message); ?>
                        </div>
                        <div class="message-time">
                            <?php echo date('M j, Y H:i', strtotime($conversation->sent_at)); ?>
                            <?php if ($conversation->direction === 'outgoing' && $conversation->read_at): ?>
                                <span class="read-status">✓<?php _e('Read', 'ww-crm'); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="conversation-input">
        <div class="input-wrapper">
            <textarea id="ww-crm-message-input" 
                      placeholder="<?php esc_attr_e('Type your message...', 'ww-crm'); ?>"
                      rows="3"></textarea>
            <div class="input-actions">
                <button id="ww-crm-send-conversation" 
                        class="button button-primary"
                        data-lead-id="<?php echo $lead->id; ?>"
                        data-phone="<?php echo esc_attr($lead->phone); ?>">
                    <span class="dashicons dashicons-whatsapp"></span>
                    <?php _e('Send via WhatsApp', 'ww-crm'); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.ww-crm-conversation-view {
    max-width: 800px;
    margin: 0 auto;
    height: 80vh;
    display: flex;
    flex-direction: column;
}

.conversation-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid #e9ecef;
    background: white;
}

.conversation-header h2 {
    margin: 0 0 5px 0;
    color: #2c3e50;
}

.contact-details {
    display: flex;
    gap: 15px;
    font-size: 0.9em;
    color: #6c757d;
}

.conversation-actions button {
    padding: 8px 16px;
    background: #25D366;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}

.conversation-actions button:hover {
    background: #128C7E;
}

.conversation-messages {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
    background: #f8f9fa;
}

.no-conversations {
    text-align: center;
    padding: 60px 20px;
    color: #6c757d;
}

.message {
    display: flex;
    margin-bottom: 20px;
}

.message.incoming {
    justify-content: flex-start;
}

.message.outgoing {
    justify-content: flex-end;
}

.message-bubble {
    max-width: 70%;
    padding: 12px 16px;
    border-radius: 18px;
    word-wrap: break-word;
    line-height: 1.4;
}

.message.incoming .message-bubble {
    background: white;
    color: #2c3e50;
    border-bottom-left-radius: 4px;
}

.message.outgoing .message-bubble {
    background: #25D366;
    color: white;
    border-bottom-right-radius: 4px;
}

.message-time {
    font-size: 0.8em;
    color: #6c757d;
    margin-top: 5px;
    text-align: right;
}

.message.incoming .message-time {
    text-align: left;
}

.read-status {
    color: #25D366;
    margin-left: 5px;
}

.conversation-input {
    padding: 20px;
    background: white;
    border-top: 1px solid #e9ecef;
}

.input-wrapper {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

#ww-crm-message-input {
    width: 100%;
    padding: 12px;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    resize: none;
    font-family: inherit;
    font-size: 14px;
}

#ww-crm-message-input:focus {
    outline: none;
    border-color: #25D366;
}

.input-actions {
    display: flex;
    justify-content: flex-end;
}

.input-actions button {
    padding: 10px 20px;
    background: #25D366;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
}

.input-actions button:hover {
    background: #128C7E;
}

.input-actions button:disabled {
    background: #ccc;
    cursor: not-allowed;
}
</style>

<script>
jQuery(document).ready(function($) {
    $('#ww-crm-send-conversation').on('click', function() {
        var button = $(this);
        var message = $('#ww-crm-message-input').val().trim();
        var phone = button.data('phone');
        var leadId = button.data('lead-id');
        
        if (!message) {
            alert('<?php _e('Please enter a message', 'ww-crm'); ?>');
            return;
        }
        
        var originalText = button.html();
        button.html('<span class="dashicons dashicons-update spin"></span> <?php _e('Sending...', 'ww-crm'); ?>').prop('disabled', true);
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'ww_crm_send_message',
                nonce: ww_crm_admin.nonce,
                phone: phone,
                message: message,
                lead_id: leadId
            },
            success: function(response) {
                if (response.success) {
                    // Clear input
                    $('#ww-crm-message-input').val('');
                    
                    // Add message to conversation
                    var messageHtml = '<div class="message message-outgoing">' +
                        '<div class="message-content">' +
                            '<div class="message-bubble">' + message + '</div>' +
                            '<div class="message-time"><?php echo date('M j, Y H:i'); ?></div>' +
                        '</div>' +
                    '</div>';
                    $('.conversation-messages').append(messageHtml);
                    
                    // Scroll to bottom
                    $('.conversation-messages').scrollTop($('.conversation-messages')[0].scrollHeight);
                    
                    alert('<?php _e('Message sent successfully!', 'ww-crm'); ?>');
                } else {
                    alert(response.data.message || '<?php _e('Failed to send message', 'ww-crm'); ?>');
                }
            },
            error: function() {
                alert('<?php _e('An error occurred. Please try again.', 'ww-crm'); ?>');
            },
            complete: function() {
                button.html(originalText).prop('disabled', false);
            }
        });
    });
    
    // Auto-resize textarea
    $('#ww-crm-message-input').on('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });
});
</script>