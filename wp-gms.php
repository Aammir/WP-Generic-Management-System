<?php
/**
 * Plugin Name: WP Generic Management System
 * Plugin URI:  https://github.com/Aammir/wp-generic-management-system
 * Description: GMS is a flexible management system plugin that allows you to create custom modules with fields<em>(acf fields)</em> and manage records without any coding.<br><strong>(Important: When naming modules (CPTs), taxonomies, or ACF fields, please ensure each name is unique to avoid conflicts. Examples of recommended naming conventions: gms_cpt, gms_tax, xyz_cpt, xyz_tax, etc.)</strong>
 * Version:    2
 * Author:      Aamir
 * Author URI:  
 * Text Domain: wp-gms
 */

define( 'GMS_PATH', plugin_dir_path( __FILE__ ) );
define( 'GMS_URL', plugin_dir_url( __FILE__ ) );


// Check for ACF on every admin page load
add_action( 'admin_init', 'gms_check_for_acf' );

function gms_check_for_acf() {
    // Only run this check if our plugin is active
    if ( ! is_plugin_active( plugin_basename( __FILE__ ) ) ) {
        return;
    }
    
    // Check if ACF is missing
    if ( ! function_exists( 'acf_add_local_field_group' ) ) {
        // Deactivate our plugin
        deactivate_plugins( plugin_basename( __FILE__ ) );
        
        // Show error message
        add_action( 'admin_notices', 'gms_acf_missing_notice' );
        
        // Remove the 'activated' flag to prevent confusion
        if ( isset( $_GET['activate'] ) ) {
            unset( $_GET['activate'] );
        }
    }
}

function gms_acf_missing_notice() {
    ?>
    <div class="error notice is-dismissible">
        <p><strong>GMS Dynamic Modules</strong> can not be activated. It requires the <a href="https://wordpress.org/plugins/advanced-custom-fields/" target="_blank">Advanced Custom Fields</a> plugin to be installed and activated.</p>
    </div>
    <?php
}

// Activation hook only for rewrite rules
register_activation_hook( __FILE__, 'gms_activate' );

function gms_activate() {
    flush_rewrite_rules();
}

// Initialize plugin - ONLY if ACF is active
function gms_init() {
    // Stop execution if ACF not active OR if our plugin is not active
    if ( ! function_exists('acf_add_local_field_group') || ! is_plugin_active( plugin_basename( __FILE__ ) ) ) {
        return;
    }

    require_once GMS_PATH . 'includes/gms-admin.php';
    require_once GMS_PATH . 'includes/gms-modules.php';  
    require_once GMS_PATH . 'includes/gms-dynamic-modules.php';
    require_once GMS_PATH . 'includes/gms-taxonomy-manager.php';
    require_once GMS_PATH . 'includes/gms-filters.php';
    require_once GMS_PATH . 'includes/gms-module-fields.php';
}
add_action( 'plugins_loaded', 'gms_init' );

// Flush rewrites on deactivation
function gms_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'gms_deactivate' );


