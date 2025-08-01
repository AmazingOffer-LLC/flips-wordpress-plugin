<?php
/**
 * Single Property Template - Professional Design
 * 
 * Available variables:
 * $property - single property object from database
 * $property_id - property ID
 */

// Get the primary color from settings
$primary_color = get_option('zoho_properties_primary_color', '#007bff');

// Property data is already fetched in the shortcode
if (!$property) {
    echo '<div class="alert alert-danger">Property not found.</div>';
    return;
}

// Force CSS to load - multiple methods to ensure Font Awesome loads
wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css');
wp_enqueue_style('font-awesome-5', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css');
?>

<!-- Additional Font Awesome CDN as backup -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />

<style>
/* Professional Property Detail Page */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    line-height: 1.6;
    color: #1a202c;
    background: #f8fafc;
}

.property-detail-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    margin-top: 2rem;
    margin-bottom: 2rem;
}

/* Property Header */
.property-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.header-left {
    display: flex;
    align-items: center;
}

.back-link {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: <?php echo esc_attr($primary_color); ?>;
    color: white;
    text-decoration: none;
    transition: all 0.3s ease;
    font-size: 18px;
}

.back-link:hover {
    background: <?php echo esc_attr($primary_color); ?>;
    color: white;
    transform: translateX(-2px);
    opacity: 0.9;
}

.header-right {
    display: flex;
    align-items: center;
}

.property-status {
    display: flex;
    align-items: center;
    gap: 8px;
}

.status-dot {
    width: 8px;
    height: 8px;
    background: #10b981;
    border-radius: 50%;
}

.status-text {
    font-size: 0.9rem;
    color: #6b7280;
    font-weight: 500;
}

/* Property Image Section */
.property-image-section {
    margin-bottom: 2rem;
}

.main-property-image {
    width: 100%;
    height: 400px;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.property-hero-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.property-hero-image[src^="data:image/"] {
    /* Base64 images might take a moment to load */
    opacity: 0;
    animation: fadeIn 0.5s ease forwards;
}

@keyframes fadeIn {
    to {
        opacity: 1;
    }
}

.property-hero-image:hover {
    transform: scale(1.05);
}

.property-image-placeholder {
    width: 100%;
    height: 400px;
    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #6b7280;
    font-size: 1.1rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.property-image-placeholder i {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: #9ca3af;
}

/* Photo Gallery */
.photo-gallery {
    margin-bottom: 2rem;
}

.gallery-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1a202c;
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.gallery-count {
    background: <?php echo esc_attr($primary_color); ?>;
    color: white;
    padding: 0.25rem 0.75rem;
    border-radius: 12px;
    font-size: 0.875rem;
    font-weight: 600;
}

.gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.gallery-item {
    position: relative;
    border-radius: 6px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: transform 0.3s ease;
    cursor: pointer;
    aspect-ratio: 1;
}

.gallery-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.15);
}

.gallery-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: opacity 0.3s ease;
}

.gallery-image[src^="data:image/"] {
    opacity: 0;
    animation: fadeIn 0.5s ease forwards;
}

.gallery-placeholder {
    width: 100%;
    height: 100%;
    background: #f8fafc;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #9ca3af;
    font-size: 0.7rem;
    text-align: center;
    padding: 0.5rem;
}

.gallery-placeholder i {
    font-size: 1.2rem;
    margin-bottom: 0.25rem;
}

/* Lightbox Modal */
.lightbox-modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.9);
    backdrop-filter: blur(5px);
}

.lightbox-content {
    position: relative;
    margin: auto;
    padding: 20px;
    width: 90%;
    height: 90%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.lightbox-image {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    border-radius: 8px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.lightbox-close {
    position: absolute;
    top: 20px;
    right: 30px;
    color: #f1f1f1;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
    z-index: 10000;
    background: rgba(0,0,0,0.5);
    border-radius: 50%;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.lightbox-close:hover {
    background: rgba(0,0,0,0.8);
    transform: scale(1.1);
}

.lightbox-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(0,0,0,0.5);
    color: #f1f1f1;
    padding: 15px 10px;
    cursor: pointer;
    border-radius: 5px;
    font-size: 24px;
    transition: all 0.3s ease;
    z-index: 10000;
}

.lightbox-nav:hover {
    background: rgba(0,0,0,0.8);
}

.lightbox-prev {
    left: 20px;
}

.lightbox-next {
    right: 20px;
}

.lightbox-counter {
    position: absolute;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    color: #f1f1f1;
    font-size: 16px;
    background: rgba(0,0,0,0.5);
    padding: 10px 20px;
    border-radius: 20px;
    z-index: 10000;
}

/* Price Section */
.price-section {
    margin-bottom: 2rem;
}

.price-amount {
    font-size: 2.5rem;
    font-weight: 800;
    color: #1a202c;
    margin-bottom: 0.5rem;
}

.price-details {
    font-size: 1.1rem;
    color: #4a5568;
    margin-bottom: 1rem;
    font-weight: 600;
}

.price-label, .arv-label {
    color: #1a202c;
    font-weight: 700;
}

.property-details-summary {
    margin-top: 1rem;
    padding: 1rem;
    background: #f8fafc;
    border-radius: 8px;
    border-left: 4px solid <?php echo esc_attr($primary_color); ?>;
}

.detail-line {
    font-size: 1.1rem;
    font-weight: 700;
    color: #1a202c;
    margin-bottom: 0.5rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.detail-line:last-child {
    margin-bottom: 0;
}

/* Property Specs */
.property-specs {
    display: flex;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
    font-size: 1rem;
    color: #4a5568;
}

.spec-item {
    display: flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
}

.spec-icon {
    color: <?php echo esc_attr($primary_color); ?>;
    font-size: 0.9rem;
    width: 16px;
    text-align: center;
}

.spec-value {
    color: #1a202c;
}

/* Address */
.property-address {
    font-size: 1.1rem;
    color: #4a5568;
    margin-bottom: 2rem;
    line-height: 1.5;
}

/* Property Information Grid */
.property-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    margin-bottom: 3rem;
}

.info-card {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 1.5rem;
    transition: all 0.3s ease;
}

.info-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.info-item {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 1rem;
}

.info-item:last-child {
    margin-bottom: 0;
}

.info-icon {
    width: 40px;
    height: 40px;
    background: <?php echo esc_attr($primary_color); ?>10;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: <?php echo esc_attr($primary_color); ?>;
    font-size: 1.2rem;
}

.info-content {
    flex: 1;
}

.info-value {
    font-size: 1.1rem;
    font-weight: 700;
    color: #1a202c;
    margin-bottom: 0.25rem;
}

.info-label {
    font-size: 0.85rem;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 500;
}

/* Property Details Section */
.property-details {
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 2rem;
    margin-bottom: 2rem;
}

.details-header {
    font-size: 1.5rem;
    font-weight: 700;
    color: #1a202c;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #e2e8f0;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 0;
    border-bottom: 1px solid #f1f5f9;
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-label {
    font-weight: 600;
    color: #4a5568;
    font-size: 0.95rem;
}

.detail-value {
    font-weight: 500;
    color: #1a202c;
    text-align: right;
}

/* Back Button */
.back-button {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: <?php echo esc_attr($primary_color); ?>;
    color: white;
    padding: 1rem 2rem;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px <?php echo esc_attr($primary_color); ?>30;
}

.back-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px <?php echo esc_attr($primary_color); ?>40;
    color: white;
    text-decoration: none;
}

/* Responsive Design */
@media (max-width: 768px) {
    .property-detail-container {
        padding: 1rem;
        margin: 1rem;
    }
    
    .price-amount {
        font-size: 2rem;
    }
    
    .property-specs {
        flex-wrap: wrap;
        gap: 1rem;
    }
    
    .property-info-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .detail-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .detail-value {
        text-align: left;
    }
}

@media (max-width: 480px) {
    .property-specs {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .info-item {
        flex-direction: column;
        text-align: center;
        gap: 0.5rem;
    }
}

/* Mobile responsive */
@media (max-width: 768px) {
    .gallery-grid {
        grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
        gap: 0.25rem;
    }
}
</style>

<div class="property-detail-container">
    <!-- Property Header -->
    <div class="property-header">
        <div class="header-left">
            <a href="<?php echo esc_url(remove_query_arg('property_id')); ?>" class="back-link">
                <i class="fas fa-arrow-left"></i>
            </a>
        </div>
        <div class="header-right">
            <div class="property-status">
                <div class="status-dot"></div>
                <span class="status-text">Property for sale</span>
            </div>
        </div>
    </div>

    <!-- Main Property Image -->
    <div class="property-image-section">
        <?php 
        // Get attachments from database
        $attachments = array();
        if (!empty($property->attachments)) {
            $attachments = json_decode($property->attachments, true);
            if (!is_array($attachments)) {
                $attachments = array();
            }
        }
        
        // Get main image (flips_0) or first available image
        $first_image = null;
        if (!empty($attachments)) {
            // First try to find flips_0 (main image)
            foreach ($attachments as $attachment) {
                                            if (isset($attachment['is_main']) && $attachment['is_main'] && isset($attachment['url']) && !empty($attachment['url'])) {
                                $file_extension = strtolower(pathinfo($attachment['name'], PATHINFO_EXTENSION));
                                $image_extensions = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff');
                                if (in_array($file_extension, $image_extensions)) {
                                    // Check if it's a base64 data URL or WordPress media URL
                                    if (strpos($attachment['url'], 'data:image/') === 0) {
                                        // It's a base64 data URL (legacy support)
                                        $first_image = $attachment['url'];
                                    } else {
                                        // It's a WordPress media URL or external URL
                                        $first_image = $attachment['url'];
                                    }
                                    break;
                                }
                            }
            }
            
            // If no main image found, get the first available image
            if (empty($first_image)) {
                foreach ($attachments as $attachment) {
                                                if (isset($attachment['url']) && !empty($attachment['url'])) {
                                $file_extension = strtolower(pathinfo($attachment['name'], PATHINFO_EXTENSION));
                                $image_extensions = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff');
                                if (in_array($file_extension, $image_extensions)) {
                                    // Check if it's a base64 data URL or WordPress media URL
                                    if (strpos($attachment['url'], 'data:image/') === 0) {
                                        // It's a base64 data URL (legacy support)
                                        $first_image = $attachment['url'];
                                    } else {
                                        // It's a WordPress media URL or external URL
                                        $first_image = $attachment['url'];
                                    }
                                    break;
                                }
                            }
                }
            }
        }
        ?>
        
        <?php if (!empty($first_image)): ?>
            <div class="main-property-image">
                <?php 
                // Handle both base64 data URLs and WordPress media URLs
                if (strpos($first_image, 'data:image/') === 0) {
                    // It's a base64 data URL (legacy support), use directly
                    echo '<img src="' . esc_attr($first_image) . '" 
                             alt="' . esc_attr($property->deal_name) . '"
                             class="property-hero-image">';
                } else {
                    // It's a WordPress media URL or external URL, use esc_url
                    echo '<img src="' . esc_url($first_image) . '" 
                             alt="' . esc_attr($property->deal_name) . '"
                             class="property-hero-image">';
                }
                ?>
            </div>
        <?php else: ?>
            <div class="property-image-placeholder">
                <i class="fas fa-home"></i>
                <span>No Image Available</span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Price Section -->
    <div class="price-section">
        <div class="price-amount">
            $<?php echo number_format($property->amount, 0); ?>
        </div>
        
        <!-- <?php if (!empty($property->amount) && $property->amount > 0): ?>
        <div class="price-details">
            <span class="price-label">Price:</span> $<?php echo number_format($property->wholesale_listing_price, 0); ?> - 
            <span class="arv-label">ARV:</span> $<?php echo number_format($property->amount, 0); ?>
        </div>
        <?php endif; ?> -->
        
        <div class="property-specs">
            <span class="spec-item">
                <span class="spec-icon bed-icon">
                    <i class="fas fa-bed"></i>
                </span>
                <span class="spec-value"><?php echo esc_html($property->bedrooms ?: '0'); ?></span> bed
            </span>
            <span class="spec-item">
                <span class="spec-icon bath-icon">
                    <i class="fas fa-bath"></i>
                </span>
                <span class="spec-value"><?php echo esc_html($property->bathrooms ?: '0'); ?></span> bath
            </span>
            <span class="spec-item">
                <span class="spec-icon sqft-icon">
                    <i class="fas fa-ruler-combined"></i>
                </span>
                <span class="spec-value"><?php echo esc_html($property->square_feet ?: '0'); ?></span> sqft
            </span>
        </div>
        
        <?php if (!empty($property->square_feet) && $property->square_feet > 0): ?>
        <div class="property-details-summary">
            <div class="detail-line">
                <?php echo esc_html($property->bedrooms ?: '0'); ?> BED / <?php echo esc_html($property->bathrooms ?: '0'); ?> BATH
                <?php if (!empty($property->features) && strpos(strtolower($property->features), 'den') !== false): ?>
                & A DEN!
                <?php endif; ?>
            </div>
            <div class="detail-line">
                <?php echo number_format($property->square_feet, 0); ?> SF
                <?php if (!empty($property->property_address)): ?>
                / <?php echo esc_html($property->property_city ?: 'Property'); ?> LOT!
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Address -->
    <div class="property-address">
        <?php echo esc_html($property->property_address); ?><?php if ($property->property_city || $property->property_state || $property->property_zip): ?>, <?php echo esc_html($property->property_city); ?><?php if ($property->property_state): ?>, <?php echo esc_html($property->property_state); ?><?php endif; ?> <?php echo esc_html($property->property_zip); ?><?php endif; ?>
    </div>

    <!-- Price Information Cards -->
    <div class="property-info-grid">
        <div class="info-card">
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="info-content">
                    <div class="info-value">$<?php echo number_format($property->amount, 2); ?></div>
                    <div class="info-label">Price</div>
                </div>
            </div>
        </div>
<!-- 
        <div class="info-card">
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="info-content">
                    <div class="info-value">$<?php echo number_format($property->amount, 2); ?></div>
                    <div class="info-label">ARV</div>
                </div>
            </div>
        </div> -->

        <?php 
        // Get admin settings for contact information display
        $show_property_owner = get_option('zoho_properties_show_owner', false);
        $show_contact_phone = get_option('zoho_properties_show_phone', false);
        $show_contact_email = get_option('zoho_properties_show_email', false);
        
        // Get custom contact information from admin settings
        $custom_owner = get_option('zoho_properties_custom_owner', '');
        $custom_phone = get_option('zoho_properties_custom_phone', '');
        $custom_email = get_option('zoho_properties_custom_email', '');
        ?>

        <?php if ($show_property_owner && (!empty($custom_owner) || !empty($property->property_owner))): ?>
        <div class="info-card">
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-user"></i>
                </div>
                <div class="info-content">
                    <div class="info-value"><?php echo esc_html(!empty($custom_owner) ? $custom_owner : $property->property_owner); ?></div>
                    <div class="info-label">Property owner</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($show_contact_phone && (!empty($custom_phone) || !empty($property->phone_number))): ?>
        <div class="info-card">
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-phone"></i>
                </div>
                <div class="info-content">
                    <div class="info-value"><?php echo esc_html(!empty($custom_phone) ? $custom_phone : $property->phone_number); ?></div>
                    <div class="info-label">Contact phone</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($show_contact_email && (!empty($custom_email) || !empty($property->email))): ?>
        <div class="info-card">
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="info-content">
                    <div class="info-value"><?php echo esc_html(!empty($custom_email) ? $custom_email : $property->email); ?></div>
                    <div class="info-label">Contact email</div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Photo Gallery -->
    <div class="photo-gallery">
        <h3 class="gallery-title">
            Property Photos
            <span class="gallery-count"><?php 
                // Count all gallery images (including main image)
                $gallery_count = 0;
                if (!empty($attachments)) {
                    foreach ($attachments as $attachment) {
                        if (isset($attachment['url']) && !empty($attachment['url'])) {
                            $file_extension = strtolower(pathinfo($attachment['name'], PATHINFO_EXTENSION));
                            $image_extensions = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff');
                            if (in_array($file_extension, $image_extensions)) {
                                $gallery_count++;
                            }
                        }
                    }
                }
                echo $gallery_count;
            ?></span>
        </h3>
        <div class="gallery-grid">
            <?php 
            // Display all gallery images (including main image)
            $image_attachments = array();
            if (!empty($attachments)) {
                foreach ($attachments as $attachment) {
                    if (isset($attachment['url']) && !empty($attachment['url'])) {
                        $file_extension = strtolower(pathinfo($attachment['name'], PATHINFO_EXTENSION));
                        $image_extensions = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff');
                        if (in_array($file_extension, $image_extensions)) {
                            $image_attachments[] = $attachment;
                        }
                    }
                }
            }
            
            if (!empty($image_attachments)): 
                foreach ($image_attachments as $index => $attachment): ?>
                    <div class="gallery-item" data-index="<?php echo esc_attr($index); ?>">
                        <?php 
                        // Handle both base64 data URLs and WordPress media URLs
                        $image_url = $attachment['url'];
                        if (strpos($image_url, 'data:image/') === 0) {
                            // It's a base64 data URL (legacy support), use directly
                            echo '<img src="' . esc_attr($image_url) . '" 
                                     alt="' . esc_attr($property->deal_name) . ' - Photo ' . ($index + 1) . '"
                                     class="gallery-image">';
                        } else {
                            // It's a WordPress media URL or external URL, use esc_url
                            echo '<img src="' . esc_url($image_url) . '" 
                                     alt="' . esc_attr($property->deal_name) . ' - Photo ' . ($index + 1) . '"
                                     class="gallery-image">';
                        }
                        ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="gallery-item">
                    <div class="gallery-placeholder">
                        <i class="fas fa-image"></i>
                        <span>No Photos Available</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Lightbox Modal -->
    <div id="lightbox-modal" class="lightbox-modal">
        <span class="lightbox-close" id="lightbox-close">&times;</span>
        <div class="lightbox-content">
            <img id="lightbox-image" class="lightbox-image" src="" alt="">
        </div>
        <div class="lightbox-nav lightbox-prev" id="lightbox-prev">
            <i class="fas fa-chevron-left"></i>
        </div>
        <div class="lightbox-nav lightbox-next" id="lightbox-next">
            <i class="fas fa-chevron-right"></i>
        </div>
        <div class="lightbox-counter" id="lightbox-counter"></div>
    </div>




</div> 

<script>
// Handle image loading errors and provide fallbacks
document.addEventListener('DOMContentLoaded', function() {
    const images = document.querySelectorAll('.property-image img, .gallery-image, .property-hero-image');
    
    images.forEach(function(img) {
        img.addEventListener('error', function() {
            // If image fails to load, show placeholder
            const placeholder = document.createElement('div');
            placeholder.className = 'placeholder-image';
            placeholder.innerHTML = '<i class="fas fa-home" style="font-size: 2rem; color: #6b7280; margin-bottom: 0.5rem;"></i><div style="font-size: 0.875rem; color: #6b7280;">Image Not Available</div>';
            
            // Replace the failed image with placeholder
            img.parentNode.replaceChild(placeholder, img);
        });
        
        // For base64 images (legacy support), add a small delay to ensure they load properly
        if (img.src && img.src.startsWith('data:image/')) {
            img.style.opacity = '0';
            setTimeout(function() {
                img.style.opacity = '1';
            }, 100);
        }
    });

    // Initialize lightbox
    initLightbox();
});

function initLightbox() {
    const modal = document.getElementById('lightbox-modal');
    const modalImg = document.getElementById('lightbox-image');
    const closeBtn = document.getElementById('lightbox-close');
    const prevBtn = document.getElementById('lightbox-prev');
    const nextBtn = document.getElementById('lightbox-next');
    const counter = document.getElementById('lightbox-counter');
    const galleryItems = document.querySelectorAll('.gallery-item');
    
    let currentIndex = 0;
    let images = [];
    
    // Collect all gallery images
    galleryItems.forEach(function(item) {
        const img = item.querySelector('.gallery-image');
        if (img) {
            images.push({
                src: img.src,
                alt: img.alt
            });
        }
    });
    
    // Open lightbox
    function openLightbox(index) {
        if (images.length === 0) return;
        
        currentIndex = index;
        modalImg.src = images[currentIndex].src;
        modalImg.alt = images[currentIndex].alt;
        updateCounter();
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
    
    // Close lightbox
    function closeLightbox() {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    // Navigate to previous image
    function prevImage() {
        currentIndex = (currentIndex - 1 + images.length) % images.length;
        modalImg.src = images[currentIndex].src;
        modalImg.alt = images[currentIndex].alt;
        updateCounter();
    }
    
    // Navigate to next image
    function nextImage() {
        currentIndex = (currentIndex + 1) % images.length;
        modalImg.src = images[currentIndex].src;
        modalImg.alt = images[currentIndex].alt;
        updateCounter();
    }
    
    // Update counter
    function updateCounter() {
        counter.textContent = (currentIndex + 1) + ' / ' + images.length;
    }
    
    // Event listeners
    galleryItems.forEach(function(item, index) {
        item.addEventListener('click', function() {
            openLightbox(index);
        });
    });
    
    closeBtn.addEventListener('click', closeLightbox);
    prevBtn.addEventListener('click', prevImage);
    nextBtn.addEventListener('click', nextImage);
    
    // Close on background click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeLightbox();
        }
    });
    
    // Keyboard navigation
    document.addEventListener('keydown', function(e) {
        if (modal.style.display === 'block') {
            switch(e.key) {
                case 'Escape':
                    closeLightbox();
                    break;
                case 'ArrowLeft':
                    prevImage();
                    break;
                case 'ArrowRight':
                    nextImage();
                    break;
            }
        }
    });
    
    // Touch/swipe support for mobile
    let touchStartX = 0;
    let touchEndX = 0;
    
    modal.addEventListener('touchstart', function(e) {
        touchStartX = e.changedTouches[0].screenX;
    });
    
    modal.addEventListener('touchend', function(e) {
        touchEndX = e.changedTouches[0].screenX;
        handleSwipe();
    });
    
    function handleSwipe() {
        const swipeThreshold = 50;
        const diff = touchStartX - touchEndX;
        
        if (Math.abs(diff) > swipeThreshold) {
            if (diff > 0) {
                nextImage();
            } else {
                prevImage();
            }
        }
    }
}
</script> 