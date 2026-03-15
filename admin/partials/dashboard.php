<?php
/**
 * Dashboard partial
 */

if (!defined('ABSPATH')) {
    exit;
}

// Get analytics data
global $wpdb;
$leads_table = $wpdb->prefix . 'ww_crm_leads';
$conversations_table = $wpdb->prefix . 'ww_crm_conversations';

// Total stats
$total_leads = $wpdb->get_var("SELECT COUNT(*) FROM $leads_table");
$new_leads = $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE status = 'new'");
$active_conversations = $wpdb->get_var("SELECT COUNT(*) FROM $conversations_table WHERE sent_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
$customers = $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE status = 'customer'");

// Recent leads
$recent_leads = $wpdb->get_results(
    "SELECT * FROM $leads_table ORDER BY created_at DESC LIMIT 5"
);

// Lead status breakdown
$leads_by_status = $wpdb->get_results(
    "SELECT status, COUNT(*) as count FROM $leads_table GROUP BY status"
);

// Daily leads for last 7 days
$daily_leads = $wpdb->get_results(
    "SELECT DATE(created_at) as date, COUNT(*) as count 
     FROM $leads_table 
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
     GROUP BY DATE(created_at) 
     ORDER BY date ASC"
);
?>

<div class="wrap ww-crm-wrapper">
    <div class="ww-crm-header">
        <h1>WW CRM Dashboard</h1>
        <p>Complete WhatsApp CRM Solution for WordPress</p>
    </div>

    <!-- Stats Cards -->
    <div class="ww-crm-stats-grid">
        <div class="ww-crm-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-groups"></span>
            </div>
            <div class="stat-value"><?php echo number_format($total_leads); ?></div>
            <div class="stat-label">Total Leads</div>
            <div class="stat-change positive">
                <span class="dashicons dashicons-arrow-up-alt"></span>
                +12% this month
            </div>
        </div>

        <div class="ww-crm-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-clock"></span>
            </div>
            <div class="stat-value"><?php echo number_format($new_leads); ?></div>
            <div class="stat-label">New Leads</div>
            <div class="stat-change positive">
                <span class="dashicons dashicons-arrow-up-alt"></span>
                +8% this week
            </div>
        </div>

        <div class="ww-crm-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-format-chat"></span>
            </div>
            <div class="stat-value"><?php echo number_format($active_conversations); ?></div>
            <div class="stat-label">Active Conversations</div>
            <div class="stat-change positive">
                <span class="dashicons dashicons-arrow-up-alt"></span>
                +5% today
            </div>
        </div>

        <div class="ww-crm-stat-card">
            <div class="stat-icon">
                <span class="dashicons dashicons-star-filled"></span>
            </div>
            <div class="stat-value"><?php echo number_format($customers); ?></div>
            <div class="stat-label">Customers</div>
            <div class="stat-change positive">
                <span class="dashicons dashicons-arrow-up-alt"></span>
                +15% conversion
            </div>
        </div>
    </div>

    <!-- Pipeline View -->
    <div class="ww-crm-pipeline">
        <div class="ww-crm-pipeline-column">
            <div class="column-header">
                <div class="column-title">New Lead</div>
                <div class="column-count"><?php echo $new_leads; ?></div>
            </div>
            <?php
            $new_leads_data = $wpdb->get_results(
                "SELECT * FROM $leads_table WHERE status = 'new' ORDER BY created_at DESC LIMIT 5"
            );
            foreach ($new_leads_data as $lead):
            ?>
                <div class="ww-crm-pipeline-card">
                    <div class="lead-name"><?php echo esc_html($lead->name); ?></div>
                    <div class="lead-phone"><?php echo esc_html($lead->phone); ?></div>
                    <div class="lead-source"><?php echo esc_html($lead->source); ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="ww-crm-pipeline-column">
            <div class="column-header">
                <div class="column-title">Contacted</div>
                <div class="column-count"><?php echo $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE status = 'contacted'"); ?></div>
            </div>
            <?php
            $contacted_leads = $wpdb->get_results(
                "SELECT * FROM $leads_table WHERE status = 'contacted' ORDER BY created_at DESC LIMIT 5"
            );
            foreach ($contacted_leads as $lead):
            ?>
                <div class="ww-crm-pipeline-card">
                    <div class="lead-name"><?php echo esc_html($lead->name); ?></div>
                    <div class="lead-phone"><?php echo esc_html($lead->phone); ?></div>
                    <div class="lead-source"><?php echo esc_html($lead->source); ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="ww-crm-pipeline-column">
            <div class="column-header">
                <div class="column-title">Qualified</div>
                <div class="column-count"><?php echo $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE status = 'qualified'"); ?></div>
            </div>
            <?php
            $qualified_leads = $wpdb->get_results(
                "SELECT * FROM $leads_table WHERE status = 'qualified' ORDER BY created_at DESC LIMIT 5"
            );
            foreach ($qualified_leads as $lead):
            ?>
                <div class="ww-crm-pipeline-card">
                    <div class="lead-name"><?php echo esc_html($lead->name); ?></div>
                    <div class="lead-phone"><?php echo esc_html($lead->phone); ?></div>
                    <div class="lead-source"><?php echo esc_html($lead->source); ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="ww-crm-pipeline-column">
            <div class="column-header">
                <div class="column-title">Customer</div>
                <div class="column-count"><?php echo $customers; ?></div>
            </div>
            <?php
            $customer_leads = $wpdb->get_results(
                "SELECT * FROM $leads_table WHERE status = 'customer' ORDER BY created_at DESC LIMIT 5"
            );
            foreach ($customer_leads as $lead):
            ?>
                <div class="ww-crm-pipeline-card">
                    <div class="lead-name"><?php echo esc_html($lead->name); ?></div>
                    <div class="lead-phone"><?php echo esc_html($lead->phone); ?></div>
                    <div class="lead-source"><?php echo esc_html($lead->source); ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="ww-crm-pipeline-column">
            <div class="column-header">
                <div class="column-title">Closed</div>
                <div class="column-count"><?php echo $wpdb->get_var("SELECT COUNT(*) FROM $leads_table WHERE status = 'closed'"); ?></div>
            </div>
            <?php
            $closed_leads = $wpdb->get_results(
                "SELECT * FROM $leads_table WHERE status = 'closed' ORDER BY created_at DESC LIMIT 5"
            );
            foreach ($closed_leads as $lead):
            ?>
                <div class="ww-crm-pipeline-card">
                    <div class="lead-name"><?php echo esc_html($lead->name); ?></div>
                    <div class="lead-phone"><?php echo esc_html($lead->phone); ?></div>
                    <div class="lead-source"><?php echo esc_html($lead->source); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Recent Leads Table -->
    <div class="ww-crm-leads-table">
        <div class="table-header">
            <div class="table-title">Recent Leads</div>
            <div class="table-actions">
                <a href="<?php echo admin_url('admin.php?page=ww-crm-leads'); ?>" class="btn btn-secondary">
                    <span class="dashicons dashicons-list-view"></span>
                    View All Leads
                </a>
                <a href="<?php echo admin_url('admin.php?page=ww-crm-settings'); ?>" class="btn btn-primary">
                    <span class="dashicons dashicons-admin-settings"></span>
                    Configure Settings
                </a>
            </div>
        </div>

        <table class="ww-crm-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Source</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_leads as $lead): ?>
                    <tr>
                        <td class="lead-name"><?php echo esc_html($lead->name); ?></td>
                        <td class="lead-phone"><?php echo esc_html($lead->phone); ?></td>
                        <td><?php echo $lead->email ? esc_html($lead->email) : '-'; ?></td>
                        <td><?php echo esc_html($lead->source); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo esc_attr($lead->status); ?>">
                                <?php echo ucfirst(esc_html($lead->status)); ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($lead->created_at)); ?></td>
                        <td>
                            <button class="ww-crm-send-message" 
                                    data-phone="<?php echo esc_attr($lead->phone); ?>"
                                    data-message="Hello <?php echo esc_attr($lead->name); ?>! How can we help you today?"
                                    title="Send WhatsApp Message">
                                <span class="dashicons dashicons-whatsapp"></span>
                            </button>
                            <a href="<?php echo admin_url('admin.php?page=ww-crm-leads&action=edit&id=' . $lead->id); ?>" 
                               title="Edit Lead">
                                <span class="dashicons dashicons-edit"></span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Analytics Chart -->
    <div class="ww-crm-leads-table" style="margin-top: 30px;">
        <div class="table-header">
            <div class="table-title">Lead Analytics (Last 7 Days)</div>
        </div>
        <div style="padding: 30px;">
            <canvas id="ww-crm-leads-chart" width="400" height="200"></canvas>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    // Chart data
    var chartData = <?php echo json_encode($daily_leads); ?>;
    var labels = chartData.map(function(item) {
        return new Date(item.date).toLocaleDateString();
    });
    var data = chartData.map(function(item) {
        return item.count;
    });

    // Create chart
    var ctx = document.getElementById('ww-crm-leads-chart').getContext('2d');
    var chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Daily Leads',
                data: data,
                borderColor: '#25D366',
                backgroundColor: 'rgba(37, 211, 102, 0.1)',
                borderWidth: 2,
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
});
</script>