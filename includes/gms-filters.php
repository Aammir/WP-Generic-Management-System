<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * GMS Dynamic Taxonomy Filters
 * Creates filters for all GMS modules and their associated taxonomies
 */

/**
 * Display taxonomy filters on post list pages for GMS modules
 */
function gms_display_taxonomy_filters() {
    global $typenow, $pagenow;
    
    // Only show on post list pages, not add/edit pages
    if ( $pagenow !== 'edit.php' || empty( $typenow ) ) {
        return;
    }
    
    // Check if current post type is a GMS module
    if ( ! gms_is_module_post_type( $typenow ) ) {
        return;
    }
    
    // Get taxonomies associated with this post type
    $taxonomies = gms_get_module_taxonomies( $typenow );
    
    if ( empty( $taxonomies ) ) {
        return;
    }
    
    ob_start();
    echo '<div class="filters-gms">';
    echo '<p><h3>Filters:</h3></p>';
    foreach ( $taxonomies as $taxonomy_slug => $taxonomy_name ) {
        $selected = isset( $_GET[$taxonomy_slug] ) ? sanitize_text_field( $_GET[$taxonomy_slug] ) : '';
        $taxonomy_obj = get_taxonomy( $taxonomy_slug );
        
        if ( ! $taxonomy_obj ) {
            continue;
        }
        
        $terms = get_terms([
            'taxonomy'   => $taxonomy_slug,
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC'
        ]);
        
        if ( is_wp_error( $terms ) || empty( $terms ) ) {
            continue;
        }
        
        echo '<div class="taxonomy-filter ' . esc_attr( $taxonomy_slug ) . '-filter">';
        
        echo '<span class="filter-label">' . esc_html( $taxonomy_obj->labels->name ) . ': </span>';
        
        // "All" link with total post count
        $all_class = empty( $selected ) ? 'class="current"' : '';
        $current_url = $_SERVER['REQUEST_URI'];
        $all_url = remove_query_arg( $taxonomy_slug, $current_url );
        $total_posts = wp_count_posts( $typenow );
        $total_count = $total_posts->publish ?? 0;
        
        echo '<a href="' . esc_url( $all_url ) . '" ' . $all_class . '>All (' . $total_count . ')</a>';
        
        // Individual term links
        foreach ( $terms as $term ) {
            $term_class = ( $selected === $term->slug ) ? 'class="current"' : '';
            $term_url = add_query_arg( $taxonomy_slug, $term->slug, $current_url );
            
            // Get post count for this term
            $term_count = gms_get_term_post_count( $term->term_id, $typenow );
            
            echo '<span class="filter-separator"> | </span>';
            echo '<a href="' . esc_url( $term_url ) . '" ' . $term_class . '>' . 
                 esc_html( $term->name ) . ' (' . $term_count . ')</a>';
        }
        
        // Reset filters link
        $reset_url = admin_url( 'edit.php?post_type=' . $typenow );
        echo '<a href="' . esc_url( $reset_url ) . '" class="reset-filters">Reset Filters</a>';
        echo '</div>';
    }
    
    echo '</div>';
    $output = ob_get_clean();
    echo $output;
}

/**
 * Check if post type is a GMS module
 */
function gms_is_module_post_type( $post_type ) {
    // Get all GMS modules
    $modules = get_posts([
        'post_type'      => 'gms_module',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids'
    ]);
    
    foreach ( $modules as $module_id ) {
        $module_slug = get_post_meta( $module_id, 'gms_module_slug', true );
        if ( $module_slug === $post_type ) {
            return true;
        }
    }
    
    return false;
}

/**
 * Get taxonomies associated with a GMS module
 */
function gms_get_module_taxonomies( $post_type ) {
    $taxonomies = [];
    
    // Get all GMS taxonomies
    $gms_taxonomies = get_posts([
        'post_type'      => 'gms_taxonomy',
        'post_status'    => 'publish',
        'posts_per_page' => -1
    ]);
    
    foreach ( $gms_taxonomies as $taxonomy_post ) {
        $config = get_post_meta( $taxonomy_post->ID, 'gms_taxonomy_config', true );
        $attached_modules = get_post_meta( $taxonomy_post->ID, 'gms_attached_modules', true ) ?: [];
        
        // Check if this taxonomy is attached to the current post type
        if ( in_array( $post_type, $attached_modules ) && ! empty( $config['slug'] ) ) {
            $taxonomies[$config['slug']] = $taxonomy_post->post_title;
        }
    }
    
    return $taxonomies;
}

/**
 * Get post count for a specific term and post type
 */
function gms_get_term_post_count( $term_id, $post_type ) {
    global $wpdb;
    
    $term = get_term( $term_id );
    if ( is_wp_error( $term ) ) {
        return 0;
    }
    
    // Direct database query to avoid recursion
    $count = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(DISTINCT p.ID) 
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
         INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
         WHERE p.post_type = %s 
         AND p.post_status = 'publish'
         AND tt.term_id = %d",
        $post_type,
        $term_id
    ));
    
    return intval( $count );
}

/**
 * Modify query to filter posts by selected taxonomy term
 */
function gms_filter_posts_by_taxonomy( $query ) {
    global $pagenow;
    
    // Only run on main query in admin post list pages
    if ( ! is_admin() || ! $query->is_main_query() || $pagenow !== 'edit.php' ) {
        return;
    }
    
    $post_type = $query->get( 'post_type' );
    
    // Only apply to GMS module post types
    if ( ! gms_is_module_post_type( $post_type ) ) {
        return;
    }
    
    $taxonomies = gms_get_module_taxonomies( $post_type );
    
    foreach ( $taxonomies as $taxonomy_slug => $taxonomy_name ) {
        if ( isset( $_GET[$taxonomy_slug] ) && ! empty( $_GET[$taxonomy_slug] ) ) {
            $term_value = sanitize_text_field( $_GET[$taxonomy_slug] );
            
            // Handle both slug and numeric ID
            if ( is_numeric( $term_value ) ) {
                $term = get_term_by( 'id', $term_value, $taxonomy_slug );
                if ( $term ) {
                    $term_value = $term->slug;
                }
            }
            
            $query->set( $taxonomy_slug, $term_value );
        }
    }
}

/**
 * Enqueue CSS for styling the taxonomy filter links
 */
function gms_enqueue_filter_styles() {
    global $typenow, $pagenow;
    
    if ( $pagenow !== 'edit.php' || ! gms_is_module_post_type( $typenow ) ) {
        return;
    }
    
    wp_enqueue_style( 'gms-taxonomy-filters', GMS_URL . 'assets/gms-filters.css', [], '1.0' );
    
    // Inline CSS if external file doesn't exist
    $css = '
        .filters-gms {
            margin-bottom: 15px;
            padding: 15px;
            background: #f9f9f9;
            border: 1px solid #e1e1e1;
            border-radius: 4px;
        }
        
        .taxonomy-filter {
            margin-bottom: 10px;
            font-size: 14px;
            line-height: 1.6;
        }
        
        .taxonomy-filter:last-child {
            margin-bottom: 0;
        }
        
        .filter-label {
            font-weight: 600;
            color: #23282d;
            margin-right: 10px;
        }
        
        .taxonomy-filter a {
            text-decoration: none;
            color: #0073aa;
            padding: 4px 8px;
            border-radius: 3px;
            transition: all 0.2s ease;
            font-size: 13px;
            display: inline-block;
        }
        
        .taxonomy-filter a:hover {
            background-color: #f0f6fc;
            color: #005177;
        }
        
        .taxonomy-filter a.current {
            font-weight: bold;
            background-color: #0073aa;
            color: #fff;
        }
        
        .filter-separator {
            color: #666;
            margin: 0 5px;
        }
        
        .reset-filters {
            border: 1px solid #0073aa;
            margin-left: 15px;
            padding: 4px 12px !important;
        }
        
        .reset-filters:hover {
            background-color: #0073aa;
            color: #fff;
        }
        
        /* Adjust admin layout */
        .tablenav.top {
            margin-bottom: 10px;
        }
    ';
    
    wp_add_inline_style( 'gms-taxonomy-filters', $css );
}

// Hook everything up
add_action( 'all_admin_notices', 'gms_display_taxonomy_filters', 5 );
add_filter( 'parse_query', 'gms_filter_posts_by_taxonomy' );
add_action( 'admin_enqueue_scripts', 'gms_enqueue_filter_styles' );