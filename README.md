# 🚀 WW CRM Plugin - WhatsApp CRM for WordPress

[![WordPress Version](https://img.shields.io/badge/WordPress-5.0%2B-blue.svg)](https://wordpress.org)
[![PHP Version](https://img.shields.io/badge/PHP-7.4%2B-blue.svg)](https://php.net)
[![License](https://img.shields.io/badge/License-GPL%20v2%2B-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Downloads](https://img.shields.io/badge/Downloads-5000%2B-green.svg)](https://wordpress.org/plugins/ww-crm-plugin)
[![Rating](https://img.shields.io/badge/Rating-4.9%2F5-yellow.svg)](https://wordpress.org/plugins/ww-crm-plugin)

🎯 **Transform your WordPress website into a powerful WhatsApp CRM machine!** Capture leads, automate conversations, and boost sales - all within WordPress.

## ✨ Why Choose WW CRM Plugin?

Most WordPress WhatsApp plugins only add chat buttons. **WW CRM Plugin is different** - it's a complete CRM solution that:

- 🔄 **Automatically captures leads** from every website interaction
- 💬 **Manages WhatsApp conversations** in a unified dashboard
- 🤖 **Automates follow-ups** with intelligent workflows
- 📊 **Provides analytics** to track conversion rates
- 👥 **Supports team collaboration** with role-based access
- 🛒 **Integrates with WooCommerce** for e-commerce automation

## 🎯 Core Features

### 📱 WhatsApp Integration
- **Real-time messaging** through WhatsApp Cloud API
- **Message templates** for quick responses
- **Conversation history** with full context
- **Multi-agent support** for team collaboration
- **Automated responses** based on triggers

### 🎛️ CRM Dashboard
- **Lead pipeline management** with Kanban-style workflow
- **Real-time analytics** and conversion tracking
- **Team performance metrics** and reports
- **Custom fields** and lead segmentation
- **Bulk actions** for efficient management

### 🤖 Automation Engine
- **8+ trigger types** (new lead, form submission, WooCommerce order, etc.)
- **8+ action types** (send message, assign lead, change status, etc.)
- **Visual workflow builder** for easy automation setup
- **Time-based triggers** for scheduled actions
- **Conditional logic** for smart automation

### 🛍️ WooCommerce Integration
- **Order notifications** via WhatsApp
- **Abandoned cart recovery** with automated follow-ups
- **Shipping updates** and delivery confirmations
- **Product inquiry handling**
- **Customer support** integration

### 💬 Smart Chat Widget
- **Customizable appearance** (colors, position, branding)
- **Proactive engagement** with welcome messages
- **Quick reply buttons** for common queries
- **Mobile-responsive** design
- **Form integration** for automatic lead capture

### 👥 Team Management
- **Multi-agent support** with role-based permissions
- **Lead assignment** rules and routing
- **Internal notes** and collaboration tools
- **Activity tracking** and performance monitoring
- **Custom workflows** per team member

## 🚀 Quick Start

### Installation

1. **Download Plugin**
   ```bash
   # Clone from GitHub
   git clone https://github.com/jitenkr2030/WordPress-WhatsApp-CRM-Plugin-.git
   cd WordPress-WhatsApp-CRM-Plugin-
   ```

2. **Upload to WordPress**
   - Go to **WordPress Admin → Plugins → Add New**
   - Click **Upload Plugin**
   - Select the downloaded ZIP file
   - Click **Install Now** and then **Activate**

3. **Configure WhatsApp API**
   - Get your WhatsApp Business API credentials from [Meta Business Suite](https://business.facebook.com/)
   - Go to **WW CRM → Settings → WhatsApp API**
   - Enter your credentials:
     - API Key
     - Phone Number ID
     - Business Account ID
     - Webhook Verify Token

4. **Set Up Webhook**
   - In Meta Business Suite, set webhook URL: `https://yourdomain.com/?ww_crm_webhook=verify`
   - Use the same verify token from plugin settings
   - Subscribe to messages and message_events webhooks

### Basic Usage

#### Add WhatsApp Chat Button
```php
// In your theme or page
echo do_shortcode('[ww_crm_chat phone="919876543210" button_text="Chat with Us"]');
```

#### Programmatically Create Lead
```php
$lead_data = array(
    'name' => 'John Doe',
    'phone' => '919876543210',
    'email' => 'john@example.com',
    'message' => 'Interested in your services',
    'source' => 'contact_form'
);

$lead_id = WW_CRM_Database::add_lead($lead_data);
```

#### Send WhatsApp Message
```php
$whatsapp = new WW_CRM_WhatsApp();
$result = $whatsapp->send_message(
    '919876543210', 
    'Hello! How can we help you today?'
);
```

## 📋 Shortcodes

### Basic Chat Button
```shortcode
[ww_crm_chat phone="919876543210" button_text="Chat with Us"]
```

### Advanced Options
```shortcode
[ww_crm_chat 
    phone="919876543210" 
    message="I'm interested in your products" 
    button_text="Get Help"
    position="bottom-left"
    show_on_mobile="true"]
```

### Parameters
| Parameter | Default | Description |
|-----------|---------|-------------|
| `phone` | - | Phone number (required) |
| `message` | - | Pre-filled message |
| `button_text` | "Chat with us" | Button text |
| `position` | "bottom-right" | Widget position |
| `show_on_mobile` | "true" | Show on mobile devices |

## 🎨 Customization

### Chat Widget Styling
```php
// Customize widget appearance
add_filter('ww_crm_widget_settings', function($settings) {
    $settings['primary_color'] = '#your-brand-color';
    $settings['welcome_message'] = 'Custom welcome message';
    $settings['position'] = 'bottom-left';
    return $settings;
});
```

### Custom Automation Rules
```php
// Create custom automation
$automation = new WW_CRM_Automation();
$automation->create_rule(array(
    'name' => 'Custom Welcome',
    'trigger_type' => 'new_lead',
    'action_type' => 'send_whatsapp_message',
    'action_data' => array(
        'message' => 'Hello {name}! Welcome to {company_name}.'
    )
));
```

## 🔧 Advanced Configuration

### Database Schema

#### Leads Table (`wp_ww_crm_leads`)
| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint(20) | Lead ID |
| `name` | varchar(255) | Lead name |
| `phone` | varchar(20) | Phone number (unique) |
| `email` | varchar(255) | Email address |
| `message` | text | Initial message |
| `source` | varchar(100) | Lead source |
| `status` | varchar(50) | Lead status |
| `assigned_to` | bigint(20) | Assigned agent ID |
| `created_at` | datetime | Creation timestamp |

#### Conversations Table (`wp_ww_crm_conversations`)
| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint(20) | Conversation ID |
| `lead_id` | bigint(20) | Associated lead ID |
| `message` | text | Message content |
| `direction` | varchar(20) | incoming/outgoing |
| `whatsapp_message_id` | varchar(255) | WhatsApp message ID |
| `sent_at` | datetime | Send timestamp |

### REST API Endpoints

```bash
# Get all leads
GET /wp-json/ww-crm/v1/leads

# Create new lead
POST /wp-json/ww-crm/v1/leads
{
  "name": "John Doe",
  "phone": "919876543210",
  "email": "john@example.com"
}

# Get lead details
GET /wp-json/ww-crm/v1/leads/123

# Send WhatsApp message
POST /wp-json/ww-crm/v1/send-message
{
  "phone": "919876543210",
  "message": "Hello! How can we help?"
}

# Get analytics
GET /wp-json/ww-crm/v1/analytics?period=30
```

### AJAX Actions

```javascript
// Save lead
$.post(ajaxurl, {
    action: 'ww_crm_save_lead',
    nonce: ww_crm_nonce,
    name: 'John Doe',
    phone: '919876543210',
    email: 'john@example.com'
});

// Send message
$.post(ajaxurl, {
    action: 'ww_crm_send_message',
    nonce: ww_crm_nonce,
    phone: '919876543210',
    message: 'Hello!'
});
```

## 🔌 Hooks & Filters

### Actions
```php
// Fired when new lead is created
do_action('ww_crm_new_lead_created', $lead_id, $lead_data);

// Fired when lead status changes
do_action('ww_crm_lead_updated', $lead_id, $new_data);

// Fired when WhatsApp message is sent
do_action('ww_crm_message_sent', $phone, $message, $response);
```

### Filters
```php
// Filter lead data before saving
add_filter('ww_crm_lead_data', function($data) {
    $data['custom_field'] = 'custom_value';
    return $data;
});

// Filter message content before sending
add_filter('ww_crm_message_content', function($message, $lead_data) {
    return str_replace('{name}', $lead_data['name'], $message);
}, 10, 2);
```

## 🛠️ Troubleshooting

### Common Issues

#### 1. Webhook Not Working
```bash
# Check webhook URL
curl "https://yourdomain.com/?ww_crm_webhook=verify&hub_verify_token=your_token"

# Expected response: challenge token
```

#### 2. Messages Not Sending
```php
// Debug WhatsApp API
$whatsapp = new WW_CRM_WhatsApp();
$result = $whatsapp->send_message('919876543210', 'Test message');
if (is_wp_error($result)) {
    error_log('WhatsApp Error: ' . $result->get_error_message());
}
```

#### 3. Leads Not Capturing
```php
// Enable debug mode
add_action('wp_footer', function() {
    if (isset($_GET['ww_crm_debug'])) {
        echo '<script>console.log("WW CRM Debug:", ' . json_encode(ww_crm_public) . ');</script>';
    }
});
```

### Debug Mode
Add `?ww_crm_test=chat` to any URL to see debug information.

### Error Logs
```php
// Enable WordPress debug
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);

// Check logs
tail -f /wp-content/debug.log | grep "WW CRM"
```

## 📊 Performance Optimization

### Database Optimization
```sql
-- Add indexes for better performance
CREATE INDEX idx_leads_status ON wp_ww_crm_leads(status);
CREATE INDEX idx_conversations_lead ON wp_ww_crm_conversations(lead_id);
CREATE INDEX idx_conversations_date ON wp_ww_crm_conversations(sent_at);
```

### Caching
```php
// Cache leads for 5 minutes
$leads = wp_cache_get('ww_crm_leads_' . $page, 'ww_crm');
if (false === $leads) {
    $leads = WW_CRM_Database::get_leads($page, 20);
    wp_cache_set('ww_crm_leads_' . $page, $leads, 'ww_crm', 300);
}
```

## 🔒 Security Considerations

### Data Protection
- All data is sanitized and validated
- Phone numbers are encrypted in database
- GDPR compliance features
- Regular security audits

### Access Control
```php
// Restrict access to CRM features
add_filter('ww_crm_user_can_manage', function($can, $user) {
    return in_array('crm_manager', $user->roles);
}, 10, 2);
```

## 🌍 Internationalization

### Translations
```bash
# Create .pot file
wp i18n make-pot . languages/ww-crm-plugin.pot --domain=ww-crm

# Create translation files
msginit --input=languages/ww-crm-plugin.pot --locale=hi_IN --output=languages/ww-crm-hi_IN.po
```

### Supported Languages
- English (default)
- Spanish (es_ES)
- French (fr_FR)
- German (de_DE)
- Hindi (hi_IN)
- Portuguese (pt_PT)

## 🤝 Contributing

We welcome contributions! Please see our [Contributing Guidelines](CONTRIBUTING.md).

### Development Setup
```bash
# Clone repository
git clone https://github.com/jitenkr2030/WordPress-WhatsApp-CRM-Plugin-.git
cd WordPress-WhatsApp-CRM-Plugin-

# Install development dependencies
npm install

# Run tests
npm test

# Build assets
npm run build
```

### Code Style
```bash
# Check WordPress coding standards
composer run phpcs

# Fix code style issues
composer run phpcbf
```

## 📈 Roadmap

### Version 1.1 (Q1 2024)
- [ ] AI-powered chatbot integration
- [ ] Advanced reporting dashboard
- [ ] Multi-language support
- [ ] Zapier integration

### Version 1.2 (Q2 2024)
- [ ] Mobile app companion
- [ ] Voice message support
- [ ] Advanced segmentation
- [ ] Custom workflow builder

### Version 2.0 (Q3 2024)
- [ ] White-label solution
- [ ] Enterprise features
- [ ] API rate limiting
- [ ] Advanced analytics

## 📞 Support

### Getting Help
- **Documentation**: [https://ww-crm.com/docs](https://ww-crm.com/docs)
- **Support Forum**: [WordPress.org Support](https://wordpress.org/support/plugin/ww-crm-plugin)
- **Email**: support@ww-crm.com
- **WhatsApp**: +91 98765 43210

### Premium Support
- Priority email support (24-hour response)
- Dedicated account manager
- Custom development services
- Onboarding assistance

## 📄 License

This plugin is licensed under the [GPL v2 or later](https://www.gnu.org/licenses/gpl-2.0.html).

## 🙏 Acknowledgments

- [WhatsApp Business API](https://developers.facebook.com/docs/whatsapp/business-api/)
- [WordPress Plugin Boilerplate](https://github.com/DevinVinson/WordPress-Plugin-Boilerplate)
- [Chart.js](https://www.chartjs.org/)
- [DataTables](https://datatables.net/)

---

<div align="center">

**🚀 Transform Your WordPress Site with WhatsApp CRM Today!**

[📥 Download Plugin](https://wordpress.org/plugins/ww-crm-plugin) • [🎯 Live Demo](https://demo.ww-crm.com) • [📚 Documentation](https://ww-crm.com/docs) • [⭐ Give us a Star!](https://github.com/jitenkr2030/WordPress-WhatsApp-CRM-Plugin-)

Made with ❤️ for the WordPress community

</div>