<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Hook into init
add_action( 'init', 'gms_register_dynamic_modules' );

/**
 * Register dynamic modules as custom post types.
 */
function gms_register_dynamic_modules() {

    $modules = get_posts([
        'post_type'      => 'gms_module',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
    ]);

    if ( empty( $modules ) ) {
        return;
    }

    foreach ( $modules as $module ) {
        $slug        = get_post_meta( $module->ID, 'gms_module_slug', true );
        $icon        = get_post_meta( $module->ID, 'gms_module_icon', true );
        $description = get_post_meta( $module->ID, 'gms_module_description', true );

        if ( ! $slug || post_type_exists( $slug ) ) {
            continue;
        }
        $plural   = $module->post_title . 's';
        $singular = $module->post_title;

        $labels = [
            'name'          => $plural,
            'singular_name' => $singular,
            'menu_name'     => $plural,
            'add_new_item'  => sprintf( __( 'Add New %s', 'wp-gms' ), $singular ),
            'edit_item'     => sprintf( __( 'Edit %s', 'wp-gms' ), $singular ),
            'new_item'      => sprintf( __( 'New %s', 'wp-gms' ), $singular ),
            'view_item'     => sprintf( __( 'View %s', 'wp-gms' ), $singular ),
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'has_archive'        => true,
            'show_in_menu'       => true,
            'menu_icon'          => $icon ?: 'dashicons-archive',
            'supports'           => ['title', 'thumbnail', 'custom-fields'],
            'delete_with_user'   => false,
            'show_in_graphql'    => true,
            'show_in_rest'       => true, // ✅ REST API ready
        ];

        // ✅ Register the post type
        register_post_type( $slug, $args );

        // ✅ Optional: Register taxonomy for entities inside this module
        /*
        $taxonomy_slug = $slug . '_entity';

        if ( ! taxonomy_exists( $taxonomy_slug ) ) {
            $tax_labels = [
                'name'              => sprintf( __( '%s Entities', 'wp-gms' ), $module->post_title ),
                'singular_name'     => __( 'Entity', 'wp-gms' ),
                'search_items'      => __( 'Search Entities', 'wp-gms' ),
                'all_items'         => __( 'All Entities', 'wp-gms' ),
                'edit_item'         => __( 'Edit Entity', 'wp-gms' ),
                'update_item'       => __( 'Update Entity', 'wp-gms' ),
                'add_new_item'      => __( 'Add New Entity', 'wp-gms' ),
                'new_item_name'     => __( 'New Entity Name', 'wp-gms' ),
                'menu_name'         => __( 'Entities', 'wp-gms' ),
            ];

            $tax_args = [
                'hierarchical'      => true, // ✅ Entities act like categories
                'labels'            => $tax_labels,
                'show_ui'           => true,
                'show_admin_column' => true,
                'query_var'         => true,
                'rewrite'           => [ 'slug' => $taxonomy_slug ],
                'show_in_rest'      => true, // ✅ Gutenberg + REST
                'show_in_graphql'   => true,
            ];

            register_taxonomy( $taxonomy_slug, $slug, $tax_args );
        }
        */
    }
}
