<?php
/**
 * Properties Grid Template
 */

// Get the primary color from settings
$primary_color = get_option('zoho_properties_primary_color', '#007bff');

// Get custom page settings
$page_title = get_option('zoho_properties_page_title', 'Our Properties');
$page_description = get_option('zoho_properties_page_description', 'Discover amazing investment opportunities');
$page_background_color = get_option('zoho_properties_page_background_color', '');

// Get properties from database
global $wpdb;
$table_name = $wpdb->prefix . 'zoho_properties';

// Pagination
$properties_per_page = 12;
global $post;
if (is_front_page() || is_home()) {
    $base_url = home_url('/');
} else {
    $base_url = get_permalink($post->ID);
}
$base_url = preg_replace('#/page/\d+/?#', '/', $base_url);
$base_url = rtrim($base_url, '/');
$separator = (strpos($base_url, '?') !== false) ? '&' : '?';

// Get sorting parameter
$sort_order = isset($_GET['sort']) ? sanitize_text_field($_GET['sort']) : 'newest';

// Use property_page for pagination
$current_page = isset($_GET['property_page']) ? max(1, intval($_GET['property_page'])) : 1;
$offset = ($current_page - 1) * $properties_per_page;

$total_properties = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
$total_pages = ceil($total_properties / $properties_per_page);

// Build ORDER BY clause based on sort order
$order_by = '';
switch ($sort_order) {
    case 'oldest':
        $order_by = 'CAST(property_id AS UNSIGNED) ASC, id ASC';
        break;
    case 'newest':
    default:
        $order_by = 'CAST(property_id AS UNSIGNED) DESC, id DESC';
        break;
}

$properties = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * FROM $table_name ORDER BY $order_by LIMIT %d OFFSET %d",
        $properties_per_page,
        $offset
    )
);
?>

<style>
.zoho-properties-container {
    font-family: 'Inter', 'Segoe UI', 'Roboto', Arial, sans-serif;
    <?php if (!empty($page_background_color)): ?>
    background-color: <?php echo esc_attr($page_background_color); ?>;
    <?php endif; ?>
}

.property-card {
    height: 400px;
    display: flex;
    flex-direction: column;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    overflow: hidden;
    transition: all 0.3s ease;
    border: 1px solid #e5e7eb;
}

.property-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
}

.property-image {
    height: 260px;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.property-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: opacity 0.3s ease;
}

.property-image img[src^="data:image/"] {
    /* Base64 images might take a moment to load */
    opacity: 0;
    animation: fadeIn 0.5s ease forwards;
}

@keyframes fadeIn {
    to {
        opacity: 1;
    }
}

.placeholder-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    background: #f8f9fa;
    color: #6b7280;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.property-content {
    flex: 1;
    padding: 20px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    background: #fff;
}

.property-title {
    font-size: 1.2rem;
    font-weight: 700;
    color: #1f2937;
    line-height: 1.3;
    margin: 0 0 8px 0;
    letter-spacing: -0.01em;
}

.property-location {
    font-size: 0.9rem;
    color: #6b7280;
    margin: 0 0 15px 0;
    display: flex;
    align-items: center;
    gap: 3px;
}

.property-location i {
    color: <?php echo esc_attr($primary_color); ?>;
    font-size: 0.8rem;
}

.property-card-link {
    text-decoration: none;
    color: inherit;
    display: block;
    height: 100%;
}

.property-card-link:hover {
    text-decoration: none;
    color: inherit;
}

/* Pagination Styling */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    margin-top: 3rem;
    gap: 0.5rem;
}

.page-item {
    list-style: none;
}

.page-link {
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 40px;
    height: 40px;
    padding: 0.5rem 1rem;
    border: 1px solid #e2e8f0;
    background: white;
    color: #6b7280;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.page-link:hover {
    background: <?php echo esc_attr($primary_color); ?>10;
    color: <?php echo esc_attr($primary_color); ?>;
    border-color: <?php echo esc_attr($primary_color); ?>30;
    text-decoration: none;
}

.page-item.active .page-link {
    background: <?php echo esc_attr($primary_color); ?>;
    color: white;
    border-color: <?php echo esc_attr($primary_color); ?>;
    box-shadow: 0 4px 12px <?php echo esc_attr($primary_color); ?>30;
}

.page-item.disabled .page-link {
    background: #f8f9fa;
    color: #9ca3af;
    border-color: #e5e7eb;
    cursor: not-allowed;
}

.page-link i {
    font-size: 0.8rem;
}

/* Sorting Styles */
.sorting-container-left {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    margin: 20px 0 30px 0;
    gap: 10px;
}

.sort-label {
    font-weight: 600;
    color: #374151;
    margin: 0;
    font-size: 0.95rem;
}

.sort-select {
    padding: 8px 16px 8px 16px;
    padding-right: 40px;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    background: #fff;
    color: #374151;
    font-size: 0.9rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    min-width: 180px;
    width: 200px;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 12px center;
    background-repeat: no-repeat;
    background-size: 16px;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
}

.sort-select:hover {
    border-color: <?php echo esc_attr($primary_color); ?>40;
}

.sort-select:focus {
    outline: none;
    border-color: <?php echo esc_attr($primary_color); ?>;
    box-shadow: 0 0 0 3px <?php echo esc_attr($primary_color); ?>20;
}
.sold-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    background: #e53e3e;
    color: #fff;
    font-weight: 700;
    font-size: 1rem;
    padding: 6px 18px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(229,62,62,0.15);
    z-index: 2;
    letter-spacing: 1px;
    text-transform: uppercase;
}
.property-card-sold {
    opacity: 0.85;
    pointer-events: none;
    filter: grayscale(0.2);
    border: 2px solid #e53e3e;
}
</style>

<div class="zoho-properties-container">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <h1 class="properties-title"><?php echo esc_html($page_title); ?></h1>
                <p class="properties-subtitle"><?php echo esc_html($page_description); ?></p>
            </div>
        </div>
        
        <!-- Sorting Options - Left Side -->
        <div class="row">
            <div class="col-12">
                <div class="sorting-container-left">
                    <label for="sort-select" class="sort-label">Sort by:</label>
                    <select id="sort-select" class="sort-select" onchange="changeSort(this.value)">
                        <option value="newest" <?php echo ($sort_order === 'newest') ? 'selected' : ''; ?>>Newest First</option>
                        <option value="oldest" <?php echo ($sort_order === 'oldest') ? 'selected' : ''; ?>>Oldest First</option>
                    </select>
                </div>
            </div>
        </div>
        
        <?php if (empty($properties)): ?>
            <div class="row">
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        No properties found matching your criteria.
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row" id="zoho-properties-grid">
                <?php foreach (
    $properties as $property):
    $is_sold = (trim($property->stage) === '8. Closed: Transaction Done');
?>
    <div class="col-lg-6 col-md-6 col-sm-12 mb-4">
    <?php if ($is_sold): ?>
        <div class="property-card property-card-sold">
            <div class="property-image">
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
                    <?php 
                    // Handle both base64 data URLs and WordPress media URLs
                    if (strpos($first_image, 'data:image/') === 0) {
                        // It's a base64 data URL (legacy support), use directly
                        echo '<img src="' . esc_attr($first_image) . '" 
                                 alt="' . esc_attr($property->deal_name) . '"
                                 class="img-fluid">';
                    } else {
                        // It's a WordPress media URL or external URL, use esc_url
                        echo '<img src="' . esc_url($first_image) . '" 
                                 alt="' . esc_attr($property->deal_name) . '"
                                 class="img-fluid">';
                    }
                    ?>
                <?php else: ?>
                    <div class="placeholder-image">
                        <div style="font-size: 0.875rem; color: #6b7280;">No Image Available</div>
                    </div>
                <?php endif; ?>
                <div class="sold-badge">Sold</div>
            </div>
            <div class="property-content">
                <h3 class="property-title">
                    <?php echo esc_html($property->deal_name); ?>
                </h3>
                <p class="property-location">
                    <i class="fas fa-map-marker-alt"></i>
                    <?php echo esc_html($property->property_city); ?><?php if ($property->property_state): ?>, <?php echo esc_html($property->property_state); ?><?php endif; ?>
                </p>
            </div>
        </div>
    <?php else: ?>
        <a href="<?php echo esc_url(add_query_arg('property_id', $property->property_id, get_permalink())); ?>" class="property-card-link">
            <div class="property-card">
                <div class="property-image">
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
                        <?php 
                        // Handle both base64 data URLs and WordPress media URLs
                        if (strpos($first_image, 'data:image/') === 0) {
                            // It's a base64 data URL (legacy support), use directly
                            echo '<img src="' . esc_attr($first_image) . '" 
                                     alt="' . esc_attr($property->deal_name) . '"
                                     class="img-fluid">';
                        } else {
                            // It's a WordPress media URL or external URL, use esc_url
                            echo '<img src="' . esc_url($first_image) . '" 
                                     alt="' . esc_attr($property->deal_name) . '"
                                     class="img-fluid">';
                        }
                        ?>
                    <?php else: ?>
                        <div class="placeholder-image">
                            <div style="font-size: 0.875rem; color: #6b7280;">No Image Available</div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="property-content">
                    <h3 class="property-title">
                        <?php echo esc_html($property->deal_name); ?>
                    </h3>
                    <p class="property-location">
                        <i class="fas fa-map-marker-alt"></i>
                        <?php echo esc_html($property->property_city); ?><?php if ($property->property_state): ?>, <?php echo esc_html($property->property_state); ?><?php endif; ?>
                    </p>
                </div>
            </div>
        </a>
    <?php endif; ?>
    </div>
<?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="row">
                    <div class="col-12">
                        <nav aria-label="Properties pagination">
                            <ul class="pagination justify-content-center flex-wrap">
                                
                                <?php if ($current_page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?php echo esc_url($base_url . $separator . 'property_page=' . ($current_page - 1) . ($sort_order !== 'newest' ? '&sort=' . $sort_order : '')); ?>">
                                            <i class="fas fa-chevron-left"></i> Previous
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php
                                // Calculate range of pages to show
                                $start_page = max(1, $current_page - 2);
                                $end_page = min($total_pages, $current_page + 2);
                                
                                // Always show first page if not in range
                                if ($start_page > 1) {
                                    echo '<li class="page-item"><a class="page-link" href="' . esc_url($base_url . $separator . 'property_page=1' . ($sort_order !== 'newest' ? '&sort=' . $sort_order : '')) . '">1</a></li>';
                                    if ($start_page > 2) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                }
                                
                                // Show pages in range
                                for ($i = $start_page; $i <= $end_page; $i++): ?>
                                    <li class="page-item <?php echo ($i == $current_page) ? 'active' : ''; ?>">
                                        <a class="page-link" href="<?php echo esc_url($base_url . $separator . 'property_page=' . $i . ($sort_order !== 'newest' ? '&sort=' . $sort_order : '')); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor;
                                
                                // Always show last page if not in range
                                if ($end_page < $total_pages) {
                                    if ($end_page < $total_pages - 1) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                    echo '<li class="page-item"><a class="page-link" href="' . esc_url($base_url . $separator . 'property_page=' . $total_pages . ($sort_order !== 'newest' ? '&sort=' . $sort_order : '')) . '">' . $total_pages . '</a></li>';
                                }
                                ?>
                                
                                <?php if ($current_page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?php echo esc_url($base_url . $separator . 'property_page=' . ($current_page + 1) . ($sort_order !== 'newest' ? '&sort=' . $sort_order : '')); ?>">
                                            Next <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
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
            placeholder.innerHTML = '<div style="font-size: 0.875rem; color: #6b7280;">Image Not Available</div>';
            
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
});

// Function to handle sorting
function changeSort(sortValue) {
    // Get current URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    
    // Update or add sort parameter
    urlParams.set('sort', sortValue);
    
    // Remove page parameter when sorting changes (start from page 1)
    urlParams.delete('property_page');
    
    // Build new URL
    const newUrl = window.location.pathname + '?' + urlParams.toString();
    
    // Navigate to new URL
    window.location.href = newUrl;
}
</script> 