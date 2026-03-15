<?php
/**
 * Chat widget partial
 */

if (!defined('ABSPATH')) {
    exit;
}

// Only show if WhatsApp API is configured
if (!WW_CRM_Database::get_setting('whatsapp_api_key')) {
    return;
}

// Get settings
$position = WW_CRM_Database::get_setting('chat_widget_position', 'bottom-right');
$primary_color = WW_CRM_Database::get_setting('chat_widget_primary_color', '#25D366');
$welcome_message = WW_CRM_Database::get_setting('welcome_message', 'Hello! How can we help you today?');

// Get current page URL for lead tracking
$current_url = $_SERVER['REQUEST_URI'];
?>
<div id="ww-crm-chat-widget-container" data-page-url="<?php echo esc_attr($current_url); ?>"></div>

<?php if (WW_CRM_Database::get_setting('auto_capture_leads', '1') === '1'): ?>
<script>
// Auto-capture leads from page visits
jQuery(document).ready(function($) {
    // Track time spent on page
    var startTime = Date.now();
    var hasCaptured = false;
    
    // Capture lead after 30 seconds on page
    setTimeout(function() {
        if (!hasCaptured && typeof ww_crm_public !== 'undefined') {
            hasCaptured = true;
            
            // Get visitor info
            var visitorData = {
                name: 'Website Visitor',
                phone: '0000000000', // Placeholder for tracking
                source: 'page_visit',
                source_url: window.location.href,
                message: 'Visited page: ' + document.title,
                time_spent: Math.floor((Date.now() - startTime) / 1000)
            };
            
            // Send to server for tracking
            $.ajax({
                url: ww_crm_public.ajax_url,
                type: 'POST',
                data: {
                    action: 'ww_crm_track_visit',
                    nonce: ww_crm_public.nonce,
                    visitor_data: visitorData
                }
            });
        }
    }, 30000);
});
</script>
<?php endif; ?>

<?php if (isset($_GET['ww_crm_test']) && $_GET['ww_crm_test'] === 'chat'): ?>
<!-- Test mode - Show debug info -->
<div style="position: fixed; top: 10px; right: 10px; background: #fff; padding: 10px; border: 1px solid #ccc; z-index: 10000; font-size: 12px;">
    <strong>WW CRM Debug:</strong><br>
    Widget Position: <?php echo esc_html($position); ?><br>
    Primary Color: <?php echo esc_html($primary_color); ?><br>
    Welcome Message: <?php echo esc_html($welcome_message); ?><br>
    Current URL: <?php echo esc_html($current_url); ?>
</div>
<?php endif; ?>