<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Hook into init
add_action( 'init', 'gms_register_cpt_modules' );

/**
 * Register the GMS Modules custom post type.
 */
function gms_register_cpt_modules() {
    $labels = [
        'name'               => __( 'Modules', 'wp-gms' ),
        'singular_name'      => __( 'Module', 'wp-gms' ),
        'menu_name'          => __( 'Modules', 'wp-gms' ),
        'add_new'            => __( 'Add New Module', 'wp-gms' ),
        'add_new_item'       => __( 'Add New Module', 'wp-gms' ),
        'edit_item'          => __( 'Edit Module', 'wp-gms' ),
        'new_item'           => __( 'New Module', 'wp-gms' ),
        'view_item'          => __( 'View Module', 'wp-gms' ),
        'search_items'       => __( 'Search Modules', 'wp-gms' ),
        'not_found'          => __( 'No modules found', 'wp-gms' ),
        'not_found_in_trash' => __( 'No modules found in trash', 'wp-gms' ),
    ];

    $args = [
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => 'gms-dashboard', // Submenu under Management System
        'capability_type'    => 'post',
        'supports'           => [ 'title', 'custom-fields' ],
        'menu_icon'          => 'dashicons-portfolio',
    ];

    register_post_type( 'gms_module', $args );
}
