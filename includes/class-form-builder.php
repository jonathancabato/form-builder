<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Form_Builder {

    public function __construct() {
        // constructor if needed
    }

    public function init() {
    // Register custom post type and shortcodes.
    add_action( 'init', array( $this, 'register_post_type_forms' ) );
    add_action( 'init', array( $this, 'register_shortcodes' ) );

    // Admin hooks
    add_action( 'add_meta_boxes', array( $this, 'add_shortcode_meta_box' ) );
    add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
    add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    add_action( 'save_post', array( $this, 'save_form_fields' ) );
    
    // Frontend hooks
    add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
    }

    public function register_shortcodes() {
        add_shortcode( 'form_builder', array( $this, 'render_form_shortcode' ) );
    }

    public function render_form_shortcode( $atts = array(), $content = null ) {
        $atts = shortcode_atts( array( 'id' => '' ), $atts, 'form_builder' );
        $id = sanitize_text_field( $atts['id'] );

        // If an fb_form post exists for this ID, render the actual form
        $post_title = '';
        $form_fields = array();
        
        if ( is_numeric( $id ) ) {
            $post_obj = get_post( (int) $id );
            if ( $post_obj && 'fb_form' === $post_obj->post_type && in_array( $post_obj->post_status, array( 'publish', 'private' ), true ) ) {
                $post_title = $post_obj->post_title;
                $form_fields = get_post_meta( $post_obj->ID, '_fb_form_fields', true );
                if ( ! is_array( $form_fields ) ) {
                    $form_fields = array();
                }
            }
        }

        ob_start();
        ?>
        <div class="form-builder-wrapper" data-form-id="<?php echo esc_attr( $id ); ?>">
            <form class="form-builder-form" method="post" action="">
                <?php if ( ! empty( $form_fields ) ) : ?>
                    <?php foreach ( $form_fields as $index => $field ) : ?>
                        <?php echo $this->render_form_field( $field, $index ); ?>
                    <?php endforeach; ?>
                    
                    <div class="fb-form-submit">
                        <button type="submit" class="fb-submit-btn">
                            <?php esc_html_e( 'Submit', 'form-builder' ); ?>
                        </button>
                    </div>
                <?php else : ?>
                    <p>
                        <?php if ( $post_title ) : ?>
                            <?php echo esc_html( $post_title ); ?> - <?php esc_html_e( 'No fields configured yet.', 'form-builder' ); ?>
                        <?php else : ?>
                            <?php esc_html_e( 'This is a placeholder form', 'form-builder' ); ?> (ID: <?php echo esc_html( $id ); ?>).
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render a single form field.
     */
    private function render_form_field( $field, $index ) {
        $field = wp_parse_args( $field, array(
            'type' => 'textbox',
            'label' => '',
            'placeholder' => '',
            'default_value' => '',
            'required' => false,
            'options' => array()
        ) );

        $field_name = 'fb_field_' . $index;
        $field_id = 'fb_field_' . $index;
        $required_attr = $field['required'] ? 'required' : '';
        $required_indicator = $field['required'] ? ' <span class="fb-required">*</span>' : '';

        ob_start();
        ?>
        <div class="fb-form-field fb-field-<?php echo esc_attr( $field['type'] ); ?>">
            <?php if ( ! empty( $field['label'] ) ) : ?>
                <label for="<?php echo esc_attr( $field_id ); ?>" class="fb-field-label">
                    <?php echo esc_html( $field['label'] ); ?><?php echo $required_indicator; ?>
                </label>
            <?php endif; ?>
            
            <div class="fb-field-input">
                <?php
                switch ( $field['type'] ) {
                    case 'textbox':
                        ?>
                        <input 
                            type="text" 
                            id="<?php echo esc_attr( $field_id ); ?>" 
                            name="<?php echo esc_attr( $field_name ); ?>" 
                            value="<?php echo esc_attr( $field['default_value'] ); ?>"
                            placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
                            <?php echo $required_attr; ?>
                        />
                        <?php
                        break;
                        
                    case 'email':
                        ?>
                        <input 
                            type="email" 
                            id="<?php echo esc_attr( $field_id ); ?>" 
                            name="<?php echo esc_attr( $field_name ); ?>" 
                            value="<?php echo esc_attr( $field['default_value'] ); ?>"
                            placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
                            <?php echo $required_attr; ?>
                        />
                        <?php
                        break;
                        
                    case 'number':
                        ?>
                        <input 
                            type="number" 
                            id="<?php echo esc_attr( $field_id ); ?>" 
                            name="<?php echo esc_attr( $field_name ); ?>" 
                            value="<?php echo esc_attr( $field['default_value'] ); ?>"
                            placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
                            <?php echo $required_attr; ?>
                        />
                        <?php
                        break;
                        
                    case 'password':
                        ?>
                        <input 
                            type="password" 
                            id="<?php echo esc_attr( $field_id ); ?>" 
                            name="<?php echo esc_attr( $field_name ); ?>" 
                            value="<?php echo esc_attr( $field['default_value'] ); ?>"
                            placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
                            <?php echo $required_attr; ?>
                        />
                        <?php
                        break;
                        
                    case 'textarea':
                        ?>
                        <textarea 
                            id="<?php echo esc_attr( $field_id ); ?>" 
                            name="<?php echo esc_attr( $field_name ); ?>" 
                            placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
                            rows="4"
                            <?php echo $required_attr; ?>
                        ><?php echo esc_textarea( $field['default_value'] ); ?></textarea>
                        <?php
                        break;
                        
                    case 'date':
                        ?>
                        <input 
                            type="date" 
                            id="<?php echo esc_attr( $field_id ); ?>" 
                            name="<?php echo esc_attr( $field_name ); ?>" 
                            value="<?php echo esc_attr( $field['default_value'] ); ?>"
                            <?php echo $required_attr; ?>
                        />
                        <?php
                        break;
                        
                    case 'time':
                        ?>
                        <input 
                            type="time" 
                            id="<?php echo esc_attr( $field_id ); ?>" 
                            name="<?php echo esc_attr( $field_name ); ?>" 
                            value="<?php echo esc_attr( $field['default_value'] ); ?>"
                            <?php echo $required_attr; ?>
                        />
                        <?php
                        break;
                        
                    case 'selectbox':
                        ?>
                        <select 
                            id="<?php echo esc_attr( $field_id ); ?>" 
                            name="<?php echo esc_attr( $field_name ); ?>"
                            <?php echo $required_attr; ?>
                        >
                            <?php if ( ! empty( $field['placeholder'] ) ) : ?>
                                <option value=""><?php echo esc_html( $field['placeholder'] ); ?></option>
                            <?php endif; ?>
                            <?php foreach ( $field['options'] as $option ) : ?>
                                <option value="<?php echo esc_attr( $option ); ?>" <?php selected( $field['default_value'], $option ); ?>>
                                    <?php echo esc_html( $option ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php
                        break;
                        
                    case 'radio':
                        ?>
                        <div class="fb-radio-group">
                            <?php foreach ( $field['options'] as $option_index => $option ) : ?>
                                <label class="fb-radio-option">
                                    <input 
                                        type="radio" 
                                        name="<?php echo esc_attr( $field_name ); ?>" 
                                        value="<?php echo esc_attr( $option ); ?>"
                                        <?php checked( $field['default_value'], $option ); ?>
                                        <?php echo $required_attr; ?>
                                    />
                                    <span><?php echo esc_html( $option ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php
                        break;
                        
                    case 'checkbox':
                        ?>
                        <div class="fb-checkbox-group">
                            <?php foreach ( $field['options'] as $option_index => $option ) : ?>
                                <label class="fb-checkbox-option">
                                    <input 
                                        type="checkbox" 
                                        name="<?php echo esc_attr( $field_name ); ?>[]" 
                                        value="<?php echo esc_attr( $option ); ?>"
                                        <?php 
                                        if ( is_array( $field['default_value'] ) ) {
                                            checked( in_array( $option, $field['default_value'] ) );
                                        }
                                        ?>
                                    />
                                    <span><?php echo esc_html( $option ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php
                        break;
                }
                ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Register a custom post type for forms.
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
            'not_found'          => __( 'No forms found.', 'form-builder' ),
            'not_found_in_trash' => __( 'No forms found in Trash.', 'form-builder' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => 'form-builder', // Place under the plugin top-level menu
            'capability_type'    => 'post',
            'supports'           => array( 'title' ),
            'has_archive'        => false,
            'rewrite'            => false,
        );

        register_post_type( 'fb_form', $args );
    }

    /**
     * Show meta boxes on fb_form edit screens.
     */
    public function add_shortcode_meta_box() {
        // Shortcode meta box
        add_meta_box(
            'fb_form_shortcode',
            __( 'Form Shortcode', 'form-builder' ),
            array( $this, 'render_shortcode_meta_box' ),
            'fb_form',
            'side',
            'high'
        );
        
        // Form Builder meta box
        add_meta_box(
            'fb_form_builder',
            __( 'Form Builder', 'form-builder' ),
            array( $this, 'render_form_builder_meta_box' ),
            'fb_form',
            'normal',
            'high'
        );
    }

    public function render_shortcode_meta_box( $post ) {
        $shortcode = sprintf( '[form_builder id="%d"]', $post->ID );
        ?>
        <p>
            <input type="text" readonly style="width:100%;" onfocus="this.select();" value="<?php echo esc_attr( $shortcode ); ?>" />
        </p>
        <p class="description"><?php esc_html_e( 'Copy this shortcode and paste it into any post or page to render this form.', 'form-builder' ); ?></p>
        <?php
    }

    /**
     * Render the Form Builder meta box.
     */
    public function render_form_builder_meta_box( $post ) {
        // Add nonce for security
        wp_nonce_field( 'fb_save_form_fields', 'fb_form_fields_nonce' );
        
        // Get existing form fields
        $form_fields = get_post_meta( $post->ID, '_fb_form_fields', true );
        if ( ! is_array( $form_fields ) ) {
            $form_fields = array();
        }
        ?>
        <div id="fb-form-builder-container">
            <div id="fb-form-fields" class="fb-form-fields">
                <?php if ( ! empty( $form_fields ) ) : ?>
                    <?php foreach ( $form_fields as $index => $field ) : ?>
                        <?php $this->render_field_card( $field, $index ); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="fb-add-field-container">
                <button type="button" id="fb-add-field-btn" class="button button-primary button-large">
                    <span class="dashicons dashicons-plus"></span>
                    <?php esc_html_e( 'Add Form Field', 'form-builder' ); ?>
                </button>
            </div>
        </div>

        <!-- Hidden field to store form fields data -->
        <input type="hidden" id="fb-form-fields-data" name="fb_form_fields" value="<?php echo esc_attr( wp_json_encode( $form_fields ) ); ?>" />

        <!-- Field Types Modal -->
        <div id="fb-field-types-modal" class="fb-modal" style="display: none;">
            <div class="fb-modal-content">
                <div class="fb-modal-header">
                    <h3><?php esc_html_e( 'Choose Field Type', 'form-builder' ); ?></h3>
                    <button type="button" class="fb-modal-close">&times;</button>
                </div>
                <div class="fb-modal-body">
                    <div class="fb-field-types">
                        <div class="fb-field-type" data-type="textbox">
                            <div class="fb-field-type-icon">
                                <span class="dashicons dashicons-edit"></span>
                            </div>
                            <div class="fb-field-type-info">
                                <h4><?php esc_html_e( 'Text Input', 'form-builder' ); ?></h4>
                                <p><?php esc_html_e( 'Single line text input field', 'form-builder' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fb-field-type" data-type="email">
                            <div class="fb-field-type-icon">
                                <span class="dashicons dashicons-email"></span>
                            </div>
                            <div class="fb-field-type-info">
                                <h4><?php esc_html_e( 'Email', 'form-builder' ); ?></h4>
                                <p><?php esc_html_e( 'Email address input with validation', 'form-builder' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fb-field-type" data-type="number">
                            <div class="fb-field-type-icon">
                                <span class="dashicons dashicons-calculator"></span>
                            </div>
                            <div class="fb-field-type-info">
                                <h4><?php esc_html_e( 'Number', 'form-builder' ); ?></h4>
                                <p><?php esc_html_e( 'Numeric input field', 'form-builder' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fb-field-type" data-type="password">
                            <div class="fb-field-type-icon">
                                <span class="dashicons dashicons-lock"></span>
                            </div>
                            <div class="fb-field-type-info">
                                <h4><?php esc_html_e( 'Password', 'form-builder' ); ?></h4>
                                <p><?php esc_html_e( 'Password input field', 'form-builder' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fb-field-type" data-type="textarea">
                            <div class="fb-field-type-icon">
                                <span class="dashicons dashicons-text"></span>
                            </div>
                            <div class="fb-field-type-info">
                                <h4><?php esc_html_e( 'Textarea', 'form-builder' ); ?></h4>
                                <p><?php esc_html_e( 'Multi-line text input field', 'form-builder' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fb-field-type" data-type="date">
                            <div class="fb-field-type-icon">
                                <span class="dashicons dashicons-calendar-alt"></span>
                            </div>
                            <div class="fb-field-type-info">
                                <h4><?php esc_html_e( 'Date', 'form-builder' ); ?></h4>
                                <p><?php esc_html_e( 'Date picker input field', 'form-builder' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fb-field-type" data-type="time">
                            <div class="fb-field-type-icon">
                                <span class="dashicons dashicons-clock"></span>
                            </div>
                            <div class="fb-field-type-info">
                                <h4><?php esc_html_e( 'Time', 'form-builder' ); ?></h4>
                                <p><?php esc_html_e( 'Time picker input field', 'form-builder' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fb-field-type" data-type="selectbox">
                            <div class="fb-field-type-icon">
                                <span class="dashicons dashicons-menu-alt3"></span>
                            </div>
                            <div class="fb-field-type-info">
                                <h4><?php esc_html_e( 'Select Dropdown', 'form-builder' ); ?></h4>
                                <p><?php esc_html_e( 'Dropdown selection field', 'form-builder' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fb-field-type" data-type="radio">
                            <div class="fb-field-type-icon">
                                <span class="dashicons dashicons-marker"></span>
                            </div>
                            <div class="fb-field-type-info">
                                <h4><?php esc_html_e( 'Radio Buttons', 'form-builder' ); ?></h4>
                                <p><?php esc_html_e( 'Single choice radio buttons', 'form-builder' ); ?></p>
                            </div>
                        </div>
                        
                        <div class="fb-field-type" data-type="checkbox">
                            <div class="fb-field-type-icon">
                                <span class="dashicons dashicons-yes"></span>
                            </div>
                            <div class="fb-field-type-info">
                                <h4><?php esc_html_e( 'Checkboxes', 'form-builder' ); ?></h4>
                                <p><?php esc_html_e( 'Multiple choice checkboxes', 'form-builder' ); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render a field card for the form builder.
     */
    private function render_field_card( $field, $index ) {
        $field = wp_parse_args( $field, array(
            'type' => 'textbox',
            'label' => '',
            'placeholder' => '',
            'default_value' => '',
            'required' => false,
            'options' => array()
        ) );
        ?>
        <div class="fb-field-card" data-index="<?php echo esc_attr( $index ); ?>">
            <div class="fb-field-card-header">
                <div class="fb-field-drag-handle">
                    <span class="dashicons dashicons-move"></span>
                </div>
                <div class="fb-field-type-label">
                    <span class="fb-field-type-name"><?php echo esc_html( $this->get_field_type_label( $field['type'] ) ); ?>:</span> 
                    <span class="fb-field-label-name"><?php echo esc_html( $field['label'] ?: __( 'Untitled Field', 'form-builder' ) ); ?></span>
                    <?php if ( $field['required'] ) : ?>
                        <span class="fb-required-indicator">*</span>
                    <?php endif; ?>
                </div>
                <div class="fb-field-actions">
                    <button type="button" class="fb-field-edit" title="<?php esc_attr_e( 'Edit Field', 'form-builder' ); ?>">
                        <span class="fb-field-edit-icon dashicons dashicons-edit"></span>
                        <span class="fb-field-minimize-icon dashicons dashicons-minus"></span>
                    </button>
                    <button type="button" class="fb-field-delete" title="<?php esc_attr_e( 'Delete Field', 'form-builder' ); ?>">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
            </div>
            
            <div class="fb-field-card-body">
                <div class="fb-field-preview">
                    <strong><?php echo esc_html( $field['label'] ?: __( 'Untitled Field', 'form-builder' ) ); ?></strong>
                    <?php if ( $field['required'] ) : ?>
                        <span class="fb-required-indicator">*</span>
                    <?php endif; ?>
                </div>
                
                <div class="fb-field-settings" style="display: none;">
                    <table class="fb-field-settings-table">
                        <tr>
                            <td><label><?php esc_html_e( 'Label:', 'form-builder' ); ?></label></td>
                            <td><input type="text" class="fb-field-label" value="<?php echo esc_attr( $field['label'] ); ?>" /></td>
                        </tr>
                        <tr>
                            <td><label><?php esc_html_e( 'Placeholder:', 'form-builder' ); ?></label></td>
                            <td><input type="text" class="fb-field-placeholder" value="<?php echo esc_attr( $field['placeholder'] ); ?>" /></td>
                        </tr>
                        <tr>
                            <td><label><?php esc_html_e( 'Default Value:', 'form-builder' ); ?></label></td>
                            <td><input type="text" class="fb-field-default-value" value="<?php echo esc_attr( $field['default_value'] ); ?>" /></td>
                        </tr>
                        <tr>
                            <td><label><?php esc_html_e( 'Required:', 'form-builder' ); ?></label></td>
                            <td>
                                <label class="fb-toggle">
                                    <input type="checkbox" class="fb-field-required" <?php checked( $field['required'] ); ?> />
                                    <span class="fb-toggle-slider"></span>
                                </label>
                            </td>
                        </tr>
                        <?php if ( in_array( $field['type'], array( 'selectbox', 'radio', 'checkbox' ) ) ) : ?>
                        <tr>
                            <td><label><?php esc_html_e( 'Options:', 'form-builder' ); ?></label></td>
                            <td>
                                <div class="fb-field-options">
                                    <?php if ( ! empty( $field['options'] ) ) : ?>
                                        <?php foreach ( $field['options'] as $option_index => $option ) : ?>
                                            <div class="fb-option-row">
                                                <input type="text" class="fb-option-value" value="<?php echo esc_attr( $option ); ?>" placeholder="<?php esc_attr_e( 'Option text', 'form-builder' ); ?>" />
                                                <button type="button" class="fb-remove-option">
                                                    <span class="dashicons dashicons-no-alt"></span>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <button type="button" class="fb-add-option button button-small">
                                        <span class="dashicons dashicons-plus"></span>
                                        <?php esc_html_e( 'Add Option', 'form-builder' ); ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </table>
                    
                    <div class="fb-field-settings-actions">
                        <button type="button" class="fb-save-field button button-primary"><?php esc_html_e( 'Save', 'form-builder' ); ?></button>
                        <button type="button" class="fb-cancel-field button"><?php esc_html_e( 'Cancel', 'form-builder' ); ?></button>
                    </div>
                </div>
            </div>
            
            <!-- Hidden field data -->
            <script type="application/json" class="fb-field-data"><?php echo wp_json_encode( $field ); ?></script>
        </div>
        <?php
    }

    /**
     * Get field type label for display.
     */
    private function get_field_type_label( $type ) {
        $labels = array(
            'textbox' => __( 'Text Input', 'form-builder' ),
            'email' => __( 'Email', 'form-builder' ),
            'number' => __( 'Number', 'form-builder' ),
            'password' => __( 'Password', 'form-builder' ),
            'textarea' => __( 'Textarea', 'form-builder' ),
            'date' => __( 'Date', 'form-builder' ),
            'time' => __( 'Time', 'form-builder' ),
            'selectbox' => __( 'Select Dropdown', 'form-builder' ),
            'radio' => __( 'Radio Buttons', 'form-builder' ),
            'checkbox' => __( 'Checkboxes', 'form-builder' )
        );
        
        return isset( $labels[ $type ] ) ? $labels[ $type ] : $type;
    }

    public function register_admin_menu() {
        add_menu_page( 'Form Builder', 'Form Builder', 'manage_options', 'form-builder', array( $this, 'admin_page' ), 'dashicons-feedback', 26 );
    }

    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>Form Builder</h1>
            <p>Welcome to the Form Builder starter plugin by Jonathan Cabato.</p>
            <p>Use the <code>[form_builder id="your-id"]</code> shortcode to render a form.</p>
            <!-- Minimal UI to be extended. -->
        </div>
        <?php
    }

    public function enqueue_admin_assets( $hook ) {
        // Load assets only on fb_form edit pages and plugin admin pages
        global $post_type;
        
        if ( 'fb_form' === $post_type || strpos( $hook, 'form-builder' ) !== false ) {
            $version = FORM_BUILDER_VERSION . '.' . time(); // Cache busting
            wp_enqueue_style( 'form-builder-admin', FORM_BUILDER_PLUGIN_URL . 'assets/css/admin.css', array(), $version );
            wp_enqueue_script( 'form-builder-admin', FORM_BUILDER_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable' ), $version, true );
            
            // Localize script for AJAX and translations
            wp_localize_script( 'form-builder-admin', 'fbAdmin', array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce( 'fb_admin_nonce' ),
                'strings' => array(
                    'confirm_delete' => __( 'Are you sure you want to delete this field?', 'form-builder' ),
                    'untitled_field' => __( 'Untitled Field', 'form-builder' ),
                    'add_option' => __( 'Add Option', 'form-builder' ),
                    'option_placeholder' => __( 'Option text', 'form-builder' )
                )
            ) );
        }
    }

    /**
     * Enqueue frontend assets when shortcode is used.
     */
    public function enqueue_frontend_assets() {
        // Enqueue styles on pages that have the shortcode
        if ( has_shortcode( get_post()->post_content ?? '', 'form_builder' ) ) {
            wp_enqueue_style( 'form-builder-frontend', FORM_BUILDER_PLUGIN_URL . 'assets/css/frontend.css', array(), FORM_BUILDER_VERSION );
        }
    }

    /**
     * Save form fields when post is saved.
     */
    public function save_form_fields( $post_id ) {
        // Check if this is an autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Check if this is the correct post type
        if ( ! isset( $_POST['post_type'] ) || 'fb_form' !== $_POST['post_type'] ) {
            return;
        }

        // Check user permissions
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Verify nonce
        if ( ! isset( $_POST['fb_form_fields_nonce'] ) || ! wp_verify_nonce( $_POST['fb_form_fields_nonce'], 'fb_save_form_fields' ) ) {
            return;
        }

        // Save form fields
        if ( isset( $_POST['fb_form_fields'] ) ) {
            $form_fields = json_decode( stripslashes( $_POST['fb_form_fields'] ), true );
            
            // Sanitize form fields
            if ( is_array( $form_fields ) ) {
                $sanitized_fields = array();
                foreach ( $form_fields as $field ) {
                    if ( is_array( $field ) ) {
                        $sanitized_field = array(
                            'type' => sanitize_text_field( $field['type'] ?? 'textbox' ),
                            'label' => sanitize_text_field( $field['label'] ?? '' ),
                            'placeholder' => sanitize_text_field( $field['placeholder'] ?? '' ),
                            'default_value' => sanitize_text_field( $field['default_value'] ?? '' ),
                            'required' => (bool) ( $field['required'] ?? false ),
                            'options' => array()
                        );
                        
                        // Sanitize options for select, radio, and checkbox fields
                        if ( isset( $field['options'] ) && is_array( $field['options'] ) ) {
                            foreach ( $field['options'] as $option ) {
                                $sanitized_option = sanitize_text_field( $option );
                                if ( ! empty( $sanitized_option ) ) {
                                    $sanitized_field['options'][] = $sanitized_option;
                                }
                            }
                        }
                        
                        $sanitized_fields[] = $sanitized_field;
                    }
                }
                
                update_post_meta( $post_id, '_fb_form_fields', $sanitized_fields );
            } else {
                delete_post_meta( $post_id, '_fb_form_fields' );
            }
        }
    }

}
