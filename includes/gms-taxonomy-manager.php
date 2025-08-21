<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * ==========================================================
 *  GMS Taxonomy Manager (Procedural Version)
 * ==========================================================
 */

// Register all hooks
add_action( 'init', 'gms_register_taxonomy_cpt' );
add_action( 'admin_menu', 'gms_add_taxonomy_menu' );
add_action( 'admin_post_gms_save_taxonomy', 'gms_handle_save_taxonomy' );
add_action( 'admin_post_gms_delete_taxonomy', 'gms_handle_delete_taxonomy' );
add_action( 'init', 'gms_register_custom_taxonomies', 15 ); // After modules are registered
add_action( 'admin_enqueue_scripts', 'gms_enqueue_taxonomy_admin_scripts' );

/**
 * Register CPT to store taxonomy configurations
 */
function gms_register_taxonomy_cpt() {
    register_post_type( 'gms_taxonomy', [
        'labels' => [
            'name'          => __( 'Custom Taxonomies', 'wp-gms' ),
            'singular_name' => __( 'Custom Taxonomy', 'wp-gms' ),
        ],
        'public'   => false,
        'show_ui'  => false,
        'supports' => [ 'title' ],
    ]);
}

/**
 * Add taxonomy management menu
 */
function gms_add_taxonomy_menu() {
    add_submenu_page(
        'gms-dashboard',
        __( 'Manage Taxonomies', 'wp-gms' ),
        __( 'Manage Taxonomies', 'wp-gms' ),
        'manage_options',
        'gms-taxonomies',
        'gms_render_taxonomy_page'
    );
}

/**
 * Enqueue admin scripts
 */
function gms_enqueue_taxonomy_admin_scripts( $hook ) {
    if ( $hook !== 'management-system_page_gms-taxonomies' ) {
        return;
    }

 
}

/**
 * Render taxonomy page router
 */
function gms_render_taxonomy_page() {
    $action = $_GET['action'] ?? 'list';
    $taxonomy_id = $_GET['taxonomy_id'] ?? 0;

    switch ( $action ) {
        case 'add':
            gms_render_taxonomy_form();
            break;
        case 'edit':
            gms_render_taxonomy_form( $taxonomy_id );
            break;
        default:
            gms_render_taxonomy_list();
            break;
    }
}

/**
 * Render taxonomy list
 */
function gms_render_taxonomy_list() {
    $taxonomies = get_posts([
        'post_type'      => 'gms_taxonomy',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC'
    ]);

    ?>
    <div class="wrap">
        <h1>
            <?php _e( 'Manage Custom Taxonomies', 'wp-gms' ); ?>
            <a href="<?php echo admin_url( 'admin.php?page=gms-taxonomies&action=add' ); ?>" class="page-title-action">
                <?php _e( 'Add New Taxonomy', 'wp-gms' ); ?>
            </a>
        </h1>

        <?php if ( isset( $_GET['message'] ) ): ?>
            <div class="notice notice-success is-dismissible">
                <p>
                    <?php 
                    switch ( $_GET['message'] ) {
                        case 'created': _e( 'Taxonomy created successfully!', 'wp-gms' ); break;
                        case 'updated': _e( 'Taxonomy updated successfully!', 'wp-gms' ); break;
                        case 'deleted': _e( 'Taxonomy deleted successfully!', 'wp-gms' ); break;
                    }
                    ?>
                </p>
            </div>
        <?php endif; ?>

        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th><?php _e( 'Taxonomy Name', 'wp-gms' ); ?></th>
                    <th><?php _e( 'Slug', 'wp-gms' ); ?></th>
                    <th><?php _e( 'Attached to Modules', 'wp-gms' ); ?></th>
                    <th><?php _e( 'Type', 'wp-gms' ); ?></th>
                    <th><?php _e( 'Actions', 'wp-gms' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ( empty( $taxonomies ) ): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 20px;">
                            <?php _e( 'No custom taxonomies found. Create your first taxonomy!', 'wp-gms' ); ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ( $taxonomies as $taxonomy ): ?>
                        <?php
                        $config = get_post_meta( $taxonomy->ID, 'gms_taxonomy_config', true );
                        $attached_modules = get_post_meta( $taxonomy->ID, 'gms_attached_modules', true ) ?: [];
                        ?>
                        <tr>
                            <td><strong><?php echo esc_html( $taxonomy->post_title ); ?></strong></td>
                            <td><code><?php echo esc_html( $config['slug'] ?? '' ); ?></code></td>
                            <td>
                                <?php 
                                if ( !empty( $attached_modules ) ) {
                                    $module_names = [];
                                    foreach ( $attached_modules as $module_slug ) {
                                        $module_post = get_posts([
                                            'post_type'      => 'gms_module',
                                            'meta_key'       => 'gms_module_slug',
                                            'meta_value'     => $module_slug,
                                            'posts_per_page' => 1
                                        ]);
                                        if ( $module_post ) {
                                            $module_names[] = $module_post[0]->post_title;
                                        }
                                    }
                                    echo esc_html( implode( ', ', $module_names ) );
                                } else {
                                    echo '<em>' . __( 'No modules attached', 'wp-gms' ) . '</em>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php echo $config['hierarchical'] ? __( 'Hierarchical', 'wp-gms' ) : __( 'Non-hierarchical', 'wp-gms' ); ?>
                            </td>
                            <td>
                                <a href="<?php echo admin_url( 'admin.php?page=gms-taxonomies&action=edit&taxonomy_id=' . $taxonomy->ID ); ?>" class="button button-small">
                                    <?php _e( 'Edit', 'wp-gms' ); ?>
                                </a>
                                <a href="<?php echo wp_nonce_url( admin_url( 'admin-post.php?action=gms_delete_taxonomy&taxonomy_id=' . $taxonomy->ID ), 'gms_delete_taxonomy_' . $taxonomy->ID ); ?>" 
                                   class="button button-small button-link-delete" 
                                   onclick="return confirm('<?php _e( 'Are you sure you want to delete this taxonomy?', 'wp-gms' ); ?>')">
                                    <?php _e( 'Delete', 'wp-gms' ); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/**
 * Render taxonomy form (used for add/edit)
 */
function gms_render_taxonomy_form( $taxonomy_id = 0 ) {
    $is_edit = $taxonomy_id ? true : false;
    $taxonomy = $is_edit ? get_post( $taxonomy_id ) : null;
    $config = $is_edit ? get_post_meta( $taxonomy_id, 'gms_taxonomy_config', true ) : [];
    $attached_modules = $is_edit ? ( get_post_meta( $taxonomy_id, 'gms_attached_modules', true ) ?: [] ) : [];

    $form_title = $is_edit ? __( 'Edit Taxonomy', 'wp-gms' ) : __( 'Add New Taxonomy', 'wp-gms' );

    // Get available modules
    $available_modules = get_posts([
        'post_type'      => 'gms_module',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC'
    ]);

    require_once GMS_PATH . 'views/taxonomy-form.php'; 
}

/**
 * Handle save taxonomy
 */
function gms_handle_save_taxonomy() {
    if ( !current_user_can( 'manage_options' ) ) wp_die( __( 'Insufficient permissions', 'wp-gms' ) );
    if ( !wp_verify_nonce( $_POST['gms_taxonomy_nonce'], 'gms_save_taxonomy' ) ) wp_die( __( 'Security check failed', 'wp-gms' ) );

    $taxonomy_id      = $_POST['taxonomy_id'] ?? 0;
    $taxonomy_name    = sanitize_text_field( $_POST['taxonomy_name'] );
    $taxonomy_slug    = sanitize_title( $_POST['taxonomy_slug'] );
    $attached_modules = $_POST['attached_modules'] ?? [];
    $is_edit          = !empty( $taxonomy_id );

    $config = [
        'slug'            => $taxonomy_slug,
        'hierarchical'    => !empty( $_POST['hierarchical'] ),
        'show_ui'         => !empty( $_POST['show_ui'] ),
        'show_admin_column'=>!empty( $_POST['show_admin_column'] ),
        'show_in_rest'    => !empty( $_POST['show_in_rest'] ),
    ];

    if ( $is_edit ) {
        wp_update_post([ 'ID' => $taxonomy_id, 'post_title' => $taxonomy_name ]);
        $message = 'updated';
    } else {
        $taxonomy_id = wp_insert_post([ 'post_type' => 'gms_taxonomy', 'post_title' => $taxonomy_name, 'post_status' => 'publish' ]);
        $message = 'created';
    }

    update_post_meta( $taxonomy_id, 'gms_taxonomy_config', $config );
    update_post_meta( $taxonomy_id, 'gms_attached_modules', $attached_modules );

    wp_redirect( admin_url( 'admin.php?page=gms-taxonomies&message=' . $message ) );
    exit;
}

/**
 * Handle delete taxonomy
 */
function gms_handle_delete_taxonomy() {
    if ( !current_user_can( 'manage_options' ) ) wp_die( __( 'Insufficient permissions', 'wp-gms' ) );

    $taxonomy_id = $_GET['taxonomy_id'] ?? 0;
    if ( !wp_verify_nonce( $_GET['_wpnonce'], 'gms_delete_taxonomy_' . $taxonomy_id ) ) wp_die( __( 'Security check failed', 'wp-gms' ) );

    wp_delete_post( $taxonomy_id, true );
    wp_redirect( admin_url( 'admin.php?page=gms-taxonomies&message=deleted' ) );
    exit;
}

/**
 * Register custom taxonomies dynamically
 */
function gms_register_custom_taxonomies() {
    $taxonomies = get_posts([
        'post_type'      => 'gms_taxonomy',
        'post_status'    => 'publish',
        'posts_per_page' => -1
    ]);

    foreach ( $taxonomies as $taxonomy ) {
        $config = get_post_meta( $taxonomy->ID, 'gms_taxonomy_config', true );
        $attached_modules = get_post_meta( $taxonomy->ID, 'gms_attached_modules', true ) ?: [];

        if ( empty( $config['slug'] ) || empty( $attached_modules ) ) continue;

        $labels = [
            'name'          => $taxonomy->post_title,
            'singular_name' => $taxonomy->post_title,
            'menu_name'     => $taxonomy->post_title,
        ];

        $args = [
            'labels'            => $labels,
            'hierarchical'      => $config['hierarchical'],
            'show_ui'           => $config['show_ui'],
            'show_admin_column' => $config['show_admin_column'],
            'rewrite'           => [ 'slug' => $config['slug'] ],
            'show_in_rest'      => $config['show_in_rest'],
            'show_in_graphql'   => true,
        ];

        register_taxonomy( $config['slug'], $attached_modules, $args );
    }
}
