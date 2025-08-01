<?php
/**
 * Admin functionality for ZOHO Properties Plugin
 */
class Zoho_Properties_Admin {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'init_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_test_zoho_connection', array($this, 'test_zoho_connection'));
        add_action('wp_ajax_sync_zoho_properties', array($this, 'sync_zoho_properties'));
        add_action('wp_ajax_test_webhook', array($this, 'test_webhook'));
        add_action('wp_ajax_register_webhook', array($this, 'register_webhook'));
        add_action('update_option_zoho_properties_auto_sync_enabled', array($this, 'handle_settings_update'));
        add_action('update_option_zoho_properties_auto_sync_interval', array($this, 'handle_settings_update'));
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'ZOHO Properties',
            'ZOHO Properties',
            'manage_options',
            'zoho-properties',
            array($this, 'admin_page'),
            'dashicons-building',
            30
        );
        
        add_submenu_page(
            'zoho-properties',
            'Settings',
            'Settings',
            'manage_options',
            'zoho-properties-settings',
            array($this, 'settings_page')
        );
    }
    
    public function init_settings() {
        register_setting('zoho_properties_settings', 'zoho_properties_client_id');
        register_setting('zoho_properties_settings', 'zoho_properties_client_secret');
        register_setting('zoho_properties_settings', 'zoho_properties_refresh_token');
        register_setting('zoho_properties_settings', 'zoho_properties_primary_color');
        register_setting('zoho_properties_settings', 'zoho_properties_sync_limit');
        register_setting('zoho_properties_settings', 'zoho_properties_auto_sync_enabled');
        register_setting('zoho_properties_settings', 'zoho_properties_auto_sync_interval');
        
        // Webhook Settings
        register_setting('zoho_properties_settings', 'zoho_properties_webhook_enabled');
        // register_setting('zoho_properties_settings', 'zoho_properties_webhook_url'); // HIDDEN
        // register_setting('zoho_properties_settings', 'zoho_properties_webhook_secret'); // HIDDEN
        
        // Contact Information Display Settings
        register_setting('zoho_properties_settings', 'zoho_properties_show_owner');
        register_setting('zoho_properties_settings', 'zoho_properties_show_phone');
        register_setting('zoho_properties_settings', 'zoho_properties_show_email');
        
        // Custom Contact Information Settings
        register_setting('zoho_properties_settings', 'zoho_properties_custom_owner');
        register_setting('zoho_properties_settings', 'zoho_properties_custom_phone');
        register_setting('zoho_properties_settings', 'zoho_properties_custom_email');
        
        // Page Customization Settings
        register_setting('zoho_properties_settings', 'zoho_properties_page_title');
        register_setting('zoho_properties_settings', 'zoho_properties_page_description');
        register_setting('zoho_properties_settings', 'zoho_properties_page_background_color');
        
        add_settings_section(
            'zoho_properties_api_section',
            '',
            array($this, 'api_section_callback'),
            'zoho_properties_settings'
        );
        
        add_settings_field(
            'zoho_properties_client_id',
            '',
            array($this, 'client_id_callback'),
            'zoho_properties_settings',
            'zoho_properties_api_section'
        );
        
        add_settings_field(
            'zoho_properties_client_secret',
            '',
            array($this, 'client_secret_callback'),
            'zoho_properties_settings',
            'zoho_properties_api_section'
        );
        
        add_settings_field(
            'zoho_properties_refresh_token',
            '',
            array($this, 'refresh_token_callback'),
            'zoho_properties_settings',
            'zoho_properties_api_section'
        );
        
        // Appearance Settings
        add_settings_section(
            'zoho_properties_appearance_section',
            '',
            array($this, 'appearance_section_callback'),
            'zoho_properties_settings'
        );
        
        add_settings_field(
            'zoho_properties_primary_color',
            '',
            array($this, 'primary_color_callback'),
            'zoho_properties_settings',
            'zoho_properties_appearance_section'
        );
        
        add_settings_section(
            'zoho_properties_sync_section',
            '',
            array($this, 'sync_section_callback'),
            'zoho_properties_settings'
        );
        
        add_settings_field(
            'zoho_properties_sync_limit',
            '',
            array($this, 'sync_limit_callback'),
            'zoho_properties_settings',
            'zoho_properties_sync_section'
        );
        
        // Auto-sync settings - RESTORED
        add_settings_field(
            'zoho_properties_auto_sync_enabled',
            'Enable Auto Sync',
            array($this, 'auto_sync_enabled_callback'),
            'zoho_properties_settings',
            'zoho_properties_sync_section'
        );
        
        add_settings_field(
            'zoho_properties_auto_sync_interval',
            'Auto Sync Interval',
            array($this, 'auto_sync_interval_callback'),
            'zoho_properties_settings',
            'zoho_properties_sync_section'
        );
        
        // Webhook Settings Section
        add_settings_section(
            'zoho_properties_webhook_section',
            '',
            array($this, 'webhook_section_callback'),
            'zoho_properties_settings'
        );
        
        // add_settings_field(
        //     'zoho_properties_webhook_enabled',
        //     '',
        //     array($this, 'webhook_enabled_callback'),
        //     'zoho_properties_settings',
        //     'zoho_properties_webhook_section'
        // );
        
        // add_settings_field(
        //     'zoho_properties_webhook_url',
        //     'Webhook URL',
        //     array($this, 'webhook_url_callback'),
        //     'zoho_properties_settings',
        //     'zoho_properties_webhook_section'
        // );
        
        // add_settings_field(
        //     'zoho_properties_webhook_secret',
        //     'Webhook Secret',
        //     array($this, 'webhook_secret_callback'),
        //     'zoho_properties_settings',
        //     'zoho_properties_webhook_section'
        // );
        
        // Contact Information Display Settings
        add_settings_section(
            'zoho_properties_contact_section',
            'Contact Information Display',
            array($this, 'contact_section_callback'),
            'zoho_properties_settings'
        );
        
        add_settings_field(
            'zoho_properties_show_owner',
            '',
            array($this, 'show_owner_callback'),
            'zoho_properties_settings',
            'zoho_properties_contact_section'
        );
        
        add_settings_field(
            'zoho_properties_show_phone',
            '',
            array($this, 'show_phone_callback'),
            'zoho_properties_settings',
            'zoho_properties_contact_section'
        );
        
        add_settings_field(
            'zoho_properties_show_email',
            '',
            array($this, 'show_email_callback'),
            'zoho_properties_settings',
            'zoho_properties_contact_section'
        );
        
        // Page Customization Settings
        add_settings_section(
            'zoho_properties_page_section',
            'Page Customization',
            array($this, 'page_section_callback'),
            'zoho_properties_settings'
        );
        
        add_settings_field(
            'zoho_properties_page_title',
            '',
            array($this, 'page_title_callback'),
            'zoho_properties_settings',
            'zoho_properties_page_section'
        );
        
        add_settings_field(
            'zoho_properties_page_description',
            '',
            array($this, 'page_description_callback'),
            'zoho_properties_settings',
            'zoho_properties_page_section'
        );
        
        add_settings_field(
            'zoho_properties_page_background_color',
            '',
            array($this, 'page_background_color_callback'),
            'zoho_properties_settings',
            'zoho_properties_page_section'
        );
    }
    
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'zoho-properties') !== false) {
            wp_enqueue_script(
                'zoho-properties-admin',
                ZOHO_PROPERTIES_PLUGIN_URL . 'assets/js/zoho-properties-admin.js',
                array('jquery'),
                ZOHO_PROPERTIES_PLUGIN_VERSION,
                true
            );
            
            wp_enqueue_style('wp-color-picker');
            wp_enqueue_script('wp-color-picker');
            
            wp_localize_script('zoho-properties-admin', 'zoho_properties_admin', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('zoho_properties_admin_nonce')
            ));
        }
    }
    
    public function admin_page() {
        include ZOHO_PROPERTIES_PLUGIN_PATH . 'templates/admin/dashboard.php';
    }
    
    public function settings_page() {
        include ZOHO_PROPERTIES_PLUGIN_PATH . 'templates/admin/settings.php';
    }
    
    public function api_section_callback() {
        echo '<div class="settings-section">';
        echo '<h3 class="section-header"><i class="fas fa-key"></i> ZOHO API Settings</h3>';
        echo '<p class="section-description">Configure your ZOHO API credentials. You can get these from your ZOHO Developer Console.</p>';
    }
    
    public function client_id_callback() {
        $value = get_option('zoho_properties_client_id');
        echo '<div class="form-group">';
        echo '<label class="form-label">Client ID</label>';
        echo '<input type="text" name="zoho_properties_client_id" value="' . esc_attr($value) . '" class="form-input" placeholder="Enter your ZOHO Client ID">';
        echo '<div class="form-help">Your ZOHO application Client ID from the Developer Console.</div>';
        echo '</div>';
    }
    
    public function client_secret_callback() {
        $value = get_option('zoho_properties_client_secret');
        echo '<div class="form-group">';
        echo '<label class="form-label">Client Secret</label>';
        echo '<input type="password" name="zoho_properties_client_secret" value="' . esc_attr($value) . '" class="form-input" placeholder="Enter your ZOHO Client Secret">';
        echo '<div class="form-help">Your ZOHO application Client Secret from the Developer Console.</div>';
        echo '</div>';
    }
    
    public function refresh_token_callback() {
        $value = get_option('zoho_properties_refresh_token');
        echo '<div class="form-group">';
        echo '<label class="form-label">Refresh Token</label>';
        echo '<input type="password" name="zoho_properties_refresh_token" value="' . esc_attr($value) . '" class="form-input" placeholder="Enter your ZOHO Refresh Token">';
        echo '<div class="form-help">You can generate a refresh token using the ZOHO OAuth flow.</div>';
        echo '</div>';
    }
    
    public function appearance_section_callback() {
        echo '</div><div class="settings-section">';
        echo '<h3 class="section-header"><i class="fas fa-palette"></i> Appearance Settings</h3>';
        echo '<p class="section-description">Customize the appearance of the plugin.</p>';
    }

    public function primary_color_callback() {
        $value = get_option('zoho_properties_primary_color', '#667eea');
        echo '<div class="form-group">';
        echo '<label class="form-label">Primary Color</label>';
        echo '<div class="color-picker-wrapper">';
        echo '<input type="color" name="zoho_properties_primary_color" value="' . esc_attr($value) . '" class="form-input color-picker" id="primary-color-picker">';
        echo '<input type="text" name="zoho_properties_primary_color_hex" value="' . esc_attr($value) . '" class="form-input color-hex-input" id="primary-color-hex" placeholder="#667eea" maxlength="7">';
        echo '<div class="color-preview"></div>';
        echo '</div>';
        echo '<div class="form-help">Choose a primary color for the plugin. You can use the color picker or enter a hex code (e.g., #667eea).</div>';
        echo '</div>';
    }
    
    public function sync_section_callback() {
        // HIDDEN: Auto sync functionality disabled - COMMENTED OUT FOR FUTURE USE
        /*
        echo '</div><div class="settings-section">';
        echo '<h3 class="section-header"><i class="fas fa-sync"></i> Sync Settings</h3>';
        echo '<p class="section-description">Configure automatic synchronization of properties from ZOHO CRM.</p>';
        */
        
        // Hidden version - always disabled
        echo '</div><div class="settings-section" style="display: none;">';
        echo '<h3 class="section-header"><i class="fas fa-sync"></i> Sync Settings</h3>';
        echo '<p class="section-description">Configure automatic synchronization of properties from ZOHO CRM.</p>';
    }

    public function sync_limit_callback() {
        // HIDDEN: Auto sync functionality disabled - COMMENTED OUT FOR FUTURE USE
        /*
        $value = get_option('zoho_properties_sync_limit', '100');
        echo '<div class="form-group">';
        echo '<label class="form-label">Sync Limit</label>';
        echo '<input type="number" name="zoho_properties_sync_limit" value="' . esc_attr($value) . '" class="form-input" min="1" max="1000">';
        echo '<div class="form-help">Maximum number of properties to sync at once. Recommended: 100-200 for optimal performance.</div>';
        echo '</div>';
        */
        
        // Hidden version - always disabled
        $value = get_option('zoho_properties_sync_limit', '100');
        echo '<div class="form-group" style="display: none;">';
        echo '<label class="form-label">Sync Limit</label>';
        echo '<input type="number" name="zoho_properties_sync_limit" value="' . esc_attr($value) . '" class="form-input" min="1" max="1000">';
        echo '<div class="form-help">Maximum number of properties to sync at once. Recommended: 100-200 for optimal performance.</div>';
        echo '</div>';
    }
    
    public function auto_sync_enabled_callback() {
        // HIDDEN: Auto sync functionality disabled - COMMENTED OUT FOR FUTURE USE
        /*
        $value = get_option('zoho_properties_auto_sync_enabled', '0');
        echo '<div class="form-group">';
        echo '<label class="form-label">Enable Auto Sync</label>';
        echo '<input type="checkbox" name="zoho_properties_auto_sync_enabled" value="1" ' . checked('1', $value, false) . ' class="form-input">';
        echo '<div class="form-help">Enable automatic syncing of properties from ZOHO.</div>';
        echo '</div>';
        */
        
        // Hidden version - always disabled
        $value = get_option('zoho_properties_auto_sync_enabled', '0');
        echo '<div class="form-group" style="display: none;">';
        echo '<label class="form-label">Enable Auto Sync</label>';
        echo '<input type="checkbox" name="zoho_properties_auto_sync_enabled" value="0" ' . checked('0', $value, false) . ' class="form-input">';
        echo '<div class="form-help">Enable automatic syncing of properties from ZOHO.</div>';
        echo '</div>';
    }
    
    public function auto_sync_interval_callback() {
        // HIDDEN: Auto sync functionality disabled - COMMENTED OUT FOR FUTURE USE
        /*
        $value = get_option('zoho_properties_auto_sync_interval', 'hourly');
        $intervals = array(
            'every_2_minutes' => 'Every 2 Minutes (Testing)',
            'hourly' => 'Every Hour',
            'twicedaily' => 'Twice Daily',
            'daily' => 'Daily',
            'weekly' => 'Weekly',
            'monthly' => 'Monthly'
        );
        echo '<div class="form-group">';
        echo '<label class="form-label">Auto Sync Interval</label>';
        echo '<select name="zoho_properties_auto_sync_interval" class="form-select">';
        foreach ($intervals as $key => $label) {
            echo '<option value="' . esc_attr($key) . '" ' . selected($key, $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '<div class="form-help">Choose how often to automatically sync properties.</div>';
        echo '</div>';
        */
        
        // Hidden version - always disabled
        $value = get_option('zoho_properties_auto_sync_interval', 'hourly');
        $intervals = array(
            'every_2_minutes' => 'Every 2 Minutes (Testing)',
            'hourly' => 'Every Hour',
            'twicedaily' => 'Twice Daily',
            'daily' => 'Daily',
            'weekly' => 'Weekly',
            'monthly' => 'Monthly'
        );
        echo '<div class="form-group" style="display: none;">';
        echo '<label class="form-label">Auto Sync Interval</label>';
        echo '<select name="zoho_properties_auto_sync_interval" class="form-select">';
        foreach ($intervals as $key => $label) {
            echo '<option value="' . esc_attr($key) . '" ' . selected($key, $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
        echo '<div class="form-help">Choose how often to automatically sync properties.</div>';
        echo '</div>';
    }
    
    public function webhook_section_callback() {
        echo '</div><div class="settings-section">';
        echo '<h3 class="section-header"><i class="fas fa-bell"></i> Webhook Settings</h3>';
        echo '<p class="section-description">Configure webhooks to receive real-time updates when properties are modified in ZOHO CRM.</p>';
        
        // Info notice after heading
        echo '<div class="info-notice"><strong>Info:</strong> Webhooks provide instant updates when property update in ZOHO, keeping your website data current.</div>';
        
        // Enable Webhooks checkbox
        $enabled = get_option('zoho_properties_webhook_enabled', false);
        echo '<div class="form-group">';
        echo '<label class="form-label">Enable Webhooks</label>';
        echo '<input type="checkbox" name="zoho_properties_webhook_enabled" value="1" ' . checked(1, $enabled, false) . ' class="form-input" id="webhook-enabled-checkbox">';
        echo '</div>';
        
        // Webhook Configuration Details - Only show if enabled
        $webhook_url = Zoho_Webhook_Handler::get_webhook_url();
        echo '<div class="webhook-setup-guide" id="webhook-config-sections" style="display: ' . ($enabled ? 'block' : 'none') . ';">';
        
        // Configuration Details
        echo '<div class="webhook-config-section">';
        echo '<h4><i class="fas fa-cog"></i> Webhook Configuration</h4>';
        echo '<div class="params-table">';
        echo '<table>';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Parameter</th>';
        echo '<th>Value</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        echo '<tr>';
        echo '<td><code>Webhook URL</code></td>';
        echo '<td><code>' . esc_html($webhook_url) . '</code></td>';
        echo '</tr>';
        echo '<tr>';
        echo '<td><code>HTTP Method</code></td>';
        echo '<td><code>GET</code></td>';
        echo '</tr>';
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        echo '</div>';
        
        // Required Parameters
        echo '<div class="webhook-params-section">';
        echo '<h4><i class="fas fa-list"></i> Required Parameters</h4>';
        echo '<div class="params-table">';
        echo '<table>';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Parameter</th>';
        echo '<th>Type</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        echo '<tr>';
        echo '<td><code>Deal_ID</code></td>';
        echo '<td>String</td>';
        echo '</tr>';
        echo '<tr>';
        echo '<td><code>Stage</code></td>';
        echo '<td>String</td>';
        echo '</tr>';
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        echo '</div>';
        
        // Setup Instructions
        echo '<div class="webhook-setup-section">';
        echo '<h4><i class="fas fa-tools"></i> Setup Instructions</h4>';
        echo '<div class="setup-steps">';
        echo '<div class="step">';
        echo '<span class="step-number">1</span>';
        echo '<div class="step-content">';
        echo '<strong>Log into Zoho CRM</strong>';
        echo '<p>Access your Zoho CRM account with administrator privileges.</p>';
        echo '</div>';
        echo '</div>';
        
        echo '<div class="step">';
        echo '<span class="step-number">2</span>';
        echo '<div class="step-content">';
        echo '<strong>Navigate to Setup</strong>';
        echo '<p>Go to Setup → Developer Space → Webhooks</p>';
        echo '</div>';
        echo '</div>';
        
        echo '<div class="step">';
        echo '<span class="step-number">3</span>';
        echo '<div class="step-content">';
        echo '<strong>Create New Webhook</strong>';
        echo '<p>Click "Create Webhook" and fill in the following details:</p>';
        echo '<ul>';
        echo '<li><strong>Name:</strong> Property Status Updates</li>';
        echo '<li><strong>Description:</strong> Webhook for property status changes</li>';
        echo '<li><strong>Method:</strong> GET</li>';
        echo '<li><strong>URL:</strong> Copy the webhook URL above</li>';
        echo '<li><strong>Authorization Type:</strong> General</li>';
        echo '<li><strong>Module:</strong> Deals</li>';
        echo '</ul>';
        echo '</div>';
        echo '</div>';
        
        echo '<div class="step">';
        echo '<span class="step-number">4</span>';
        echo '<div class="step-content">';
        echo '<strong>Save and Test</strong>';
        echo '<p>Click "Save" to create the webhook, then test it by changing a property stage in Zoho.</p>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        
        // Testing Information
        echo '<div class="webhook-testing-section">';
        echo '<h4><i class="fas fa-vial"></i> Testing Your Webhook</h4>';
        echo '<div class="testing-info">';
        echo '<p><strong>To test your webhook:</strong></p>';
        echo '<ol>';
        echo '<li>Change a property stage in Zoho CRM</li>';
        echo '<li>Check the webhook logs at: <code>/wp-content/zoho-webhook.log</code></li>';
        echo '<li>Verify the property updates on your website</li>';
        echo '</ol>';
        echo '</div>';
        echo '</div>';
        
        echo '</div>'; // End webhook-setup-guide
        
    }
    
    public function webhook_enabled_callback() {
        $enabled = get_option('zoho_properties_webhook_enabled', false);
        echo '<div class="form-group">';
        echo '<label class="form-label">Enable Webhooks</label>';
        echo '<input type="checkbox" name="zoho_properties_webhook_enabled" value="1" ' . checked(1, $enabled, false) . ' class="form-input">';
        echo '</div>';
    }
    
    public function webhook_url_callback() {
        $url = get_option('zoho_properties_webhook_url', Zoho_Webhook_Handler::get_webhook_url());
        echo '<div class="form-group">';
        echo '<label class="form-label">Webhook URL</label>';
        echo '<input type="url" name="zoho_properties_webhook_url" value="' . esc_attr($url) . '" class="form-input" style="width: 100%;" />';
        echo '<div class="form-help">The URL where ZOHO will send webhook notifications. Copy this URL to your ZOHO webhook configuration.</div>';
        echo '</div>';
    }
    
    public function webhook_secret_callback() {
        $secret = get_option('zoho_properties_webhook_secret', '');
        if (empty($secret)) {
            $secret = wp_generate_password(32, false);
            update_option('zoho_properties_webhook_secret', $secret);
        }
        echo '<div class="form-group">';
        echo '<label class="form-label">Webhook Secret</label>';
        echo '<input type="text" name="zoho_properties_webhook_secret" value="' . esc_attr($secret) . '" class="form-input" style="width: 100%;" readonly />';
        echo '<div class="form-help">Secret key for webhook verification. Keep this secure and use it in your ZOHO webhook configuration.</div>';
        echo '</div>';
    }
    

    

    
    public function contact_section_callback() {
        echo '<p>Control which contact information is displayed on property detail pages. Only enabled fields with actual data will be shown.</p>';
    }
    
    public function show_owner_callback() {
        $show_value = get_option('zoho_properties_show_owner', false);
        $custom_value = get_option('zoho_properties_custom_owner', '');
        echo '<div class="form-group">';
        echo '<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 5px;">';
        echo '<input type="checkbox" name="zoho_properties_show_owner" value="1" ' . checked(1, $show_value, false) . ' style="margin: 0;" />';
        echo '<label style="margin: 0; font-weight: bold;">Show Property Owner</label>';
        echo '</div>';
        echo '<input type="text" name="zoho_properties_custom_owner" value="' . esc_attr($custom_value) . '" class="form-input" placeholder="Enter property owner name" style="margin-top: 5px;" />';
        echo '<div class="form-help">Check to show property owner info. Add custom value to display on all properties, or leave empty to use Zoho data.</div>';
        echo '</div>';
    }
    
    public function show_phone_callback() {
        $show_value = get_option('zoho_properties_show_phone', false);
        $custom_value = get_option('zoho_properties_custom_phone', '');
        echo '<div class="form-group">';
        echo '<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 5px;">';
        echo '<input type="checkbox" name="zoho_properties_show_phone" value="1" ' . checked(1, $show_value, false) . ' style="margin: 0;" />';
        echo '<label style="margin: 0; font-weight: bold;">Show Contact Phone</label>';
        echo '</div>';
        echo '<input type="text" name="zoho_properties_custom_phone" value="' . esc_attr($custom_value) . '" class="form-input" placeholder="Enter contact phone number" style="margin-top: 5px;" />';
        echo '<div class="form-help">Check to show contact phone info. Add custom value to display on all properties, or leave empty to use Zoho data.</div>';
        echo '</div>';
    }
    
    public function show_email_callback() {
        $show_value = get_option('zoho_properties_show_email', false);
        $custom_value = get_option('zoho_properties_custom_email', '');
        echo '<div class="form-group">';
        echo '<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 5px;">';
        echo '<input type="checkbox" name="zoho_properties_show_email" value="1" ' . checked(1, $show_value, false) . ' style="margin: 0;" />';
        echo '<label style="margin: 0; font-weight: bold;">Show Contact Email</label>';
        echo '</div>';
        echo '<input type="email" name="zoho_properties_custom_email" value="' . esc_attr($custom_value) . '" class="form-input" placeholder="Enter contact email address" style="margin-top: 5px;" />';
        echo '<div class="form-help">Check to show contact email info. Add custom value to display on all properties, or leave empty to use Zoho data.</div>';
        echo '</div>';
    }
    
    public function page_section_callback() {
        echo '<p>Customize the appearance of your properties page. Leave fields empty to use default values.</p>';
    }
    
    public function page_title_callback() {
        $value = get_option('zoho_properties_page_title', '');
        echo '<div class="form-group">';
        echo '<label class="form-label">Page Title</label>';
        echo '<input type="text" name="zoho_properties_page_title" value="' . esc_attr($value) . '" class="form-input" placeholder="Our Properties" />';
        echo '<div class="form-help">Custom title for the properties page. Leave empty for default "Our Properties".</div>';
        echo '</div>';
    }
    
    public function page_description_callback() {
        $value = get_option('zoho_properties_page_description', '');
        echo '<div class="form-group">';
        echo '<label class="form-label">Page Description</label>';
        echo '<textarea name="zoho_properties_page_description" class="form-input" placeholder="Discover amazing investment opportunities" rows="3">' . esc_textarea($value) . '</textarea>';
        echo '<div class="form-help">Custom description for the properties page. Leave empty for default description.</div>';
        echo '</div>';
    }
    
    public function page_background_color_callback() {
        $value = get_option('zoho_properties_page_background_color', '');
        echo '<div class="form-group">';
        echo '<label class="form-label">Background Color</label>';
        echo '<input type="color" name="zoho_properties_page_background_color" value="' . esc_attr($value) . '" class="form-input" style="width: 60px; height: 40px; padding: 0;" />';
        echo '<div class="form-help">Choose a background color for the properties page. Leave empty for default white background.</div>';
        echo '</div>';
    }
    
    public function handle_settings_update() {
        // Reschedule auto-sync when settings are updated
        $auto_sync_enabled = get_option('zoho_properties_auto_sync_enabled', '0');
        $auto_sync_interval = get_option('zoho_properties_auto_sync_interval', 'daily');
        
        // Clear existing schedule
        wp_clear_scheduled_hook('zoho_properties_auto_sync');
        
        if ($auto_sync_enabled == '1') {
            // Schedule new auto-sync
            wp_schedule_event(time(), $auto_sync_interval, 'zoho_properties_auto_sync');
        }
    }
    
    public function get_auto_sync_status() {
        $auto_sync_enabled = get_option('zoho_properties_auto_sync_enabled', '0');
        $auto_sync_interval = get_option('zoho_properties_auto_sync_interval', 'daily');
        $saved_stages = get_option('zoho_properties_stage_filter', []);
        
        if (!is_array($saved_stages)) $saved_stages = [$saved_stages];
        $has_filters = !empty($saved_stages) && !(count($saved_stages) === 1 && $saved_stages[0] === '');
        
        $status = array(
            'enabled' => $auto_sync_enabled == '1',
            'interval' => $auto_sync_interval,
            'has_filters' => $has_filters,
            'next_run' => wp_next_scheduled('zoho_properties_auto_sync'),
            'can_run' => $auto_sync_enabled == '1' && $has_filters
        );
        
        return $status;
    }
    
    public function test_zoho_connection() {
        check_ajax_referer('zoho_properties_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        $api = new Zoho_API();
        $result = $api->test_connection();
        
        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }
        
        wp_send_json_success('Connection successful!');
    }
    
    public function sync_zoho_properties() {
        check_ajax_referer('zoho_properties_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        try {
            $api = new Zoho_API();
            
            // Get all properties with pagination
            $properties = $api->get_properties();
            
            if (isset($properties['error']) && $properties['error']) {
                wp_send_json_error('Zoho API error. HTTP code: ' . $properties['code'] . ' Raw body: ' . htmlentities($properties['body']));
            }
            
            if (empty($properties)) {
                wp_send_json_error('No properties found in ZOHO Deals with the selected stage filters.');
            }
            
            global $wpdb;
            $table_name = $wpdb->prefix . 'zoho_properties';
            
            $synced_count = 0;
            $updated_count = 0;
            $total_properties = count($properties);
            
            foreach ($properties as $property) {
                $existing = $wpdb->get_row($wpdb->prepare(
                    "SELECT id FROM $table_name WHERE property_id = %s",
                    $property['property_id']
                ));
                
                // Clean up old images if property exists
                if ($existing) {
                    $api = new Zoho_API();
                    $api->cleanup_property_images($property['property_id']);
                }
                
                // Convert attachments array to JSON for storage
                $attachments_json = null;
                if (isset($property['attachments']) && is_array($property['attachments'])) {
                    $attachments_json = json_encode($property['attachments']);
                }
                
                $data = array(
                    'property_id' => $property['property_id'],
                    'deal_name' => $property['deal_name'],
                    'deal_owner' => $property['deal_owner'],
                    'stage' => $property['stage'],
                    'title_coordinator' => $property['title_coordinator'],
                    'property_address' => $property['property_address'],
                    'property_city' => $property['property_city'],
                    'property_state' => $property['property_state'],
                    'property_zip' => $property['property_zip'],
                    'property_owner' => $property['property_owner'],
                    'phone_number' => $property['phone_number'],
                    'net_to_seller_or_total' => $property['net_to_seller_or_total'],
                    'wholesale_listing_price' => $property['wholesale_listing_price'],
                    'max_offer' => $property['max_offer'],
                    'amount' => $property['amount'],
                    'description' => $property['description'],
                    'features' => $property['features'],
                    'email' => $property['email'],
                    'website' => $property['website'],
                    'bedrooms' => $property['bedrooms'],
                    'bathrooms' => $property['bathrooms'],
                    'square_feet' => $property['square_feet'],
                    'decedent_notes' => $property['decedent_notes'],
                    'attachments' => $attachments_json,
                    'updated_at' => current_time('mysql')
                );
                
                if ($existing) {
                    $wpdb->update($table_name, $data, array('property_id' => $property['property_id']));
                    $updated_count++;
                } else {
                    $data['created_at'] = current_time('mysql');
                    $wpdb->insert($table_name, $data);
                    $synced_count++;
                }
            }
            
            $message = sprintf(
                'Sync completed! Found %d properties in ZOHO. Added %d new properties, updated %d existing properties.',
                $total_properties,
                $synced_count,
                $updated_count
            );
            
            wp_send_json_success(array(
                'message' => $message,
                'count' => $total_properties,
                'synced' => $synced_count,
                'updated' => $updated_count
            ));
            
        } catch (Exception $e) {
            wp_send_json_error('Sync failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Test webhook functionality
     */
    public function test_webhook() {
        check_ajax_referer('zoho_properties_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        try {
            $webhook_handler = new Zoho_Webhook_Handler();
            $result = $webhook_handler->test_webhook();
            
            if ($result['success']) {
                wp_send_json_success('Webhook test successful: ' . $result['message']);
            } else {
                wp_send_json_error('Webhook test failed: ' . $result['message']);
            }
        } catch (Exception $e) {
            wp_send_json_error('Webhook test failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Register webhook with Zoho
     */
    public function register_webhook() {
        check_ajax_referer('zoho_properties_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        try {
            $webhook_url = get_option('zoho_properties_webhook_url', Zoho_Webhook_Handler::get_webhook_url());
            $webhook_secret = get_option('zoho_properties_webhook_secret', '');
            
            if (empty($webhook_secret)) {
                $webhook_secret = wp_generate_password(32, false);
                update_option('zoho_properties_webhook_secret', $webhook_secret);
            }
            
            // Since Zoho's webhook API might not be available through the standard API,
            // we'll provide instructions for manual setup
            $setup_instructions = array(
                'webhook_url' => $webhook_url,
                'webhook_secret' => $webhook_secret,
                'instructions' => array(
                    '1. Log into your Zoho CRM',
                    '2. Go to Setup → Developer Space → Webhooks',
                    '3. Click "Create Webhook"',
                    '4. Fill in the details:',
                    '   - Name: Property Status Updates',
                    '   - Description: Webhook for property status changes',
                    '   - Method: POST',
                    '   - URL: ' . $webhook_url,
                    '   - Authorization Type: General',
                    '   - Module: Deals',
                    '   - Events: Create and Update (checked)',
                    '5. Click "Save" to create the webhook'
                )
            );
            
            wp_send_json_success(array(
                'message' => 'Webhook setup instructions generated',
                'setup_data' => $setup_instructions
            ));
            
        } catch (Exception $e) {
            wp_send_json_error('Webhook setup failed: ' . $e->getMessage());
        }
    }
}

// Initialize admin class
new Zoho_Properties_Admin(); 