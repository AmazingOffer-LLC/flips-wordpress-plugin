<?php
/**
 * Plugin Name: ZOHO Properties Fetcher
 * Plugin URI: https://amazingoffer.com/
 * Description: Fetch and display properties from ZOHO CRM on WordPress website
 * Version: 1.0.0
 * Author: Amazing Offer
 * Author URI: https://amazingoffer.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: zoho-properties
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('ZOHO_PROPERTIES_PLUGIN_VERSION', '1.0.0');
define('ZOHO_PROPERTIES_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ZOHO_PROPERTIES_PLUGIN_PATH', plugin_dir_path(__FILE__));

// Include required files
require_once ZOHO_PROPERTIES_PLUGIN_PATH . 'includes/class-zoho-properties.php';
require_once ZOHO_PROPERTIES_PLUGIN_PATH . 'includes/class-zoho-api.php';
require_once ZOHO_PROPERTIES_PLUGIN_PATH . 'includes/class-zoho-properties-admin.php';
require_once ZOHO_PROPERTIES_PLUGIN_PATH . 'includes/class-zoho-webhook-handler.php';

// Initialize the plugin
function zoho_properties_init() {
    $plugin = new Zoho_Properties();
    $plugin->init();
    
    // Initialize webhook handler
    new Zoho_Webhook_Handler();
}
add_action('plugins_loaded', 'zoho_properties_init');

// Activation hook
register_activation_hook(__FILE__, 'zoho_properties_activate');
function zoho_properties_activate() {
    // Create necessary database tables
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'zoho_properties';
    $charset_collate = $wpdb->get_charset_collate();
    
    // Create the properties table
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        property_id varchar(255) NOT NULL,
        deal_name varchar(255),
        deal_owner varchar(255),
        stage varchar(100),
        title_coordinator varchar(255),
        property_address varchar(255),
        property_city varchar(100),
        property_state varchar(100),
        property_zip varchar(50),
        property_owner varchar(255),
        phone_number varchar(50),
        net_to_seller_or_total decimal(15,2),
        wholesale_listing_price decimal(15,2),
        max_offer decimal(15,2),
        amount decimal(15,2),
        description text,
        features text,
        email varchar(255),
        website varchar(255),
        bedrooms int(3),
        bathrooms int(3),
        square_feet int(10),
        decedent_notes text,
        attachments longtext,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY property_id (property_id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
    
    // Add attachments column to existing installations
    $attachments_column_exists = $wpdb->get_results("SHOW COLUMNS FROM $table_name LIKE 'attachments'");
    if (empty($attachments_column_exists)) {
        $wpdb->query("ALTER TABLE $table_name ADD COLUMN attachments longtext AFTER decedent_notes");
        error_log("Zoho Properties: Added attachments column to existing table");
    }
    
    // Set default options
    add_option('zoho_properties_client_id', '');
    add_option('zoho_properties_client_secret', '');
    add_option('zoho_properties_refresh_token', '');
    add_option('zoho_properties_access_token', '');
    add_option('zoho_properties_token_expires', '');
    add_option('zoho_properties_contact_phone', '602-262-9464');
    add_option('zoho_properties_company_name', 'AMAZING FLIPS');
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'zoho_properties_deactivate');
function zoho_properties_deactivate() {
    // Clean up if needed
} 