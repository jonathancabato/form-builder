<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Main Form Builder class - now modular and delegating to specialized components.
 */
class Form_Builder {

    /**
     * Field manager instance.
     *
     * @var Form_Builder_Field_Manager
     */
    private $field_manager;
    
    /**
     * Submission handler instance.
     *
     * @var Form_Builder_Submission_Handler
     */
    private $submission_handler;
    
    /**
     * Admin menu handler instance.
     *
     * @var Form_Builder_Admin_Menu
     */
    private $admin_menu;
    
    /**
     * Admin meta boxes handler instance.
     *
     * @var Form_Builder_Admin_Meta_Boxes
     */
    private $admin_meta_boxes;
    
    /**
     * Assets handler instance.
     *
     * @var Form_Builder_Assets_Handler
     */
    private $assets_handler;

    /**
     * Constructor.
     */
    public function __construct() {
        // Load components
        $this->load_components();
    }

    /**
     * Initialize the plugin.
     */
    public function init() {
        // Register custom post types and shortcodes
        add_action( 'init', array( $this, 'register_post_type_forms' ) );
        add_action( 'init', array( $this, 'register_post_type_submissions' ) );
        add_action( 'init', array( $this, 'register_shortcodes' ) );

        // Customize submissions list view
        add_filter( 'manage_fb_submission_posts_columns', array( $this, 'set_submission_columns' ) );
        add_action( 'manage_fb_submission_posts_custom_column', array( $this, 'submission_column_content' ), 10, 2 );
    }
    
    /**
     * Load modular components.
     */
    private function load_components() {
        // Load field manager
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/fields/class-field-manager.php';
        $this->field_manager = new Form_Builder_Field_Manager();
        
        // Load submission handler
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/submission/class-submission-handler.php';
        $this->submission_handler = new Form_Builder_Submission_Handler();
        
        // Load admin components
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/admin/class-admin-menu.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/admin/class-admin-meta-boxes.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/admin/class-assets-handler.php';
        
        $this->admin_menu = new Form_Builder_Admin_Menu();
        $this->admin_meta_boxes = new Form_Builder_Admin_Meta_Boxes( $this->field_manager );
        $this->assets_handler = new Form_Builder_Assets_Handler();
    }

    /**
     * Register shortcodes.
     */
    public function register_shortcodes() {
        add_shortcode( 'form_builder', array( $this, 'render_form_shortcode' ) );
    }

    /**
     * Render form shortcode.
     *
     * @param array  $atts Shortcode attributes.
     * @param string $content Shortcode content.
     * @return string Form HTML.
     */
    public function render_form_shortcode( $atts = array(), $content = null ) {
        $atts = shortcode_atts( array( 'id' => '' ), $atts, 'form_builder' );
        $id = sanitize_text_field( $atts['id'] );

        // If an fb_form post exists for this ID, render the actual form
        $post_title = '';
        $form_fields = array();
        $form_structure = array();
        $form_settings = array();
        
        if ( is_numeric( $id ) ) {
            $post_obj = get_post( (int) $id );
            if ( $post_obj && $post_obj->post_type === 'fb_form' && in_array( $post_obj->post_status, array( 'publish', 'private' ), true ) ) {
                $post_title = $post_obj->post_title;
                $form_fields = get_post_meta( $id, '_fb_form_fields', true );
                $form_structure = get_post_meta( $id, '_fb_form_structure', true );
                $form_settings = get_post_meta( $id, '_fb_form_settings', true );
            }
        }

        // Check if we should show a success message
        $show_success = false;
        $success_message = __( 'Thank you! Your form has been submitted successfully.', 'form-builder' );
        
        if ( isset( $_GET['fb_submitted'] ) && $_GET['fb_submitted'] === '1' ) {
            $show_success = true;
            
            // Get custom success message from form settings if available
            if ( ! empty( $form_settings['thank_you_message'] ) ) {
                $success_message = $form_settings['thank_you_message'];
            }
        }

        ob_start();
        ?>
        <div class="form-builder-wrapper" data-form-id="<?php echo esc_attr( $id ); ?>">
            <?php if ( $show_success ) : ?>
                <div class="fb-success-message" style="background: #d4edda; color: #155724; padding: 15px; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px;">
                    <?php echo esc_html( $success_message ); ?>
                </div>
            <?php else : ?>
                <?php if ( ! empty( $post_title ) ) : ?>
                    <h3 class="form-title"><?php echo esc_html( $post_title ); ?></h3>
                <?php endif; ?>
                
                <form class="form-builder-form fb-form-<?php echo esc_attr( $id ); ?>" method="post" action="">
                    <?php wp_nonce_field( 'fb_submit_form_' . $id, 'fb_form_nonce' ); ?>
                    <input type="hidden" name="fb_form_id" value="<?php echo esc_attr( $id ); ?>" />
                    
                    <?php
                    // Render form structure (new format with grids) or legacy fields
                    if ( is_array( $form_structure ) && isset( $form_structure['fields'] ) && ! empty( $form_structure['fields'] ) ) :
                        $field_index = 0;
                        foreach ( $form_structure['fields'] as $item ) :
                            if ( isset( $item['type'] ) ) :
                                if ( $item['type'] === 'field' && isset( $item['data'] ) ) :
                                    // Regular field
                                    echo $this->field_manager->render_field( $item['data'], $field_index );
                                    $field_index++;
                                elseif ( $item['type'] === 'grid' ) :
                                    // Grid container
                                    $grid_html = $this->render_form_grid( $item, $field_index );
                                    echo $grid_html;
                                    // Count fields in grid for proper indexing
                                    if ( isset( $item['columns'] ) && is_array( $item['columns'] ) ) {
                                        foreach ( $item['columns'] as $column ) {
                                            if ( is_array( $column ) ) {
                                                $field_index += count( $column );
                                            }
                                        }
                                    }
                                endif;
                            endif;
                        endforeach;
                    else :
                        // Legacy format - just individual fields
                        if ( ! empty( $form_fields ) ) :
                            foreach ( $form_fields as $index => $field ) :
                                echo $this->field_manager->render_field( $field, $index );
                            endforeach;
                        endif;
                    endif;
                    ?>
                    
                    <div class="fb-form-submit">
                        <button type="submit" class="fb-submit-btn">
                            <?php echo ! empty( $form_settings['submit_button_text'] ) ? esc_html( $form_settings['submit_button_text'] ) : esc_html__( 'Submit', 'form-builder' ); ?>
                        </button>
                        <?php if ( ! empty( $form_settings['show_reset_button'] ) ) : ?>
                            <button type="reset" class="fb-reset-btn">
                                <?php echo ! empty( $form_settings['reset_button_text'] ) ? esc_html( $form_settings['reset_button_text'] ) : esc_html__( 'Reset', 'form-builder' ); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render form grid (placeholder implementation).
     *
     * @param array $grid_data Grid data.
     * @param int   $start_field_index Starting field index.
     * @return string Grid HTML.
     */
    private function render_form_grid( $grid_data, $start_field_index ) {
        // This is a simplified implementation - the full grid rendering would be more complex
        ob_start();
        
        $layout = $grid_data['layout'] ?? '2-col';
        $columns = $grid_data['columns'] ?? array();
        
        echo '<div class="fb-grid fb-grid-' . esc_attr( $layout ) . '">';
        
        $field_index = $start_field_index;
        foreach ( $columns as $column ) {
            echo '<div class="fb-grid-column">';
            if ( is_array( $column ) ) {
                foreach ( $column as $field ) {
                    echo $this->field_manager->render_field( $field, $field_index );
                    $field_index++;
                }
            }
            echo '</div>';
        }
        
        echo '</div>';
        
        return ob_get_clean();
    }

    /**
     * Register custom post type for forms.
     */
    public function register_post_type_forms() {
        $labels = array(
            'name'               => __( 'Forms', 'form-builder' ),
            'singular_name'      => __( 'Form', 'form-builder' ),
            'menu_name'          => __( 'Forms', 'form-builder' ),
            'name_admin_bar'     => __( 'Form', 'form-builder' ),
            'add_new'            => __( 'Add New', 'form-builder' ),
            'add_new_item'       => __( 'Add New Form', 'form-builder' ),
            'new_item'           => __( 'New Form', 'form-builder' ),
            'edit_item'          => __( 'Edit Form', 'form-builder' ),
            'view_item'          => __( 'View Form', 'form-builder' ),
            'all_items'          => __( 'All Forms', 'form-builder' ),
            'search_items'       => __( 'Search Forms', 'form-builder' ),
            'parent_item_colon'  => __( 'Parent Forms:', 'form-builder' ),
            'not_found'          => __( 'No forms found.', 'form-builder' ),
            'not_found_in_trash' => __( 'No forms found in Trash.', 'form-builder' )
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => false,
            'query_var'          => false,
            'rewrite'            => false,
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => array( 'title' ),
        );

        register_post_type( 'fb_form', $args );
    }

    /**
     * Register custom post type for submissions.
     */
    public function register_post_type_submissions() {
        $labels = array(
            'name'               => __( 'Form Submissions', 'form-builder' ),
            'singular_name'      => __( 'Form Submission', 'form-builder' ),
            'menu_name'          => __( 'Submissions', 'form-builder' ),
            'name_admin_bar'     => __( 'Form Submission', 'form-builder' ),
            'add_new'            => __( 'Add New', 'form-builder' ),
            'add_new_item'       => __( 'Add New Submission', 'form-builder' ),
            'new_item'           => __( 'New Submission', 'form-builder' ),
            'edit_item'          => __( 'View Submission', 'form-builder' ),
            'view_item'          => __( 'View Submission', 'form-builder' ),
            'all_items'          => __( 'All Submissions', 'form-builder' ),
            'search_items'       => __( 'Search Submissions', 'form-builder' ),
            'parent_item_colon'  => __( 'Parent Submissions:', 'form-builder' ),
            'not_found'          => __( 'No submissions found.', 'form-builder' ),
            'not_found_in_trash' => __( 'No submissions found in Trash.', 'form-builder' )
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => false,
            'query_var'          => false,
            'rewrite'            => false,
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => array( 'title' ),
            'capabilities'       => array(
                'create_posts' => false,
            ),
            'map_meta_cap'       => true,
        );

        register_post_type( 'fb_submission', $args );
    }

    /**
     * Set custom columns for submissions list.
     *
     * @param array $columns Default columns.
     * @return array Modified columns.
     */
    public function set_submission_columns( $columns ) {
        $new_columns = array(
            'cb' => $columns['cb'],
            'title' => __( 'Submission', 'form-builder' ),
            'form' => __( 'Form', 'form-builder' ),
            'date' => __( 'Date', 'form-builder' ),
        );
        return $new_columns;
    }

    /**
     * Display custom column content for submissions.
     *
     * @param string $column  Column name.
     * @param int    $post_id Post ID.
     */
    public function submission_column_content( $column, $post_id ) {
        switch ( $column ) {
            case 'form':
                $form_id = get_post_meta( $post_id, '_fb_form_id', true );
                if ( $form_id ) {
                    $form_post = get_post( $form_id );
                    if ( $form_post ) {
                        $edit_url = admin_url( 'post.php?post=' . $form_id . '&action=edit' );
                        echo '<a href="' . esc_url( $edit_url ) . '">' . esc_html( $form_post->post_title ) . '</a>';
                    } else {
                        printf( esc_html__( 'Form #%d (deleted)', 'form-builder' ), $form_id );
                    }
                } else {
                    esc_html_e( 'Unknown', 'form-builder' );
                }
                break;
        }
    }
}