<?php
/**
 * Property Detail Page Template
 * This template handles the /property-detail/ page
 */

// Get property_id from URL
$property_id = isset($_GET['property_id']) ? $_GET['property_id'] : '';

if (empty($property_id)) {
    echo '<div class="alert alert-danger">Property ID is required.</div>';
    return;
}

// Fetch property from database
global $wpdb;
$table_name = $wpdb->prefix . 'zoho_properties';
$property = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM $table_name WHERE property_id = %s",
    $property_id
));

if (!$property) {
    echo '<div class="alert alert-danger">Property not found.</div>';
    return;
}

// Include the single property template
include ZOHO_PROPERTIES_PLUGIN_PATH . 'templates/single-property.php';
?> 