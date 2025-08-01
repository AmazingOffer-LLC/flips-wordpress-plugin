<?php
/**
 * Main plugin class
 */
class Zoho_Properties {
    
    public function __construct() {
        // Constructor
    }
    
    public function init() {
        // Initialize the plugin
        add_action('init', array($this, 'init_hooks'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_shortcode('zoho_properties', array($this, 'properties_shortcode'));
        add_shortcode('zoho_property', array($this, 'single_property_shortcode'));
    }
    
    public function init_hooks() {
        // Initialize hooks
        add_action('wp_ajax_fetch_zoho_properties', array($this, 'ajax_fetch_properties'));
        add_action('wp_ajax_nopriv_fetch_zoho_properties', array($this, 'ajax_fetch_properties'));
        add_action('wp_ajax_clear_zoho_properties', array($this, 'ajax_clear_properties'));
        
        // Add rewrite rules for property pages
        add_action('init', array($this, 'add_rewrite_rules'));
        add_action('template_redirect', array($this, 'property_template_redirect'));
        add_action('template_redirect', array($this, 'handle_property_detail_page'));
        add_filter('query_vars', array($this, 'add_query_vars'));
        
        // Auto-sync functionality
        add_action('init', array($this, 'setup_auto_sync'));
        add_action('zoho_properties_auto_sync', array($this, 'perform_auto_sync'));
        
        // Add custom cron intervals
        add_filter('cron_schedules', array($this, 'add_custom_cron_intervals'));
    }
    
    public function enqueue_scripts() {
        // Enqueue Font Awesome
        wp_enqueue_style(
            'font-awesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css',
            array(),
            '6.0.0'
        );
        
        // Enqueue CSS and JS files
        wp_enqueue_style(
            'zoho-properties-style',
            ZOHO_PROPERTIES_PLUGIN_URL . 'assets/css/zoho-properties.css',
            array(),
            ZOHO_PROPERTIES_PLUGIN_VERSION
        );
        
        wp_enqueue_script(
            'zoho-properties-script',
            ZOHO_PROPERTIES_PLUGIN_URL . 'assets/js/zoho-properties.js',
            array('jquery'),
            ZOHO_PROPERTIES_PLUGIN_VERSION,
            true
        );
        
        wp_localize_script('zoho-properties-script', 'zoho_properties_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('zoho_properties_nonce')
        ));
        
        // Add inline CSS as fallback
        wp_add_inline_style('zoho-properties-style', $this->get_inline_css());
    }
    
    private function get_inline_css() {
        return '
        /* Modern Single Property Page Styles - Inline Fallback */
        .single-property-page-modern {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            line-height: 1.6;
            color: #2d3748;
        }
        
        .property-hero-section {
            position: relative;
            height: 60vh;
            min-height: 400px;
            overflow: hidden;
            border-radius: 0 0 20px 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .hero-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .hero-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: brightness(0.7);
        }
        
        .hero-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-size: 1.2rem;
        }
        
        .hero-placeholder i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.8;
        }
        
        .hero-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0, 0, 0, 0.8));
            padding: 3rem 0 2rem;
            color: white;
        }
        
        .hero-title {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .hero-location {
            font-size: 1.2rem;
            opacity: 0.9;
            margin: 0;
        }
        
        .hero-location i {
            margin-right: 0.5rem;
            color: #fbbf24;
        }
        
        .hero-price-card {
            background: rgba(255, 255, 255, 0.95);
            color: #2d3748;
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        
        .price-label {
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #718096;
            margin-bottom: 0.5rem;
        }
        
        .price-amount {
            font-size: 2rem;
            font-weight: 700;
            color: #2d3748;
        }
        
        .property-details-section {
            margin: 3rem 0;
        }
        
        .detail-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
        }
        
        .detail-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
        }
        
        .card-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1.5rem;
            flex-shrink: 0;
        }
        
        .card-icon i {
            font-size: 1.5rem;
            color: white;
        }
        
        .card-content h4 {
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #718096;
            margin-bottom: 0.5rem;
        }
        
        .card-content p {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2d3748;
            margin: 0;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-active {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .status-not-interested {
            background: #fed7d7;
            color: #742a2a;
        }
        
        .description-section,
        .notes-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
        }
        
        .section-header {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .section-header h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #2d3748;
            margin: 0;
        }
        
        .section-header i {
            color: #667eea;
            margin-right: 0.5rem;
        }
        
        .description-content,
        .notes-content {
            font-size: 1.1rem;
            line-height: 1.7;
            color: #4a5568;
        }
        
        .summary-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            position: sticky;
            top: 2rem;
        }
        
        .summary-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            text-align: center;
        }
        
        .summary-card .card-header h4 {
            margin: 0;
            font-size: 1.3rem;
            font-weight: 700;
        }
        
        .summary-card .card-header i {
            margin-right: 0.5rem;
        }
        
        .summary-card .card-body {
            padding: 2rem;
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .summary-item:last-child {
            border-bottom: none;
        }
        
        .summary-item.highlight {
            background: #f7fafc;
            margin: 0 -2rem;
            padding: 1rem 2rem;
        }
        
        .summary-label {
            font-size: 0.9rem;
            font-weight: 600;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .summary-value {
            font-size: 1rem;
            font-weight: 600;
            color: #2d3748;
            text-align: right;
        }
        
        .price-highlight {
            color: #38a169;
            font-size: 1.2rem;
            font-weight: 700;
        }
        
        .arv-highlight {
            color: #3182ce;
            font-size: 1.2rem;
            font-weight: 700;
        }
        
        .back-button-section {
            margin-top: 2rem;
            text-align: center;
        }
        
        .back-button-section .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 12px;
            padding: 1rem 2rem;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            color: white;
            text-decoration: none;
            display: inline-block;
        }
        
        .back-button-section .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
            color: white;
            text-decoration: none;
        }
        
        .back-button-section .btn i {
            margin-right: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .property-hero-section {
                height: 50vh;
                min-height: 300px;
            }
            
            .hero-title {
                font-size: 2rem;
            }
            
            .hero-location {
                font-size: 1rem;
            }
            
            .hero-price-card {
                margin-top: 1rem;
            }
            
            .detail-card {
                padding: 1.5rem;
                margin-bottom: 1rem;
            }
            
            .card-icon {
                width: 50px;
                height: 50px;
                margin-right: 1rem;
            }
            
            .card-icon i {
                font-size: 1.2rem;
            }
            
            .summary-card {
                position: static;
                margin-top: 2rem;
            }
            
            .description-section,
            .notes-section {
                padding: 1.5rem;
            }
        }
        
        @media (max-width: 576px) {
            .hero-title {
                font-size: 1.5rem;
            }
            
            .detail-card {
                flex-direction: column;
                text-align: center;
            }
            
            .card-icon {
                margin-right: 0;
                margin-bottom: 1rem;
            }
            
            .summary-item {
                flex-direction: column;
                text-align: center;
                gap: 0.5rem;
            }
            
            .summary-value {
                text-align: center;
            }
        }
        ';
    }
    
    public function properties_shortcode($atts) {
        $atts = shortcode_atts(array(
            'limit' => 12,
            'type' => '',
            'location' => '',
            'price_min' => '',
            'price_max' => ''
        ), $atts);
        
        // Get current page for pagination
        $current_page = max(1, isset($_GET['paged']) ? intval($_GET['paged']) : 1);
        
        ob_start();
        
        // Pass the current page to the template
        global $zoho_properties_current_page;
        $zoho_properties_current_page = $current_page;
        
        include ZOHO_PROPERTIES_PLUGIN_PATH . 'templates/properties-grid.php';
        return ob_get_clean();
    }
    
    public function single_property_shortcode($atts) {
        $atts = shortcode_atts(array(
            'id' => '',
            'property_id' => ''
        ), $atts);
        
        // Get property_id from URL if not provided in shortcode
        if (empty($atts['property_id'])) {
            $atts['property_id'] = isset($_GET['property_id']) ? $_GET['property_id'] : '';
        }
        
        if (empty($atts['property_id'])) {
            return '<div class="alert alert-danger">Property ID is required.</div>';
        }
        
        // Fetch property from database
        global $wpdb;
        $table_name = $wpdb->prefix . 'zoho_properties';
        $property = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE property_id = %s",
            $atts['property_id']
        ));
        
        if (!$property) {
            return '<div class="alert alert-danger">Property not found.</div>';
        }
        
        ob_start();
        include ZOHO_PROPERTIES_PLUGIN_PATH . 'templates/single-property.php';
        return ob_get_clean();
    }
    
    public function ajax_fetch_properties() {
        check_ajax_referer('zoho_properties_nonce', 'nonce');
        
        $api = new Zoho_API();
        $properties = $api->get_properties();
        
        if (is_wp_error($properties)) {
            wp_send_json_error($properties->get_error_message());
        }
        
        wp_send_json_success($properties);
    }
    
    public function ajax_clear_properties() {
        check_ajax_referer('zoho_properties_admin_nonce', 'nonce');
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'zoho_properties';
        
        $result = $wpdb->query("TRUNCATE TABLE $table_name");
        
        if ($result !== false) {
            wp_send_json_success(array(
                'message' => 'All properties data has been cleared successfully.',
                'count' => 0
            ));
        } else {
            wp_send_json_error('Failed to clear properties data.');
        }
    }
    
    public function get_properties_from_db($args = array()) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'zoho_properties';
        $where_clauses = array();
        $where_values = array();
        if (!empty($args['type'])) {
            $where_clauses[] = 'property_type = %s';
            $where_values[] = $args['type'];
        }
        if (!empty($args['location'])) {
            $where_clauses[] = 'location LIKE %s';
            $where_values[] = '%' . $wpdb->esc_like($args['location']) . '%';
        }
        if (!empty($args['price_min'])) {
            $where_clauses[] = 'price >= %f';
            $where_values[] = floatval($args['price_min']);
        }
        if (!empty($args['price_max'])) {
            $where_clauses[] = 'price <= %f';
            $where_values[] = floatval($args['price_max']);
        }
        $where_sql = '';
        if (!empty($where_clauses)) {
            $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
        }
        $limit = isset($args['limit']) ? intval($args['limit']) : 12;
        $sql = $wpdb->prepare(
            "SELECT * FROM $table_name $where_sql ORDER BY created_at DESC LIMIT %d",
            array_merge($where_values, array($limit))
        );
        
        // Debug: Show the SQL query and results
        $results = $wpdb->get_results($sql);
        
        // Show debug info if no results
        if (empty($results)) {
            // Do not echo any debug info to the front-end
        }
        
        return $results;
    }
    
    // Add missing methods to prevent fatal errors
    public function add_rewrite_rules() {
        // Add rewrite rules for property pages
        add_rewrite_rule(
            'property/([^/]+)/?$',
            'index.php?property_id=$matches[1]',
            'top'
        );
    }
    
    public function property_template_redirect() {
        // Handle property template redirect
        global $wp_query;
        
        if (isset($wp_query->query_vars['property_id'])) {
            // Load property template
            include ZOHO_PROPERTIES_PLUGIN_PATH . 'templates/property-detail-page.php';
            exit;
        }
    }
    
    public function add_query_vars($vars) {
        // Add custom query vars
        $vars[] = 'property_id';
        return $vars;
    }
    
    public function handle_property_detail_page() {
        // Check if we're on the property detail page
        if (is_page('property-detail') || (isset($_GET['property_id']) && !is_admin())) {
            // Load the property detail template
            include ZOHO_PROPERTIES_PLUGIN_PATH . 'templates/property-detail-page.php';
            exit;
        }
    }
    
    public function setup_auto_sync() {
        // HIDDEN: Auto sync functionality disabled - COMMENTED OUT FOR FUTURE USE
        /*
        $auto_sync_enabled = get_option('zoho_properties_auto_sync_enabled', '0');
        $auto_sync_interval = get_option('zoho_properties_auto_sync_interval', 'daily');
        
        // Clear existing schedule
        wp_clear_scheduled_hook('zoho_properties_auto_sync');
        
        if ($auto_sync_enabled == '1') {
            // Schedule the auto-sync based on settings
            if (!wp_next_scheduled('zoho_properties_auto_sync')) {
                wp_schedule_event(time(), $auto_sync_interval, 'zoho_properties_auto_sync');
            }
        }
        */
        
        // DISABLED: Auto sync functionality is hidden and disabled
        $auto_sync_enabled = get_option('zoho_properties_auto_sync_enabled', '0');
        $auto_sync_interval = get_option('zoho_properties_auto_sync_interval', 'daily');
        
        // Clear existing schedule - always disable autosync
        wp_clear_scheduled_hook('zoho_properties_auto_sync');
        
        // Force disable autosync regardless of settings
        update_option('zoho_properties_auto_sync_enabled', '0');
        
        // Do not schedule any autosync events
    }

    public function perform_auto_sync() {
        // HIDDEN: Auto sync functionality disabled - COMMENTED OUT FOR FUTURE USE
        /*
        // Use a single log file for all auto sync runs
        $log_file = WP_CONTENT_DIR . '/zoho-auto-sync.log';
        $this->log_auto_sync($log_file, '=== AUTO SYNC STARTED: ' . date('Y-m-d H:i:s') . ' ===');
        
        // Check if auto-sync is still enabled
        $auto_sync_enabled = get_option('zoho_properties_auto_sync_enabled', '0');
        if ($auto_sync_enabled != '1') {
            $this->log_auto_sync($log_file, 'Auto-sync is disabled. Exiting.');
            return;
        }
        
        $this->log_auto_sync($log_file, 'Auto-sync is enabled. Starting sync process...');
        
        try {
            $api = new Zoho_API();
            $this->log_auto_sync($log_file, 'Zoho API initialized. Fetching properties...');
            
            // Set a timeout for the API call
            set_time_limit(300); // 5 minutes timeout
            
            $properties = $api->get_properties();
            
            $this->log_auto_sync($log_file, 'API call completed. Checking response...');
            
            if (isset($properties['error']) && $properties['error']) {
                $this->log_auto_sync($log_file, 'ERROR: Zoho API error - ' . $properties['body']);
                error_log('Zoho Properties Auto-Sync Error: ' . $properties['body']);
                return;
            }
            
            if (empty($properties)) {
                $this->log_auto_sync($log_file, 'WARNING: No properties found to sync');
                error_log('Zoho Properties Auto-Sync: No properties found to sync with selected stage filters');
                return;
            }
            
            $this->log_auto_sync($log_file, 'Found ' . count($properties) . ' properties to process');
            
            global $wpdb;
            $table_name = $wpdb->prefix . 'zoho_properties';
            
            $synced_count = 0;
            $updated_count = 0;
            $image_processed_count = 0;
            $image_error_count = 0;
            
            foreach ($properties as $index => $property) {
                $this->log_auto_sync($log_file, 'Processing property ' . ($index + 1) . '/' . count($properties) . ': ' . $property['deal_name'] . ' (ID: ' . $property['property_id'] . ')');
                
                $existing = $wpdb->get_row($wpdb->prepare(
                    "SELECT id FROM $table_name WHERE property_id = %s",
                    $property['property_id']
                ));
                
                $has_new_images = false;
                $attachments_json = null;
                
                // Process attachments/images
                if (isset($property['attachments']) && is_array($property['attachments'])) {
                    $this->log_auto_sync($log_file, '  - Processing ' . count($property['attachments']) . ' attachments');
                    
                    foreach ($property['attachments'] as $attachment) {
                        if (isset($attachment['name']) && strpos($attachment['name'], 'flips') === 0) {
                            $this->log_auto_sync($log_file, '    * Processing image: ' . $attachment['name']);
                            
                            // Check if image was successfully stored
                            if (isset($attachment['url']) && !empty($attachment['url'])) {
                                if (strpos($attachment['url'], 'data:image/') === 0) {
                                    $this->log_auto_sync($log_file, '      - Using legacy base64 image');
                                    $has_new_images = true;
                                } else {
                                    $this->log_auto_sync($log_file, '      - Using WordPress media URL: ' . $attachment['url']);
                                    $image_processed_count++;
                                    $has_new_images = true;
                                }
                            } else {
                                $this->log_auto_sync($log_file, '      - ERROR: Image URL is empty or missing');
                                $image_error_count++;
                            }
                        }
                    }
                    
                    $attachments_json = json_encode($property['attachments']);
                } else {
                    $this->log_auto_sync($log_file, '  - No attachments found for this property');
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
                    $result = $wpdb->update($table_name, $data, array('property_id' => $property['property_id']));
                    if ($result !== false) {
                        $updated_count++;
                        $this->log_auto_sync($log_file, '  - Property updated successfully');
                        
                        // Only clean up old images if new images were successfully processed
                        if ($has_new_images) {
                            $this->log_auto_sync($log_file, '  - Cleaning up old images after successful update...');
                            $api->cleanup_property_images($property['property_id']);
                            $this->log_auto_sync($log_file, '  - Old images cleaned up');
                        }
                    } else {
                        $this->log_auto_sync($log_file, '  - ERROR: Failed to update property in database');
                    }
                } else {
                    $data['created_at'] = current_time('mysql');
                    $result = $wpdb->insert($table_name, $data);
                    if ($result !== false) {
                        $synced_count++;
                        $this->log_auto_sync($log_file, '  - Property added successfully');
                    } else {
                        $this->log_auto_sync($log_file, '  - ERROR: Failed to add property to database');
                    }
                }
            }
            
            $this->log_auto_sync($log_file, '=== AUTO SYNC COMPLETED ===');
            $this->log_auto_sync($log_file, 'Total properties processed: ' . count($properties));
            $this->log_auto_sync($log_file, 'New properties added: ' . $synced_count);
            $this->log_auto_sync($log_file, 'Existing properties updated: ' . $updated_count);
            $this->log_auto_sync($log_file, 'Images processed successfully: ' . $image_processed_count);
            $this->log_auto_sync($log_file, 'Image errors: ' . $image_error_count);
            $this->log_auto_sync($log_file, 'Log file: /wp-content/zoho-auto-sync.log');
            
            error_log(sprintf(
                'Zoho Properties Auto-Sync completed successfully. Found %d properties. Added %d new, updated %d existing. Images: %d processed, %d errors.',
                count($properties),
                $synced_count,
                $updated_count,
                $image_processed_count,
                $image_error_count
            ));
            
        } catch (Exception $e) {
            $this->log_auto_sync($log_file, 'CRITICAL ERROR: ' . $e->getMessage());
            $this->log_auto_sync($log_file, 'Stack trace: ' . $e->getTraceAsString());
            error_log('Zoho Properties Auto-Sync Error: ' . $e->getMessage());
        } catch (Error $e) {
            $this->log_auto_sync($log_file, 'FATAL ERROR: ' . $e->getMessage());
            $this->log_auto_sync($log_file, 'Stack trace: ' . $e->getTraceAsString());
            error_log('Zoho Properties Auto-Sync Fatal Error: ' . $e->getMessage());
        }
        */
        
        // DISABLED: Auto sync functionality is hidden and disabled
        // Use a single log file for all auto sync runs
        $log_file = WP_CONTENT_DIR . '/zoho-auto-sync.log';
        $this->log_auto_sync($log_file, '=== AUTO SYNC DISABLED: ' . date('Y-m-d H:i:s') . ' ===');
        
        // Always exit - autosync is disabled
        $this->log_auto_sync($log_file, 'Auto-sync is disabled. Exiting.');
        return;
    }
    
    /**
     * Log message to auto sync log file
     */
    private function log_auto_sync($log_file, $message) {
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[$timestamp] $message" . PHP_EOL;
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    public function add_custom_cron_intervals($schedules) {
        $schedules['every_2_minutes'] = array(
            'interval' => 120, // 2 minutes in seconds
            'display' => 'Every 2 Minutes'
        );
        return $schedules;
    }
} 