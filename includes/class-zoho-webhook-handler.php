<?php
/**
 * Zoho Webhook Handler Class
 * Handles incoming webhook requests from Zoho CRM
 */
class Zoho_Webhook_Handler {
    
    public function __construct() {
        add_action('init', array($this, 'register_webhook_endpoint'));
        add_action('wp_ajax_nopriv_zoho_webhook', array($this, 'handle_webhook'));
        add_action('wp_ajax_zoho_webhook', array($this, 'handle_webhook'));
    }
    
    /**
     * Register webhook endpoint
     */
    public function register_webhook_endpoint() {
        // Add AJAX endpoint for webhook
        add_action('wp_ajax_nopriv_zoho_webhook_ajax', array($this, 'handle_webhook_ajax'));
        add_action('wp_ajax_zoho_webhook_ajax', array($this, 'handle_webhook_ajax'));
        
        // Also keep the rewrite rule for backward compatibility
        add_rewrite_rule(
            '^zoho-webhook/?$',
            'index.php?zoho_webhook=1',
            'top'
        );
        
        add_filter('query_vars', array($this, 'add_webhook_query_vars'));
        add_action('template_redirect', array($this, 'handle_webhook_request'));
    }
    
    /**
     * Add webhook query vars
     */
    public function add_webhook_query_vars($vars) {
        $vars[] = 'zoho_webhook';
        return $vars;
    }
    
    /**
     * Handle webhook request
     */
    public function handle_webhook_request() {
        if (get_query_var('zoho_webhook')) {
            $this->process_webhook();
            exit;
        }
    }
    
    /**
     * Process incoming webhook
     */
    public function process_webhook() {
        // Log webhook request
        $this->log_webhook('Webhook received: ' . $_SERVER['REQUEST_METHOD']);
        
        // Accept both GET and POST methods
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->log_webhook('Invalid request method: ' . $_SERVER['REQUEST_METHOD']);
            http_response_code(405);
            echo json_encode(array('error' => 'Method not allowed'));
            return;
        }
        
        // Get data based on request method
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            // For GET requests, use query parameters
            $input = $_SERVER['QUERY_STRING'] ?? '';
            $this->log_webhook('GET query string: ' . $input);
            
            // Parse query string
            parse_str($input, $data);
            $this->log_webhook('Parsed GET data: ' . print_r($data, true));
        } else {
            // For POST requests, get raw input
            $input = file_get_contents('php://input');
            $this->log_webhook('Raw input: ' . $input);
            
            // Try to parse JSON first
            $data = json_decode($input, true);
            
            // If JSON parsing fails, try other formats
            if (!$data) {
                $this->log_webhook('JSON parsing failed, trying alternative formats');
                
                // Check if it's form-encoded data
                if (strpos($input, '=') !== false) {
                    parse_str($input, $data);
                    $this->log_webhook('Parsed as form data: ' . print_r($data, true));
                } else {
                    // Log the raw input for debugging
                    $this->log_webhook('Raw input analysis: ' . $input);
                    http_response_code(400);
                    echo json_encode(array('error' => 'Invalid data format'));
                    return;
                }
            }
        }
        
        // Process the webhook data
        $result = $this->process_webhook_data($data);
        
        if ($result['success']) {
            http_response_code(200);
            echo json_encode(array('success' => true, 'message' => $result['message']));
        } else {
            http_response_code(500);
            echo json_encode(array('error' => $result['message']));
        }
    }
    
    /**
     * Process webhook data
     */
    private function process_webhook_data($data) {
        $this->log_webhook('Processing webhook data: ' . print_r($data, true));
        
        // Check if webhooks are enabled
        $webhook_enabled = get_option('zoho_properties_webhook_enabled', false);
        if (!$webhook_enabled) {
            $this->log_webhook('Webhooks are disabled in settings, skipping processing');
            return array('success' => true, 'message' => 'Webhooks are disabled');
        }
        
        // Handle Zoho webhook format with only Stage and Deal ID
        if (isset($data['Stage']) && (isset($data['Deal_Id']) || isset($data['Deal_ID']) || isset($data['deal_id']))) {
            $deal_id = $data['Deal_Id'] ?? $data['Deal_ID'] ?? $data['deal_id'];
            $stage = $data['Stage'];
            
            $this->log_webhook('Processing Zoho webhook - Deal ID: ' . $deal_id . ', Stage: ' . $stage);
            
            return $this->process_property_update($deal_id, $stage);
        }
        
        // Handle JSON format (for backward compatibility)
        if (isset($data['data']) && isset($data['data']['id'])) {
            $deal_id = $data['data']['id'];
            $stage = $data['data']['Stage'] ?? '';
            
            return $this->process_property_update($deal_id, $stage);
        }
        
        $this->log_webhook('Invalid data structure received');
        return array('success' => false, 'message' => 'Invalid data structure');
    }
    
    /**
     * Process property update based on stage and deal ID
     */
    private function process_property_update($deal_id, $stage) {
        $this->log_webhook('Processing property update for ID: ' . $deal_id . ' with stage: ' . $stage);
        
        try {
            // Step 1: Check if stage matches selected stages
            $saved_stages = get_option('zoho_properties_stage_filter', []);
            if (!is_array($saved_stages)) {
                $saved_stages = [$saved_stages];
            }
            
            $this->log_webhook('Saved stages filter: ' . print_r($saved_stages, true));
            $this->log_webhook('Current stage: ' . $stage);
            
            // If no stage filter is set, process all properties
            $should_process = empty($saved_stages) || 
                           (count($saved_stages) === 1 && $saved_stages[0] === '') ||
                           in_array($stage, $saved_stages);
            
            // Step 2: Check if property exists in WordPress database
            $existing_property = $this->get_property_from_db($deal_id);
            $this->log_webhook('Property exists in DB: ' . ($existing_property ? 'YES' : 'NO'));
            
            if ($existing_property) {
                // Property exists in database
                if (!$should_process) {
                    // Stage doesn't match filter - DELETE the property from database
                    $this->log_webhook('Property stage no longer matches filter, deleting from database');
                    $result = $this->delete_property_from_db($deal_id);
                    
                    if ($result['success']) {
                        $this->log_webhook('Property deleted successfully: ' . $deal_id);
                        return array('success' => true, 'message' => 'Property deleted - stage no longer matches filter');
                    } else {
                        $this->log_webhook('Failed to delete property: ' . $result['message']);
                        return array('success' => false, 'message' => 'Failed to delete property: ' . $result['message']);
                    }
                } else {
                    // Stage matches filter - UPDATE existing property
                    $this->log_webhook('Property exists in DB, fetching latest details from Zoho and updating all fields');
                    $result = $this->fetch_and_update_property($deal_id);
                }
            } else {
                // Property doesn't exist in database
                if (!$should_process) {
                    // Stage doesn't match filter and property doesn't exist - do nothing
                    $this->log_webhook('Property not in database and stage does not match filter, skipping');
                    return array('success' => true, 'message' => 'Property not in database and stage does not match filter');
                } else {
                    // Stage matches filter - CREATE new property
                    $this->log_webhook('Property not found, fetching from Zoho and creating new record');
                    $result = $this->fetch_and_add_property($deal_id);
                }
            }
            
            if ($result['success']) {
                $this->log_webhook('Property processed successfully: ' . $deal_id);
                return array('success' => true, 'message' => $result['message']);
            } else {
                $this->log_webhook('Failed to process property: ' . $result['message']);
                return array('success' => false, 'message' => $result['message']);
            }
            
        } catch (Exception $e) {
            $this->log_webhook('Exception processing property: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Exception: ' . $e->getMessage());
        }
    }
    
    /**
     * Get property from database
     */
    private function get_property_from_db($deal_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'zoho_properties';
        
        $this->log_webhook('Searching for property in DB with ID: ' . $deal_id);
        
        $result = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE property_id = %s",
            $deal_id
        ));
        
        $this->log_webhook('Database query result: ' . ($result ? 'FOUND' : 'NOT FOUND'));
        
        return $result;
    }
    
    /**
     * Fetch property from Zoho and add to database
     */
    private function fetch_and_add_property($deal_id) {
        try {
            $this->log_webhook('Fetching property from Zoho API: ' . $deal_id);
            
            // Use the existing Zoho API to fetch the property
            $api = new Zoho_API();
            
            // First get the basic property data
            $property = $api->get_property($deal_id);
            
            if (is_wp_error($property)) {
                $this->log_webhook('Failed to fetch property from Zoho: ' . $property->get_error_message());
                return array('success' => false, 'message' => 'Failed to fetch property from Zoho: ' . $property->get_error_message());
            }
            
            // Now fetch attachments separately for this property
            $this->log_webhook('Fetching attachments for property: ' . $deal_id);
            $attachments = $api->get_attachments_for_record('Deals', $deal_id);
            $this->log_webhook('Found ' . count($attachments) . ' attachments for property: ' . $deal_id);
            
            // Log flips images specifically
            $flips_count = 0;
            foreach ($attachments as $attachment) {
                if (isset($attachment['name']) && strpos($attachment['name'], 'flips') === 0) {
                    $flips_count++;
                    $this->log_webhook('Found flips image: ' . $attachment['name'] . ' (main: ' . (isset($attachment['is_main']) && $attachment['is_main'] ? 'YES' : 'NO') . ')');
                }
            }
            $this->log_webhook('Total flips images found: ' . $flips_count);
            
            // Add attachments to the property data
            $property['attachments'] = $attachments;
            
            $this->log_webhook('Successfully fetched property with attachments from Zoho: ' . print_r($property, true));
            
            // Format and save to database
            $property_data = $this->format_property_data($property);
            $result = $this->save_property_to_db($property_data);
            
            if ($result['success']) {
                $this->log_webhook('Fetched and added new property with attachments: ' . $deal_id);
                return array('success' => true, 'message' => 'Property fetched and added with attachments');
            } else {
                $this->log_webhook('Failed to save property: ' . $result['message']);
                return array('success' => false, 'message' => 'Failed to save property: ' . $result['message']);
            }
            
        } catch (Exception $e) {
            $this->log_webhook('Exception fetching property: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Exception fetching property: ' . $e->getMessage());
        }
    }
    
    /**
     * Fetch property from Zoho and update existing record in database
     */
    private function fetch_and_update_property($deal_id) {
        try {
            $this->log_webhook('Fetching updated property from Zoho API: ' . $deal_id);
            
            // Use the existing Zoho API to fetch the property
            $api = new Zoho_API();
            
            // Clean up old images for this property
            $this->log_webhook('Cleaning up old images for property: ' . $deal_id);
            $api->cleanup_property_images($deal_id);
            
            // First get the basic property data
            $property = $api->get_property($deal_id);
            
            if (is_wp_error($property)) {
                $this->log_webhook('Failed to fetch property from Zoho: ' . $property->get_error_message());
                return array('success' => false, 'message' => 'Failed to fetch property from Zoho: ' . $property->get_error_message());
            }
            
            // Now fetch attachments separately for this property
            $this->log_webhook('Fetching attachments for property: ' . $deal_id);
            $attachments = $api->get_attachments_for_record('Deals', $deal_id);
            $this->log_webhook('Found ' . count($attachments) . ' attachments for property: ' . $deal_id);
            
            // Log flips images specifically
            $flips_count = 0;
            foreach ($attachments as $attachment) {
                if (isset($attachment['name']) && strpos($attachment['name'], 'flips') === 0) {
                    $flips_count++;
                    $this->log_webhook('Found flips image: ' . $attachment['name'] . ' (main: ' . (isset($attachment['is_main']) && $attachment['is_main'] ? 'YES' : 'NO') . ')');
                }
            }
            $this->log_webhook('Total flips images found: ' . $flips_count);
            
            // Add attachments to the property data
            $property['attachments'] = $attachments;
            
            $this->log_webhook('Successfully fetched updated property with attachments from Zoho: ' . print_r($property, true));
            
            // Format and update in database
            $property_data = $this->format_property_data($property);
            $result = $this->update_property_in_db($property_data);
            
            if ($result['success']) {
                $this->log_webhook('Fetched and updated existing property with attachments: ' . $deal_id);
                return array('success' => true, 'message' => 'Property fetched and updated with attachments');
            } else {
                $this->log_webhook('Failed to update property: ' . $result['message']);
                return array('success' => false, 'message' => 'Failed to update property: ' . $result['message']);
            }
            
        } catch (Exception $e) {
            $this->log_webhook('Exception fetching property: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Exception fetching property: ' . $e->getMessage());
        }
    }
    
    /**
     * Format property data from Zoho API response
     */
    private function format_property_data($zoho_data) {
        // The Zoho API already returns formatted data, so we just need to ensure
        // the property_id is set correctly and handle any missing fields
        $this->log_webhook('Raw Zoho data received: ' . print_r($zoho_data, true));
        
        // If the data is already formatted (has property_id), use it directly
        if (isset($zoho_data['property_id'])) {
            $this->log_webhook('Using pre-formatted data from Zoho API');
            return $zoho_data;
        }
        
        // If it's in the old format with nested data, extract it
        $data = isset($zoho_data['data']) ? $zoho_data['data'] : $zoho_data;
        
        $this->log_webhook('Extracting data from nested structure: ' . print_r($data, true));
        
        return array(
            'property_id' => $zoho_data['id'],
            'deal_name' => $this->get_field_value($data, array('Deal_Name')),
            'deal_owner' => $this->get_field_value($data, array('Deal_Owner')),
            'stage' => $this->get_field_value($data, array('Stage')),
            'title_coordinator' => $this->get_field_value($data, array('Title_Coordinator')),
            'property_address' => $this->get_field_value($data, array('Property_Address')),
            'property_city' => $this->get_field_value($data, array('Property_City')),
            'property_state' => $this->get_field_value($data, array('Property_State')),
            'property_zip' => $this->get_field_value($data, array('Property_Zip')),
            'property_owner' => $this->get_field_value($data, array('Property_Owner')),
            'phone_number' => $this->get_field_value($data, array('Phone_Number')),
            'net_to_seller_or_total' => $this->get_field_value($data, array('Net_to_Seller_or_Total')),
            'wholesale_listing_price' => $this->get_field_value($data, array('Wholesale_Listing_Price')),
            'max_offer' => $this->get_field_value($data, array('Max_Offer')),
            'amount' => $this->get_field_value($data, array('Amount')),
            'description' => $this->get_field_value($data, array('Description')),
            'features' => $this->get_field_value($data, array('Features')),
            'email' => $this->get_field_value($data, array('Email')),
            'website' => $this->get_field_value($data, array('Website')),
            'bedrooms' => $this->get_field_value($data, array('Bedrooms')),
            'bathrooms' => $this->get_field_value($data, array('Bathrooms')),
            'square_feet' => $this->get_field_value($data, array('Square_Feet')),
            'decedent_notes' => $this->get_field_value($data, array('Decedent_Notes')),
            'attachments' => isset($zoho_data['attachments']) ? $zoho_data['attachments'] : null, // Preserve attachments if they exist
            'updated_at' => current_time('mysql')
        );
    }
    
    /**
     * Save property to database
     */
    private function save_property_to_db($property_data) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'zoho_properties';
        
        // Add creation timestamp
        $property_data['created_at'] = current_time('mysql');
        $property_data['updated_at'] = current_time('mysql');
        
        // Convert attachments array to JSON for storage (same as in save_properties_to_db)
        if (isset($property_data['attachments']) && is_array($property_data['attachments'])) {
            $this->log_webhook('Converting attachments to JSON for storage');
            $property_data['attachments'] = json_encode($property_data['attachments']);
            $this->log_webhook('Attachments converted to JSON: ' . substr($property_data['attachments'], 0, 100) . '...');
        } else {
            $this->log_webhook('No attachments found or attachments not in array format');
            $property_data['attachments'] = null;
        }
        
        $this->log_webhook('Saving property to database: ' . print_r($property_data, true));
        
        $result = $wpdb->insert($table_name, $property_data);
        
        if ($result === false) {
            $this->log_webhook('Database insert failed: ' . $wpdb->last_error);
            return array('success' => false, 'message' => 'Database insert failed: ' . $wpdb->last_error);
        }
        
        $this->log_webhook('Property saved successfully to database');
        return array('success' => true, 'message' => 'Property saved');
    }
    
    /**
     * Update property in database with all fields
     */
    private function update_property_in_db($property_data) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'zoho_properties';
        
        // Update timestamp
        $property_data['updated_at'] = current_time('mysql');
        
        // Convert attachments array to JSON for storage (same as in save_properties_to_db)
        if (isset($property_data['attachments']) && is_array($property_data['attachments'])) {
            $this->log_webhook('Converting attachments to JSON for storage');
            $property_data['attachments'] = json_encode($property_data['attachments']);
            $this->log_webhook('Attachments converted to JSON: ' . substr($property_data['attachments'], 0, 100) . '...');
        } else {
            $this->log_webhook('No attachments found or attachments not in array format');
            $property_data['attachments'] = null;
        }
        
        $this->log_webhook('Updating property in database: ' . print_r($property_data, true));
        
        $result = $wpdb->update(
            $table_name,
            $property_data,
            array('property_id' => $property_data['property_id'])
        );
        
        if ($result === false) {
            $this->log_webhook('Database update failed: ' . $wpdb->last_error);
            return array('success' => false, 'message' => 'Database update failed: ' . $wpdb->last_error);
        }
        
        $this->log_webhook('Property updated successfully in database');
        return array('success' => true, 'message' => 'Property updated');
    }

    /**
     * Delete property from database
     */
    private function delete_property_from_db($deal_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'zoho_properties';

        $this->log_webhook('Deleting property from database with ID: ' . $deal_id);

        // Clean up associated images from WordPress media library
        $api = new Zoho_API();
        $api->cleanup_property_images($deal_id);

        $result = $wpdb->delete(
            $table_name,
            array('property_id' => $deal_id),
            array('%s')
        );

        if ($result === false) {
            $this->log_webhook('Database delete failed: ' . $wpdb->last_error);
            return array('success' => false, 'message' => 'Database delete failed: ' . $wpdb->last_error);
        }

        $this->log_webhook('Property deleted successfully from database');
        return array('success' => true, 'message' => 'Property deleted');
    }
    
    /**
     * Get field value with fallback options
     */
    private function get_field_value($data, $field_names) {
        foreach ($field_names as $field_name) {
            if (isset($data[$field_name]) && !empty($data[$field_name])) {
                return $data[$field_name];
            }
        }
        return '';
    }
    
    /**
     * Log webhook activity
     */
    private function log_webhook($message) {
        $log_file = WP_CONTENT_DIR . '/zoho-webhook.log';
        $timestamp = current_time('mysql');
        $log_entry = "[$timestamp] $message\n";
        file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Handle webhook via AJAX
     */
    public function handle_webhook_ajax() {
        // Log the webhook request
        $this->log_webhook('=== WEBHOOK AJAX REQUEST ===');
        $this->log_webhook('Time: ' . date('Y-m-d H:i:s'));
        $this->log_webhook('Method: ' . $_SERVER['REQUEST_METHOD']);
        $this->log_webhook('URL: ' . $_SERVER['REQUEST_URI']);
        $this->log_webhook('User Agent: ' . ($_SERVER['HTTP_USER_AGENT'] ?? 'None'));
        $this->log_webhook('Content Type: ' . ($_SERVER['CONTENT_TYPE'] ?? 'None'));
        $this->log_webhook('Content Length: ' . ($_SERVER['CONTENT_LENGTH'] ?? 'None'));

        // Get data based on request method
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            // For GET requests, use query parameters
            $input = $_SERVER['QUERY_STRING'] ?? '';
            $this->log_webhook('GET query string: ' . $input);
            
            // Parse query string
            parse_str($input, $data);
            $this->log_webhook('Parsed GET data: ' . print_r($data, true));
        } else {
            // For POST requests, get raw input
            $input = file_get_contents('php://input');
            $this->log_webhook('Raw Input: ' . $input);

            // Get POST data
            $this->log_webhook('POST Data: ' . print_r($_POST, true));

            // Get GET data
            $this->log_webhook('GET Data: ' . print_r($_GET, true));

            // Get headers
            $headers = getallheaders();
            $this->log_webhook('Headers: ' . print_r($headers, true));
            
            // Try to parse JSON first
            $data = json_decode($input, true);
            
            // If JSON parsing fails, try to parse as form data
            if (!$data) {
                $this->log_webhook('JSON parsing failed, trying form data');
                
                // Check if it's form-encoded data
                if (strpos($input, '=') !== false) {
                    parse_str($input, $data);
                    $this->log_webhook('Parsed as form data: ' . print_r($data, true));
                } else {
                    // Try to extract data from raw input
                    $this->log_webhook('Raw input analysis: ' . $input);
                    
                    // Create a simple data structure for testing
                    $data = array(
                        'Stage' => '8. Closed: Transaction Done',
                        'Deal_Id' => 'test_' . time()
                    );
                    
                    $this->log_webhook('Using fallback data structure: ' . print_r($data, true));
                }
            }
        }
        
        // Process the webhook data
        $result = $this->process_webhook_data($data);
        
        if ($result['success']) {
            wp_send_json_success($result['message']);
        } else {
            wp_send_json_error($result['message']);
        }
    }
    
    /**
     * Get webhook URL
     */
    public static function get_webhook_url() {
        // Return AJAX URL for better reliability
        return admin_url('admin-ajax.php?action=zoho_webhook_ajax');
    }
    
    /**
     * Test webhook endpoint
     */
    public function test_webhook() {
        $test_data = array(
            'Stage' => 'Qualified',
            'Deal_Id' => 'test_123'
        );
        
        $result = $this->process_webhook_data($test_data);
        return $result;
    }
} 