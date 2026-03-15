# Contributing to WW CRM Plugin

Thank you for your interest in contributing to WW CRM Plugin! This document provides guidelines and information for contributors.

## 🤝 How to Contribute

### Reporting Bugs

If you've found a bug, please:

1. **Check existing issues** - Search to see if it has already been reported
2. **Create a new issue** - Use the bug report template
3. **Provide details** - Include:
   - WordPress version
   - Plugin version
   - PHP version
   - Steps to reproduce
   - Expected vs actual behavior
   - Screenshots if applicable

### Suggesting Features

We welcome feature suggestions! Please:

1. **Check the roadmap** - See if it's already planned
2. **Create a feature request** - Use the feature request template
3. **Describe the use case** - Explain why this feature is valuable
4. **Consider implementation** - If you have ideas on how to implement it

### Code Contributions

#### Development Setup

1. **Fork the repository**
   ```bash
   git clone https://github.com/yourusername/WordPress-WhatsApp-CRM-Plugin-.git
   cd WordPress-WhatsApp-CRM-Plugin-
   ```

2. **Install development dependencies**
   ```bash
   # Install Node.js dependencies (if any)
   npm install
   
   # Install PHP dependencies
   composer install
   ```

3. **Set up WordPress environment**
   - Use local WordPress (Local, XAMPP, or Docker)
   - Symlink plugin to WordPress plugins folder
   - Activate plugin in WordPress admin

#### Coding Standards

We follow WordPress coding standards:

##### PHP Standards
```php
// Use snake_case for functions and variables
function get_lead_data() {
    $lead_data = array();
    return $lead_data;
}

// Use PascalCase for classes
class WW_CRM_Database {
    public function __construct() {
        // Constructor code
    }
}

// Always sanitize input
$name = sanitize_text_field($_POST['name']);
$phone = sanitize_text_field($_POST['phone']);

// Always escape output
echo esc_html($lead->name);
echo esc_url($whatsapp_url);
```

##### JavaScript Standards
```javascript
// Use camelCase for variables and functions
const leadData = {
    name: 'John Doe',
    phone: '919876543210'
};

function sendWhatsAppMessage(phone, message) {
    // Function implementation
}

// Use jQuery for WordPress compatibility
jQuery(document).ready(function($) {
    'use strict';
    // Your code here
});
```

##### CSS Standards
```css
/* Use kebab-case for class names */
.ww-crm-lead-card {
    background: #ffffff;
    border-radius: 8px;
}

/* Use CSS variables for theming */
:root {
    --primary-color: #25D366;
    --secondary-color: #128C7E;
}
```

#### Testing

Before submitting a pull request:

1. **Test in multiple WordPress versions** (latest, previous major)
2. **Test with different PHP versions** (7.4, 8.0, 8.1)
3. **Test with popular plugins** (WooCommerce, Contact Form 7)
4. **Check for JavaScript errors** in browser console
5. **Validate HTML/CSS** using online validators
6. **Run PHP CodeSniffer**
   ```bash
   composer run phpcs
   ```

#### Pull Request Process

1. **Create a feature branch**
   ```bash
   git checkout -b feature/your-feature-name
   ```

2. **Make your changes** and commit with descriptive messages
   ```bash
   git commit -m "feat: Add WhatsApp message template functionality"
   ```

3. **Push to your fork**
   ```bash
   git push origin feature/your-feature-name
   ```

4. **Create Pull Request**
   - Use descriptive title
   - Fill out the PR template
   - Link to relevant issues
   - Include screenshots for UI changes

#### Commit Message Format

We use conventional commits:

```
type(scope): description

feat(whatsapp): Add message template functionality
fix(database): Resolve lead duplication issue
docs(readme): Update installation instructions
style(css): Improve mobile responsiveness
refactor(api): Simplify endpoint structure
test(automation): Add unit tests for triggers
```

## 🏗️ Architecture Guidelines

### File Organization

```
ww-crm-plugin/
├── ww-crm-plugin.php          # Main plugin file
├── includes/                  # Core functionality
│   ├── class-ww-crm-*.php     # Main classes
│   └── class-ww-crm-loader.php
├── admin/                     # Admin interface
│   ├── class-ww-crm-admin.php
│   └── partials/              # Admin templates
├── public/                    # Frontend components
│   ├── class-ww-crm-public.php
│   └── partials/              # Frontend templates
├── assets/                    # CSS, JS, images
│   ├── css/
│   ├── js/
│   └── images/
├── languages/                 # Translation files
└── templates/                 # Additional templates
```

### Class Design Principles

1. **Single Responsibility** - Each class has one purpose
2. **WordPress Integration** - Use proper hooks and filters
3. **Security First** - Validate, sanitize, escape everything
4. **Performance** - Efficient database queries and caching
5. **Extensibility** - Provide hooks for third-party integration

### Database Guidelines

1. **Use $wpdb** for all database operations
2. **Prepare statements** to prevent SQL injection
3. **Use dbDelta()** for table creation/updates
4. **Include indexes** for performance
5. **Version your schema** with upgrade routines

```php
// Good example
global $wpdb;
$leads_table = $wpdb->prefix . 'ww_crm_leads';

$results = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$leads_table} WHERE status = %s LIMIT %d",
    'new',
    10
));
```

## 🌍 Internationalization

### Adding New Translations

1. **Update strings** to use i18n functions:
   ```php
   __('Hello! How can we help you today?', 'ww-crm')
   _e('Settings saved successfully', 'ww-crm')
   ```

2. **Generate .pot file**:
   ```bash
   wp i18n make-pot . languages/ww-crm-plugin.pot --domain=ww-crm
   ```

3. **Create translation files**:
   ```bash
   msginit --input=languages/ww-crm-plugin.pot --locale=es_ES --output=languages/ww-crm-es_ES.po
   ```

4. **Translate strings** in the .po file

5. **Compile to .mo**:
   ```bash
   msgfmt languages/ww-crm-es_ES.po -o languages/ww-crm-es_ES.mo
   ```

## 🔒 Security Guidelines

### Input Validation
```php
// Always validate and sanitize
if (isset($_POST['phone'])) {
    $phone = sanitize_text_field($_POST['phone']);
    if (!WW_CRM_WhatsApp::validate_phone_number($phone)) {
        wp_die('Invalid phone number');
    }
}
```

### Output Escaping
```php
// Always escape output
echo '<h3>' . esc_html($lead->name) . '</h3>';
echo '<a href="' . esc_url($whatsapp_url) . '">Chat</a>';
```

### Nonce Verification
```php
// Verify nonces for AJAX requests
check_ajax_referer('ww_crm_admin_nonce', 'nonce');
```

### Capability Checking
```php
// Check user capabilities
if (!current_user_can('manage_options')) {
    wp_die(__('You do not have sufficient permissions', 'ww-crm'));
}
```

## 📝 Documentation

### Code Documentation

Use PHPDoc for all functions and classes:

```php
/**
 * Send WhatsApp message to lead
 *
 * @param string $phone Phone number in international format
 * @param string $message Message content
 * @param string $message_type Message type (text, template, image)
 * @return array|WP_Error Response data or error
 */
public function send_message($phone, $message, $message_type = 'text') {
    // Implementation
}
```

### User Documentation

- Update README.md for user-facing features
- Create inline documentation for complex features
- Provide screenshots for UI changes
- Include troubleshooting steps

## 🧪 Testing Guidelines

### Unit Testing
```php
class Test_Lead_Creation extends WP_UnitTestCase {
    public function test_create_lead_with_valid_data() {
        $lead_data = array(
            'name' => 'Test User',
            'phone' => '919876543210',
            'email' => 'test@example.com'
        );
        
        $lead_id = WW_CRM_Database::add_lead($lead_data);
        $this->assertIsInt($lead_id);
        $this->assertGreaterThan(0, $lead_id);
    }
}
```

### Integration Testing
Test WordPress integration points:
- Plugin activation/deactivation
- Hook execution
- Database operations
- AJAX endpoints

### Manual Testing Checklist

- [ ] Plugin activates without errors
- [ ] Settings page loads correctly
- [ ] Leads can be created manually
- [ ] WhatsApp messages send successfully
- [ ] Automation rules execute
- [ ] Dashboard displays data
- [ ] No JavaScript errors
- [ ] Responsive design works
- [ ] Compatible with popular themes
- [ ] Compatible with WooCommerce

## 🚀 Release Process

### Version Bumping

We follow semantic versioning:
- **Major** (2.0.0) - Breaking changes
- **Minor** (1.1.0) - New features
- **Patch** (1.0.1) - Bug fixes

### Release Checklist

1. **Code Quality**
   - [ ] All tests pass
   - [ ] No PHP errors/warnings
   - [ ] CodeSniffer passes
   - [ ] Documentation updated

2. **Testing**
   - [ ] Manual testing completed
   - [ ] Cross-browser testing
   - [ ] Mobile testing
   - [ ] Performance testing

3. **Release Preparation**
   - [ ] Update version numbers
   - [ ] Update changelog
   - [ ] Tag release in Git
   - [ ] Create WordPress.org package

4. **Post-Release**
   - [ ] Update documentation
   - [ ] Monitor for issues
   - [ ] Plan next release

## 📞 Getting Help

If you need help contributing:

1. **Check existing issues** and documentation
2. **Join our community** (link in README)
3. **Create a discussion** on GitHub
4. **Email us** at contribute@ww-crm.com

## 📄 License

By contributing, you agree that your contributions will be licensed under the GPL v2 or later.

---

Thank you for contributing to WW CRM Plugin! 🎉