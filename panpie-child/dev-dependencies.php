<?php

/**
 * Get all WooCommerce product links
 * Skips products that have a specific attachment ID (e.g., 49)
 */

/**
 * One-time: assign placeholder featured image to products with no thumbnail.
 * Trigger:  /wp-admin/?wqms_set_placeholder=1&attachment_id=51
 * Dry run:  /wp-admin/?wqms_set_placeholder=1&attachment_id=51&dry_run=1
 * Limit:    &limit=500   (optional, default 0 = all)
 *
 * Remove this block after use.
 */
add_action('admin_init', function () {

    // 1. Gate: only fire when our flag is present
    if (empty($_GET['wqms_set_placeholder'])) {
        return;
    }

    // 2. Gate: admins only
    if (!current_user_can('manage_options')) {
        wp_die('Insufficient permissions.');
    }

    // 3. Get attachment ID from query string
    $placeholder_id = isset($_GET['attachment_id']) ? absint($_GET['attachment_id']) : 0;
    if (!$placeholder_id || get_post_type($placeholder_id) !== 'attachment') {
        wp_die('Invalid or missing attachment_id.');
    }

    // 4. Options
    $dry_run = !empty($_GET['dry_run']);
    $limit   = isset($_GET['limit']) ? absint($_GET['limit']) : 0;

    // 5. Fetch products (only those without _thumbnail_id meta — efficient)
    $args = [
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => $limit > 0 ? $limit : -1,
        'fields'         => 'ids',
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'meta_query'     => [
            'relation' => 'OR',
            [
                'key'     => '_thumbnail_id',
                'compare' => 'NOT EXISTS',
            ],
            [
                'key'     => '_thumbnail_id',
                'value'   => '',
                'compare' => '=',
            ],
        ],
    ];

    $product_ids = get_posts($args);
    $total       = count($product_ids);

    // 6. Output
    header('Content-Type: text/plain; charset=utf-8');
    echo "Placeholder attachment ID: {$placeholder_id}\n";
    echo "Dry run: " . ($dry_run ? 'YES' : 'NO') . "\n";
    echo "Limit: " . ($limit > 0 ? $limit : 'none') . "\n";
    echo "Products to update: {$total}\n\n";

    if ($dry_run) {
        foreach ($product_ids as $pid) {
            echo "WOULD UPDATE #{$pid} (" . get_the_title($pid) . ")\n";
        }
        echo "\nDry run complete. No changes made.\n";
        exit;
    }

    $success = 0;
    $failed  = 0;

    foreach ($product_ids as $pid) {
        // Double-check: never overwrite an existing thumbnail
        if (has_post_thumbnail($pid)) {
            continue;
        }
        if (set_post_thumbnail($pid, $placeholder_id)) {
            $success++;
        } else {
            $failed++;
        }
    }

    echo "Updated: {$success}\n";
    echo "Failed:  {$failed}\n";
    echo "Done.\n";
    exit;
});

add_action('init', function() {
    if (!isset($_GET['extract_all_skus']) || !current_user_can('manage_woocommerce')) {
        return;
    }

    global $wpdb;
    
    $skus = $wpdb->get_col("
        SELECT pm.meta_value
        FROM {$wpdb->postmeta} pm
        INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
        WHERE pm.meta_key = '_sku'
          AND pm.meta_value != ''
          AND p.post_type IN ('product', 'product_variation')
          AND p.post_status IN ('publish', 'draft', 'private')
        ORDER BY p.ID ASC
    ");

    // 去重（可选）
    $skus = array_unique($skus);

    // 输出为纯文本，每行一个 SKU
    header('Content-Type: text/plain; charset=utf-8');
    echo implode("\n", $skus);
    exit;
});

function get_all_woocommerce_product_links($placeholder = false) {
    // Attachment ID to skip / target
    $skip_attachment_id = 6412;

    // WP_Query arguments
    $args = array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'fields'         => 'ids',
    );

    $products = new WP_Query($args);
    $product_links = array();

    if ($products->have_posts()) {
        foreach ($products->posts as $product_id) {
            // Get the product's featured image (thumbnail) attachment ID
            $thumbnail_id = (int) get_post_thumbnail_id($product_id);

            if ($placeholder === true) {
                // Only include products whose featured image IS the placeholder
                if ($thumbnail_id !== $skip_attachment_id) {
                    continue;
                }
            } else {
                // Only include products whose featured image is NOT the placeholder
                if ($thumbnail_id === $skip_attachment_id) {
                    continue;
                }
            }

            $product_links[] = array(
                'id'    => $product_id,
                'title' => get_the_title($product_id),
                'url'   => get_permalink($product_id),
            );
        }
    }

    wp_reset_postdata();

    return $product_links;
}

add_action('init', function () {
    if (!isset($_GET['extract_all_product_links'])) {
        return;
    }

    $placeholder = isset($_GET['placeholder']) && filter_var($_GET['placeholder'], FILTER_VALIDATE_BOOLEAN);

    // HTML output
    header('Content-Type: text/html; charset=utf-8');

    $links = get_all_woocommerce_product_links($placeholder);


    // $links = get_all_woocommerce_product_links();

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>All Products</title>
        <style>
            * {
                box-sizing: border-box;
            }

            body {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
                background: #f5f5f5;
                margin: 0;
                padding: 24px;
                color: #333;
            }

            .products-header {
                max-width: 1400px;
                margin: 0 auto 24px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 12px;
            }

            .products-header h1 {
                margin: 0;
                font-size: 24px;
                color: #222;
            }

            .products-count {
                background: #fff;
                padding: 6px 14px;
                border-radius: 999px;
                font-size: 14px;
                color: #555;
                box-shadow: 0 1px 3px rgba(0,0,0,0.06);
            }

            .products-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
                gap: 15px;
                max-width: 1400px;
                margin: 0 auto;
            }

            .product-card {
                background: #fff;
                border-radius: 8px;
                overflow: hidden;
                box-shadow: 0 2px 8px rgba(0,0,0,0.08);
                transition: transform 0.2s ease, box-shadow 0.2s ease;
                display: flex;
                flex-direction: column;
            }

            .product-card:hover {
                transform: translateY(-4px);
                box-shadow: 0 8px 20px rgba(0,0,0,0.12);
            }

            .product-card a {
                text-decoration: none;
                color: inherit;
                display: flex;
                flex-direction: column;
                height: 100%;
            }

            .product-image {
                width: 100%;
                aspect-ratio: 1 / 1;
                background: #f0f0f0;
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .product-image img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
                transition: transform 0.3s ease;
            }

            .product-card:hover .product-image img {
                transform: scale(1.05);
            }

            .product-image .placeholder {
                color: #aaa;
                font-size: 13px;
            }

            .product-info {
                padding: 10px;
                flex-grow: 1;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }

            .product-title {
                font-size: 15px;
                font-weight: 600;
                line-height: 1.4;
                color: #222;
                margin: 0;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }

            .product-sku {
                margin-top: 8px;
                font-size: 12px;
                color: #888;
            }

            @media (max-width: 600px) {
                body { padding: 16px; }
                .products-grid {
                    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                    gap: 14px;
                }
                .product-title { font-size: 14px; }
            }
        </style>
    </head>
    <body>

        <div class="products-header">
            <h1>All Products</h1>
            <span class="products-count"><?php echo count($links); ?> products</span>
        </div>

        <div class="products-grid">
            <?php foreach ($links as $link) : ?>
                <?php
                    // Get product object to fetch image
                    $product = wc_get_product($link['id']);
                    $image_url = '';

                    if ($product) {
                        $image_id = $product->get_image_id();
                        if ($image_id) {
                            $image_url = wp_get_attachment_image_url($image_id, 'medium');
                        }
                    }
                ?>
                <div class="product-card">
                    <a href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener">
                        <div class="product-image">
                            <?php if ($image_url) : ?>
                                <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($link['title']); ?>" loading="lazy">
                            <?php else : ?>
                                <span class="placeholder">No image</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo esc_html($link['title']); ?></h3>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

    </body>
    </html>
    <?php
    exit;
});


/**
 * Bulk Delete WooCommerce Products & Categories (Except Excluded Categories)
 * Usage: 
 * 1. Dry Run: https://yoursite.com/?delete-products=dry
 * 2. Live Run: https://yoursite.com/?delete-products=live
 */
add_action('init', 'custom_bulk_delete_products_and_categories');

function custom_bulk_delete_products_and_categories() {
    // 1. Security Check: Only run if the user is an administrator
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    // 2. Check if our specific query parameter is set
    if ( ! isset( $_GET['delete-products'] ) ) {
        return;
    }

    $mode = sanitize_text_field( $_GET['delete-products'] ); // 'dry' or 'live'
    
    if ( ! in_array( $mode, ['dry', 'live'] ) ) {
        wp_die( 'Invalid mode. Use ?delete-products=dry or ?delete-products=live' );
    }

    // 3. DEFINE YOUR EXCEPTIONS HERE (Use Category Slugs ONLY)
    // These categories AND their products will be completely untouched.
    $excluded_category_slugs = array(
        "manoush-traditional",
        "signature-our-specialty",
        "wraps",
        "classic-pizza",
        "dessert-pizza",
        "breakfast",
        "burgers",
        "drinks",
        "double-deckers",
        "sides"
    );

    // 4. Get the excluded category IDs based on slugs
    $excluded_cat_ids = array();
    foreach ( $excluded_category_slugs as $slug ) {
        $term = get_term_by( 'slug', $slug, 'product_cat' );
        if ( $term ) {
            $excluded_cat_ids[] = (int) $term->term_id;
        }
    }

    // If no valid excluded categories are found, stop to prevent accidental mass deletion
    if ( empty( $excluded_cat_ids ) ) {
        wp_die( 'ERROR: None of the provided excluded category slugs exist. Aborting to prevent deleting everything.' );
    }

    // 5. Query all WooCommerce Products
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => -1,
        'post_status'    => 'any',
        'fields'         => 'ids', // Only get IDs to save memory
    );
    $all_product_ids = get_posts( $args );

    $products_to_delete = array();
    $products_kept = 0;

    foreach ( $all_product_ids as $product_id ) {
        // Get the product's categories
        $product_cats = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
        
        $is_excluded = false;
        
        // Check if the product belongs to any of the excluded categories
        if ( ! empty( $product_cats ) && ! is_wp_error( $product_cats ) ) {
            foreach ( $product_cats as $cat_id ) {
                if ( in_array( (int) $cat_id, $excluded_cat_ids, true ) ) {
                    $is_excluded = true;
                    break;
                }
            }
        }

        if ( $is_excluded ) {
            $products_kept++;
        } else {
            $products_to_delete[] = $product_id;
        }
    }

    // 6. Execute Deletion or Dry Run
    $output = "<h2>WooCommerce Bulk Delete Report</h2>";
    $output .= "<p><strong>Mode:</strong> " . strtoupper($mode) . "</p>";
    $output .= "<p><strong>Excluded Categories (Keeping):</strong> " . implode(', ', $excluded_category_slugs) . "</p>";
    
    if ( $mode === 'dry' ) {
        $output .= "<h3>DRY RUN RESULTS (Nothing was deleted)</h3>";
        $output .= "<p>Products to be <span style='color:red;'>DELETED</span>: " . count( $products_to_delete ) . "</p>";
        $output .= "<p>Products to be <span style='color:green;'>KEPT</span>: " . $products_kept . "</p>";
        $output .= "<p>To execute this, change the URL to <code>?delete-products=live</code></p>";
        
        wp_die( $output, 'Dry Run Complete', array( 'response' => 200 ) );
        
    } elseif ( $mode === 'live' ) {
        
        // Delete Products (force delete bypasses trash)
        $deleted_count = 0;
        foreach ( $products_to_delete as $product_id ) {
            wp_delete_post( $product_id, true ); 
            $deleted_count++;
        }

        // Delete Categories (Except Excluded ones)
        $deleted_cats_count = 0;
        
        // Get all product categories
        $all_cats = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ) );

        if ( ! is_wp_error( $all_cats ) && ! empty( $all_cats ) ) {
            foreach ( $all_cats as $cat ) {
                // If it's in our excluded list, skip it completely
                if ( in_array( (int) $cat->term_id, $excluded_cat_ids, true ) ) {
                    continue; 
                }
                
                // Delete the category
                wp_delete_term( $cat->term_id, 'product_cat' );
                $deleted_cats_count++;
            }
        }

        $output .= "<h3>LIVE RUN COMPLETE</h3>";
        $output .= "<p>Products Deleted: " . $deleted_count . "</p>";
        $output .= "<p>Products Kept: " . $products_kept . "</p>";
        $output .= "<p>Categories Deleted: " . $deleted_cats_count . "</p>";

        wp_die( $output, 'Deletion Complete', array( 'response' => 200 ) );
    }
}



/**
 * One-off: sell every product at every store (WQMS).
 * Run: https://yoursite.com/?wqms_assign_all=1   (admin only; remove after use)
 * Add &dry=1 to preview without saving.
 */
add_action( 'init', function () {
    if ( empty( $_GET['wqms_assign_all'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }

    $tax = 'wqms_store_availability';
    if ( ! taxonomy_exists( $tax ) || ! class_exists( 'WQMS_Store' ) ) {
        wp_die( 'WQMS plugin is not active.' );
    }

    // Make sure every store has its availability term, and collect the term slugs.
    $slugs = array();
    foreach ( WQMS_Store::get_stores() as $store_id => $store ) {
        if ( ! get_term_by( 'slug', $store_id, $tax ) ) {
            wp_insert_term( $store['name'], $tax, array( 'slug' => $store_id ) );
        }
        $slugs[] = (string) $store_id;
    }
    if ( ! $slugs ) {
        wp_die( 'No stores found.' );
    }

    $ids = get_posts( array(
        'post_type'      => 'product',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ) );

    $dry = ! empty( $_GET['dry'] );
    if ( ! $dry ) {
        foreach ( $ids as $id ) {
            wp_set_object_terms( $id, $slugs, $tax ); // replaces any existing assignment
        }
    }

    wp_die( sprintf(
        '%s %d products to %d stores (%s).',
        $dry ? 'Dry run: would assign' : 'Assigned',
        count( $ids ),
        count( $slugs ),
        esc_html( implode( ', ', $slugs ) )
    ) );
} );
