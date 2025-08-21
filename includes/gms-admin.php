<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Hook into admin_menu
add_action( 'admin_menu', 'gms_register_menu' );

/**
 * Register the GMS menu page.
 */
function gms_register_menu() {
    add_menu_page(
        __( 'Management System', 'wp-gms' ),
        __( 'Management System', 'wp-gms' ),
        'manage_options',
        'gms-dashboard',
        'gms_render_dashboard',
        'dashicons-networking', // temporary icon
        25
    );
}

/**
 * Render the GMS dashboard page.
 */
function gms_render_dashboard() {
    echo '<div class="wrap">';
    echo '<h1>' . __( 'Generic Management System', 'wp-gms' ) . '</h1>';
    echo '<p>' . __( 'Welcome to your management system plugin!', 'wp-gms' ) . '</p>';
    echo '</div>';
}
