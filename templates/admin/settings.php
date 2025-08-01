<?php
/**
 * Admin Settings Template - Professional Design
 */

// Enqueue Font Awesome for icons
wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), '6.4.0');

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
?>

<style>
/* Professional Settings Styling */

/* Font Awesome Backup */
@import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

.zoho-settings-container {
    max-width: 1000px;
    margin: 0 auto;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    line-height: 1.6;
    color: #1a202c;
    background: #f8fafc;
    padding: 2rem;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

.settings-header {
    text-align: center;
    margin-bottom: 3rem;
    padding-bottom: 2rem;
    border-bottom: 2px solid #e2e8f0;
}

.settings-title {
    font-size: 2.5rem;
    font-weight: 700;
    color: #1a202c;
    margin-bottom: 0.5rem;
    letter-spacing: -0.02em;
}

.settings-subtitle {
    font-size: 1.1rem;
    color: #6b7280;
    margin: 0;
}

.settings-section {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}

.section-header {
    font-size: 1.3rem;
    font-weight: 600;
    color: #1a202c;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.section-header i {
    color: <?php echo esc_attr($primary_color); ?>;
}

.section-description {
    color: #6b7280;
    margin-bottom: 2rem;
    font-size: 1rem;
}

/* Webhook Setup Guide Styles */
.webhook-setup-guide {
    margin-bottom: 2rem;
    width: 100% !important;
    max-width: none !important;
}

/* Shortcode Section */
.webhook-shortcode-section {
    margin-bottom: 2rem;
    padding: 1.5rem;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    width: 100% !important;
    max-width: none !important;
    box-sizing: border-box;
}

.shortcode-display {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 1rem;
    margin: 1rem 0;
    text-align: center;
}

.shortcode-text {
    font-family: 'Courier New', monospace;
    font-size: 1.1rem;
    color: #1a202c;
    background: #f8fafc;
    padding: 0.5rem 1rem;
    border-radius: 4px;
    border: 1px solid #d1d5db;
}

.webhook-config-section,
.webhook-params-section,
.webhook-setup-section,
.webhook-testing-section {
    margin-bottom: 2rem;
    padding: 1.5rem;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    width: 100% !important;
    max-width: none !important;
    box-sizing: border-box;
}

/* Override WordPress form table styles for webhook section */
.settings-section .form-table {
    width: 100% !important;
    max-width: none !important;
}

.settings-section .form-table th,
.settings-section .form-table td {
    width: 100% !important;
    max-width: none !important;
    display: block !important;
    padding: 0 !important;
    border: none !important;
    background: none !important;
}

.settings-section .form-table th {
    width: 100% !important;
    max-width: none !important;
    text-align: left !important;
    padding-bottom: 0.5rem !important;
}

/* Webhook form group full width */
.webhook-setup-guide .form-group {
    width: 100% !important;
    max-width: none !important;
    margin-bottom: 1rem;
}

.webhook-setup-guide .form-label {
    display: block;
    width: 100% !important;
    margin-bottom: 0.5rem;
}

.webhook-setup-guide .form-input {
    width: 100% !important;
    max-width: none !important;
    box-sizing: border-box;
}

/* Make notice boxes full width */
.warning-notice,
.success-notice {
    width: 100% !important;
    max-width: none !important;
    box-sizing: border-box;
    display: block !important;
    margin: 0.5rem 0 !important;
}

/* Warning Notice Styling - Orange Theme */
.warning-notice {
    background: #fef3c7 !important;
    border: 1px solid #f59e0b !important;
    color: #92400e !important;
    padding: 1rem 1.5rem !important;
    border-radius: 8px !important;
    margin: 1.5rem 0 !important;
    font-size: 0.95rem !important;
    line-height: 1.5 !important;
}

.warning-notice strong {
    color: #d97706 !important;
    font-weight: 600 !important;
}

.webhook-config-section h4,
.webhook-params-section h4,
.webhook-setup-section h4,
.webhook-testing-section h4 {
    font-size: 1.1rem;
    font-weight: 600;
    color: #1a202c;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.webhook-config-section h4 i,
.webhook-params-section h4 i,
.webhook-setup-section h4 i,
.webhook-testing-section h4 i {
    color: <?php echo esc_attr($primary_color); ?>;
}

/* Config Grid Alignment */
.config-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    align-items: start;
}

.config-item {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.config-item strong {
    font-weight: 600;
    color: #374151;
    margin-bottom: 0.5rem;
}

/* Webhook URL - White Background */
.webhook-url {
    background: white !important;
    color: #1a202c !important;
    padding: 0.75rem 1rem;
    border-radius: 6px;
    border: 1px solid #d1d5db;
    font-family: 'Courier New', monospace;
    font-size: 0.9rem;
    word-break: break-all;
    display: block;
    width: 100%;
    box-sizing: border-box;
}

/* Webhook Method */
.webhook-method {
    background: #f3f4f6;
    color: #374151;
    padding: 0.75rem 1rem;
    border-radius: 6px;
    border: 1px solid #d1d5db;
    font-family: 'Courier New', monospace;
    font-size: 0.9rem;
    display: inline-block;
    min-width: 80px;
    text-align: center;
}

.params-table table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 6px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.params-table th {
    background: #f3f4f6;
    padding: 0.75rem;
    text-align: left;
    font-weight: 600;
    color: #374151;
    border-bottom: 1px solid #e5e7eb;
}

.params-table td {
    padding: 0.75rem;
    border-bottom: 1px solid #f3f4f6;
    vertical-align: top;
}

.params-table code {
    background: #f3f4f6;
    padding: 0.25rem 0.5rem;
    border-radius: 3px;
    font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
    font-size: 0.85rem;
}

.setup-steps {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.step {
    display: flex;
    gap: 1rem;
    align-items: flex-start;
}

.step-number {
    background: <?php echo esc_attr($primary_color); ?>;
    color: white;
    width: 2rem;
    height: 2rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.9rem;
    flex-shrink: 0;
}

.step-content {
    flex: 1;
}

.step-content strong {
    display: block;
    margin-bottom: 0.5rem;
    color: #1f2937;
    font-size: 1rem;
}

.step-content p {
    margin: 0.5rem 0;
    color: #6b7280;
}

.step-content ul {
    margin: 0.5rem 0;
    padding-left: 1.5rem;
}

.step-content li {
    margin-bottom: 0.25rem;
    color: #6b7280;
}

.testing-info ol {
    padding-left: 1.5rem;
}

.testing-info li {
    margin-bottom: 0.5rem;
    color: #6b7280;
}

.testing-info code {
    background: #f3f4f6;
    padding: 0.25rem 0.5rem;
    border-radius: 3px;
    font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
    font-size: 0.85rem;
}

.info-notice {
    background: rgba(<?php 
        $hex = str_replace('#', '', $primary_color);
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        echo "$r, $g, $b";
    ?>, 0.1);
    border-left: 4px solid <?php echo esc_attr($primary_color); ?>;
    padding: 1rem;
    border-radius: 4px;
    margin-top: 1rem;
}

.info-notice strong {
    color: <?php echo esc_attr($primary_color); ?>;
}

.settings-form {
    display: grid;
    gap: 1.5rem;
}

.form-group {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 1rem;
    align-items: center;
    padding: 1rem;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    transition: all 0.3s ease;
}

.form-group:hover {
    background: #f1f5f9;
    border-color: <?php echo esc_attr($primary_color); ?>30;
}

.form-group input[type="checkbox"],
.form-input[type="checkbox"] {
    width: 20px;
    min-width: 20px;
    max-width: 20px;
    height: 20px;
    margin: 0 0.75rem 0 0;
    accent-color: <?php echo esc_attr($primary_color); ?>;
    vertical-align: middle;
    display: inline-block;
}

.form-group .form-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-label {
    font-weight: 600;
    color: #374151;
    font-size: 0.95rem;
}

.form-input {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    background: white;
}

.form-input:focus {
    outline: none;
    border-color: <?php echo esc_attr($primary_color); ?>;
    box-shadow: 0 0 0 3px <?php echo esc_attr($primary_color); ?>10;
}

.form-input[type="color"] {
    width: 60px;
    height: 40px;
    padding: 0;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

.form-select {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 0.9rem;
    transition: all 0.3s ease;
    background: white;
    cursor: pointer;
}

.form-select:focus {
    outline: none;
    border-color: <?php echo esc_attr($primary_color); ?>;
    box-shadow: 0 0 0 3px <?php echo esc_attr($primary_color); ?>10;
}

.form-help {
    font-size: 0.85rem;
    color: #6b7280;
    margin-top: 0.5rem;
    grid-column: 2;
}

.save-settings-btn {
    background: linear-gradient(135deg, <?php echo esc_attr($primary_color); ?> 0%, <?php echo esc_attr(adjust_brightness($primary_color, -20)); ?> 100%);
    color: white;
    border: none;
    padding: 1rem 2rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 1rem;
    margin-top: 2rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.save-settings-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px <?php echo esc_attr($primary_color); ?>40;
}

.test-connection-btn {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 6px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 0.9rem;
    margin-left: 1rem;
}

.test-connection-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
}

.color-picker-wrapper {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.color-picker {
    width: 60px;
    height: 40px;
    padding: 0;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

.color-hex-input {
    width: 120px;
    font-family: 'Courier New', monospace;
    font-size: 0.9rem;
    text-transform: uppercase;
}

.color-preview {
    width: 40px;
    height: 40px;
    border-radius: 6px;
    border: 2px solid #e2e8f0;
    background: <?php echo esc_attr($primary_color); ?>;
    flex-shrink: 0;
}

/* Enable Webhooks Card Spacing */
.form-group:has(input[name="zoho_properties_webhook_enabled"]) {
    margin-top: 2rem !important;
    margin-bottom: 2rem !important;
    padding: 1.5rem !important;
    background: #f8fafc !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 8px !important;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05) !important;
}

/* Responsive Design */
@media (max-width: 768px) {
    .zoho-settings-container {
        padding: 1rem;
    }
    
    .settings-title {
        font-size: 2rem;
    }
    
    .form-group {
        grid-template-columns: 1fr;
        gap: 0.5rem;
    }
    
    .form-help {
        grid-column: 1;
    }
}
</style>

<div class="zoho-settings-container">
    <!-- Settings Header -->
    <div class="settings-header">
        <h1 class="settings-title">ZOHO Properties Settings</h1>
        <p class="settings-subtitle">Configure your ZOHO integration and customize the plugin appearance</p>
    </div>

            <form method="post" action="options.php">
        <?php
        settings_fields('zoho_properties_settings');
        do_settings_sections('zoho_properties_settings');
        ?>
        
        <button type="submit" class="save-settings-btn">
            <i class="fas fa-save"></i> Save Settings
        </button>
    </form>
    
    <!-- Hidden Auto-Sync Settings (Disabled) -->
    <div style="display: none;">
        <?php
        // Hidden autosync settings - kept for future use but not visible
        $auto_sync_enabled = get_option('zoho_properties_auto_sync_enabled', '0');
        $auto_sync_interval = get_option('zoho_properties_auto_sync_interval', 'daily');
        ?>
        <input type="hidden" name="zoho_properties_auto_sync_enabled" value="<?php echo esc_attr($auto_sync_enabled); ?>">
        <input type="hidden" name="zoho_properties_auto_sync_interval" value="<?php echo esc_attr($auto_sync_interval); ?>">
    </div>
</div>

<!-- Font Awesome Backup -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />

<script>
jQuery(document).ready(function($) {
    // Color picker functionality
    $('.color-picker').on('change', function() {
        const color = $(this).val();
        $('.color-preview').css('background', color);
        $('#primary-color-hex').val(color.toUpperCase());
    });
    
    // Hex input functionality
    $('#primary-color-hex').on('input', function() {
        let value = $(this).val();
        
        // Ensure it starts with #
        if (value && !value.startsWith('#')) {
            value = '#' + value;
            $(this).val(value);
        }
        
        // Validate hex color format
        const hexRegex = /^#[0-9A-Fa-f]{6}$/;
        if (hexRegex.test(value)) {
            $('#primary-color-picker').val(value);
            $('.color-preview').css('background', value);
        }
    });
    
    // Handle form submission to sync the values
    $('form').on('submit', function() {
        const hexValue = $('#primary-color-hex').val();
        const pickerValue = $('#primary-color-picker').val();
        
        // Use the hex input value if it's valid, otherwise use the picker value
        if (hexValue && /^#[0-9A-Fa-f]{6}$/.test(hexValue)) {
            $('#primary-color-picker').val(hexValue);
        } else if (pickerValue) {
            $('#primary-color-hex').val(pickerValue.toUpperCase());
        }
    });
    
    // Test connection button
    $('.test-connection-btn').on('click', function(e) {
        e.preventDefault();
        const button = $(this);
        const originalText = button.html();
        
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Testing...');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'test_zoho_connection',
                nonce: '<?php echo wp_create_nonce('zoho_properties_admin_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('Success: ' + response.data);
                } else {
                    alert('Error: ' + response.data);
                }
                button.prop('disabled', false).html(originalText);
            },
            error: function() {
                alert('An error occurred while testing the connection.');
                button.prop('disabled', false).html(originalText);
            }
        });
    });
    
    // Webhook enable/disable functionality
    $('#webhook-enabled-checkbox').on('change', function() {
        const isChecked = $(this).is(':checked');
        const configSections = $('#webhook-config-sections');
        
        if (isChecked) {
            configSections.slideDown(300);
        } else {
            configSections.slideUp(300);
        }
    });
});
</script> 