<?php
/**
 * Admin Dashboard Template - Professional Design
 */

// Enqueue Font Awesome for icons
wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), '6.4.0');

?><div class="wrap">
  
<?php
// Get statistics with error handling
global $wpdb;
$table_name = $wpdb->prefix . 'zoho_properties';

// Check if table exists first
$table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name;

if ($table_exists) {
    $total_properties = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
    $active_properties = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 'Active'");
    $total_value = $wpdb->get_var("SELECT SUM(price) FROM $table_name WHERE price > 0");
    
    // Get recent properties
    $recent_properties = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC LIMIT 5");
} else {
    $total_properties = 0;
    $active_properties = 0;
    $total_value = 0;
    $recent_properties = array();
}

// Ensure values are not null
$total_properties = $total_properties ? $total_properties : 0;
$active_properties = $active_properties ? $active_properties : 0;
$total_value = $total_value ? $total_value : 0;

// Get the primary color from settings
$primary_color = get_option('zoho_properties_primary_color', '#667eea');

// Helper function to adjust color brightness
function adjust_brightness($hex, $steps) {
    $hex = str_replace('#', '', $hex);
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    $r = max(0, min(255, $r + $steps));
    $g = max(0, min(255, $g + $steps));
    $b = max(0, min(255, $b + $steps));
    
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

// Define all possible stage options (from user's screenshots)
$stage_options = [
    '1. Assigned to Agent',
    '2. Attempting to Contact',
    '3. Nurture',
    '3. Check Back',
    '4. Working Need to Offer',
    '4. Working Offer Made',
    '5. Stuck: Heir',
    '5. Stuck: Deep Dive',
    '5. Limbo',
    '6. Under Contract: Waiting on Proba',
    '6. Under Contract: Probate Waiting o',
    '6. Under Contract',
    '6. Need EMD: Buyer Assigned',
    '6. Buyer Assigned',
    '7. Fix and Flip',
    '7. Closed: Eviction Needed',
    '7. Buy and Hold',
    '8. Closed: Transaction Done',
    '9. Lost Deal: Unknown',
    '9. Lost Deal: Auction',
    '9. Lost Deal: Other Wholesale Comp',
    'Closed Lost',
    'Closed Lost to Competition',
    'Dead Lead/Deal',
    'Out of Foreclosure: Unknown',
    'Out of Foreclosure: Follow Up',
    'Bankruptcy',
    'Out of Foreclosure: HUD Grant',
    'Not Interested (Only for Off Market)'
];
// Get saved stages from options (default: none selected)
$saved_stages = get_option('zoho_properties_stage_filter', []);
if (!is_array($saved_stages)) $saved_stages = [$saved_stages];



// Get auto-sync status
$admin = new Zoho_Properties_Admin();
$auto_sync_status = $admin->get_auto_sync_status();
?>

<style>
/* Professional Dashboard Styling */

/* Font Awesome Backup */
@import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

.zoho-dashboard-container {
    max-width: 1200px;
    margin: 0 auto;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    line-height: 1.6;
    color: #1a202c;
    background: #f8fafc;
    padding: 2rem;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

.dashboard-header {
    text-align: center;
    margin-bottom: 3rem;
    padding-bottom: 2rem;
    border-bottom: 2px solid #e2e8f0;
}

.dashboard-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1a202c;
    margin-bottom: 0.5rem;
    letter-spacing: -0.02em;
}

.dashboard-subtitle {
    font-size: 1.1rem;
    color: #6b7280;
    margin: 0;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 3rem;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
    transition: all 0.3s ease;
    text-align: center;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
}

.stat-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, <?php echo esc_attr($primary_color); ?> 0%, <?php echo esc_attr(adjust_brightness($primary_color, -20)); ?> 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    color: white;
    font-size: 1.5rem;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1a202c;
    margin-bottom: 0.5rem;
}

.stat-label {
    font-size: 0.9rem;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
}

.filters-section {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}

.section-title {
    font-size: 1.3rem;
    font-weight: 600;
    color: #1a202c;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.section-title i {
    color: <?php echo esc_attr($primary_color); ?>;
}

.stage-filter-container {
    margin-bottom: 2rem;
}

.stage-checkboxes {
    max-height: 300px;
    overflow-y: auto;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 1rem;
    background: #f8fafc;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 0.5rem;
}

.stage-checkbox {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem;
    border-radius: 6px;
    transition: background-color 0.2s ease;
}

.stage-checkbox:hover {
    background: #e2e8f0;
}

.stage-checkbox input[type="checkbox"] {
    width: 18px;
    height: 18px;
    accent-color: <?php echo esc_attr($primary_color); ?>;
}

.stage-checkbox label {
    font-size: 0.9rem;
    color: #374151;
    cursor: pointer;
    margin: 0;
}

.selected-stages {
    margin-top: 1rem;
    padding: 1rem;
    background: #f0f9ff;
    border: 1px solid #0ea5e9;
    border-radius: 8px;
    color: #0c4a6e;
}

.selected-stages strong {
    color: #0ea5e9;
}

.save-button {
    background: linear-gradient(135deg, <?php echo esc_attr($primary_color); ?> 0%, <?php echo esc_attr(adjust_brightness($primary_color, -20)); ?> 100%);
    color: white;
    border: none;
    padding: 0.75rem 2rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: 1rem;
}

.save-button:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px <?php echo esc_attr($primary_color); ?>40;
}

.current-filter {
    margin-top: 1rem;
    padding: 1rem;
    background: #f0fdf4;
    border: 1px solid #22c55e;
    border-radius: 8px;
    color: #166534;
}

.current-filter strong {
    color: #22c55e;
}



.auto-sync-section {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}

.sync-status {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.status-indicator {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    display: inline-block;
}

.status-enabled {
    background: #22c55e;
}

.status-disabled {
    background: #ef4444;
}

.status-warning {
    background: #f59e0b;
}

.sync-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-top: 1rem;
}

.sync-detail {
    padding: 1rem;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
}

.sync-detail strong {
    color: #374151;
    display: block;
    margin-bottom: 0.25rem;
}

.sync-detail span {
    color: #6b7280;
    font-size: 0.9rem;
}

.sync-actions {
    margin-top: 2rem;
    text-align: center;
}

.sync-button {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    border: none;
    padding: 1rem 2rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1rem;
    margin: 0 0.5rem;
}

.sync-button:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
}

.sync-button:disabled {
    background: #9ca3af;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.clear-button {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
    border: none;
    padding: 1rem 2rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1rem;
    margin: 0 0.5rem;
}

.clear-button:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
}

.notice {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    border-left: 4px solid;
}

.notice-warning {
    background: #fef3c7;
    border-color: #f59e0b;
    color: #92400e;
}

.notice-info {
    background: #dbeafe;
    border-color: #3b82f6;
    color: #1e40af;
}

.notice-success {
    background: #d1fae5;
    border-color: #10b981;
    color: #065f46;
}

/* Responsive Design */
@media (max-width: 768px) {
    .zoho-dashboard-container {
        padding: 1rem;
    }
    
    .dashboard-title {
        font-size: 2rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .stage-checkboxes {
        grid-template-columns: 1fr;
    }
    
    .sync-details {
        grid-template-columns: 1fr;
    }
}

/* Shortcode Section Styles */
.shortcode-section {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}

.shortcode-info {
    width: 100%;
}

.shortcode-display {
    background: #f8fafc;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    padding: 0.75rem;
    width: 100%;
    box-sizing: border-box;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.shortcode-text {
    font-family: 'Courier New', monospace;
    font-size: 0.9rem;
    font-weight: 600;
    color: #1a202c;
    letter-spacing: 0.5px;
}


</style>

<div class="zoho-dashboard-container">
    <!-- Font Awesome Backup -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <h1 class="dashboard-title">ZOHO Properties Dashboard</h1>
        <p class="dashboard-subtitle">Manage and sync properties from ZOHO CRM</p>
    </div>

    <!-- Statistics Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-building"></i>
            </div>
            <div class="stat-number"><?php echo number_format($total_properties); ?></div>
            <div class="stat-label">Total Properties</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-bell"></i>
            </div>
            <div class="stat-number"><?php echo get_option('zoho_properties_webhook_enabled', false) ? 'Active' : 'Inactive'; ?></div>
            <div class="stat-label">Webhook Status</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-filter"></i>
            </div>
            <div class="stat-number"><?php echo count($saved_stages); ?></div>
            <div class="stat-label">Stage Filters</div>
        </div>


    </div>
    
    <!-- Stage Filters Section -->
    <div class="filters-section">
        <h3 class="section-title">
            <i class="fas fa-filter"></i>
            Filter Zoho Deals by Stage
        </h3>
        
        <form method="post" action="" id="zoho-stage-filter-form">
            <div class="stage-checkboxes">
                <?php foreach ($stage_options as $stage): ?>
                    <div class="stage-checkbox">
                        <input type="checkbox" name="zoho_stage_filter[]" 
                               value="<?php echo esc_attr($stage); ?>" 
                               id="stage_<?php echo esc_attr(str_replace([' ', '.'], ['_', ''], $stage)); ?>"
                               <?php echo in_array($stage, $saved_stages) ? 'checked' : ''; ?>>
                        <label for="stage_<?php echo esc_attr(str_replace([' ', '.'], ['_', ''], $stage)); ?>">
                            <?php echo esc_html($stage); ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="selected-stages" id="zoho-stage-selected" style="display: none;">
                <strong>Selected Stages:</strong> <span id="selected-stages-text"></span>
            </div>
            
            <button type="submit" name="save_zoho_stage_filter" class="save-button">
                <i class="fas fa-save"></i> Save Stage Filter
            </button>
        </form>
        
        <div class="current-filter">
            <strong>Current Filter:</strong> <?php echo empty($saved_stages) ? 'None selected' : implode(', ', array_map('esc_html', $saved_stages)); ?>
        </div>
    </div>



    <!-- Shortcode Section -->
    <div class="shortcode-section">
        <h3 class="section-title">
            <i class="fas fa-code"></i>
            Shortcode
        </h3>
        
        <div class="shortcode-info">
            <div class="shortcode-display">
                <span class="shortcode-text">[zoho_properties]</span>
            </div>
        </div>
    </div>

    <!-- Webhook Status Section -->
    <div class="auto-sync-section">
        <h3 class="section-title">
            <i class="fas fa-bell"></i>
            Webhook Status
        </h3>
        
        <?php
        $webhook_enabled = get_option('zoho_properties_webhook_enabled', false);
        $webhook_url = get_option('zoho_properties_webhook_url', Zoho_Webhook_Handler::get_webhook_url());
        ?>
        
        <div class="sync-status">
            <span class="status-indicator <?php echo $webhook_enabled ? 'status-enabled' : 'status-disabled'; ?>"></span>
            <span><strong>Status:</strong> 
                <?php if ($webhook_enabled): ?>
                    <span style="color: #22c55e;">✓ Active</span>
                <?php else: ?>
                    <span style="color: #ef4444;">✗ Inactive</span>
                <?php endif; ?>
            </span>
        </div>
        
        <?php if ($webhook_enabled): ?>
            <div class="sync-details">
                <div class="sync-detail">
                    <strong>Function</strong>
                    <span>Real-time property updates from Zoho</span>
                </div>
                
                <div class="sync-detail">
                    <strong>Last Activity</strong>
                    <span>Monitoring for webhook calls</span>
                </div>
            </div>
        <?php else: ?>
            <div class="notice notice-info">
                <p><strong>Info:</strong> Enable webhooks in <a href="<?php echo admin_url('admin.php?page=zoho-properties-settings'); ?>" class="settings-link">Settings</a> to receive real-time updates when property update in ZOHO.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Auto-Sync Status Section - HIDDEN -->
    <div class="auto-sync-section" style="display: none;">
        <h3 class="section-title">
            <i class="fas fa-clock"></i>
            Auto-Sync Status
        </h3>
        
        <?php
        $admin = new Zoho_Properties_Admin();
        $auto_sync_status = $admin->get_auto_sync_status();
        ?>
        
        <div class="sync-status">
            <span class="status-indicator <?php echo $auto_sync_status['enabled'] ? 'status-enabled' : 'status-disabled'; ?>"></span>
            <span><strong>Status:</strong> 
                <?php if ($auto_sync_status['enabled']): ?>
                    <span style="color: #22c55e;">✓ Active</span>
                <?php else: ?>
                    <span style="color: #ef4444;">✗ Inactive</span>
                <?php endif; ?>
            </span>
        </div>
        
        <?php if ($auto_sync_status['enabled']): ?>
            <div class="sync-details">
                <div class="sync-detail">
                    <strong>Interval</strong>
                    <span><?php echo esc_html(ucfirst($auto_sync_status['interval'])); ?></span>
                </div>
                
                <?php if ($auto_sync_status['next_run']): ?>
                <div class="sync-detail">
                    <strong>Next Run</strong>
                    <span><?php echo esc_html(date('Y-m-d H:i:s', $auto_sync_status['next_run'])); ?></span>
                </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p><em>Enable auto-sync in <a href="<?php echo admin_url('admin.php?page=zoho-properties-settings'); ?>" class="settings-link">Settings</a></em></p>
        <?php endif; ?>
        
        <?php if ($auto_sync_status['enabled'] && !$auto_sync_status['has_filters']): ?>
            <div class="notice notice-warning">
                <p><strong>Warning:</strong> Auto-sync is enabled but no stage filters are selected. Auto-sync will not run until at least one stage filter is selected.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Webhook Section - HIDDEN FOR NOW -->
    <!--
    <div class="auto-sync-section">
        <h3 class="section-title">
            <i class="fas fa-bell"></i>
            Real-Time Webhook Updates
        </h3>
        
        <?php
        $webhook_enabled = get_option('zoho_properties_webhook_enabled', false);
        $webhook_url = get_option('zoho_properties_webhook_url', Zoho_Webhook_Handler::get_webhook_url());
        ?>
        
        <div class="sync-status">
            <span class="status-indicator <?php echo $webhook_enabled ? 'status-enabled' : 'status-disabled'; ?>"></span>
            <span><strong>Status:</strong> 
                <?php if ($webhook_enabled): ?>
                    <span style="color: #22c55e;">✓ Enabled</span>
                <?php else: ?>
                    <span style="color: #ef4444;">✗ Disabled</span>
                <?php endif; ?>
            </span>
        </div>
        
        <?php if ($webhook_enabled): ?>
            <div class="sync-details">
                <div class="sync-detail">
                    <strong>Webhook URL</strong>
                    <span><?php echo esc_html($webhook_url); ?></span>
                </div>
                
                <div class="sync-detail">
                    <strong>Updates</strong>
                    <span>Real-time property status changes</span>
                </div>
            </div>
            
            <div class="sync-actions">
                <button type="button" id="test-webhook-btn" class="sync-button">
                    <i class="fas fa-vial"></i> Test Webhook
                </button>
                
                <button type="button" id="register-webhook-btn" class="sync-button">
                    <i class="fas fa-plus"></i> Get Setup Instructions
                </button>
            </div>
        <?php else: ?>
            <div class="notice notice-info">
                <p><strong>Info:</strong> Enable webhooks in <a href="<?php echo admin_url('admin.php?page=zoho-properties-settings'); ?>" class="settings-link">Settings</a> to receive real-time updates when property update in ZOHO.</p>
            </div>
        <?php endif; ?>
    </div>
    -->
    
    <!-- Sync Actions Section -->
    <div class="sync-actions">
        <h3 class="section-title">
            <i class="fas fa-sync-alt"></i>
            Sync Properties from ZOHO
        </h3>
        
        <button type="button" id="sync-properties-btn" class="sync-button">
            <i class="fas fa-sync-alt"></i> Sync Properties
        </button>
        
        <button type="button" id="clear-properties-btn" class="clear-button">
            <i class="fas fa-trash"></i> Clear All Properties
        </button>
    </div>
</div>

<script>


// Live update selected stages as text
function updateSelectedText() {
    const checked = Array.from(document.querySelectorAll('.stage-checkboxes input[type=checkbox]:checked')).map(cb => cb.value);
    const selectedDiv = document.getElementById('zoho-stage-selected');
    const selectedText = document.getElementById('selected-stages-text');
    
    if (checked.length > 0) {
        selectedDiv.style.display = 'block';
        selectedText.textContent = checked.join(', ');
    } else {
        selectedDiv.style.display = 'none';
    }
    
    window.zoho_stage_filters = checked;
}

document.querySelectorAll('.stage-checkboxes input[type=checkbox]').forEach(cb => {
    cb.addEventListener('change', updateSelectedText);
});

window.zoho_stage_filters = Array.from(document.querySelectorAll('.stage-checkboxes input[type=checkbox]:checked')).map(cb => cb.value);
updateSelectedText();

// Sync functionality
jQuery(document).ready(function($) {
    $('#sync-properties-btn').on('click', function() {
        const button = $(this);
        const originalText = button.html();
        
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Syncing...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'sync_zoho_properties',
                nonce: '<?php echo wp_create_nonce('zoho_properties_admin_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert('Error: ' + response.data);
                    button.prop('disabled', false).html(originalText);
                }
            },
            error: function() {
                alert('An error occurred while syncing properties.');
                button.prop('disabled', false).html(originalText);
            }
        });
    });
    
    $('#clear-properties-btn').on('click', function() {
        if (confirm('Are you sure you want to clear all properties? This action cannot be undone.')) {
            const button = $(this);
            const originalText = button.html();
            
            button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Clearing...');
        
        $.ajax({
                url: ajaxurl,
            type: 'POST',
            data: {
                    action: 'clear_zoho_properties',
                    nonce: '<?php echo wp_create_nonce('zoho_properties_admin_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                        location.reload();
                } else {
                    alert('Error: ' + response.data);
                        button.prop('disabled', false).html(originalText);
                }
            },
            error: function() {
                    alert('An error occurred while clearing properties.');
                    button.prop('disabled', false).html(originalText);
                }
            });
        }
    });
    
    // Webhook functionality
    $('#test-webhook-btn').on('click', function() {
        const button = $(this);
        const originalText = button.html();
        
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Testing...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'test_webhook',
                nonce: '<?php echo wp_create_nonce('zoho_properties_admin_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('Webhook test successful: ' + response.data);
                } else {
                    alert('Webhook test failed: ' + response.data);
                }
                button.prop('disabled', false).html(originalText);
            },
            error: function() {
                alert('An error occurred while testing the webhook.');
                button.prop('disabled', false).html(originalText);
            }
        });
    });
    
    $('#register-webhook-btn').on('click', function() {
        const button = $(this);
        const originalText = button.html();
        
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Generating...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'register_webhook',
                nonce: '<?php echo wp_create_nonce('zoho_properties_admin_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    const setupData = response.data.setup_data;
                    let instructions = 'Webhook Setup Instructions:\n\n';
                    instructions += 'Webhook URL: ' + setupData.webhook_url + '\n';
                    instructions += 'Webhook Secret: ' + setupData.webhook_secret + '\n\n';
                    instructions += 'Manual Setup Steps:\n';
                    setupData.instructions.forEach(function(instruction) {
                        instructions += instruction + '\n';
                    });
                    
                    // Create a modal or alert with the instructions
                    if (confirm('Copy setup instructions to clipboard?')) {
                        navigator.clipboard.writeText(instructions).then(function() {
                            alert('Setup instructions copied to clipboard! Please follow the steps to create the webhook in Zoho CRM.');
                        }).catch(function() {
                            alert('Setup instructions:\n\n' + instructions);
                        });
                    } else {
                        alert('Setup instructions:\n\n' + instructions);
                    }
                } else {
                    alert('Webhook setup failed: ' + response.data);
                }
                button.prop('disabled', false).html(originalText);
            },
            error: function() {
                alert('An error occurred while generating webhook setup instructions.');
                button.prop('disabled', false).html(originalText);
            }
        });
    });
});
</script> 

<?php
// Handle form submission
if (isset($_POST['save_zoho_stage_filter'])) {
    $selected = isset($_POST['zoho_stage_filter']) ? array_map('sanitize_text_field', $_POST['zoho_stage_filter']) : [];
    update_option('zoho_properties_stage_filter', $selected);
    echo '<div class="notice notice-success"><p>Stage filter saved! Please sync properties to apply the new filter.</p></div>';
    // Refresh the page to show updated filter
    echo '<script>window.location.reload();</script>';
}
?> 