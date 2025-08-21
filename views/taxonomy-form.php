<div class="wrap">
            <h1>
                <?php echo esc_html( $form_title ); ?>
                <a href="<?php echo admin_url( 'admin.php?page=gms-taxonomies' ); ?>" class="page-title-action">
                    <?php _e( 'Back to List', 'wp-gms' ); ?>
                </a>
            </h1>

            <form method="post" action="<?php echo admin_url( 'admin-post.php' ); ?>" class="gms-taxonomy-form">
                <?php wp_nonce_field( 'gms_save_taxonomy', 'gms_taxonomy_nonce' ); ?>
                <input type="hidden" name="action" value="gms_save_taxonomy">
                <?php if ( $is_edit ): ?>
                    <input type="hidden" name="taxonomy_id" value="<?php echo esc_attr( $taxonomy->ID ); ?>">
                <?php endif; ?>

                <table class="form-table">
                    <tbody>
                        <tr>
                            <th scope="row">
                                <label for="taxonomy_name"><?php _e( 'Taxonomy Name', 'wp-gms' ); ?> <span class="description">(required)</span></label>
                            </th>
                            <td>
                                <input type="text" id="taxonomy_name" name="taxonomy_name" 
                                       value="<?php echo esc_attr( $taxonomy->post_title ?? '' ); ?>" 
                                       class="regular-text" required>
                                <p class="description"><?php _e( 'The name of the taxonomy (e.g., "Departments", "Categories")', 'wp-gms' ); ?></p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="taxonomy_slug"><?php _e( 'Taxonomy Slug', 'wp-gms' ); ?> <span class="description">(required)</span></label>
                            </th>
                            <td>
                                <input type="text" id="taxonomy_slug" name="taxonomy_slug" 
                                       value="<?php echo esc_attr( $config['slug'] ?? '' ); ?>" 
                                       class="regular-text" required pattern="[a-z0-9_-]+">
                                <p class="description"><?php _e( 'URL-friendly version (lowercase, no spaces, dashes/underscores only)', 'wp-gms' ); ?></p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="taxonomy_description"><?php _e( 'Description', 'wp-gms' ); ?></label>
                            </th>
                            <td>
                                <textarea id="taxonomy_description" name="taxonomy_description" 
                                          rows="3" class="large-text"><?php echo esc_textarea( $config['description'] ?? '' ); ?></textarea>
                                <p class="description"><?php _e( 'Optional description for this taxonomy', 'wp-gms' ); ?></p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php _e( 'Attach to Modules', 'wp-gms' ); ?></th>
                            <td>
                                <?php if ( empty( $available_modules ) ): ?>
                                    <p><em><?php _e( 'No modules available. Create a module first!', 'wp-gms' ); ?></em></p>
                                <?php else: ?>
                                    <?php foreach ( $available_modules as $module ): ?>
                                        <?php $module_slug = get_post_meta( $module->ID, 'gms_module_slug', true ); ?>
                                        <label style="display: block; margin-bottom: 5px;">
                                            <input type="checkbox" name="attached_modules[]" 
                                                   value="<?php echo esc_attr( $module_slug ); ?>"
                                                   <?php checked( in_array( $module_slug, $attached_modules ) ); ?>>
                                            <?php echo esc_html( $module->post_title ); ?> 
                                            <code>(<?php echo esc_html( $module_slug ); ?>)</code>
                                        </label>
                                    <?php endforeach; ?>
                                    <p class="description"><?php _e( 'Select which modules this taxonomy should be available for', 'wp-gms' ); ?></p>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php _e( 'Taxonomy Type', 'wp-gms' ); ?></th>
                            <td>
                                <fieldset>
                                    <label>
                                        <input type="radio" name="hierarchical" value="1" 
                                               <?php checked( $config['hierarchical'] ?? false, true ); ?>>
                                        <?php _e( 'Hierarchical (like categories)', 'wp-gms' ); ?>
                                    </label><br>
                                    <label>
                                        <input type="radio" name="hierarchical" value="0" 
                                               <?php checked( $config['hierarchical'] ?? false, false ); ?>>
                                        <?php _e( 'Non-hierarchical (like tags)', 'wp-gms' ); ?>
                                    </label>
                                </fieldset>
                                <p class="description"><?php _e( 'Hierarchical allows parent/child relationships', 'wp-gms' ); ?></p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row"><?php _e( 'Visibility Options', 'wp-gms' ); ?></th>
                            <td>
                                <fieldset>
                                    <label>
                                        <input type="checkbox" name="show_ui" value="1" 
                                               <?php checked( $config['show_ui'] ?? true, true ); ?>>
                                        <?php _e( 'Show in admin menus', 'wp-gms' ); ?>
                                    </label><br>
                                    <label>
                                        <input type="checkbox" name="show_admin_column" value="1" 
                                               <?php checked( $config['show_admin_column'] ?? true, true ); ?>>
                                        <?php _e( 'Show column in posts list', 'wp-gms' ); ?>
                                    </label><br>
                                    <label>
                                        <input type="checkbox" name="show_in_rest" value="1" 
                                               <?php checked( $config['show_in_rest'] ?? true, true ); ?>>
                                        <?php _e( 'Show in REST API', 'wp-gms' ); ?>
                                    </label>
                                </fieldset>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <?php submit_button( $is_edit ? __( 'Update Taxonomy', 'wp-gms' ) : __( 'Create Taxonomy', 'wp-gms' ) ); ?>
            </form>
        </div>

        <style>
        .gms-taxonomy-form .form-table th {
            width: 200px;
        }
        .gms-taxonomy-form fieldset label {
            display: block;
            margin-bottom: 8px;
        }
        </style>

        <script>
        jQuery(document).ready(function($) {
            // Auto-generate slug from name
            $('#taxonomy_name').on('input', function() {
                var name = $(this).val();
                var slug = name.toLowerCase()
                    .replace(/[^a-z0-9\s-_]/g, '')
                    .replace(/\s+/g, '_')
                    .replace(/-+/g, '_');
                $('#taxonomy_slug').val(slug);
            });
        });
        </script>