<?php
/**
 * ZOHO API Integration Class
 */
class Zoho_API {
    
    private $client_id;
    private $client_secret;
    private $refresh_token;
    private $access_token;
    private $token_expires;
    
    public function __construct() {
        $this->client_id = get_option('zoho_properties_client_id');
        $this->client_secret = get_option('zoho_properties_client_secret');
        $this->refresh_token = get_option('zoho_properties_refresh_token');
        $this->access_token = get_option('zoho_properties_access_token');
        $this->token_expires = get_option('zoho_properties_token_expires');
    }
    
    /**
     * Get access token from ZOHO
     */
    public function get_access_token() {
        // Check if we have a valid token
        if ($this->access_token && $this->token_expires > time()) {
            return $this->access_token;
        }
        
        // Get new token using refresh token
        $response = wp_remote_post('https://accounts.zoho.com/oauth/v2/token', array(
            'body' => array(
                'refresh_token' => $this->refresh_token,
                'client_id' => $this->client_id,
                'client_secret' => $this->client_secret,
                'grant_type' => 'refresh_token'
            )
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (isset($data['access_token'])) {
            $this->access_token = $data['access_token'];
            $this->token_expires = time() + $data['expires_in'];
            
            // Save to database
            update_option('zoho_properties_access_token', $this->access_token);
            update_option('zoho_properties_token_expires', $this->token_expires);
            
            return $this->access_token;
        }
        
        // Handle specific error messages
        if (isset($data['error'])) {
            $error_message = $data['error'];
            if (isset($data['error_description'])) {
                $error_message .= ': ' . $data['error_description'];
            }
            return new WP_Error('zoho_auth_error', $error_message);
        }
        
        return new WP_Error('zoho_auth_error', 'Failed to get access token from ZOHO');
    }
    
    /**
     * Make API request to ZOHO
     */
    private function make_api_request($endpoint, $method = 'GET', $data = null) {
        $access_token = $this->get_access_token();
        
        if (is_wp_error($access_token)) {
            return $access_token;
        }
        
        // Always use v3 base URL
        $url = 'https://www.zohoapis.com/crm/v3/' . ltrim($endpoint, '/');
        
        $args = array(
            'method' => $method,
            'headers' => array(
                'Authorization' => 'Zoho-oauthtoken ' . $access_token,
                'Content-Type' => 'application/json'
            )
        );
        
        if ($data && $method !== 'GET') {
            $args['body'] = json_encode($data);
        }
        
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $response_code = wp_remote_retrieve_response_code($response);
        $data = json_decode($body, true);
        
        if ($response_code !== 200) {
            return array('error' => true, 'code' => $response_code, 'body' => $body);
        }
        
        return $data;
    }
    
    /**
     * Get available module API names from Zoho
     */
    public function get_module_api_names() {
        $response = $this->make_api_request('settings/modules');
        if (is_wp_error($response)) {
            error_log('Zoho API error (modules): ' . $response->get_error_message());
            return [];
        }
        if (isset($response['modules'])) {
            $api_names = array_map(function($mod) {
                return $mod['api_name'];
            }, $response['modules']);
            error_log('Zoho available module API names: ' . print_r($api_names, true));
            return $api_names;
        }
        error_log('Zoho API modules response: ' . print_r($response, true));
        return [];
    }

    public function get_properties($limit = null) {
        $properties = array();
        $this->get_module_api_names();
        
        // Get saved stages from options (no default)
        $saved_stages = get_option('zoho_properties_stage_filter', []);
        if (!is_array($saved_stages)) $saved_stages = [$saved_stages];
        
        file_put_contents('/tmp/zoho_debug.txt', "Saved stages: " . print_r($saved_stages, true) . "\n", FILE_APPEND);
        
        // If no filter selected, return error
        if (empty($saved_stages) || (count($saved_stages) === 1 && $saved_stages[0] === '')) {
            file_put_contents('/tmp/zoho_debug.txt', "No stage filter selected\n", FILE_APPEND);
            return array('error' => true, 'code' => 400, 'body' => 'No stage filter selected. Please select at least one stage filter before syncing.');
        }
        
        // Build criteria dynamically
        $criteria_parts = array();
        
        // Stage filter
        if (count($saved_stages) === 1) {
            $criteria_parts[] = '(Stage:equals:' . $saved_stages[0] . ')';
        } else {
            $criteria_parts[] = '(Stage:in:' . implode(',', $saved_stages) . ')';
        }
        
        // Combine criteria with AND operator
        $criteria = urlencode('(' . implode(' AND ', $criteria_parts) . ')');
        
        $fields = 'Deal_Name,Deal_Owner,Stage,Title_Coordinator,Property_Address,Property_City,Property_State,Property_Zip,Property_Owner,Phone_Number,Net_to_Seller_or_Total,Wholesale_Listing_Price,Max_Offer,Amount,Description,Features,Email,Website,Bedrooms,Bathrooms,Square_Feet,Decedent_Notes,Created_Time,Modified_Time';
        
        $page = 1;
        $per_page = 200; // Increased from 100 to 200 for better performance
        $all_properties = array();
        $has_more = true;
        
        while ($has_more) {
            $deals_endpoint = "Deals/search?criteria=$criteria&fields=" . urlencode($fields) . "&per_page=$per_page&page=$page";
            $deals_response = $this->make_api_request($deals_endpoint);
            
            if (isset($deals_response['error']) && $deals_response['error']) {
                error_log('Zoho Deals API error on page ' . $page . ': ' . print_r($deals_response, true));
                return $deals_response;
            }
            
            if (!is_wp_error($deals_response) && isset($deals_response['data'])) {
                $page_properties = $deals_response['data'];
                
                if (empty($page_properties)) {
                    $has_more = false;
                } else {
                    foreach ($page_properties as $item) {
                        // FETCH ATTACHMENTS: Get attachments with flips prefix only
                        $attachments = $this->get_attachments_for_record('Deals', $item['id']);
                        
                        // Include ALL properties, but only store flips images if available
                        $property = $this->format_property_data($item, $attachments);
                        $all_properties[] = $property;
                    }
                    
                    // Check if we have more pages
                    if (count($page_properties) < $per_page) {
                        $has_more = false;
                    } else {
                        $page++;
                    }
                }
            } else {
                error_log('Zoho Deals API raw response on page ' . $page . ': ' . print_r($deals_response, true));
                return array('error' => true, 'raw_response' => $deals_response);
            }
            
            // Safety check to prevent infinite loops
            if ($page > 50) {
                error_log('Zoho API pagination safety limit reached. Stopping at page ' . $page);
                break;
            }
        }
        
        return $all_properties;
    }
    
    /**
     * Get single property by ID
     */
    public function get_property($property_id) {
        $endpoints = array('Leads', 'Contacts', 'Properties', 'Deals');
        
        foreach ($endpoints as $endpoint) {
            $response = $this->make_api_request($endpoint . '/' . $property_id);
            
            if (!is_wp_error($response) && isset($response['data'][0])) {
                return $this->format_property_data($response['data'][0]);
            }
        }
        
        return new WP_Error('property_not_found', 'Property not found');
    }
    
    /**
     * Format property data from ZOHO response
     */
    private function format_property_data($zoho_data, $attachments = array()) {
        $data = isset($zoho_data['data']) ? $zoho_data['data'] : $zoho_data;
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
            'attachments' => $attachments, // Add attachments to the property data
            'created_at' => current_time('mysql'),
            'updated_at' => $this->get_field_value($data, array('Modified_Time', 'Created_Time'))
        );
        
        // Debug: Log the Modified_Time value and all available fields
        $modified_time = $this->get_field_value($data, array('Modified_Time'));
        file_put_contents('/tmp/zoho_debug.txt', "Property " . $zoho_data['id'] . " Modified_Time: " . $modified_time . "\n", FILE_APPEND);
        file_put_contents('/tmp/zoho_debug.txt', "Property " . $zoho_data['id'] . " All fields: " . print_r($data, true) . "\n", FILE_APPEND);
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
     * Save properties to WordPress database
     */
    private function save_properties_to_db($properties) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'zoho_properties';
        
        foreach ($properties as $property) {
            file_put_contents('/tmp/save_test.txt', "Saving property: " . ($property['deal_name'] ?? 'unknown') . "\n", FILE_APPEND);
            file_put_contents('/tmp/save_test.txt', "Attachments before JSON: " . print_r($property['attachments'] ?? 'none', true) . "\n", FILE_APPEND);
            
            // Convert attachments array to JSON for storage
            if (isset($property['attachments']) && is_array($property['attachments'])) {
                $property['attachments'] = json_encode($property['attachments']);
                file_put_contents('/tmp/save_test.txt', "Attachments after JSON: " . $property['attachments'] . "\n", FILE_APPEND);
            } else {
                file_put_contents('/tmp/save_test.txt', "No attachments found for property\n", FILE_APPEND);
                $property['attachments'] = null;
            }
            
            $result = $wpdb->replace(
                $table_name,
                $property,
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%f', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s', '%s')
            );
            
            if ($result === false) {
                file_put_contents('/tmp/save_test.txt', "Database error: " . $wpdb->last_error . "\n", FILE_APPEND);
            } else {
                file_put_contents('/tmp/save_test.txt', "Successfully saved property\n", FILE_APPEND);
            }
        }
    }
    
    /**
     * Test API connection
     */
    public function test_connection() {
        // Try to get organization info first
        $response = $this->make_api_request('org');
        
        if (is_wp_error($response)) {
            // If org fails, try to get any module data
            $response = $this->make_api_request('Leads?per_page=1');
        }
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        return true;
    }

    // Helper to get attachments for a record (Lead or Deal)
    public function get_attachments_for_record($module, $record_id) {
        // Use the correct endpoint structure like the working TypeScript code
        $endpoint = "$module/$record_id/Attachments";
        
        // Add fields parameter like in the working code
        $endpoint .= "?fields=id,File_Name,File_Type,File_Size,Owner,Modified_Time,Created_Time";
        
        $response = $this->make_api_request($endpoint);
        
        if (is_wp_error($response)) {
            return array();
        }
        
        if (isset($response['error']) && $response['error']) {
            return array();
        }
        
        $attachments = array();
        
        if (isset($response['data'])) {
            foreach ($response['data'] as $att) {
                // Check for the correct field names based on the working code
                if (!empty($att['File_Name'])) {
                    // Only process files with "flips" prefix
                    $file_name = $att['File_Name'];
                    if (strpos($file_name, 'flips') === 0) {
                        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                        $image_extensions = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff');
                        
                        if (in_array($file_extension, $image_extensions)) {
                            // Download and store the image in WordPress media library
                            $media_url = $this->download_and_store_image($module, $record_id, $att['id'], $file_name);
                            
                            if (is_wp_error($media_url)) {
                                // Skip this attachment if we can't store it
                                continue;
                            } else {
                                $attachment_data = array(
                                    'name' => $file_name,
                                    'url' => $media_url, // Use WordPress media URL
                                    'size' => $att['File_Size'] ?? 0,
                                    'type' => $file_extension,
                                    'is_main' => (strpos($file_name, 'flips_0') === 0) // flips_0 is main image
                                );
                            }
                            
                            $attachments[] = $attachment_data;
                        }
                    }
                }
            }
        }
        
        return $attachments;
    }

    /**
     * Download and store image in WordPress media library
     */
    private function download_and_store_image($module, $record_id, $attachment_id, $file_name) {
        // First, download the image data
        $image_data = $this->download_image_data($module, $record_id, $attachment_id, $file_name);
        
        if (is_wp_error($image_data)) {
            return $image_data;
        }
        
        // Compress the image before storing
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $compressed_image_data = $this->compress_image($image_data, $file_extension);
        
        if (is_wp_error($compressed_image_data)) {
            return $compressed_image_data;
        }
        
        // Create unique filename for WordPress media
        $unique_filename = 'zoho_' . $module . '_' . $record_id . '_' . $attachment_id . '.' . $file_extension;
        
        // Create temporary file with compressed data
        $temp_file = tempnam(sys_get_temp_dir(), 'zoho_' . $unique_filename);
        
        // Check if temp file was created successfully
        if (!$temp_file || empty($temp_file)) {
            return new WP_Error('temp_file_error', 'Failed to create temporary file');
        }
        
        file_put_contents($temp_file, $compressed_image_data);
        
        // Move file to WordPress uploads directory
        $upload_dir = wp_upload_dir();
        
        // Check if upload directory is valid
        if (empty($upload_dir['path']) || !is_dir($upload_dir['path'])) {
            unlink($temp_file);
            return new WP_Error('upload_dir_error', 'Upload directory is not accessible: ' . $upload_dir['path']);
        }
        
        $upload_path = $upload_dir['path'] . '/' . $unique_filename;
        
        // Check if upload path is valid
        if (empty($upload_path)) {
            unlink($temp_file);
            return new WP_Error('upload_path_error', 'Upload path is empty');
        }
        
        // Copy compressed file to uploads directory
        if (!copy($temp_file, $upload_path)) {
            unlink($temp_file);
            return new WP_Error('upload_error', 'Failed to copy compressed file to uploads directory: ' . $upload_path);
        }
        
        // Clean up temp file
        unlink($temp_file);
        
        // Insert into WordPress media library
        $wp_attachment_id = wp_insert_attachment(array(
            'post_title' => $file_name,
            'post_content' => 'Zoho property image: ' . $file_name,
            'post_status' => 'inherit',
            'post_mime_type' => $this->get_mime_type($file_extension)
        ), $upload_path);
        
        if (is_wp_error($wp_attachment_id)) {
            unlink($upload_path);
            return $wp_attachment_id;
        }
        
        // Generate attachment metadata
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        $attachment_data = wp_generate_attachment_metadata($wp_attachment_id, $upload_path);
        wp_update_attachment_metadata($wp_attachment_id, $attachment_data);
        
        // Store the attachment ID and URL for later reference
        $attachment_url = wp_get_attachment_url($wp_attachment_id);
        
        // Store mapping in options for cleanup
        $zoho_media_mapping = get_option('zoho_properties_media_mapping', array());
        $zoho_media_mapping[$module . '_' . $record_id . '_' . $attachment_id] = array(
            'attachment_id' => $wp_attachment_id,
            'url' => $attachment_url,
            'property_id' => $record_id
        );
        update_option('zoho_properties_media_mapping', $zoho_media_mapping);
        
        return $attachment_url;
    }
    
    /**
     * Get MIME type for file extension
     */
    private function get_mime_type($extension) {
        $mime_types = array(
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp'
        );
        
        return isset($mime_types[$extension]) ? $mime_types[$extension] : 'image/jpeg';
    }
    
    /**
     * Clean up old images for a property
     */
    public function cleanup_property_images($property_id) {
        $zoho_media_mapping = get_option('zoho_properties_media_mapping', array());
        $images_to_remove = array();
        
        foreach ($zoho_media_mapping as $key => $mapping) {
            if ($mapping['property_id'] == $property_id) {
                $images_to_remove[] = $key;
            }
        }
        
        foreach ($images_to_remove as $key) {
            $attachment_id = $zoho_media_mapping[$key]['attachment_id'];
            
            // Only delete if the attachment still exists
            if (wp_attachment_is_image($attachment_id)) {
                // Delete from WordPress media library
                wp_delete_attachment($attachment_id, true);
            }
            
            // Remove from mapping
            unset($zoho_media_mapping[$key]);
        }
        
        update_option('zoho_properties_media_mapping', $zoho_media_mapping);
    }

    private function download_image_data($module, $record_id, $attachment_id, $file_name) {
        file_put_contents('/tmp/zoho_download_debug.txt', "Starting download for: $module/$record_id/$attachment_id/$file_name\n", FILE_APPEND);
        
        $access_token = $this->get_access_token();
        if (is_wp_error($access_token)) {
            file_put_contents('/tmp/zoho_download_debug.txt', "Failed to get access token: " . $access_token->get_error_message() . "\n", FILE_APPEND);
            return $access_token;
        }
        
        // Try different URL formats for downloading
        $urls_to_try = array(
            "https://www.zohoapis.com/crm/v3/$module/$record_id/Attachments/$attachment_id/download",
            "https://www.zohoapis.com/crm/v3/$module/$record_id/Attachments/$attachment_id",
            "https://www.zohoapis.com/crm/v3/Attachments/$attachment_id/download"
        );
        
        $image_data = null;
        foreach ($urls_to_try as $index => $url) {
            file_put_contents('/tmp/zoho_download_debug.txt', "Trying URL $index: " . $url . "\n", FILE_APPEND);
            
            $response = wp_remote_get($url, array(
                'headers' => array(
                    'Authorization' => 'Zoho-oauthtoken ' . $access_token,
                    'Content-Type' => 'application/json'
                ),
                'timeout' => 30
            ));
            
            if (is_wp_error($response)) {
                file_put_contents('/tmp/zoho_download_debug.txt', "WP Error for URL $index: " . $response->get_error_message() . "\n", FILE_APPEND);
                continue;
            }
            
            $response_code = wp_remote_retrieve_response_code($response);
            file_put_contents('/tmp/zoho_download_debug.txt', "Response code for URL $index: " . $response_code . "\n", FILE_APPEND);
            
            if ($response_code === 200) {
                $image_data = wp_remote_retrieve_body($response);
                file_put_contents('/tmp/zoho_download_debug.txt', "Success with URL $index! Body length: " . strlen($image_data) . "\n", FILE_APPEND);
                break;
            } else {
                $body = wp_remote_retrieve_body($response);
                file_put_contents('/tmp/zoho_download_debug.txt', "Error response for URL $index: " . $body . "\n", FILE_APPEND);
            }
        }
        
        if (!$image_data) {
            file_put_contents('/tmp/zoho_download_debug.txt', "All URLs failed\n", FILE_APPEND);
            return new WP_Error('download_error', 'Failed to download image from Zoho');
        }
        
        file_put_contents('/tmp/zoho_download_debug.txt', "Got image data, length: " . strlen($image_data) . "\n", FILE_APPEND);
        
        return $image_data;
    }
    

    
    /**
     * Register webhook with Zoho
     */
    public function register_webhook($webhook_data) {
        // Zoho webhook API endpoint - using the correct endpoint
        $endpoint = 'settings/webhooks';
        
        // Format webhook data according to Zoho API specification
        $webhook_payload = array(
            'name' => $webhook_data['webhook']['name'],
            'description' => $webhook_data['webhook']['description'],
            'url' => $webhook_data['webhook']['url'],
            'method' => $webhook_data['webhook']['method'],
            'authorization_type' => $webhook_data['webhook']['authorization_type'],
            'channel_id' => $webhook_data['webhook']['channel_id'],
            'events' => $webhook_data['webhook']['events']
        );
        
        // Log the payload for debugging
        error_log('Zoho webhook payload: ' . print_r($webhook_payload, true));
        error_log('Zoho webhook endpoint: ' . $endpoint);
        
        // Try different HTTP methods if POST fails
        $methods_to_try = array('POST', 'PUT');
        
        foreach ($methods_to_try as $method) {
            error_log('Trying webhook registration with method: ' . $method);
            
            $response = $this->make_api_request($endpoint, $method, $webhook_payload);
            
            if (is_wp_error($response)) {
                error_log('Zoho webhook registration error with ' . $method . ': ' . $response->get_error_message());
                continue;
            }
            
            if (isset($response['error']) && $response['error']) {
                error_log('Zoho webhook registration API error with ' . $method . ': ' . print_r($response, true));
                
                // If it's a method error, try the next method
                if (isset($response['body']) && strpos($response['body'], 'INVALID_REQUEST_METHOD') !== false) {
                    continue;
                }
                
                return $response;
            }
            
            // Success
            error_log('Webhook registration successful with method: ' . $method);
            return $response;
        }
        
        // All methods failed
        return array('error' => true, 'message' => 'All HTTP methods failed for webhook registration');
    }
    
    /**
     * Get existing webhooks
     */
    public function get_webhooks() {
        $endpoint = 'settings/webhooks';
        $response = $this->make_api_request($endpoint);
        
        if (is_wp_error($response)) {
            error_log('Zoho get webhooks error: ' . $response->get_error_message());
            return $response;
        }
        
        if (isset($response['error']) && $response['error']) {
            error_log('Zoho get webhooks API error: ' . print_r($response, true));
            return $response;
        }
        
        return $response;
    }
    
    /**
     * Delete webhook
     */
    public function delete_webhook($webhook_id) {
        $endpoint = 'settings/webhooks/' . $webhook_id;
        $response = $this->make_api_request($endpoint, 'DELETE');
        
        if (is_wp_error($response)) {
            error_log('Zoho delete webhook error: ' . $response->get_error_message());
            return $response;
        }
        
        if (isset($response['error']) && $response['error']) {
            error_log('Zoho delete webhook API error: ' . print_r($response, true));
            return $response;
        }
        
        return $response;
    }
    
    /**
     * Compress image data
     */
    private function compress_image($image_data, $file_extension) {
        // Check if GD extension is available
        if (!extension_loaded('gd')) {
            return new WP_Error('gd_not_available', 'GD extension not available for image compression');
        }
        
        // Create image resource from data
        $image_resource = imagecreatefromstring($image_data);
        if (!$image_resource) {
            return new WP_Error('invalid_image', 'Could not create image resource from data');
        }
        
        // Get original dimensions
        $original_width = imagesx($image_resource);
        $original_height = imagesy($image_resource);
        
        // Calculate new dimensions (max 1200px width, maintain aspect ratio)
        $max_width = 1200;
        $max_height = 800;
        
        if ($original_width > $max_width || $original_height > $max_height) {
            $ratio = min($max_width / $original_width, $max_height / $original_height);
            $new_width = round($original_width * $ratio);
            $new_height = round($original_height * $ratio);
        } else {
            $new_width = $original_width;
            $new_height = $original_height;
        }
        
        // Create new image resource with new dimensions
        $new_image = imagecreatetruecolor($new_width, $new_height);
        
        // Preserve transparency for PNG images
        if ($file_extension === 'png') {
            imagealphablending($new_image, false);
            imagesavealpha($new_image, true);
            $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
            imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);
        }
        
        // Resize the image
        imagecopyresampled($new_image, $image_resource, 0, 0, 0, 0, $new_width, $new_height, $original_width, $original_height);
        
        // Start output buffering to capture the compressed image data
        ob_start();
        
        // Output the image based on file extension
        switch (strtolower($file_extension)) {
            case 'jpg':
            case 'jpeg':
                imagejpeg($new_image, null, 85); // 85% quality
                break;
            case 'png':
                imagepng($new_image, null, 6); // Compression level 6
                break;
            case 'gif':
                imagegif($new_image);
                break;
            case 'webp':
                imagewebp($new_image, null, 85); // 85% quality
                break;
            default:
                // Default to JPEG
                imagejpeg($new_image, null, 85);
                break;
        }
        
        // Get the compressed image data
        $compressed_data = ob_get_contents();
        ob_end_clean();
        
        // Clean up resources
        imagedestroy($image_resource);
        imagedestroy($new_image);
        
        // Check if compression was successful
        if (empty($compressed_data)) {
            return new WP_Error('compression_failed', 'Image compression failed');
        }
        
        file_put_contents('/tmp/attachment_test.txt', "Image compressed: " . strlen($image_data) . " -> " . strlen($compressed_data) . " bytes\n", FILE_APPEND);
        
        return $compressed_data;
    }
} 