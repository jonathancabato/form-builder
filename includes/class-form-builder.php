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
    add_action( 'init', array( $this, 'register_post_type_submissions' ) );
    add_action( 'init', array( $this, 'register_shortcodes' ) );

    // Admin hooks
    add_action( 'add_meta_boxes', array( $this, 'add_shortcode_meta_box' ) );
    add_action( 'add_meta_boxes', array( $this, 'add_submission_meta_boxes' ) );
    add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
    add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    add_action( 'save_post', array( $this, 'save_form_fields' ) );
    
    // Customize submissions list view
    add_filter( 'manage_fb_submission_posts_columns', array( $this, 'set_submission_columns' ) );
    add_action( 'manage_fb_submission_posts_custom_column', array( $this, 'submission_column_content' ), 10, 2 );
    
    // Frontend hooks
    add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
    add_action( 'wp', array( $this, 'handle_form_submission' ) );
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
        $form_structure = array();
        $form_settings = array();
        
        if ( is_numeric( $id ) ) {
            $post_obj = get_post( (int) $id );
            if ( $post_obj && 'fb_form' === $post_obj->post_type && in_array( $post_obj->post_status, array( 'publish', 'private' ), true ) ) {
                $post_title = $post_obj->post_title;
                
                // Get form structure (new format with grids)
                $form_structure = get_post_meta( $post_obj->ID, '_fb_form_structure', true );
                
                // Get form fields (legacy format)
                $form_fields = get_post_meta( $post_obj->ID, '_fb_form_fields', true );
                if ( ! is_array( $form_fields ) ) {
                    $form_fields = array();
                }
                
                $form_settings = get_post_meta( $post_obj->ID, '_fb_form_settings', true );
                if ( ! is_array( $form_settings ) ) {
                    $form_settings = array();
                }
            }
        }

        // Generate custom styles
        $custom_styles = $this->generate_custom_form_styles( $form_settings, $id );
        $submit_button_text = isset( $form_settings['submit_button_text'] ) ? $form_settings['submit_button_text'] : __( 'Submit', 'form-builder' );
        $show_reset_button = isset( $form_settings['show_reset_button'] ) ? $form_settings['show_reset_button'] : false;
        $reset_button_text = isset( $form_settings['reset_button_text'] ) ? $form_settings['reset_button_text'] : __( 'Reset', 'form-builder' );
        
        // Determine submit button container classes
        $submit_button_size = isset( $form_settings['submit_button_size'] ) ? $form_settings['submit_button_size'] : 'medium';
        $submit_container_classes = array( 'fb-form-submit' );
        if ( $submit_button_size === 'full-width' ) {
            $submit_container_classes[] = 'full-width';
        }
        $submit_container_class = implode( ' ', $submit_container_classes );

        ob_start();
        ?>
        <?php if ( ! empty( $custom_styles ) ) : ?>
        <style type="text/css">
            <?php echo $custom_styles; ?>
        </style>
        <?php endif; ?>
        <div class="form-builder-wrapper" data-form-id="<?php echo esc_attr( $id ); ?>">
            <?php
            // Display success message if form was submitted and behavior is set to message
            $should_display_message = false;
            $debug_info = array();
            
            if ( isset( $_GET['fb_submitted'] ) && $_GET['fb_submitted'] === '1' ) {
                $debug_info['fb_submitted_param'] = $_GET['fb_submitted'];
                
                // Check if this is the correct form (if form ID is specified in URL)
                $submitted_form_id = isset( $_GET['fb_form_id'] ) ? (int) $_GET['fb_form_id'] : null;
                $debug_info['submitted_form_id'] = $submitted_form_id;
                $debug_info['current_form_id'] = (int) $id;
                
                if ( $submitted_form_id === null || $submitted_form_id === (int) $id ) {
                    $debug_info['form_id_matches'] = true;
                    
                    // Check timestamp to prevent display on page refresh (prevent duplicates)
                    $submission_time = isset( $_GET['fb_time'] ) ? (int) $_GET['fb_time'] : 0;
                    $current_time = time();
                    $debug_info['submission_time'] = $submission_time;
                    $debug_info['current_time'] = $current_time;
                    $debug_info['time_diff'] = $current_time - $submission_time;
                    
                    // Only show message if submission was within last 5 minutes (prevents showing on refresh after some time)
                    if ( $submission_time > 0 && ( $current_time - $submission_time ) <= 300 ) {
                        $should_display_message = true;
                        $debug_info['message_decision'] = 'show_within_30s';
                    } elseif ( $submission_time === 0 ) {
                        // Fallback for old URLs without timestamp
                        $should_display_message = true;
                        $debug_info['message_decision'] = 'show_fallback_no_timestamp';
                    } else {
                        $debug_info['message_decision'] = 'hide_timeout';
                    }
                } else {
                    $debug_info['form_id_matches'] = false;
                    $debug_info['message_decision'] = 'hide_wrong_form';
                }
            } else {
                $debug_info['fb_submitted_param'] = 'not_set';
            }
            
            // Add debug information for admins/developers
            if ( current_user_can( 'manage_options' ) && isset( $_GET['fb_debug'] ) ) {
                echo '<!-- Form Builder Debug Info: ' . wp_json_encode( $debug_info ) . ' -->';
            }
            
            if ( $should_display_message ) {
                $thank_you_behavior = isset( $form_settings['thank_you_behavior'] ) ? $form_settings['thank_you_behavior'] : 'message';
                $debug_info['thank_you_behavior'] = $thank_you_behavior;
                
                if ( $thank_you_behavior === 'message' ) {
                    $thank_you_message = isset( $form_settings['thank_you_message'] ) && ! empty( $form_settings['thank_you_message'] ) 
                        ? $form_settings['thank_you_message'] 
                        : __( 'Thank you! Your form has been submitted successfully.', 'form-builder' );
                    
                    $debug_info['thank_you_message'] = $thank_you_message;
                    ?>
                    <div class="fb-success-message" style="background: #d4edda; color: #155724; padding: 15px; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px;">
                        <?php echo esc_html( $thank_you_message ); ?>
                    </div>
                    <?php
                }
            }
            
            // Final debug info for admins/developers
            if ( current_user_can( 'manage_options' ) && isset( $_GET['fb_debug'] ) ) {
                echo '<!-- Form Builder Final Debug: ' . wp_json_encode( $debug_info ) . ' -->';
            }
            ?>
            <form class="form-builder-form fb-form-<?php echo esc_attr( $id ); ?>" method="post" action="">
                <?php
                // Render form structure (new format with grids) or legacy fields
                if ( is_array( $form_structure ) && isset( $form_structure['fields'] ) && ! empty( $form_structure['fields'] ) ) :
                    $field_index = 0;
                    foreach ( $form_structure['fields'] as $item ) :
                        if ( isset( $item['type'] ) ) :
                            if ( $item['type'] === 'field' && isset( $item['data'] ) ) :
                                // Regular field
                                echo $this->render_form_field( $item['data'], $field_index );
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
                elseif ( ! empty( $form_fields ) ) :
                    // Legacy format - just individual fields
                    foreach ( $form_fields as $index => $field ) :
                        echo $this->render_form_field( $field, $index );
                    endforeach;
                endif;
                ?>
                
                <?php if ( ! empty( $form_fields ) || ( is_array( $form_structure ) && isset( $form_structure['fields'] ) && ! empty( $form_structure['fields'] ) ) ) : ?>
                    <!-- Hidden fields for form submission handling -->
                    <input type="hidden" name="fb_form_id" value="<?php echo esc_attr( $id ); ?>" />
                    <input type="hidden" name="fb_current_url" value="<?php echo esc_attr( home_url( $_SERVER['REQUEST_URI'] ?? '' ) ); ?>" />
                    <?php wp_nonce_field( 'fb_submit_form_' . $id, 'fb_form_nonce' ); ?>
                    
                    <div class="<?php echo esc_attr( $submit_container_class ); ?>">
                        <button type="submit" class="fb-submit-btn">
                            <?php echo esc_html( $submit_button_text ); ?>
                        </button>
                        <?php if ( $show_reset_button ) : ?>
                        <button type="reset" class="fb-reset-btn">
                            <?php echo esc_html( $reset_button_text ); ?>
                        </button>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Pass field data to frontend JavaScript -->
                    <script type="text/javascript">
                        window.formBuilderFieldsData = <?php echo wp_json_encode( $form_fields ); ?>;
                        <?php if ( ! empty( $form_structure ) ) : ?>
                        window.formBuilderStructureData = <?php echo wp_json_encode( $form_structure ); ?>;
                        <?php endif; ?>
                    </script>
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
     * Generate a consistent field name for form processing.
     */
    private function generate_field_name( $field ) {
        if ( empty( $field['label'] ) ) {
            return false;
        }
        
        // Convert label to a safe field name
        $field_name = sanitize_title( $field['label'] );
        $field_name = str_replace( '-', '_', $field_name );
        
        return 'fb_field_' . $field_name;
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
            'options' => array(),
            'custom_class' => '',
            'advanced_options' => false,
            'tooltip' => '',
            'help_text' => '',
            'disabled' => false,
            'readonly' => false,
            'min_length' => '',
            'max_length' => '',
            'character_counter' => false,
            'min_value' => '',
            'max_value' => '',
            'step' => '',
            'validation_rule' => '',
            'auto_format' => false,
            'prefix' => '',
            'suffix' => '',
            'password_strength' => false,
            'require_uppercase' => false,
            'require_lowercase' => false,
            'require_numbers' => false,
            'require_symbols' => false,
            'show_hide_toggle' => false,
            'confirm_password' => false,
            'disallow_common' => false,
            'prevent_copy_paste' => false,
            // Time field specific defaults
            'time_format' => '24-hour',
            'default_time' => '',
            'min_time' => '',
            'max_time' => '',
            'auto_fill_current_time' => false,
            'time_source' => 'local',
            'exclude_times' => '',
            'time_step' => '15'
        ) );

        $field_name = $this->generate_field_name( $field );
        $field_id = 'fb_field_' . $index;
        $required_attr = $field['required'] ? 'required' : '';
        $required_indicator = $field['required'] ? ' <span class="fb-required">*</span>' : '';
        
        // Build advanced attributes
        $advanced_attrs = array();
        if ( $field['disabled'] ) {
            $advanced_attrs[] = 'disabled';
        }
        if ( $field['readonly'] ) {
            $advanced_attrs[] = 'readonly';
        }
        // Note: Tooltip is now handled separately with tooltip icon, not as title attribute
        if ( ! empty( $field['min_length'] ) && in_array( $field['type'], array( 'textbox', 'textarea', 'password' ) ) ) {
            $advanced_attrs[] = 'minlength="' . esc_attr( $field['min_length'] ) . '"';
        }
        if ( ! empty( $field['max_length'] ) && in_array( $field['type'], array( 'textbox', 'textarea', 'password' ) ) ) {
            $advanced_attrs[] = 'maxlength="' . esc_attr( $field['max_length'] ) . '"';
        }
        if ( ! empty( $field['min_value'] ) && $field['type'] === 'number' ) {
            $advanced_attrs[] = 'min="' . esc_attr( $field['min_value'] ) . '"';
        }
        if ( ! empty( $field['max_value'] ) && $field['type'] === 'number' ) {
            $advanced_attrs[] = 'max="' . esc_attr( $field['max_value'] ) . '"';
        }
        if ( ! empty( $field['step'] ) && $field['type'] === 'number' ) {
            $advanced_attrs[] = 'step="' . esc_attr( $field['step'] ) . '"';
        }
        
        $advanced_attrs_string = implode( ' ', $advanced_attrs );

        ob_start();
        
        // Build field wrapper classes
        $field_classes = array( 'fb-form-field', 'fb-field-' . $field['type'] );
        if ( ! empty( $field['custom_class'] ) ) {
            $field_classes[] = esc_attr( $field['custom_class'] );
        }
        $field_class_string = implode( ' ', $field_classes );
        ?>
        <div class="<?php echo esc_attr( $field_class_string ); ?>" data-field-index="<?php echo esc_attr( $index ); ?>">
            <?php if ( ! empty( $field['label'] ) ) : ?>
                <label for="<?php echo esc_attr( $field_id ); ?>" class="fb-field-label">
                    <?php echo esc_html( $field['label'] ); ?><?php echo $required_indicator; ?>
                    <?php if ( ! empty( $field['tooltip'] ) ) : ?>
                        <span class="fb-tooltip-wrapper">
                            <span class="fb-tooltip-icon dashicons dashicons-info" data-tooltip="<?php echo esc_attr( $field['tooltip'] ); ?>"></span>
                            <span class="fb-tooltip-bubble"><?php echo esc_html( $field['tooltip'] ); ?></span>
                        </span>
                    <?php endif; ?>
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
                            <?php echo $advanced_attrs_string; ?>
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
                            <?php echo $advanced_attrs_string; ?>
                        />
                        <?php
                        // Render confirm email field if enabled
                        if ( ! empty( $field['confirm_email'] ) ) {
                            $confirm_field_id = $field_id . '_confirm';
                            $confirm_field_name = $field_name . '_confirm';
                            ?>
                            <label for="<?php echo esc_attr( $confirm_field_id ); ?>" class="fb-field-label fb-confirm-email-label">
                                <?php echo esc_html( $field['label'] ); ?> (Confirm)
                                <?php if ( $field['required'] ) : ?>
                                    <span class="fb-required">*</span>
                                <?php endif; ?>
                                <?php if ( ! empty( $field['tooltip'] ) ) : ?>
                                    <span class="fb-tooltip-icon dashicons dashicons-info" data-tooltip="<?php echo esc_attr( $field['tooltip'] ); ?>"></span>
                                <?php endif; ?>
                            </label>
                            <input 
                                type="email" 
                                id="<?php echo esc_attr( $confirm_field_id ); ?>" 
                                name="<?php echo esc_attr( $confirm_field_name ); ?>" 
                                value=""
                                placeholder="Re-enter your email"
                                <?php echo $required_attr; ?>
                                <?php echo $advanced_attrs_string; ?>
                            />
                            <?php
                        }
                        break;
                        
                    case 'number':
                        ?>
                        <?php if ( ! empty( $field['prefix'] ) || ! empty( $field['suffix'] ) ) : ?>
                            <div class="fb-number-wrapper" 
                                 data-validation-rule="<?php echo esc_attr( $field['validation_rule'] ); ?>"
                                 data-auto-format="<?php echo esc_attr( $field['auto_format'] ? '1' : '0' ); ?>"
                                 data-field-index="<?php echo esc_attr( $index ); ?>">
                                <?php if ( ! empty( $field['prefix'] ) ) : ?>
                                    <span class="fb-number-prefix"><?php echo esc_html( $field['prefix'] ); ?></span>
                                <?php endif; ?>
                                <input 
                                    type="number" 
                                    id="<?php echo esc_attr( $field_id ); ?>" 
                                    name="<?php echo esc_attr( $field_name ); ?>" 
                                    value="<?php echo esc_attr( $field['default_value'] ); ?>"
                                    placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
                                    class="fb-number-input"
                                    data-validation-rule="<?php echo esc_attr( $field['validation_rule'] ); ?>"
                                    data-auto-format="<?php echo esc_attr( $field['auto_format'] ? '1' : '0' ); ?>"
                                    <?php echo $required_attr; ?>
                                    <?php echo $advanced_attrs_string; ?>
                                />
                                <?php if ( ! empty( $field['suffix'] ) ) : ?>
                                    <span class="fb-number-suffix"><?php echo esc_html( $field['suffix'] ); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php else : ?>
                            <input 
                                type="number" 
                                id="<?php echo esc_attr( $field_id ); ?>" 
                                name="<?php echo esc_attr( $field_name ); ?>" 
                                value="<?php echo esc_attr( $field['default_value'] ); ?>"
                                placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
                                class="fb-number-input"
                                data-validation-rule="<?php echo esc_attr( $field['validation_rule'] ); ?>"
                                data-auto-format="<?php echo esc_attr( $field['auto_format'] ? '1' : '0' ); ?>"
                                data-field-index="<?php echo esc_attr( $index ); ?>"
                                <?php echo $required_attr; ?>
                                <?php echo $advanced_attrs_string; ?>
                            />
                        <?php endif; ?>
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
                            <?php echo $advanced_attrs_string; ?>
                        />
                        <?php
                        // Render confirm password field if enabled
                        if ( ! empty( $field['confirm_password'] ) ) {
                            $confirm_field_id = $field_id . '_confirm';
                            $confirm_field_name = $field_name . '_confirm';
                            ?>
                            </div>
                            <div class="fb-field-input">
                            <label for="<?php echo esc_attr( $confirm_field_id ); ?>" class="fb-field-label fb-confirm-password-label">
                                <?php echo esc_html( $field['label'] ); ?> (Confirm)
                                <?php if ( $field['required'] ) : ?>
                                    <span class="fb-required">*</span>
                                <?php endif; ?>
                                <?php if ( ! empty( $field['tooltip'] ) ) : ?>
                                    <span class="fb-tooltip-wrapper">
                                        <span class="fb-tooltip-icon dashicons dashicons-info" data-tooltip="<?php echo esc_attr( $field['tooltip'] ); ?>"></span>
                                        <span class="fb-tooltip-bubble"><?php echo esc_html( $field['tooltip'] ); ?></span>
                                    </span>
                                <?php endif; ?>
                            </label>
                            <input 
                                type="password" 
                                id="<?php echo esc_attr( $confirm_field_id ); ?>" 
                                name="<?php echo esc_attr( $confirm_field_name ); ?>" 
                                value=""
                                placeholder="Re-enter your password"
                                <?php echo $required_attr; ?>
                                <?php echo $advanced_attrs_string; ?>
                            />
                            <?php
                        }
                        break;
                        
                    case 'textarea':
                        $rows = ! empty( $field['rows'] ) ? (int) $field['rows'] : 4;
                        $resizable_style = '';
                        if ( isset( $field['resizable'] ) && ! $field['resizable'] ) {
                            $resizable_style = ' style="resize: none;"';
                        }
                        
                        // Build validation data attributes only if they have values
                        $validation_attrs = '';
                        if ( ! empty( $field['validation_rule'] ) ) {
                            $validation_attrs .= ' data-validation-rule="' . esc_attr( $field['validation_rule'] ) . '"';
                        }
                        if ( ! empty( $field['custom_validation_regex'] ) ) {
                            $validation_attrs .= ' data-custom-regex="' . esc_attr( $field['custom_validation_regex'] ) . '"';
                        }
                        ?>
                        <textarea 
                            id="<?php echo esc_attr( $field_id ); ?>" 
                            name="<?php echo esc_attr( $field_name ); ?>" 
                            placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
                            rows="<?php echo esc_attr( $rows ); ?>"
                            <?php echo $required_attr; ?>
                            <?php echo $advanced_attrs_string; ?>
                            <?php echo $resizable_style; ?>
                            <?php echo $validation_attrs; ?>
                        ><?php echo esc_textarea( $field['default_value'] ); ?></textarea>
                        <?php
                        break;
                        
                    case 'date':
                        // Prepare date field attributes
                        $date_config = array(
                            'format' => $field['date_format'] ?? 'YYYY-MM-DD',
                            'disable_past' => $field['disable_past_dates'] ?? false,
                            'disable_future' => $field['disable_future_dates'] ?? false,
                            'min_date' => $field['min_date'] ?? '',
                            'max_date' => $field['max_date'] ?? '',
                            'relative_rule' => $field['relative_date_rule'] ?? '',
                            'relative_days' => $field['relative_date_days'] ?? '',
                            'auto_fill_today' => $field['auto_fill_today'] ?? false,
                        );
                        
                        // Auto-fill today's date if enabled
                        $initial_value = $field['default_value'];
                        if (empty($initial_value) && $date_config['auto_fill_today']) {
                            $initial_value = date('Y-m-d');
                        }
                        
                        // Format the date according to the selected format (for both default and auto-fill)
                        if (!empty($initial_value)) {
                            // Parse the date (assuming it's in Y-m-d format from admin)
                            $date_obj = DateTime::createFromFormat('Y-m-d', $initial_value);
                            if ($date_obj) {
                                // Format according to field format
                                if ($date_config['format'] === 'MM/DD/YYYY') {
                                    $initial_value = $date_obj->format('m/d/Y');
                                } elseif ($date_config['format'] === 'DD/MM/YYYY') {
                                    $initial_value = $date_obj->format('d/m/Y');
                                } elseif ($date_config['format'] === 'DD-MM-YYYY') {
                                    $initial_value = $date_obj->format('d-m-Y');
                                } else {
                                    // Default to YYYY-MM-DD
                                    $initial_value = $date_obj->format('Y-m-d');
                                }
                            }
                        }
                        
                        // Check if field should be disabled
                        $disabled_attr = '';
                        if (isset($field['disabled']) && $field['disabled']) {
                            $disabled_attr = 'disabled';
                        }
                        ?>
                        <div class="fb-date-input-wrapper">
                            <input 
                                type="text" 
                                id="<?php echo esc_attr( $field_id ); ?>" 
                                name="<?php echo esc_attr( $field_name ); ?>" 
                                class="fb-date-picker"
                                value="<?php echo esc_attr( $initial_value ); ?>"
                                data-date-config="<?php echo esc_attr( wp_json_encode( $date_config ) ); ?>"
                                readonly
                                <?php echo $disabled_attr; ?>
                                <?php echo $required_attr; ?>
                            />
                            <span class="fb-date-icon dashicons dashicons-calendar-alt"></span>
                        </div>
                        <?php
                        break;
                        
                    case 'time':
                        // Build time field attributes from advanced options
                        $time_attrs = array();
                        if ( ! empty( $field['min_time'] ) ) {
                            $time_attrs[] = 'min="' . esc_attr( $field['min_time'] ) . '"';
                        }
                        if ( ! empty( $field['max_time'] ) ) {
                            $time_attrs[] = 'max="' . esc_attr( $field['max_time'] ) . '"';
                        }
                        
                        // Build time configuration for frontend processing
                        $time_config = array(
                            'format' => $field['time_format'] ?? '24-hour',
                            'auto_fill_current' => $field['auto_fill_current_time'] ?? false,
                            'time_source' => $field['time_source'] ?? 'local',
                            'exclude_times' => $field['exclude_times'] ?? '',
                            'exclude_times_list' => $field['exclude_times_list'] ?? array(),
                            'default_time' => $field['default_time'] ?? '',
                            'custom_time_value' => $field['custom_time_value'] ?? '',
                            'min_time' => $field['min_time'] ?? '',
                            'max_time' => $field['max_time'] ?? '',
                            'time_step' => $field['time_step'] ?? '15'
                        );
                        
                        // Determine default value
                        $time_default_value = $field['default_value'];
                        if ( empty( $time_default_value ) && ! empty( $field['auto_fill_current_time'] ) ) {
                            if ( $field['time_source'] === 'server' ) {
                                $time_default_value = current_time( 'H:i' );
                            }
                            // For local time, we'll handle this in JavaScript
                        } elseif ( empty( $time_default_value ) && $field['default_time'] === 'current' ) {
                            $time_default_value = current_time( 'H:i' );
                        } elseif ( empty( $time_default_value ) && $field['default_time'] === 'opening_hours' ) {
                            $time_default_value = '09:00';
                        } elseif ( empty( $time_default_value ) && $field['default_time'] === 'custom' && ! empty( $field['custom_time_value'] ) ) {
                            $time_default_value = $field['custom_time_value'];
                        }
                        
                        // Check if field should be disabled
                        $disabled_attr = '';
                        if (isset($field['disabled']) && $field['disabled']) {
                            $disabled_attr = 'disabled';
                        }
                        ?>
                        <div class="fb-time-input-wrapper">
                            <input 
                                type="time" 
                                id="<?php echo esc_attr( $field_id ); ?>" 
                                name="<?php echo esc_attr( $field_name ); ?>" 
                                value="<?php echo esc_attr( $time_default_value ); ?>"
                                class="fb-time-field fb-time-native-input"
                                data-time-config="<?php echo esc_attr( wp_json_encode( $time_config ) ); ?>"
                                <?php echo $disabled_attr; ?>
                                <?php echo $required_attr; ?>
                                <?php echo implode( ' ', $time_attrs ); ?>
                                style="display: none;"
                            />
                            <div class="fb-custom-time-picker" data-field-id="<?php echo esc_attr( $field_id ); ?>">
                                <div class="fb-time-display">
                                    <span class="fb-time-hours">--</span>
                                    <span class="fb-time-separator">:</span>
                                    <span class="fb-time-minutes">--</span>
                                    <span class="fb-time-period" style="<?php echo $time_config['format'] === '24-hour' ? 'display: none;' : ''; ?>">AM</span>
                                </div>
                                <span class="fb-time-icon dashicons dashicons-clock"></span>
                            </div>
                        </div>
                        <?php
                        break;
                        
                    case 'selectbox':
                        // Check if advanced features are enabled
                        $use_custom_selectbox = !empty($field['multi_select']) || !empty($field['searchable']);
                        
                        if ($use_custom_selectbox) {
                            // Custom selectbox for advanced features
                            $selectbox_config = array(
                                'multi_select' => !empty($field['multi_select']),
                                'searchable' => !empty($field['searchable']),
                                'min_selections' => !empty($field['min_selections']) ? (int)$field['min_selections'] : 0,
                                'max_selections' => !empty($field['max_selections']) ? (int)$field['max_selections'] : 0,
                                'placeholder' => !empty($field['placeholder']) ? $field['placeholder'] : 'Select an option...'
                            );
                            
                            // Prepare selected values
                            $selected_values = array();
                            if (!empty($field['default_value'])) {
                                if (is_array($field['default_value'])) {
                                    $selected_values = $field['default_value'];
                                } else {
                                    $selected_values = explode(',', $field['default_value']);
                                }
                            }
                            
                            // Get default selections from options
                            foreach ($field['options'] as $option) {
                                if (is_array($option) && !empty($option['default'])) {
                                    $selected_values[] = $option['text'];
                                }
                            }
                            
                            $selected_values = array_unique($selected_values);
                            ?>
                            <div class="fb-custom-selectbox-wrapper">
                                <!-- Hidden input to store the actual values -->
                                <input 
                                    type="hidden" 
                                    id="<?php echo esc_attr( $field_id ); ?>" 
                                    name="<?php echo esc_attr( $field_name ); ?><?php echo $selectbox_config['multi_select'] ? '[]' : ''; ?>"
                                    value="<?php echo esc_attr( implode(',', $selected_values) ); ?>"
                                    <?php echo $required_attr; ?>
                                />
                                
                                <!-- Custom selectbox -->
                                <div 
                                    class="fb-custom-selectbox"
                                    data-field-id="<?php echo esc_attr( $field_id ); ?>"
                                    data-config="<?php echo esc_attr( wp_json_encode( $selectbox_config ) ); ?>"
                                >
                                    <div class="fb-selectbox-trigger">
                                        <div class="fb-selectbox-display">
                                            <span class="fb-selectbox-placeholder"><?php echo esc_html( $selectbox_config['placeholder'] ); ?></span>
                                            <div class="fb-selectbox-selected-items"></div>
                                        </div>
                                        <span class="fb-selectbox-arrow dashicons dashicons-arrow-down-alt2"></span>
                                    </div>
                                    
                                    <div class="fb-selectbox-dropdown">
                                        <?php if ($selectbox_config['searchable']) : ?>
                                            <div class="fb-selectbox-search">
                                                <input 
                                                    type="text" 
                                                    class="fb-selectbox-search-input" 
                                                    placeholder="Search options..."
                                                    autocomplete="off"
                                                />
                                                <span class="fb-selectbox-search-icon dashicons dashicons-search"></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="fb-selectbox-options">
                                            <?php foreach ( $field['options'] as $option ) : ?>
                                                <?php 
                                                // Handle both old format (string) and new format (object)
                                                if ( is_array( $option ) ) {
                                                    $option_text = $option['text'];
                                                    $option_value = $option['text'];
                                                    $is_default = $option['default'] ?? false;
                                                    $is_disabled = $option['disabled'] ?? false;
                                                } else {
                                                    $option_text = $option;
                                                    $option_value = $option;
                                                    $is_default = in_array($option, $selected_values);
                                                    $is_disabled = false;
                                                }
                                                
                                                $is_selected = in_array($option_value, $selected_values) || $is_default;
                                                ?>
                                                <div 
                                                    class="fb-selectbox-option<?php echo $is_selected ? ' selected' : ''; ?><?php echo $is_disabled ? ' disabled' : ''; ?>"
                                                    data-value="<?php echo esc_attr( $option_value ); ?>"
                                                    <?php if ($is_disabled) echo 'data-disabled="true"'; ?>
                                                >
                                                    <?php if ($selectbox_config['multi_select']) : ?>
                                                        <span class="fb-selectbox-checkbox">
                                                            <span class="dashicons dashicons-yes"></span>
                                                        </span>
                                                    <?php endif; ?>
                                                    <span class="fb-selectbox-option-text"><?php echo esc_html( $option_text ); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php
                        } else {
                            // Standard HTML select for simple selectbox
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
                                    <?php 
                                    // Handle both old format (string) and new format (object)
                                    if ( is_array( $option ) ) {
                                        $option_text = $option['text'];
                                        $option_value = $option['text'];
                                        $is_default = $option['default'] ?? false;
                                        $is_disabled = $option['disabled'] ?? false;
                                    } else {
                                        $option_text = $option;
                                        $option_value = $option;
                                        $is_default = ( $field['default_value'] === $option );
                                        $is_disabled = false;
                                    }
                                    ?>
                                    <option 
                                        value="<?php echo esc_attr( $option_value ); ?>" 
                                        <?php selected( $is_default ); ?>
                                        <?php disabled( $is_disabled ); ?>
                                    >
                                        <?php echo esc_html( $option_text ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php
                        }
                        break;
                        
                    case 'radio':
                        ?>
                        <div class="fb-radio-group">
                            <?php foreach ( $field['options'] as $option_index => $option ) : ?>
                                <?php 
                                // Handle both old format (string) and new format (object)
                                if ( is_array( $option ) ) {
                                    $option_text = $option['text'];
                                    $option_value = $option['text'];
                                    $is_default = $option['default'] ?? false;
                                    $is_disabled = $option['disabled'] ?? false;
                                } else {
                                    $option_text = $option;
                                    $option_value = $option;
                                    $is_default = ( $field['default_value'] === $option );
                                    $is_disabled = false;
                                }
                                ?>
                                <label class="fb-radio-option<?php echo $is_disabled ? ' disabled' : ''; ?>">
                                    <input 
                                        type="radio" 
                                        name="<?php echo esc_attr( $field_name ); ?>" 
                                        value="<?php echo esc_attr( $option_value ); ?>"
                                        <?php checked( $is_default ); ?>
                                        <?php disabled( $is_disabled ); ?>
                                        <?php echo $required_attr; ?>
                                    />
                                    <span><?php echo esc_html( $option_text ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php
                        break;
                        
                    case 'checkbox':
                        ?>
                        <div class="fb-checkbox-group">
                            <?php foreach ( $field['options'] as $option_index => $option ) : ?>
                                <?php 
                                // Handle both old format (string) and new format (object)
                                if ( is_array( $option ) ) {
                                    $option_text = $option['text'];
                                    $option_value = $option['text'];
                                    $is_default = $option['default'] ?? false;
                                    $is_disabled = $option['disabled'] ?? false;
                                } else {
                                    $option_text = $option;
                                    $option_value = $option;
                                    $is_default = is_array( $field['default_value'] ) ? in_array( $option, $field['default_value'] ) : false;
                                    $is_disabled = false;
                                }
                                ?>
                                <label class="fb-checkbox-option<?php echo $is_disabled ? ' disabled' : ''; ?>">
                                    <input 
                                        type="checkbox" 
                                        name="<?php echo esc_attr( $field_name ); ?>[]" 
                                        value="<?php echo esc_attr( $option_value ); ?>"
                                        <?php checked( $is_default ); ?>
                                        <?php disabled( $is_disabled ); ?>
                                    />
                                    <span><?php echo esc_html( $option_text ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <?php
                        break;
                }
                ?>
            </div>
            
            <?php 
            // Add character counter for text fields if enabled
            if ( $field['character_counter'] && ! empty( $field['max_length'] ) && in_array( $field['type'], array( 'textbox', 'textarea', 'password' ) ) ) :
                ?>
                <div class="fb-character-counter" id="<?php echo esc_attr( $field_id ); ?>_counter">
                    <span class="fb-char-count">0</span> / <span class="fb-char-max"><?php echo esc_html( $field['max_length'] ); ?></span>
                </div>
                <script>
                    (function() {
                        const field = document.getElementById('<?php echo esc_js( $field_id ); ?>');
                        const counter = document.getElementById('<?php echo esc_js( $field_id ); ?>_counter');
                        const charCount = counter.querySelector('.fb-char-count');
                        
                        function updateCounter() {
                            charCount.textContent = field.value.length;
                        }
                        
                        field.addEventListener('input', updateCounter);
                        field.addEventListener('keyup', updateCounter);
                        updateCounter();
                    })();
                </script>
                <?php
            endif;
            
            // Add help text if provided
            if ( ! empty( $field['help_text'] ) ) :
                ?>
                <div class="fb-help-text">
                    <?php echo esc_html( $field['help_text'] ); ?>
                </div>
                <?php
            endif;
            ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render a grid container with fields for frontend.
     */
    private function render_form_grid( $grid_data, $start_field_index ) {
        $grid_id = isset( $grid_data['id'] ) ? esc_attr( $grid_data['id'] ) : 'grid-' . time();
        $layout = isset( $grid_data['layout'] ) ? esc_attr( $grid_data['layout'] ) : '2-col';
        $columns = isset( $grid_data['columns'] ) ? $grid_data['columns'] : array();
        
        // Define grid layout configurations
        $layout_configs = array(
            '1-col' => array( 'columns' => 1, 'widths' => array( '100%' ) ),
            '2-col' => array( 'columns' => 2, 'widths' => array( '50%', '50%' ) ),
            '3-col' => array( 'columns' => 3, 'widths' => array( '33.33%', '33.33%', '33.33%' ) ),
            '4-col' => array( 'columns' => 4, 'widths' => array( '25%', '25%', '25%', '25%' ) ),
            '2-3_1-3' => array( 'columns' => 2, 'widths' => array( '66.67%', '33.33%' ) ),
            '1-3_2-3' => array( 'columns' => 2, 'widths' => array( '33.33%', '66.67%' ) ),
            '3-4_1-4' => array( 'columns' => 2, 'widths' => array( '75%', '25%' ) ),
            '1-4_3-4' => array( 'columns' => 2, 'widths' => array( '25%', '75%' ) )
        );
        
        $config = isset( $layout_configs[ $layout ] ) ? $layout_configs[ $layout ] : $layout_configs['2-col'];
        
        $field_index = $start_field_index;
        
        ob_start();
        ?>
        <div class="fb-form-grid-container" data-grid-id="<?php echo $grid_id; ?>" data-layout="<?php echo $layout; ?>">
            <?php for ( $i = 0; $i < $config['columns']; $i++ ) : ?>
                <div class="fb-form-grid-column" data-column="<?php echo $i; ?>">
                    <?php
                    // Render fields in this column
                    if ( isset( $columns[ $i ] ) && is_array( $columns[ $i ] ) ) {
                        foreach ( $columns[ $i ] as $field ) {
                            echo $this->render_form_field( $field, $field_index );
                            $field_index++;
                        }
                    }
                    ?>
                </div>
            <?php endfor; ?>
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
     * Register a custom post type for form submissions.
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
            'not_found'          => __( 'No submissions found.', 'form-builder' ),
            'not_found_in_trash' => __( 'No submissions found in Trash.', 'form-builder' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => 'form-builder', // Place under the form builder menu
            'capability_type'    => 'post',
            'capabilities'       => array(
                'create_posts' => 'do_not_allow', // Disable "Add New" button
            ),
            'map_meta_cap'       => true,
            'supports'           => array( 'title' ),
            'has_archive'        => false,
            'rewrite'            => false,
        );

        register_post_type( 'fb_submission', $args );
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
        
        // Form Settings meta box
        add_meta_box(
            'fb_form_settings',
            __( 'Form Settings', 'form-builder' ),
            array( $this, 'render_form_settings_meta_box' ),
            'fb_form',
            'side',
            'default'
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

    /**
     * Add meta boxes for form submissions.
     */
    public function add_submission_meta_boxes() {
        add_meta_box(
            'fb_submission_details',
            __( 'Submission Details', 'form-builder' ),
            array( $this, 'render_submission_details_meta_box' ),
            'fb_submission',
            'normal',
            'high'
        );
        
        add_meta_box(
            'fb_submission_form_info',
            __( 'Form Information', 'form-builder' ),
            array( $this, 'render_submission_form_info_meta_box' ),
            'fb_submission',
            'side',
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
     * Render the Form Settings meta box.
     */
    public function render_form_settings_meta_box( $post ) {
        // Add nonce for security
        wp_nonce_field( 'fb_save_form_settings', 'fb_form_settings_nonce' );
        
        // Get existing form settings
        $form_settings = get_post_meta( $post->ID, '_fb_form_settings', true );
        if ( ! is_array( $form_settings ) ) {
            $form_settings = array();
        }
        
        // Default settings that inherit current CSS
        $defaults = array(
            'enable_custom_styles' => true,
            'submit_button_size' => 'medium',
            'submit_button_text' => __( 'Submit', 'form-builder' ),
            'submit_button_custom_width' => '',
            'submit_button_custom_height' => '',
            'show_reset_button' => false,
            'reset_button_text' => __( 'Reset', 'form-builder' ),
            'form_padding' => '',
            'form_margin' => '',
            'form_border_style' => '',
            'form_border_color' => '',
            'form_border_width' => '',
            'form_border_radius' => '',
            'form_box_shadow' => true,
            'form_box_shadow_horizontal' => '0',
            'form_box_shadow_vertical' => '4',
            'form_box_shadow_blur' => '8',
            'form_box_shadow_spread' => '0',
            'form_box_shadow_color' => '#000000',
            'form_box_shadow_opacity' => '0.1',
            'form_background_color' => '#FFFFFF',
            'field_spacing' => '',
            'placeholder_color' => '',
            'placeholder_italic' => false,
            'enable_custom_error_messages' => false,
            'custom_error_message_text' => __( 'Please correct the errors below:', 'form-builder' ),
            // Thank you confirmation settings
            'thank_you_behavior' => 'message',
            'thank_you_message' => __( 'Thank you! Your form has been submitted successfully.', 'form-builder' ),
            'thank_you_redirect_page' => ''
        );
        
        $settings = wp_parse_args( $form_settings, $defaults );
        ?>
        <div id="fb-form-settings-container">
            <div class="fb-settings-section">
                <p>
                    <label>
                        <input type="checkbox" name="fb_enable_custom_styles" value="1" <?php checked( $settings['enable_custom_styles'] ); ?> />
                        <?php esc_html_e( 'Enable Custom Form Styling', 'form-builder' ); ?>
                    </label>
                    <small style="display: block; color: #666; margin-top: 4px;">
                        <?php esc_html_e( 'Disable if you prefer to write your own CSS without inline styles.', 'form-builder' ); ?>
                    </small>
                </p>
                
                <p>
                    <label>
                        <input type="checkbox" name="fb_enable_custom_error_messages" value="1" <?php checked( $settings['enable_custom_error_messages'] ); ?> />
                        <?php esc_html_e( 'Enable Custom Error Messages', 'form-builder' ); ?>
                    </label>
                    <small style="display: block; color: #666; margin-top: 4px;">
                        <?php esc_html_e( 'Show custom error messages at the top of the form when validation fails.', 'form-builder' ); ?>
                    </small>
                </p>
                
                <div id="fb-custom-error-message-field" style="<?php echo $settings['enable_custom_error_messages'] ? '' : 'display: none;'; ?>">
                    <p>
                        <label for="fb-custom-error-message-text"><?php esc_html_e( 'Error Message Text:', 'form-builder' ); ?></label>
                        <input type="text" id="fb-custom-error-message-text" name="fb_custom_error_message_text" value="<?php echo esc_attr( $settings['custom_error_message_text'] ); ?>" style="width: 100%;" placeholder="<?php esc_attr_e( 'Please correct the errors below:', 'form-builder' ); ?>" />
                    </p>
                </div>
            </div>
            
            <div class="fb-settings-section">
                <h4><?php esc_html_e( 'Thank You Confirmation', 'form-builder' ); ?></h4>
                
                <p>
                    <label for="fb-thank-you-behavior"><?php esc_html_e( 'After Submission:', 'form-builder' ); ?></label>
                    <select id="fb-thank-you-behavior" name="fb_thank_you_behavior" style="width: 100%;">
                        <option value="message" <?php selected( $settings['thank_you_behavior'], 'message' ); ?>><?php esc_html_e( 'Show Thank You Message', 'form-builder' ); ?></option>
                        <option value="redirect" <?php selected( $settings['thank_you_behavior'], 'redirect' ); ?>><?php esc_html_e( 'Redirect to Page', 'form-builder' ); ?></option>
                    </select>
                </p>
                
                <div id="fb-thank-you-message-field" style="<?php echo $settings['thank_you_behavior'] === 'message' ? '' : 'display: none;'; ?>">
                    <p>
                        <label for="fb-thank-you-message"><?php esc_html_e( 'Thank You Message:', 'form-builder' ); ?></label>
                        <textarea id="fb-thank-you-message" name="fb_thank_you_message" rows="3" style="width: 100%;" placeholder="<?php esc_attr_e( 'Thank you! Your form has been submitted successfully.', 'form-builder' ); ?>"><?php echo esc_textarea( $settings['thank_you_message'] ); ?></textarea>
                        <small style="display: block; color: #666; margin-top: 4px;">
                            <?php esc_html_e( 'This message will appear above the form after submission.', 'form-builder' ); ?>
                        </small>
                    </p>
                </div>
                
                <div id="fb-thank-you-redirect-field" style="<?php echo $settings['thank_you_behavior'] === 'redirect' ? '' : 'display: none;'; ?>">
                    <p>
                        <label for="fb-thank-you-redirect-page"><?php esc_html_e( 'Redirect to Page:', 'form-builder' ); ?></label>
                        <?php
                        wp_dropdown_pages( array(
                            'name' => 'fb_thank_you_redirect_page',
                            'id' => 'fb-thank-you-redirect-page',
                            'selected' => $settings['thank_you_redirect_page'],
                            'show_option_none' => __( 'Select a page...', 'form-builder' ),
                            'option_none_value' => '',
                            'class' => 'fb-dropdown-pages'
                        ) );
                        ?>
                        <small style="display: block; color: #666; margin-top: 4px;">
                            <?php esc_html_e( 'Users will be redirected to this page after successful submission.', 'form-builder' ); ?>
                        </small>
                    </p>
                </div>

            </div>
            
            <div id="fb-form-settings-panels" class="<?php echo $settings['enable_custom_styles'] ? '' : 'fb-form-settings-panels-disabled'; ?>" style="<?php echo $settings['enable_custom_styles'] ? '' : 'display:none;'; ?>">
            <div class="fb-settings-section">
                <h4><?php esc_html_e( 'Submit Button', 'form-builder' ); ?></h4>
                
                <p>
                    <label for="fb-submit-button-text"><?php esc_html_e( 'Button Text:', 'form-builder' ); ?></label>
                    <input type="text" id="fb-submit-button-text" name="fb_submit_button_text" value="<?php echo esc_attr( $settings['submit_button_text'] ); ?>" style="width: 100%;" />
                </p>
                
                <p>
                    <label for="fb-submit-button-size"><?php esc_html_e( 'Button Size:', 'form-builder' ); ?></label>
                    <select id="fb-submit-button-size" name="fb_submit_button_size" style="width: 100%;">
                        <option value="small" <?php selected( $settings['submit_button_size'], 'small' ); ?>><?php esc_html_e( 'Small', 'form-builder' ); ?></option>
                        <option value="medium" <?php selected( $settings['submit_button_size'], 'medium' ); ?>><?php esc_html_e( 'Medium', 'form-builder' ); ?></option>
                        <option value="large" <?php selected( $settings['submit_button_size'], 'large' ); ?>><?php esc_html_e( 'Large', 'form-builder' ); ?></option>
                        <option value="full-width" <?php selected( $settings['submit_button_size'], 'full-width' ); ?>><?php esc_html_e( 'Full Width', 'form-builder' ); ?></option>
                        <option value="custom" <?php selected( $settings['submit_button_size'], 'custom' ); ?>><?php esc_html_e( 'Custom', 'form-builder' ); ?></option>
                    </select>
                </p>
                
                <div id="fb-custom-button-size-fields" style="<?php echo $settings['submit_button_size'] === 'custom' ? '' : 'display:none;'; ?>">
                    <p>
                        <label for="fb-submit-button-custom-width"><?php esc_html_e( 'Custom Width (px):', 'form-builder' ); ?></label>
                        <input type="text" id="fb-submit-button-custom-width" name="fb_submit_button_custom_width" value="<?php echo esc_attr( $settings['submit_button_custom_width'] ); ?>" placeholder="e.g. 200" style="width: 100%;" />
                    </p>
                    <p>
                        <label for="fb-submit-button-custom-height"><?php esc_html_e( 'Custom Height (px):', 'form-builder' ); ?></label>
                        <input type="text" id="fb-submit-button-custom-height" name="fb_submit_button_custom_height" value="<?php echo esc_attr( $settings['submit_button_custom_height'] ); ?>" placeholder="e.g. 50" style="width: 100%;" />
                    </p>
                </div>
                
                <p>
                    <label>
                        <input type="checkbox" name="fb_show_reset_button" value="1" <?php checked( $settings['show_reset_button'] ); ?> />
                        <?php esc_html_e( 'Add Reset Button', 'form-builder' ); ?>
                    </label>
                </p>
                
                <p id="fb-reset-button-text-field" style="<?php echo $settings['show_reset_button'] ? '' : 'display:none;'; ?>">
                    <label for="fb-reset-button-text"><?php esc_html_e( 'Reset Button Text:', 'form-builder' ); ?></label>
                    <input type="text" id="fb-reset-button-text" name="fb_reset_button_text" value="<?php echo esc_attr( $settings['reset_button_text'] ); ?>" style="width: 100%;" />
                </p>
            </div>
            
            <div class="fb-settings-section">
                <h4><?php esc_html_e( 'Form Layout', 'form-builder' ); ?></h4>
                
                <p>
                    <label for="fb-form-padding"><?php esc_html_e( 'Padding (px):', 'form-builder' ); ?></label>
                    <input type="text" id="fb-form-padding" name="fb_form_padding" value="<?php echo esc_attr( $settings['form_padding'] ); ?>" placeholder="e.g. 30px" style="width: 100%;" />
                </p>
                
                <p>
                    <label for="fb-form-margin"><?php esc_html_e( 'Margin (px):', 'form-builder' ); ?></label>
                    <input type="text" id="fb-form-margin" name="fb_form_margin" value="<?php echo esc_attr( $settings['form_margin'] ); ?>" placeholder="e.g. 20px 0" style="width: 100%;" />
                </p>
                
                <p>
                    <label for="fb-form-background-color"><?php esc_html_e( 'Background Color:', 'form-builder' ); ?></label>
                    <input type="color" id="fb-form-background-color" name="fb_form_background_color" value="<?php echo esc_attr( $settings['form_background_color'] ); ?>" style="width: 100%;" />
                </p>
                
                <p>
                    <label>
                        <input type="checkbox" name="fb_form_box_shadow" value="1" <?php checked( $settings['form_box_shadow'] ); ?> />
                        <?php esc_html_e( 'Enable Box Shadow', 'form-builder' ); ?>
                    </label>
                </p>
                
                <div id="fb-box-shadow-settings" style="<?php echo $settings['form_box_shadow'] ? '' : 'display:none;'; ?>">
                    <p>
                        <label for="fb-form-box-shadow-horizontal"><?php esc_html_e( 'Horizontal Offset (px):', 'form-builder' ); ?></label>
                        <input type="number" id="fb-form-box-shadow-horizontal" name="fb_form_box_shadow_horizontal" value="<?php echo esc_attr( $settings['form_box_shadow_horizontal'] ); ?>" style="width: 100%;" />
                    </p>
                    
                    <p>
                        <label for="fb-form-box-shadow-vertical"><?php esc_html_e( 'Vertical Offset (px):', 'form-builder' ); ?></label>
                        <input type="number" id="fb-form-box-shadow-vertical" name="fb_form_box_shadow_vertical" value="<?php echo esc_attr( $settings['form_box_shadow_vertical'] ); ?>" style="width: 100%;" />
                    </p>
                    
                    <p>
                        <label for="fb-form-box-shadow-blur"><?php esc_html_e( 'Blur Radius (px):', 'form-builder' ); ?></label>
                        <input type="number" id="fb-form-box-shadow-blur" name="fb_form_box_shadow_blur" value="<?php echo esc_attr( $settings['form_box_shadow_blur'] ); ?>" min="0" style="width: 100%;" />
                    </p>
                    
                    <p>
                        <label for="fb-form-box-shadow-spread"><?php esc_html_e( 'Spread Radius (px):', 'form-builder' ); ?></label>
                        <input type="number" id="fb-form-box-shadow-spread" name="fb_form_box_shadow_spread" value="<?php echo esc_attr( $settings['form_box_shadow_spread'] ); ?>" style="width: 100%;" />
                    </p>
                    
                    <p>
                        <label for="fb-form-box-shadow-color"><?php esc_html_e( 'Shadow Color:', 'form-builder' ); ?></label>
                        <input type="color" id="fb-form-box-shadow-color" name="fb_form_box_shadow_color" value="<?php echo esc_attr( $settings['form_box_shadow_color'] ); ?>" style="width: 100%;" />
                    </p>
                    
                    <p>
                        <label for="fb-form-box-shadow-opacity"><?php esc_html_e( 'Shadow Opacity (0.0 - 1.0):', 'form-builder' ); ?></label>
                        <input type="number" id="fb-form-box-shadow-opacity" name="fb_form_box_shadow_opacity" value="<?php echo esc_attr( $settings['form_box_shadow_opacity'] ); ?>" min="0" max="1" step="0.1" style="width: 100%;" />
                    </p>
                </div>
            </div>
            
            <div class="fb-settings-section">
                <h4><?php esc_html_e( 'Border Settings', 'form-builder' ); ?></h4>
                
                <p>
                    <label for="fb-form-border-style"><?php esc_html_e( 'Border Style:', 'form-builder' ); ?></label>
                    <select id="fb-form-border-style" name="fb_form_border_style" style="width: 100%;">
                        <option value=""><?php esc_html_e( 'Default', 'form-builder' ); ?></option>
                        <option value="solid" <?php selected( $settings['form_border_style'], 'solid' ); ?>><?php esc_html_e( 'Solid', 'form-builder' ); ?></option>
                        <option value="dashed" <?php selected( $settings['form_border_style'], 'dashed' ); ?>><?php esc_html_e( 'Dashed', 'form-builder' ); ?></option>
                        <option value="dotted" <?php selected( $settings['form_border_style'], 'dotted' ); ?>><?php esc_html_e( 'Dotted', 'form-builder' ); ?></option>
                        <option value="none" <?php selected( $settings['form_border_style'], 'none' ); ?>><?php esc_html_e( 'None', 'form-builder' ); ?></option>
                    </select>
                </p>
                
                <div id="fb-border-settings" style="<?php echo $settings['form_border_style'] === 'none' ? 'display:none;' : ''; ?>">
                    <p>
                        <label for="fb-form-border-width"><?php esc_html_e( 'Border Width (px):', 'form-builder' ); ?></label>
                        <input type="text" id="fb-form-border-width" name="fb_form_border_width" value="<?php echo esc_attr( $settings['form_border_width'] ); ?>" placeholder="e.g. 1px" style="width: 100%;" />
                    </p>
                    
                    <p>
                        <label for="fb-form-border-color"><?php esc_html_e( 'Border Color:', 'form-builder' ); ?></label>
                        <input type="color" id="fb-form-border-color" name="fb_form_border_color" value="<?php echo esc_attr( $settings['form_border_color'] ); ?>" style="width: 100%;" />
                    </p>
                </div>
                
                <p>
                    <label for="fb-form-border-radius"><?php esc_html_e( 'Border Radius (px):', 'form-builder' ); ?></label>
                    <input type="text" id="fb-form-border-radius" name="fb_form_border_radius" value="<?php echo esc_attr( $settings['form_border_radius'] ); ?>" placeholder="e.g. 8px" style="width: 100%;" />
                </p>
            </div>
            
            <div class="fb-settings-section">
                <h4><?php esc_html_e( 'Advanced Settings', 'form-builder' ); ?></h4>
                
                <p>
                    <label for="fb-field-spacing"><?php esc_html_e( 'Field Spacing (px):', 'form-builder' ); ?></label>
                    <input type="text" id="fb-field-spacing" name="fb_field_spacing" value="<?php echo esc_attr( $settings['field_spacing'] ); ?>" placeholder="e.g. 20px" style="width: 100%;" />
                </p>
                
                <p>
                    <label for="fb-placeholder-color"><?php esc_html_e( 'Placeholder Color:', 'form-builder' ); ?></label>
                    <input type="color" id="fb-placeholder-color" name="fb_placeholder_color" value="<?php echo esc_attr( $settings['placeholder_color'] ); ?>" style="width: 100%;" />
                </p>
                
                <p>
                    <label>
                        <input type="checkbox" name="fb_placeholder_italic" value="1" <?php checked( $settings['placeholder_italic'] ); ?> />
                        <?php esc_html_e( 'Italic Placeholder Text', 'form-builder' ); ?>
                    </label>
                </p>
            </div>
            
            <div class="fb-settings-section">
                <p>
                    <button type="button" id="fb-reset-form-settings" class="button" style="color: #d63638;">
                        <?php esc_html_e( 'Reset All Settings to Default', 'form-builder' ); ?>
                    </button>
                    <small style="display: block; color: #666; margin-top: 4px;">
                        <?php esc_html_e( 'This will restore all form styling settings to their default values.', 'form-builder' ); ?>
                    </small>
                </p>
            </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render the submission details meta box.
     */
    public function render_submission_details_meta_box( $post ) {
        $submission_data = get_post_meta( $post->ID, '_fb_submission_data', true );
        $submission_ip = get_post_meta( $post->ID, '_fb_submission_ip', true );
        $submission_user_agent = get_post_meta( $post->ID, '_fb_submission_user_agent', true );

        if ( ! is_array( $submission_data ) || empty( $submission_data ) ) {
            echo '<p>' . esc_html__( 'No submission data found.', 'form-builder' ) . '</p>';
            return;
        }
        ?>
        <style>
            .fb-submission-table { width: 100%; border-collapse: collapse; }
            .fb-submission-table th, .fb-submission-table td { padding: 12px; border: 1px solid #ddd; text-align: left; }
            .fb-submission-table th { background-color: #f5f5f5; font-weight: bold; }
            .fb-submission-table tr:nth-child(even) { background-color: #f9f9f9; }
            .fb-submission-meta { background-color: #f0f0f0; margin-top: 20px; padding: 15px; border-radius: 5px; }
            .fb-submission-meta h4 { margin-top: 0; color: #333; }
        </style>
        
        <table class="fb-submission-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Field', 'form-builder' ); ?></th>
                    <th><?php esc_html_e( 'Value', 'form-builder' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $submission_data as $field_label => $field_value ) : ?>
                    <tr>
                        <td><strong><?php echo esc_html( $field_label ); ?></strong></td>
                        <td><?php echo esc_html( $field_value ); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="fb-submission-meta">
            <h4><?php esc_html_e( 'Submission Meta Information', 'form-builder' ); ?></h4>
            <p><strong><?php esc_html_e( 'IP Address:', 'form-builder' ); ?></strong> <?php echo esc_html( $submission_ip ?: __( 'Not recorded', 'form-builder' ) ); ?></p>
            <p><strong><?php esc_html_e( 'User Agent:', 'form-builder' ); ?></strong> <?php echo esc_html( $submission_user_agent ?: __( 'Not recorded', 'form-builder' ) ); ?></p>
            <p><strong><?php esc_html_e( 'Submitted:', 'form-builder' ); ?></strong> <?php echo esc_html( get_the_date( 'Y-m-d H:i:s', $post ) ); ?></p>
        </div>
        <?php
    }

    /**
     * Render the submission form info meta box.
     */
    public function render_submission_form_info_meta_box( $post ) {
        $form_id = get_post_meta( $post->ID, '_fb_form_id', true );
        $form_title = get_post_meta( $post->ID, '_fb_form_title', true );

        if ( ! $form_id ) {
            echo '<p>' . esc_html__( 'No form information found.', 'form-builder' ) . '</p>';
            return;
        }

        $form_post = get_post( $form_id );
        $form_edit_url = $form_post ? admin_url( 'post.php?post=' . $form_id . '&action=edit' ) : null;
        ?>
        <p><strong><?php esc_html_e( 'Form ID:', 'form-builder' ); ?></strong> <?php echo esc_html( $form_id ); ?></p>
        <p><strong><?php esc_html_e( 'Form Title:', 'form-builder' ); ?></strong> <?php echo esc_html( $form_title ); ?></p>
        <?php if ( $form_edit_url && $form_post ) : ?>
            <p>
                <a href="<?php echo esc_url( $form_edit_url ); ?>" class="button button-secondary">
                    <?php esc_html_e( 'Edit Form', 'form-builder' ); ?>
                </a>
            </p>
        <?php elseif ( ! $form_post ) : ?>
            <p><em><?php esc_html_e( 'Note: The original form has been deleted.', 'form-builder' ); ?></em></p>
        <?php endif; ?>
        <?php
    }

    /**
     * Render the Form Builder meta box.
     */
    public function render_form_builder_meta_box( $post ) {
        // Add nonce for security
        wp_nonce_field( 'fb_save_form_fields', 'fb_form_fields_nonce' );
        
        // Get existing form structure (new format with grids)
        $form_structure = get_post_meta( $post->ID, '_fb_form_structure', true );
        
        // Get existing form fields (legacy format)
        $form_fields = get_post_meta( $post->ID, '_fb_form_fields', true );
        if ( ! is_array( $form_fields ) ) {
            $form_fields = array();
        }
        ?>
        <div id="fb-form-builder-container">
            <div id="fb-form-fields" class="fb-form-fields">
                <?php
                // Load form structure if available (new format with grids)
                if ( is_array( $form_structure ) && isset( $form_structure['fields'] ) ) :
                    foreach ( $form_structure['fields'] as $item ) :
                        if ( isset( $item['type'] ) ) :
                            if ( $item['type'] === 'field' && isset( $item['data'] ) ) :
                                // Regular field
                                $this->render_field_card( $item['data'], 0 );
                            elseif ( $item['type'] === 'grid' ) :
                                // Grid container
                                $this->render_grid_container( $item );
                            endif;
                        endif;
                    endforeach;
                else :
                    // Legacy format - just individual fields
                    if ( ! empty( $form_fields ) ) :
                        foreach ( $form_fields as $index => $field ) :
                            $this->render_field_card( $field, $index );
                        endforeach;
                    endif;
                endif;
                ?>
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
        
        <!-- Hidden field to store form structure data (including grids) -->
        <input type="hidden" id="fb-form-structure-data" name="fb_form_structure" value="<?php echo esc_attr( wp_json_encode( $form_structure ) ); ?>" />

        <!-- Field Types Modal -->
        <div id="fb-field-types-modal" class="fb-modal" style="display: none;">
            <div class="fb-modal-content">
                <div class="fb-modal-header">
                    <h3><?php esc_html_e( 'Choose Field Type or Layout', 'form-builder' ); ?></h3>
                    <button type="button" class="fb-modal-close">&times;</button>
                </div>
                <div class="fb-modal-body">
                    <!-- Tab Navigation -->
                    <div class="fb-modal-tabs">
                        <button type="button" class="fb-tab-button active" data-tab="basic-forms">
                            <span class="dashicons dashicons-edit"></span>
                            <?php esc_html_e( 'Basic Forms', 'form-builder' ); ?>
                        </button>
                        <button type="button" class="fb-tab-button" data-tab="grid-layouts">
                            <span class="dashicons dashicons-grid-view"></span>
                            <?php esc_html_e( 'Grid Layouts', 'form-builder' ); ?>
                        </button>
                    </div>
                    
                    <!-- Tab Content: Basic Forms -->
                    <div class="fb-tab-content active" data-tab="basic-forms">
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
                    
                    <!-- Tab Content: Grid Layouts -->
                    <div class="fb-tab-content" data-tab="grid-layouts">
                        <div class="fb-grid-layouts">
                            <!-- 1 Column Layout -->
                            <div class="fb-grid-layout" data-type="grid" data-layout="1-col">
                                <div class="fb-grid-layout-icon">
                                    <div class="fb-grid-preview">
                                        <div class="fb-grid-col" style="width: 100%;"></div>
                                    </div>
                                </div>
                                <div class="fb-grid-layout-info">
                                    <h4><?php esc_html_e( '1 Column', 'form-builder' ); ?></h4>
                                    <p><?php esc_html_e( 'Full width single column layout', 'form-builder' ); ?></p>
                                </div>
                            </div>
                            
                            <!-- 2 Columns Layout -->
                            <div class="fb-grid-layout" data-type="grid" data-layout="2-col">
                                <div class="fb-grid-layout-icon">
                                    <div class="fb-grid-preview">
                                        <div class="fb-grid-col" style="width: 48%;"></div>
                                        <div class="fb-grid-col" style="width: 48%;"></div>
                                    </div>
                                </div>
                                <div class="fb-grid-layout-info">
                                    <h4><?php esc_html_e( '2 Columns', 'form-builder' ); ?></h4>
                                    <p><?php esc_html_e( '50% / 50% split layout', 'form-builder' ); ?></p>
                                </div>
                            </div>
                            
                            <!-- 3 Columns Layout -->
                            <div class="fb-grid-layout" data-type="grid" data-layout="3-col">
                                <div class="fb-grid-layout-icon">
                                    <div class="fb-grid-preview">
                                        <div class="fb-grid-col" style="width: 32%;"></div>
                                        <div class="fb-grid-col" style="width: 32%;"></div>
                                        <div class="fb-grid-col" style="width: 32%;"></div>
                                    </div>
                                </div>
                                <div class="fb-grid-layout-info">
                                    <h4><?php esc_html_e( '3 Columns', 'form-builder' ); ?></h4>
                                    <p><?php esc_html_e( '33% / 33% / 33% layout', 'form-builder' ); ?></p>
                                </div>
                            </div>
                            
                            <!-- 4 Columns Layout -->
                            <div class="fb-grid-layout" data-type="grid" data-layout="4-col">
                                <div class="fb-grid-layout-icon">
                                    <div class="fb-grid-preview">
                                        <div class="fb-grid-col" style="width: 23%;"></div>
                                        <div class="fb-grid-col" style="width: 23%;"></div>
                                        <div class="fb-grid-col" style="width: 23%;"></div>
                                        <div class="fb-grid-col" style="width: 23%;"></div>
                                    </div>
                                </div>
                                <div class="fb-grid-layout-info">
                                    <h4><?php esc_html_e( '4 Columns', 'form-builder' ); ?></h4>
                                    <p><?php esc_html_e( '25% each column layout', 'form-builder' ); ?></p>
                                </div>
                            </div>
                            
                            <!-- 2/3 + 1/3 Layout -->
                            <div class="fb-grid-layout" data-type="grid" data-layout="2-3_1-3">
                                <div class="fb-grid-layout-icon">
                                    <div class="fb-grid-preview">
                                        <div class="fb-grid-col" style="width: 64%;"></div>
                                        <div class="fb-grid-col" style="width: 32%;"></div>
                                    </div>
                                </div>
                                <div class="fb-grid-layout-info">
                                    <h4><?php esc_html_e( '2/3 + 1/3', 'form-builder' ); ?></h4>
                                    <p><?php esc_html_e( '67% / 33% layout', 'form-builder' ); ?></p>
                                </div>
                            </div>
                            
                            <!-- 1/3 + 2/3 Layout -->
                            <div class="fb-grid-layout" data-type="grid" data-layout="1-3_2-3">
                                <div class="fb-grid-layout-icon">
                                    <div class="fb-grid-preview">
                                        <div class="fb-grid-col" style="width: 32%;"></div>
                                        <div class="fb-grid-col" style="width: 64%;"></div>
                                    </div>
                                </div>
                                <div class="fb-grid-layout-info">
                                    <h4><?php esc_html_e( '1/3 + 2/3', 'form-builder' ); ?></h4>
                                    <p><?php esc_html_e( '33% / 67% layout', 'form-builder' ); ?></p>
                                </div>
                            </div>
                            
                            <!-- 3/4 + 1/4 Layout -->
                            <div class="fb-grid-layout" data-type="grid" data-layout="3-4_1-4">
                                <div class="fb-grid-layout-icon">
                                    <div class="fb-grid-preview">
                                        <div class="fb-grid-col" style="width: 73%;"></div>
                                        <div class="fb-grid-col" style="width: 23%;"></div>
                                    </div>
                                </div>
                                <div class="fb-grid-layout-info">
                                    <h4><?php esc_html_e( '3/4 + 1/4', 'form-builder' ); ?></h4>
                                    <p><?php esc_html_e( '75% / 25% layout', 'form-builder' ); ?></p>
                                </div>
                            </div>
                            
                            <!-- 1/4 + 3/4 Layout -->
                            <div class="fb-grid-layout" data-type="grid" data-layout="1-4_3-4">
                                <div class="fb-grid-layout-icon">
                                    <div class="fb-grid-preview">
                                        <div class="fb-grid-col" style="width: 23%;"></div>
                                        <div class="fb-grid-col" style="width: 73%;"></div>
                                    </div>
                                </div>
                                <div class="fb-grid-layout-info">
                                    <h4><?php esc_html_e( '1/4 + 3/4', 'form-builder' ); ?></h4>
                                    <p><?php esc_html_e( '25% / 75% layout', 'form-builder' ); ?></p>
                                </div>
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
            'options' => array(),
            'custom_class' => '',
            'advanced_options' => false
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
                        <?php if ( ! in_array( $field['type'], array( 'date', 'time', 'checkbox', 'radio' ), true ) ) : ?>
                        <tr>
                            <td><label><?php esc_html_e( 'Placeholder:', 'form-builder' ); ?></label></td>
                            <td><input type="text" class="fb-field-placeholder" value="<?php echo esc_attr( $field['placeholder'] ); ?>" /></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ( ! in_array( $field['type'], array( 'time', 'checkbox', 'radio', 'selectbox' ), true ) ) : ?>
                        <tr>
                            <td><label><?php 
                                if ( $field['type'] === 'date' ) {
                                    esc_html_e( 'Default Date:', 'form-builder' );
                                } else {
                                    esc_html_e( 'Default Value:', 'form-builder' );
                                }
                            ?></label></td>
                            <td>
                                <?php
                                $default_input_type = 'text';
                                if ( $field['type'] === 'date' ) {
                                    $default_input_type = 'date';
                                }
                                ?>
                                <input type="<?php echo esc_attr( $default_input_type ); ?>" class="fb-field-default-value" value="<?php echo esc_attr( $field['default_value'] ); ?>" />
                            </td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td><label><?php esc_html_e( 'Required:', 'form-builder' ); ?></label></td>
                            <td>
                                <label class="fb-toggle">
                                    <input type="checkbox" class="fb-field-required" <?php checked( $field['required'] ); ?> />
                                    <span class="fb-toggle-slider"></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <td><label><?php esc_html_e( 'Custom Class:', 'form-builder' ); ?></label></td>
                            <td><input type="text" class="fb-field-custom-class" value="<?php echo esc_attr( $field['custom_class'] ); ?>" placeholder="<?php esc_attr_e( 'CSS class name', 'form-builder' ); ?>" /></td>
                        </tr>
                        <?php if ( in_array( $field['type'], array( 'selectbox', 'radio', 'checkbox' ) ) ) : ?>
                        <tr>
                            <td><label><?php esc_html_e( 'Options:', 'form-builder' ); ?></label></td>
                            <td>
                                <div class="fb-field-options">
                                    <?php if ( ! empty( $field['options'] ) ) : ?>
                                        <?php foreach ( $field['options'] as $option_index => $option ) : ?>
                                            <?php 
                                            // Handle both old format (string) and new format (array)
                                            if ( is_array( $option ) ) {
                                                $option_text = $option['text'] ?? '';
                                                $is_default = $option['default'] ?? false;
                                                $is_disabled = $option['disabled'] ?? false;
                                            } else {
                                                $option_text = $option;
                                                $is_default = false;
                                                $is_disabled = false;
                                            }
                                            ?>
                                            <div class="fb-option-row" data-option-index="<?php echo esc_attr( $option_index ); ?>">
                                                <div class="fb-option-controls">
                                                    <button type="button" class="fb-option-move-up" title="<?php esc_attr_e( 'Move Up', 'form-builder' ); ?>">
                                                        <span class="dashicons dashicons-arrow-up-alt2"></span>
                                                    </button>
                                                    <button type="button" class="fb-option-move-down" title="<?php esc_attr_e( 'Move Down', 'form-builder' ); ?>">
                                                        <span class="dashicons dashicons-arrow-down-alt2"></span>
                                                    </button>
                                                </div>
                                                <input type="text" class="fb-option-value" value="<?php echo esc_attr( $option_text ); ?>" placeholder="<?php esc_attr_e( 'Option text', 'form-builder' ); ?>" />
                                                <div class="fb-option-settings">
                                                    <label class="fb-option-default<?php echo $is_default ? ' selected' : ''; ?>" title="<?php esc_attr_e( 'Default selected', 'form-builder' ); ?>">
                                                        <input type="<?php echo $field['type'] === 'checkbox' ? 'checkbox' : 'radio'; ?>" name="fb-default-option" <?php checked( $is_default ); ?> />
                                                        <span class="dashicons dashicons-yes"></span>
                                                    </label>
                                                    <label class="fb-option-disabled<?php echo $is_disabled ? ' selected' : ''; ?>" title="<?php esc_attr_e( 'Disabled option', 'form-builder' ); ?>">
                                                        <input type="checkbox" class="fb-option-disabled-input" <?php checked( $is_disabled ); ?> />
                                                        <span class="dashicons dashicons-dismiss"></span>
                                                    </label>
                                                </div>
                                                <button type="button" class="fb-remove-option" title="<?php esc_attr_e( 'Remove Option', 'form-builder' ); ?>">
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
                        <tr>
                            <td><label><?php esc_html_e( 'Advanced Options:', 'form-builder' ); ?></label></td>
                            <td>
                                <label class="fb-toggle">
                                    <input type="checkbox" class="fb-field-advanced-options" <?php checked( $field['advanced_options'] ); ?> />
                                    <span class="fb-toggle-slider"></span>
                                </label>
                                <p class="description"><?php esc_html_e( 'Enable advanced field configuration options', 'form-builder' ); ?></p>
                            </td>
                        </tr>
                    </table>
                    
                    <!-- Advanced Options Panel -->
                    <div class="fb-advanced-options-panel" style="<?php echo $field['advanced_options'] ? '' : 'display: none;'; ?>">
                        <h4><?php esc_html_e( 'Advanced Settings', 'form-builder' ); ?></h4>
                        <table class="fb-field-settings-table">
                            <?php $this->render_advanced_field_options( $field ); ?>
                        </table>
                    </div>
                    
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
     * Render advanced field options based on field type.
     */
    private function render_advanced_field_options( $field ) {
        switch ( $field['type'] ) {
            case 'textbox':
                $this->render_text_advanced_options( $field );
                break;
            case 'email':
                $this->render_email_advanced_options( $field );
                break;
            case 'number':
                $this->render_number_advanced_options( $field );
                break;
            case 'password':
                $this->render_password_advanced_options( $field );
                break;
            case 'textarea':
                $this->render_textarea_advanced_options( $field );
                break;
            case 'date':
                $this->render_date_advanced_options( $field );
                break;
            case 'time':
                $this->render_time_advanced_options( $field );
                break;
            case 'selectbox':
                $this->render_selectbox_advanced_options( $field );
                break;
            case 'radio':
                $this->render_radio_advanced_options( $field );
                break;
            case 'checkbox':
                $this->render_checkbox_advanced_options( $field );
                break;
        }
    }

    /**
     * Render text field advanced options.
     */
    private function render_text_advanced_options( $field ) {
        // Set default values for advanced options
        $field = wp_parse_args( $field, array(
            'min_length' => '',
            'max_length' => '',
            'character_counter' => false,
            'readonly' => false,
            'disabled' => false,
            'tooltip' => '',
            'help_text' => ''
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Min Length:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-min-length" value="<?php echo esc_attr( $field['min_length'] ); ?>" min="0" placeholder="<?php esc_attr_e( 'Minimum characters', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Max Length:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-max-length" value="<?php echo esc_attr( $field['max_length'] ); ?>" min="0" placeholder="<?php esc_attr_e( 'Maximum characters', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Character Counter:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-character-counter" <?php checked( $field['character_counter'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Show character count vs maximum', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Read-Only:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-readonly" <?php checked( $field['readonly'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Disabled:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-disabled" <?php checked( $field['disabled'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
        </tr>
        <?php
    }

    /**
     * Render number field advanced options.
     */
    private function render_number_advanced_options( $field ) {
        // Set default values for advanced options
        $field = wp_parse_args( $field, array(
            'min_value' => '',
            'max_value' => '',
            'step' => '',
            'readonly' => false,
            'disabled' => false,
            'tooltip' => '',
            'help_text' => '',
            'validation_rule' => '',
            'auto_format' => false,
            'prefix' => '',
            'suffix' => '',
            'prefix_position' => 'left'
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Min Value:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-min-value" value="<?php echo esc_attr( $field['min_value'] ); ?>" placeholder="<?php esc_attr_e( 'Minimum value', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Max Value:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-max-value" value="<?php echo esc_attr( $field['max_value'] ); ?>" placeholder="<?php esc_attr_e( 'Maximum value', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Step:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-step" value="<?php echo esc_attr( $field['step'] ); ?>" step="any" placeholder="<?php esc_attr_e( 'Step increment', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Read-Only:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-readonly" <?php checked( $field['readonly'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Disabled:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-disabled" <?php checked( $field['disabled'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Validation Rule:', 'form-builder' ); ?></label></td>
            <td>
                <select class="fb-field-validation-rule">
                    <option value="" <?php selected( $field['validation_rule'], '' ); ?>><?php esc_html_e( 'None', 'form-builder' ); ?></option>
                    <option value="integers_only" <?php selected( $field['validation_rule'], 'integers_only' ); ?>><?php esc_html_e( 'Integers Only', 'form-builder' ); ?></option>
                    <option value="decimals_allowed" <?php selected( $field['validation_rule'], 'decimals_allowed' ); ?>><?php esc_html_e( 'Decimals Allowed', 'form-builder' ); ?></option>
                    <option value="percentage" <?php selected( $field['validation_rule'], 'percentage' ); ?>><?php esc_html_e( 'Percentage (0-100)', 'form-builder' ); ?></option>
                    <option value="currency" <?php selected( $field['validation_rule'], 'currency' ); ?>><?php esc_html_e( 'Currency Format', 'form-builder' ); ?></option>
                </select>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Auto Format:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-auto-format" <?php checked( $field['auto_format'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Format numbers based on validation rule', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Prefix:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-prefix" value="<?php echo esc_attr( $field['prefix'] ); ?>" placeholder="<?php esc_attr_e( '$ or ₱', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Suffix:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-suffix" value="<?php echo esc_attr( $field['suffix'] ); ?>" placeholder="<?php esc_attr_e( '% or units', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
        </tr>
        <?php
    }

    /**
     * Render email field advanced options.
     */
    private function render_email_advanced_options( $field ) {
        $field = wp_parse_args( $field, array(
            'readonly' => false,
            'disabled' => false,
            'tooltip' => '',
            'help_text' => '',
            'confirm_email' => false,
            'domain_restriction' => '',
            'blacklist_disposable' => false,
            'custom_regex' => ''
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Read-Only:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-readonly" <?php checked( $field['readonly'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Disabled:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-disabled" <?php checked( $field['disabled'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Confirm Email Field:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-confirm-email" <?php checked( $field['confirm_email'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Add a second field for re-typing email', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Domain Restriction:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-domain-restriction" value="<?php echo esc_attr( $field['domain_restriction'] ); ?>" placeholder="<?php esc_attr_e( '@company.com (comma separated)', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Block Disposable Emails:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-blacklist-disposable" <?php checked( $field['blacklist_disposable'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
        </tr>
        <?php
    }

    /**
     * Render password field advanced options.
     */
    private function render_password_advanced_options( $field ) {
        // Set default values for advanced options
        $field = wp_parse_args( $field, array(
            'min_length' => '',
            'max_length' => '',
            'character_counter' => false,
            'tooltip' => '',
            'help_text' => '',
            'password_strength' => false,
            'require_uppercase' => false,
            'require_lowercase' => false,
            'require_numbers' => false,
            'require_symbols' => false,
            'show_hide_toggle' => false,
            'confirm_password' => false,
            'disallow_common' => false,
            'prevent_copy_paste' => false
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Min Length:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-min-length" value="<?php echo esc_attr( $field['min_length'] ); ?>" min="0" placeholder="<?php esc_attr_e( 'Minimum characters', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Max Length:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-max-length" value="<?php echo esc_attr( $field['max_length'] ); ?>" min="0" placeholder="<?php esc_attr_e( 'Maximum characters', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Character Counter:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-character-counter" <?php checked( $field['character_counter'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Show character count vs maximum', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Password Strength Meter:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-password-strength" <?php checked( $field['password_strength'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Show weak/medium/strong indicator', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Show/Hide Toggle:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-show-hide-toggle" <?php checked( $field['show_hide_toggle'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Add eye icon to reveal/hide password', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Confirm Password Field:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-confirm-password" <?php checked( $field['confirm_password'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Add second field for re-typing password', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Validation Rules:', 'form-builder' ); ?></label></td>
            <td>
                <label>
                    <input type="checkbox" class="fb-field-require-uppercase" <?php checked( $field['require_uppercase'] ); ?> />
                    <?php esc_html_e( 'Require uppercase letters', 'form-builder' ); ?>
                </label><br>
                <label>
                    <input type="checkbox" class="fb-field-require-lowercase" <?php checked( $field['require_lowercase'] ); ?> />
                    <?php esc_html_e( 'Require lowercase letters', 'form-builder' ); ?>
                </label><br>
                <label>
                    <input type="checkbox" class="fb-field-require-numbers" <?php checked( $field['require_numbers'] ); ?> />
                    <?php esc_html_e( 'Require numbers', 'form-builder' ); ?>
                </label><br>
                <label>
                    <input type="checkbox" class="fb-field-require-symbols" <?php checked( $field['require_symbols'] ); ?> />
                    <?php esc_html_e( 'Require symbols', 'form-builder' ); ?>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Disallow Common Passwords:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-disallow-common" <?php checked( $field['disallow_common'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Block passwords like "123456" or "password"', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Prevent Copy/Paste:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-prevent-copy-paste" <?php checked( $field['prevent_copy_paste'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Disable copy/paste for password fields', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
        </tr>
        <?php
    }

    /**
     * Render textarea field advanced options.
     */
    private function render_textarea_advanced_options( $field ) {
        // Set default values for advanced options
        $field = wp_parse_args( $field, array(
            'min_length' => '',
            'max_length' => '',
            'character_counter' => false,
            'readonly' => false,
            'disabled' => false,
            'tooltip' => '',
            'help_text' => '',
            'resizable' => true,
            'rows' => '4',
            'validation_rule' => '',
            'custom_validation_regex' => ''
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Min Length:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-min-length" value="<?php echo esc_attr( $field['min_length'] ); ?>" min="0" placeholder="<?php esc_attr_e( 'Minimum characters', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Max Length:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-max-length" value="<?php echo esc_attr( $field['max_length'] ); ?>" min="0" placeholder="<?php esc_attr_e( 'Maximum characters', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Character Counter:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-character-counter" <?php checked( $field['character_counter'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Show character count vs maximum', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Rows:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-rows" value="<?php echo esc_attr( $field['rows'] ); ?>" min="1" max="20" placeholder="<?php esc_attr_e( 'Number of rows', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Resizable:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-resizable" <?php checked( $field['resizable'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Allow user to drag-resize or keep fixed', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Read-Only:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-readonly" <?php checked( $field['readonly'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Disabled:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-disabled" <?php checked( $field['disabled'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Validation Rule:', 'form-builder' ); ?></label></td>
            <td>
                <select class="fb-field-validation-rule">
                    <option value="" <?php selected( $field['validation_rule'], '' ); ?>><?php esc_html_e( 'None', 'form-builder' ); ?></option>
                    <option value="no_links" <?php selected( $field['validation_rule'], 'no_links' ); ?>><?php esc_html_e( 'No Links Allowed', 'form-builder' ); ?></option>
                    <option value="letters_only" <?php selected( $field['validation_rule'], 'letters_only' ); ?>><?php esc_html_e( 'Letters Only', 'form-builder' ); ?></option>
                    <option value="no_html" <?php selected( $field['validation_rule'], 'no_html' ); ?>><?php esc_html_e( 'No HTML Tags', 'form-builder' ); ?></option>
                    <option value="custom_regex" <?php selected( $field['validation_rule'], 'custom_regex' ); ?>><?php esc_html_e( 'Custom Regex', 'form-builder' ); ?></option>
                </select>
            </td>
        </tr>
        <tr class="fb-custom-regex-row" style="<?php echo $field['validation_rule'] === 'custom_regex' ? '' : 'display: none;'; ?>">
            <td><label><?php esc_html_e( 'Custom Regex:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-custom-validation-regex" value="<?php echo esc_attr( $field['custom_validation_regex'] ); ?>" placeholder="<?php esc_attr_e( 'Regular expression pattern', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
        </tr>
        <?php
    }

    /**
     * Render date field advanced options.
     */
    private function render_date_advanced_options( $field ) {
        // Set default values for advanced options
        $field = wp_parse_args( $field, array(
            'readonly' => false,
            'disabled' => false,
            'tooltip' => '',
            'help_text' => '',
            'date_format' => 'YYYY-MM-DD',
            'date_picker_ui' => true,
            'disable_past_dates' => false,
            'disable_future_dates' => false,
            'relative_date_rule' => '',
            'relative_date_days' => '',
            'auto_fill_today' => false,
            'linked_date_field' => '',
            'min_date' => '',
            'max_date' => ''
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Disabled:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-disabled" <?php checked( $field['disabled'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Disable the date field completely', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Date Format:', 'form-builder' ); ?></label></td>
            <td>
                <select class="fb-field-date-format">
                    <option value="YYYY-MM-DD" <?php selected( $field['date_format'], 'YYYY-MM-DD' ); ?>><?php esc_html_e( 'YYYY-MM-DD (2024-03-15)', 'form-builder' ); ?></option>
                    <option value="MM/DD/YYYY" <?php selected( $field['date_format'], 'MM/DD/YYYY' ); ?>><?php esc_html_e( 'MM/DD/YYYY (03/15/2024)', 'form-builder' ); ?></option>
                    <option value="DD/MM/YYYY" <?php selected( $field['date_format'], 'DD/MM/YYYY' ); ?>><?php esc_html_e( 'DD/MM/YYYY (15/03/2024)', 'form-builder' ); ?></option>
                    <option value="DD-MM-YYYY" <?php selected( $field['date_format'], 'DD-MM-YYYY' ); ?>><?php esc_html_e( 'DD-MM-YYYY (15-03-2024)', 'form-builder' ); ?></option>
                </select>
            </td>
        </tr>
        <!-- Date Picker UI option removed - now using custom date picker by default -->
        <tr>
            <td><label><?php esc_html_e( 'Disable Past Dates:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-disable-past-dates" <?php checked( $field['disable_past_dates'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Prevent selection of past dates', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Disable Future Dates:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-disable-future-dates" <?php checked( $field['disable_future_dates'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Prevent selection of future dates', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Min Date:', 'form-builder' ); ?></label></td>
            <td><input type="date" class="fb-field-min-date" value="<?php echo esc_attr( $field['min_date'] ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Max Date:', 'form-builder' ); ?></label></td>
            <td><input type="date" class="fb-field-max-date" value="<?php echo esc_attr( $field['max_date'] ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Relative Date Rule:', 'form-builder' ); ?></label></td>
            <td>
                <select class="fb-field-relative-date-rule">
                    <option value="" <?php selected( $field['relative_date_rule'], '' ); ?>><?php esc_html_e( 'None', 'form-builder' ); ?></option>
                    <option value="days_from_today" <?php selected( $field['relative_date_rule'], 'days_from_today' ); ?>><?php esc_html_e( 'X days from today', 'form-builder' ); ?></option>
                    <option value="days_before_today" <?php selected( $field['relative_date_rule'], 'days_before_today' ); ?>><?php esc_html_e( 'X days before today', 'form-builder' ); ?></option>
                    <option value="within_days" <?php selected( $field['relative_date_rule'], 'within_days' ); ?>><?php esc_html_e( 'Within X days of today', 'form-builder' ); ?></option>
                </select>
            </td>
        </tr>
        <tr class="fb-relative-date-days-row" style="<?php echo !empty($field['relative_date_rule']) ? '' : 'display: none;'; ?>">
            <td><label><?php esc_html_e( 'Number of Days:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-relative-date-days" value="<?php echo esc_attr( $field['relative_date_days'] ); ?>" min="0" placeholder="<?php esc_attr_e( 'Number of days', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Auto-fill Today\'s Date:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-auto-fill-today" <?php checked( $field['auto_fill_today'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Automatically fill with today\'s date', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
        </tr>
        <?php
    }

    /**
     * Render time field advanced options.
     */
    private function render_time_advanced_options( $field ) {
        // Set default values for advanced options
        $field = wp_parse_args( $field, array(
            'disabled' => false,
            'tooltip' => '',
            'help_text' => '',
            'time_format' => '24-hour',
            'default_time' => '',
            'custom_time_value' => '',
            'min_time' => '',
            'max_time' => '',
            'auto_fill_current_time' => false,
            'time_source' => 'local',
            'exclude_times' => '',
            'linked_time_field' => ''
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Disabled:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-disabled" <?php checked( $field['disabled'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Time Format:', 'form-builder' ); ?></label></td>
            <td>
                <select class="fb-field-time-format">
                    <option value="12-hour" <?php selected( $field['time_format'], '12-hour' ); ?>><?php esc_html_e( '12-hour (3:30 PM)', 'form-builder' ); ?></option>
                    <option value="24-hour" <?php selected( $field['time_format'], '24-hour' ); ?>><?php esc_html_e( '24-hour (15:30)', 'form-builder' ); ?></option>
                </select>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Default Time:', 'form-builder' ); ?></label></td>
            <td>
                <select class="fb-field-default-time">
                    <option value="" <?php selected( $field['default_time'], '' ); ?>><?php esc_html_e( 'None', 'form-builder' ); ?></option>
                    <option value="current" <?php selected( $field['default_time'], 'current' ); ?>><?php esc_html_e( 'Current Time', 'form-builder' ); ?></option>
                    <option value="opening_hours" <?php selected( $field['default_time'], 'opening_hours' ); ?>><?php esc_html_e( 'Opening Hours (9:00 AM)', 'form-builder' ); ?></option>
                    <option value="custom" <?php selected( $field['default_time'], 'custom' ); ?>><?php esc_html_e( 'Custom Time', 'form-builder' ); ?></option>
                </select>
            </td>
        </tr>
        <tr class="fb-custom-time-row" style="<?php echo $field['default_time'] === 'custom' ? '' : 'display: none;'; ?>">
            <td><label><?php esc_html_e( 'Custom Time Value:', 'form-builder' ); ?></label></td>
            <td><input type="time" class="fb-field-custom-time-value" value="<?php echo esc_attr( $field['custom_time_value'] ); ?>" placeholder="<?php esc_attr_e( 'Select custom time', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Time Step:', 'form-builder' ); ?></label></td>
            <td>
                <select class="fb-field-time-step">
                    <option value="1" <?php selected( $field['time_step'], '1' ); ?>><?php esc_html_e( '1 Minute', 'form-builder' ); ?></option>
                    <option value="5" <?php selected( $field['time_step'], '5' ); ?>><?php esc_html_e( '5 Minutes', 'form-builder' ); ?></option>
                    <option value="10" <?php selected( $field['time_step'], '10' ); ?>><?php esc_html_e( '10 Minutes', 'form-builder' ); ?></option>
                    <option value="15" <?php selected( $field['time_step'], '15' ); ?>><?php esc_html_e( '15 Minutes', 'form-builder' ); ?></option>
                    <option value="30" <?php selected( $field['time_step'], '30' ); ?>><?php esc_html_e( '30 Minutes', 'form-builder' ); ?></option>
                </select>
                <p class="description"><?php esc_html_e( 'Time interval between selectable options', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Auto-fill Current Time:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-auto-fill-current-time" <?php checked( $field['auto_fill_current_time'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Automatically fill with current time', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr class="fb-time-source-row" style="<?php echo $field['auto_fill_current_time'] ? '' : 'display: none;'; ?>">
            <td><label><?php esc_html_e( 'Time Source:', 'form-builder' ); ?></label></td>
            <td>
                <select class="fb-field-time-source">
                    <option value="local" <?php selected( $field['time_source'], 'local' ); ?>><?php esc_html_e( 'Local Time (User\'s Computer)', 'form-builder' ); ?></option>
                    <option value="server" <?php selected( $field['time_source'], 'server' ); ?>><?php esc_html_e( 'Server Time', 'form-builder' ); ?></option>
                </select>
                <p class="description"><?php esc_html_e( 'Choose whether to use local browser time or server time', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Exclude Times:', 'form-builder' ); ?></label></td>
            <td>
                <div class="fb-exclude-times">
                    <?php echo $this->render_exclude_times_html( $field ); ?>
                    <button type="button" class="fb-add-exclude-time button button-small">
                        <?php esc_html_e( 'Add Exclude Time', 'form-builder' ); ?>
                    </button>
                </div>
                <p class="description"><?php esc_html_e( 'Time ranges to exclude from selection', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
        </tr>
        <tr>
            <td></td>
            <td>
                <button type="button" class="fb-reset-time-settings button button-secondary" style="margin-top: 10px;">
                    <?php esc_html_e( 'Reset Time Settings', 'form-builder' ); ?>
                </button>
                <p class="description"><?php esc_html_e( 'Reset all time field settings to default values', 'form-builder' ); ?></p>
            </td>
        </tr>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Handle auto-fill current time toggle for PHP admin form
            $(document).on('change', '.fb-field-auto-fill-current-time', function() {
                const $checkbox = $(this);
                const $row = $checkbox.closest('tr');
                const $timeSourceRow = $row.next('.fb-time-source-row');
                
                if ($checkbox.is(':checked')) {
                    $timeSourceRow.show();
                } else {
                    $timeSourceRow.hide();
                }
            });
            
            // Initialize state on page load
            $('.fb-field-auto-fill-current-time').each(function() {
                const $checkbox = $(this);
                const $row = $checkbox.closest('tr');
                const $timeSourceRow = $row.next('.fb-time-source-row');
                
                if ($checkbox.is(':checked')) {
                    $timeSourceRow.show();
                } else {
                    $timeSourceRow.hide();
                }
            });
            
            // Handle reset time settings button
            $(document).on('click', '.fb-reset-time-settings', function() {
                if (confirm('Are you sure you want to reset all time field settings to default values? This action cannot be undone.')) {
                    const $button = $(this);
                    const $fieldCard = $button.closest('tr').closest('table').closest('.fb-advanced-options-panel').parent();
                    
                    // Reset all time field settings to defaults
                    $fieldCard.find('.fb-field-time-format').val('24-hour');
                    $fieldCard.find('.fb-field-default-time').val('');
                    $fieldCard.find('.fb-field-custom-time-value').val('');
                    $fieldCard.find('.fb-field-time-step').val('15');
                    $fieldCard.find('.fb-field-auto-fill-current-time').prop('checked', false);
                    $fieldCard.find('.fb-field-time-source').val('local');
                    $fieldCard.find('.fb-field-tooltip').val('');
                    $fieldCard.find('.fb-field-help-text').val('');
                    
                    // Hide custom time row and time source row
                    $fieldCard.find('.fb-custom-time-row').hide();
                    $fieldCard.find('.fb-time-source-row').hide();
                    
                    // Clear exclude times
                    $fieldCard.find('.fb-exclude-times .fb-exclude-time-row').remove();
                    
                    alert('Time field settings have been reset to default values.');
                }
            });
        });
        </script>
        <?php
    }

    /**
     * Render exclude times HTML for time fields.
     */
    private function render_exclude_times_html( $field ) {
        $exclude_times_list = isset( $field['exclude_times_list'] ) ? $field['exclude_times_list'] : array();
        
        // If no new format, try to parse from old format
        if ( empty( $exclude_times_list ) && ! empty( $field['exclude_times'] ) ) {
            $exclude_times_list = $this->parse_exclude_times_from_string( $field['exclude_times'] );
        }
        
        $html = '';
        if ( ! empty( $exclude_times_list ) ) {
            foreach ( $exclude_times_list as $index => $time_range ) {
                $from_time = isset( $time_range['from'] ) ? esc_attr( $time_range['from'] ) : '';
                $to_time = isset( $time_range['to'] ) ? esc_attr( $time_range['to'] ) : '';
                $label = isset( $time_range['label'] ) ? esc_attr( $time_range['label'] ) : '';
                
                $html .= sprintf(
                    '<div class="fb-exclude-time-row" data-exclude-index="%d">
                        <input type="time" class="fb-exclude-from-time" value="%s" placeholder="%s" />
                        <span class="fb-exclude-time-separator">%s</span>
                        <input type="time" class="fb-exclude-to-time" value="%s" placeholder="%s" />
                        <input type="text" class="fb-exclude-time-label" value="%s" placeholder="%s" />
                        <button type="button" class="fb-remove-exclude-time" title="%s">
                            <span class="dashicons dashicons-no-alt"></span>
                        </button>
                    </div>',
                    $index,
                    $from_time,
                    esc_attr__( 'From time', 'form-builder' ),
                    esc_html__( 'to', 'form-builder' ),
                    $to_time,
                    esc_attr__( 'To time', 'form-builder' ),
                    $label,
                    esc_attr__( 'Label (optional)', 'form-builder' ),
                    esc_attr__( 'Remove Time Range', 'form-builder' )
                );
            }
        }
        
        return $html;
    }

    /**
     * Parse exclude times from old string format.
     */
    private function parse_exclude_times_from_string( $exclude_times_string ) {
        if ( empty( $exclude_times_string ) ) {
            return array();
        }
        
        $lines = explode( "\n", $exclude_times_string );
        $exclude_times_list = array();
        
        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( empty( $line ) ) {
                continue;
            }
            
            // Match patterns like "12:00-13:00", "12:00-13:00 (lunch)", etc.
            if ( preg_match( '/^(\d{1,2}:\d{2})-(\d{1,2}:\d{2})(?:\s*\(([^)]+)\))?/', $line, $matches ) ) {
                $exclude_times_list[] = array(
                    'from' => $matches[1],
                    'to' => $matches[2],
                    'label' => isset( $matches[3] ) ? $matches[3] : ''
                );
            } elseif ( preg_match( '/^(\d{1,2}:\d{2})(?:\s*\(([^)]+)\))?/', $line, $matches ) ) {
                // Handle single time
                $exclude_times_list[] = array(
                    'from' => $matches[1],
                    'to' => '',
                    'label' => isset( $matches[2] ) ? $matches[2] : ''
                );
            }
        }
        
        return $exclude_times_list;
    }

    /**
     * Render selectbox field advanced options.
     */
    private function render_selectbox_advanced_options( $field ) {
        $field = wp_parse_args( $field, array(
            'tooltip' => '',
            'help_text' => '',
            'multi_select' => false,
            'searchable' => false,
            'disabled_options' => array()
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Multi-Select:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-multi-select" <?php checked( $field['multi_select'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Allow selecting multiple options', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Searchable/Filterable:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-searchable" <?php checked( $field['searchable'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Type-to-search when list is long', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
        </tr>
        <?php
    }

    /**
     * Render radio field advanced options.
     */
    private function render_radio_advanced_options( $field ) {
        $field = wp_parse_args( $field, array(
            'tooltip' => '',
            'help_text' => ''
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
        </tr>
        <?php
    }

    /**
     * Render checkbox field advanced options.
     */
    private function render_checkbox_advanced_options( $field ) {
        $field = wp_parse_args( $field, array(
            'tooltip' => '',
            'help_text' => '',
            'min_selections' => '',
            'max_selections' => ''
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Min Selections:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-min-selections" value="<?php echo esc_attr( $field['min_selections'] ); ?>" min="0" placeholder="<?php esc_attr_e( 'Minimum selections required', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Max Selections:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-max-selections" value="<?php echo esc_attr( $field['max_selections'] ); ?>" min="0" placeholder="<?php esc_attr_e( 'Maximum selections allowed', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
        </tr>
        <?php
    }

    /**
     * Render a grid container with fields.
     */
    private function render_grid_container( $grid_data ) {
        $grid_id = isset( $grid_data['id'] ) ? esc_attr( $grid_data['id'] ) : 'grid-' . time();
        $layout = isset( $grid_data['layout'] ) ? esc_attr( $grid_data['layout'] ) : '2-col';
        $columns = isset( $grid_data['columns'] ) ? $grid_data['columns'] : array();
        
        // Define grid layout configurations
        $layout_configs = array(
            '1-col' => array( 'columns' => 1, 'widths' => array( '100%' ) ),
            '2-col' => array( 'columns' => 2, 'widths' => array( '50%', '50%' ) ),
            '3-col' => array( 'columns' => 3, 'widths' => array( '33.33%', '33.33%', '33.33%' ) ),
            '4-col' => array( 'columns' => 4, 'widths' => array( '25%', '25%', '25%', '25%' ) ),
            '2-3_1-3' => array( 'columns' => 2, 'widths' => array( '66.67%', '33.33%' ) ),
            '1-3_2-3' => array( 'columns' => 2, 'widths' => array( '33.33%', '66.67%' ) ),
            '3-4_1-4' => array( 'columns' => 2, 'widths' => array( '75%', '25%' ) ),
            '1-4_3-4' => array( 'columns' => 2, 'widths' => array( '25%', '75%' ) )
        );
        
        $config = isset( $layout_configs[ $layout ] ) ? $layout_configs[ $layout ] : $layout_configs['2-col'];
        ?>
        <div class="fb-grid-container" data-grid-id="<?php echo $grid_id; ?>" data-layout="<?php echo $layout; ?>">
            <div class="fb-grid-header">
                <span class="fb-grid-drag-handle">
                    <span class="dashicons dashicons-move"></span>
                    <?php printf( esc_html__( 'Grid Layout: %s', 'form-builder' ), esc_html( ucfirst( str_replace( '_', ' - ', $layout ) ) ) ); ?>
                </span>
                <button type="button" class="fb-grid-delete-btn">
                    <span class="dashicons dashicons-trash"></span>
                </button>
            </div>
            <div class="fb-grid-content">
                <?php for ( $i = 0; $i < $config['columns']; $i++ ) : ?>
                    <div class="fb-grid-column" data-column="<?php echo $i; ?>">
                        <div class="fb-grid-column-content">
                            <div class="fb-grid-drop-zone">
                                <?php
                                // Render fields in this column
                                if ( isset( $columns[ $i ] ) && is_array( $columns[ $i ] ) ) {
                                    foreach ( $columns[ $i ] as $field ) {
                                        $this->render_field_card( $field, 0 );
                                    }
                                }
                                ?>
                                <?php if ( ! isset( $columns[ $i ] ) || empty( $columns[ $i ] ) ) : ?>
                                    <p class="fb-drop-message">
                                        <?php esc_html_e( 'Drop form fields here', 'form-builder' ); ?>
                                        <br>
                                        <button type="button" class="fb-grid-add-field-btn" data-column="<?php echo esc_attr( $i ); ?>" title="<?php esc_attr_e( 'Add field to this column', 'form-builder' ); ?>">+</button>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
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
        // Enqueue styles and scripts on pages that have the shortcode
        if ( has_shortcode( get_post()->post_content ?? '', 'form_builder' ) ) {
            wp_enqueue_style( 'dashicons' ); // Ensure dashicons are available on frontend
            
            // Enqueue Flatpickr for custom date picker - use specific version to avoid CDN caching issues
            wp_enqueue_style( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css', array(), '4.6.13' );
            wp_enqueue_script( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js', array(), '4.6.13', true );
            
            wp_enqueue_style( 'form-builder-frontend', FORM_BUILDER_PLUGIN_URL . 'assets/css/frontend.css', array( 'dashicons', 'flatpickr' ), FORM_BUILDER_VERSION );
            
            // Enqueue frontend JavaScript for validation
            wp_enqueue_script( 'form-builder-frontend', FORM_BUILDER_PLUGIN_URL . 'assets/js/frontend.js', array( 'jquery', 'flatpickr' ), FORM_BUILDER_VERSION, true );
            
            // Pass disposable email domains to frontend
            wp_localize_script( 'form-builder-frontend', 'formBuilderAjax', array(
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'disposableDomainsUrl' => FORM_BUILDER_PLUGIN_URL . 'assets/js/disposable-email-domains.json'
            ) );
        }
    }

    /**
     * Generate custom CSS styles for form based on settings.
     */
    private function generate_custom_form_styles( $settings, $form_id = '' ) {
        if ( empty( $settings ) || ( isset( $settings['enable_custom_styles'] ) && ! $settings['enable_custom_styles'] ) ) {
            return '';
        }
        
        $css = '';
        
        // Create form-specific selector if form ID is available
        $form_selector = ! empty( $form_id ) ? '.fb-form-' . esc_attr( $form_id ) : '.form-builder-form';
        
        // Form container styles
        $form_styles = array();
        
        if ( ! empty( $settings['form_padding'] ) ) {
            $form_styles[] = 'padding: ' . $this->ensure_css_unit( $settings['form_padding'] ) . ' !important;';
        }
        
        if ( ! empty( $settings['form_margin'] ) ) {
            $form_styles[] = 'margin: ' . $this->ensure_css_unit( $settings['form_margin'] ) . ' !important;';
        }
        
        if ( ! empty( $settings['form_background_color'] ) ) {
            $form_styles[] = 'background-color: ' . esc_attr( $settings['form_background_color'] ) . ' !important;';
        }
        
        if ( ! empty( $settings['form_border_width'] ) || ! empty( $settings['form_border_style'] ) || ! empty( $settings['form_border_color'] ) ) {
            $border_parts = array();
            
            if ( ! empty( $settings['form_border_width'] ) ) {
                $border_parts[] = $this->ensure_css_unit( $settings['form_border_width'] );
            }
            
            if ( ! empty( $settings['form_border_style'] ) ) {
                $border_parts[] = esc_attr( $settings['form_border_style'] );
            }
            
            if ( ! empty( $settings['form_border_color'] ) ) {
                $border_parts[] = esc_attr( $settings['form_border_color'] );
            }
            
            if ( ! empty( $border_parts ) ) {
                $form_styles[] = 'border: ' . implode( ' ', $border_parts ) . ' !important;';
            }
        }
        
        if ( ! empty( $settings['form_border_radius'] ) ) {
            $form_styles[] = 'border-radius: ' . $this->ensure_css_unit( $settings['form_border_radius'] ) . ' !important;';
        }
        
        if ( isset( $settings['form_box_shadow'] ) && $settings['form_box_shadow'] ) {
            // Generate custom box shadow
            $shadow_parts = array();
            $shadow_parts[] = $this->ensure_css_unit( $settings['form_box_shadow_horizontal'] ?? '0' );
            $shadow_parts[] = $this->ensure_css_unit( $settings['form_box_shadow_vertical'] ?? '4' );
            $shadow_parts[] = $this->ensure_css_unit( $settings['form_box_shadow_blur'] ?? '8' );
            $shadow_parts[] = $this->ensure_css_unit( $settings['form_box_shadow_spread'] ?? '0' );
            
            // Convert hex color to rgba with opacity
            $shadow_color = $settings['form_box_shadow_color'] ?? '#000000';
            $shadow_opacity = $settings['form_box_shadow_opacity'] ?? '0.1';
            $rgba_color = $this->hex_to_rgba( $shadow_color, $shadow_opacity );
            $shadow_parts[] = $rgba_color;
            
            $form_styles[] = 'box-shadow: ' . implode( ' ', $shadow_parts ) . ' !important;';
        } elseif ( isset( $settings['form_box_shadow'] ) && ! $settings['form_box_shadow'] ) {
            $form_styles[] = 'box-shadow: none !important;';
        }
        
        if ( ! empty( $form_styles ) ) {
            $css .= $form_selector . ' { ' . implode( ' ', $form_styles ) . ' }' . "\n";
        }
        
        // Submit button styles
        $submit_styles = array();
        $submit_selector = ! empty( $form_id ) ? '.fb-form-' . esc_attr( $form_id ) . ' .fb-submit-btn' : '.fb-submit-btn';
        
        if ( isset( $settings['submit_button_size'] ) ) {
            switch ( $settings['submit_button_size'] ) {
                case 'small':
                    $submit_styles[] = 'padding: 8px 20px !important; font-size: 14px !important;';
                    break;
                case 'large':
                    $submit_styles[] = 'padding: 16px 40px !important; font-size: 18px !important;';
                    break;
                case 'full-width':
                    $submit_styles[] = 'width: 100% !important; padding: 12px !important; font-size: 16px !important;';
                    break;
                case 'custom':
                    $custom_styles = array();
                    if ( ! empty( $settings['submit_button_custom_width'] ) ) {
                        $custom_styles[] = 'width: ' . $this->ensure_css_unit( $settings['submit_button_custom_width'] ) . ' !important;';
                    }
                    if ( ! empty( $settings['submit_button_custom_height'] ) ) {
                        $custom_styles[] = 'height: ' . $this->ensure_css_unit( $settings['submit_button_custom_height'] ) . ' !important;';
                    }
                    if ( ! empty( $custom_styles ) ) {
                        $submit_styles = array_merge( $submit_styles, $custom_styles );
                    }
                    break;
                default:
                    // Medium is the default, no need to override
                    break;
            }
        }
        
        if ( ! empty( $submit_styles ) ) {
            $css .= $submit_selector . ' { ' . implode( ' ', $submit_styles ) . ' }' . "\n";
        }
        
        // Reset button styles (inherit submit button styles)
        if ( ! empty( $submit_styles ) ) {
            $reset_selector = ! empty( $form_id ) ? '.fb-form-' . esc_attr( $form_id ) . ' .fb-reset-btn' : '.fb-reset-btn';
            $css .= $reset_selector . ' { ' . implode( ' ', $submit_styles ) . ' background: #6c757d !important; }' . "\n";
            $css .= $reset_selector . ':hover { background: #5a6268 !important; }' . "\n";
        }
        
        // Advanced settings - Field spacing
        if ( ! empty( $settings['field_spacing'] ) ) {
            $field_selector = ! empty( $form_id ) ? '.fb-form-' . esc_attr( $form_id ) . ' .fb-form-field' : '.fb-form-field';
            $css .= $field_selector . ' { margin-bottom: ' . $this->ensure_css_unit( $settings['field_spacing'] ) . ' !important; }' . "\n";
        }
        
        // Placeholder styles
        $placeholder_styles = array();
        if ( ! empty( $settings['placeholder_color'] ) ) {
            $placeholder_styles[] = 'color: ' . esc_attr( $settings['placeholder_color'] ) . ' !important;';
        }
        
        if ( isset( $settings['placeholder_italic'] ) && $settings['placeholder_italic'] ) {
            $placeholder_styles[] = 'font-style: italic !important;';
        }
        
        if ( ! empty( $placeholder_styles ) ) {
            $input_selector = ! empty( $form_id ) ? '.fb-form-' . esc_attr( $form_id ) . ' .fb-field-input' : '.fb-field-input';
            $placeholder_style_string = implode( ' ', $placeholder_styles );
            
            // Add placeholder styles for different browsers
            $css .= $input_selector . ' input::placeholder, ' . $input_selector . ' textarea::placeholder { ' . $placeholder_style_string . ' }' . "\n";
            $css .= $input_selector . ' input::-webkit-input-placeholder, ' . $input_selector . ' textarea::-webkit-input-placeholder { ' . $placeholder_style_string . ' }' . "\n";
            $css .= $input_selector . ' input::-moz-placeholder, ' . $input_selector . ' textarea::-moz-placeholder { ' . $placeholder_style_string . ' }' . "\n";
            $css .= $input_selector . ' input:-ms-input-placeholder, ' . $input_selector . ' textarea:-ms-input-placeholder { ' . $placeholder_style_string . ' }' . "\n";
        }
        
        return $css;
    }

    /**
     * Ensure CSS values have proper units (add px if numeric without unit).
     */
    private function ensure_css_unit( $value ) {
        if ( empty( $value ) && $value !== '0' ) {
            return $value;
        }
        
        $value = trim( $value );
        
        // If it's purely numeric (including zero), add px
        if ( is_numeric( $value ) ) {
            return $value . 'px';
        }
        
        // If it already has a unit or is a complex value, return as-is
        return esc_attr( $value );
    }

    /**
     * Convert hex color to rgba with opacity.
     */
    private function hex_to_rgba( $hex, $opacity = 1 ) {
        // Remove # if present
        $hex = ltrim( $hex, '#' );
        
        // Convert to RGB
        if ( strlen( $hex ) === 3 ) {
            $r = hexdec( substr( $hex, 0, 1 ) . substr( $hex, 0, 1 ) );
            $g = hexdec( substr( $hex, 1, 1 ) . substr( $hex, 1, 1 ) );
            $b = hexdec( substr( $hex, 2, 1 ) . substr( $hex, 2, 1 ) );
        } elseif ( strlen( $hex ) === 6 ) {
            $r = hexdec( substr( $hex, 0, 2 ) );
            $g = hexdec( substr( $hex, 2, 2 ) );
            $b = hexdec( substr( $hex, 4, 2 ) );
        } else {
            // Default to black
            $r = $g = $b = 0;
        }
        
        // Ensure opacity is between 0 and 1
        $opacity = max( 0, min( 1, (float) $opacity ) );
        
        return sprintf( 'rgba(%d, %d, %d, %s)', $r, $g, $b, $opacity );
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
                            'custom_class' => sanitize_text_field( $field['custom_class'] ?? '' ),
                            'advanced_options' => (bool) ( $field['advanced_options'] ?? false ),
                            'options' => array()
                        );
                        
                        // Sanitize options for select, radio, and checkbox fields
                        if ( isset( $field['options'] ) && is_array( $field['options'] ) ) {
                            foreach ( $field['options'] as $option ) {
                                // Handle both old format (string) and new format (object)
                                if ( is_array( $option ) ) {
                                    // New format with text, default, disabled properties
                                    $sanitized_option = array(
                                        'text' => sanitize_text_field( $option['text'] ?? '' ),
                                        'default' => (bool) ( $option['default'] ?? false ),
                                        'disabled' => (bool) ( $option['disabled'] ?? false )
                                    );
                                    if ( ! empty( $sanitized_option['text'] ) ) {
                                        $sanitized_field['options'][] = $sanitized_option;
                                    }
                                } else {
                                    // Old format (simple string) - convert to new format
                                    $sanitized_option = sanitize_text_field( $option );
                                    if ( ! empty( $sanitized_option ) ) {
                                        $sanitized_field['options'][] = array(
                                            'text' => $sanitized_option,
                                            'default' => false,
                                            'disabled' => false
                                        );
                                    }
                                }
                            }
                        }
                        
                        // Sanitize advanced field properties based on field type
                        if ( $sanitized_field['advanced_options'] ) {
                            $this->sanitize_advanced_field_properties( $sanitized_field, $field );
                        }
                        
                        $sanitized_fields[] = $sanitized_field;
                    }
                }
                
                update_post_meta( $post_id, '_fb_form_fields', $sanitized_fields );
            } else {
                delete_post_meta( $post_id, '_fb_form_fields' );
            }
        }
        
        // Save form structure (including grid layouts)
        if ( isset( $_POST['fb_form_structure'] ) ) {
            $form_structure = json_decode( stripslashes( $_POST['fb_form_structure'] ), true );
            
            if ( is_array( $form_structure ) ) {
                // Sanitize form structure
                $sanitized_structure = array(
                    'fields' => array(),
                    'grids' => array()
                );
                
                if ( isset( $form_structure['fields'] ) && is_array( $form_structure['fields'] ) ) {
                    foreach ( $form_structure['fields'] as $item ) {
                        if ( is_array( $item ) && isset( $item['type'] ) ) {
                            if ( $item['type'] === 'grid' ) {
                                // Sanitize grid data
                                $sanitized_grid = array(
                                    'type' => 'grid',
                                    'id' => sanitize_text_field( $item['id'] ?? '' ),
                                    'layout' => sanitize_text_field( $item['layout'] ?? '' ),
                                    'columns' => array()
                                );
                                
                                if ( isset( $item['columns'] ) && is_array( $item['columns'] ) ) {
                                    foreach ( $item['columns'] as $column ) {
                                        if ( is_array( $column ) ) {
                                            $sanitized_column = array();
                                            foreach ( $column as $field ) {
                                                if ( is_array( $field ) ) {
                                                    // Use the same sanitization as regular fields
                                                    $sanitized_field = $this->sanitize_field_data( $field );
                                                    if ( $sanitized_field ) {
                                                        $sanitized_column[] = $sanitized_field;
                                                    }
                                                }
                                            }
                                            $sanitized_grid['columns'][] = $sanitized_column;
                                        }
                                    }
                                }
                                
                                $sanitized_structure['fields'][] = $sanitized_grid;
                                $sanitized_structure['grids'][] = $sanitized_grid;
                            } elseif ( $item['type'] === 'field' && isset( $item['data'] ) ) {
                                // Regular field
                                $sanitized_field = $this->sanitize_field_data( $item['data'] );
                                if ( $sanitized_field ) {
                                    $sanitized_structure['fields'][] = array(
                                        'type' => 'field',
                                        'data' => $sanitized_field
                                    );
                                }
                            }
                        }
                    }
                }
                
                update_post_meta( $post_id, '_fb_form_structure', $sanitized_structure );
            } else {
                delete_post_meta( $post_id, '_fb_form_structure' );
            }
        }
        
        // Save form settings
        if ( isset( $_POST['fb_form_settings_nonce'] ) && wp_verify_nonce( $_POST['fb_form_settings_nonce'], 'fb_save_form_settings' ) ) {
            $form_settings = array();
            
            // Sanitize form settings
            // For checkbox, we need to explicitly set it to false if not checked
            $form_settings['enable_custom_styles'] = isset( $_POST['fb_enable_custom_styles'] ) ? (bool) $_POST['fb_enable_custom_styles'] : false;
            $form_settings['enable_custom_error_messages'] = isset( $_POST['fb_enable_custom_error_messages'] ) ? (bool) $_POST['fb_enable_custom_error_messages'] : false;
            
            if ( isset( $_POST['fb_custom_error_message_text'] ) ) {
                $form_settings['custom_error_message_text'] = sanitize_text_field( $_POST['fb_custom_error_message_text'] );
            }
            
            if ( isset( $_POST['fb_submit_button_text'] ) ) {
                $form_settings['submit_button_text'] = sanitize_text_field( $_POST['fb_submit_button_text'] );
            }
            
            if ( isset( $_POST['fb_submit_button_size'] ) ) {
                $form_settings['submit_button_size'] = sanitize_text_field( $_POST['fb_submit_button_size'] );
            }
            
            if ( isset( $_POST['fb_submit_button_custom_width'] ) ) {
                $form_settings['submit_button_custom_width'] = sanitize_text_field( $_POST['fb_submit_button_custom_width'] );
            }
            
            if ( isset( $_POST['fb_submit_button_custom_height'] ) ) {
                $form_settings['submit_button_custom_height'] = sanitize_text_field( $_POST['fb_submit_button_custom_height'] );
            }
            
            if ( isset( $_POST['fb_show_reset_button'] ) ) {
                $form_settings['show_reset_button'] = (bool) $_POST['fb_show_reset_button'];
            } else {
                $form_settings['show_reset_button'] = false;
            }
            
            if ( isset( $_POST['fb_reset_button_text'] ) ) {
                $form_settings['reset_button_text'] = sanitize_text_field( $_POST['fb_reset_button_text'] );
            }
            
            if ( isset( $_POST['fb_form_padding'] ) ) {
                $form_settings['form_padding'] = sanitize_text_field( $_POST['fb_form_padding'] );
            }
            
            if ( isset( $_POST['fb_form_margin'] ) ) {
                $form_settings['form_margin'] = sanitize_text_field( $_POST['fb_form_margin'] );
            }
            
            if ( isset( $_POST['fb_form_background_color'] ) ) {
                $form_settings['form_background_color'] = sanitize_hex_color( $_POST['fb_form_background_color'] );
            }
            
            if ( isset( $_POST['fb_form_box_shadow'] ) ) {
                $form_settings['form_box_shadow'] = (bool) $_POST['fb_form_box_shadow'];
            } else {
                $form_settings['form_box_shadow'] = false;
            }
            
            if ( isset( $_POST['fb_form_box_shadow_horizontal'] ) ) {
                $form_settings['form_box_shadow_horizontal'] = sanitize_text_field( $_POST['fb_form_box_shadow_horizontal'] );
            }
            
            if ( isset( $_POST['fb_form_box_shadow_vertical'] ) ) {
                $form_settings['form_box_shadow_vertical'] = sanitize_text_field( $_POST['fb_form_box_shadow_vertical'] );
            }
            
            if ( isset( $_POST['fb_form_box_shadow_blur'] ) ) {
                $form_settings['form_box_shadow_blur'] = sanitize_text_field( $_POST['fb_form_box_shadow_blur'] );
            }
            
            if ( isset( $_POST['fb_form_box_shadow_spread'] ) ) {
                $form_settings['form_box_shadow_spread'] = sanitize_text_field( $_POST['fb_form_box_shadow_spread'] );
            }
            
            if ( isset( $_POST['fb_form_box_shadow_color'] ) ) {
                $form_settings['form_box_shadow_color'] = sanitize_hex_color( $_POST['fb_form_box_shadow_color'] );
            }
            
            if ( isset( $_POST['fb_form_box_shadow_opacity'] ) ) {
                $form_settings['form_box_shadow_opacity'] = sanitize_text_field( $_POST['fb_form_box_shadow_opacity'] );
            }
            
            if ( isset( $_POST['fb_form_border_width'] ) ) {
                $form_settings['form_border_width'] = sanitize_text_field( $_POST['fb_form_border_width'] );
            }
            
            if ( isset( $_POST['fb_form_border_style'] ) ) {
                $form_settings['form_border_style'] = sanitize_text_field( $_POST['fb_form_border_style'] );
            }
            
            if ( isset( $_POST['fb_form_border_color'] ) ) {
                $form_settings['form_border_color'] = sanitize_hex_color( $_POST['fb_form_border_color'] );
            }
            
            if ( isset( $_POST['fb_form_border_radius'] ) ) {
                $form_settings['form_border_radius'] = sanitize_text_field( $_POST['fb_form_border_radius'] );
            }
            
            // Advanced settings
            if ( isset( $_POST['fb_field_spacing'] ) ) {
                $form_settings['field_spacing'] = sanitize_text_field( $_POST['fb_field_spacing'] );
            }
            
            if ( isset( $_POST['fb_placeholder_color'] ) ) {
                $form_settings['placeholder_color'] = sanitize_hex_color( $_POST['fb_placeholder_color'] );
            }
            
            if ( isset( $_POST['fb_placeholder_italic'] ) ) {
                $form_settings['placeholder_italic'] = (bool) $_POST['fb_placeholder_italic'];
            } else {
                $form_settings['placeholder_italic'] = false;
            }
            
            // Thank you confirmation settings
            if ( isset( $_POST['fb_thank_you_behavior'] ) ) {
                $form_settings['thank_you_behavior'] = sanitize_text_field( $_POST['fb_thank_you_behavior'] );
            }
            
            if ( isset( $_POST['fb_thank_you_message'] ) ) {
                $form_settings['thank_you_message'] = sanitize_textarea_field( $_POST['fb_thank_you_message'] );
            }
            
            if ( isset( $_POST['fb_thank_you_redirect_page'] ) ) {
                $form_settings['thank_you_redirect_page'] = (int) $_POST['fb_thank_you_redirect_page'];
            }
            
            // Update form settings
            if ( ! empty( $form_settings ) ) {
                update_post_meta( $post_id, '_fb_form_settings', $form_settings );
            } else {
                delete_post_meta( $post_id, '_fb_form_settings' );
            }
        }
    }

    /**
     * Sanitize advanced field properties based on field type
     */
    private function sanitize_advanced_field_properties( &$sanitized_field, $field ) {
        $field_type = $sanitized_field['type'];
        
        // Common advanced properties for all fields
        if ( isset( $field['tooltip'] ) ) {
            $sanitized_field['tooltip'] = sanitize_text_field( $field['tooltip'] );
        }
        if ( isset( $field['help_text'] ) ) {
            $sanitized_field['help_text'] = sanitize_textarea_field( $field['help_text'] );
        }
        
        // Field-specific advanced properties
        switch ( $field_type ) {
            case 'textbox':
            case 'textarea':
                if ( isset( $field['min_length'] ) ) {
                    $sanitized_field['min_length'] = (int) $field['min_length'];
                }
                if ( isset( $field['max_length'] ) ) {
                    $sanitized_field['max_length'] = (int) $field['max_length'];
                }
                if ( isset( $field['character_counter'] ) ) {
                    $sanitized_field['character_counter'] = (bool) $field['character_counter'];
                }
                if ( isset( $field['readonly'] ) ) {
                    $sanitized_field['readonly'] = (bool) $field['readonly'];
                }
                if ( isset( $field['disabled'] ) ) {
                    $sanitized_field['disabled'] = (bool) $field['disabled'];
                }
                // Handle both validation_rule (JS) and validation_rules (legacy) for textarea
                if ( isset( $field['validation_rule'] ) ) {
                    $sanitized_field['validation_rule'] = sanitize_text_field( $field['validation_rule'] );
                } elseif ( isset( $field['validation_rules'] ) ) {
                    $sanitized_field['validation_rule'] = sanitize_text_field( $field['validation_rules'] );
                }
                if ( isset( $field['custom_validation_regex'] ) ) {
                    $sanitized_field['custom_validation_regex'] = sanitize_text_field( $field['custom_validation_regex'] );
                } elseif ( isset( $field['custom_regex'] ) ) {
                    $sanitized_field['custom_validation_regex'] = sanitize_text_field( $field['custom_regex'] );
                }
                if ( $field_type === 'textarea' ) {
                    if ( isset( $field['resizable'] ) ) {
                        $sanitized_field['resizable'] = (bool) $field['resizable'];
                    }
                    if ( isset( $field['rows'] ) ) {
                        $sanitized_field['rows'] = (int) $field['rows'];
                    }
                }
                break;
                
            case 'number':
                if ( isset( $field['min_value'] ) ) {
                    $sanitized_field['min_value'] = (float) $field['min_value'];
                }
                if ( isset( $field['max_value'] ) ) {
                    $sanitized_field['max_value'] = (float) $field['max_value'];
                }
                if ( isset( $field['step'] ) ) {
                    $sanitized_field['step'] = (float) $field['step'];
                }
                if ( isset( $field['disabled'] ) ) {
                    $sanitized_field['disabled'] = (bool) $field['disabled'];
                }
                if ( isset( $field['readonly'] ) ) {
                    $sanitized_field['readonly'] = (bool) $field['readonly'];
                }
                // Handle both validation_rule (JS) and validation_rules (legacy)
                if ( isset( $field['validation_rule'] ) ) {
                    $sanitized_field['validation_rule'] = sanitize_text_field( $field['validation_rule'] );
                } elseif ( isset( $field['validation_rules'] ) ) {
                    $sanitized_field['validation_rule'] = sanitize_text_field( $field['validation_rules'] );
                }
                if ( isset( $field['auto_format'] ) ) {
                    $sanitized_field['auto_format'] = (bool) $field['auto_format'];
                }
                if ( isset( $field['prefix'] ) ) {
                    $sanitized_field['prefix'] = sanitize_text_field( $field['prefix'] );
                }
                if ( isset( $field['suffix'] ) ) {
                    $sanitized_field['suffix'] = sanitize_text_field( $field['suffix'] );
                }
                break;
                
            case 'email':
            case 'password':
                // Text field properties for email and password
                if ( isset( $field['min_length'] ) ) {
                    $sanitized_field['min_length'] = (int) $field['min_length'];
                }
                if ( isset( $field['max_length'] ) ) {
                    $sanitized_field['max_length'] = (int) $field['max_length'];
                }
                if ( isset( $field['character_counter'] ) ) {
                    $sanitized_field['character_counter'] = (bool) $field['character_counter'];
                }
                if ( isset( $field['readonly'] ) ) {
                    $sanitized_field['readonly'] = (bool) $field['readonly'];
                }
                if ( isset( $field['disabled'] ) ) {
                    $sanitized_field['disabled'] = (bool) $field['disabled'];
                }
                if ( isset( $field['validation_rules'] ) ) {
                    $sanitized_field['validation_rules'] = sanitize_text_field( $field['validation_rules'] );
                }
                if ( isset( $field['custom_regex'] ) ) {
                    $sanitized_field['custom_regex'] = sanitize_text_field( $field['custom_regex'] );
                }
                
                // Email-specific properties
                if ( $field_type === 'email' ) {
                    if ( isset( $field['domain_restriction'] ) ) {
                        $sanitized_field['domain_restriction'] = sanitize_text_field( $field['domain_restriction'] );
                    }
                    if ( isset( $field['confirm_email'] ) ) {
                        $sanitized_field['confirm_email'] = (bool) $field['confirm_email'];
                    }
                    if ( isset( $field['blacklist_disposable'] ) ) {
                        $sanitized_field['blacklist_disposable'] = (bool) $field['blacklist_disposable'];
                    }
                }
                
                // Password-specific properties
                if ( $field_type === 'password' ) {
                    if ( isset( $field['require_uppercase'] ) ) {
                        $sanitized_field['require_uppercase'] = (bool) $field['require_uppercase'];
                    }
                    if ( isset( $field['require_lowercase'] ) ) {
                        $sanitized_field['require_lowercase'] = (bool) $field['require_lowercase'];
                    }
                    if ( isset( $field['require_numbers'] ) ) {
                        $sanitized_field['require_numbers'] = (bool) $field['require_numbers'];
                    }
                    if ( isset( $field['require_symbols'] ) ) {
                        $sanitized_field['require_symbols'] = (bool) $field['require_symbols'];
                    }
                    if ( isset( $field['password_strength'] ) ) {
                        $sanitized_field['password_strength'] = (bool) $field['password_strength'];
                    }
                    if ( isset( $field['show_hide_toggle'] ) ) {
                        $sanitized_field['show_hide_toggle'] = (bool) $field['show_hide_toggle'];
                    }
                    if ( isset( $field['confirm_password'] ) ) {
                        $sanitized_field['confirm_password'] = (bool) $field['confirm_password'];
                    }
                    if ( isset( $field['disallow_common'] ) ) {
                        $sanitized_field['disallow_common'] = (bool) $field['disallow_common'];
                    }
                    if ( isset( $field['prevent_copy_paste'] ) ) {
                        $sanitized_field['prevent_copy_paste'] = (bool) $field['prevent_copy_paste'];
                    }
                }
                break;
                
            case 'date':
                if ( isset( $field['date_format'] ) ) {
                    $sanitized_field['date_format'] = sanitize_text_field( $field['date_format'] );
                }
                if ( isset( $field['disabled'] ) ) {
                    $sanitized_field['disabled'] = (bool) $field['disabled'];
                }
                // Always enable date picker UI (using custom date picker)
                $sanitized_field['date_picker_ui'] = true;
                if ( isset( $field['disable_past_dates'] ) ) {
                    $sanitized_field['disable_past_dates'] = (bool) $field['disable_past_dates'];
                }
                if ( isset( $field['disable_future_dates'] ) ) {
                    $sanitized_field['disable_future_dates'] = (bool) $field['disable_future_dates'];
                }
                if ( isset( $field['min_date'] ) ) {
                    $sanitized_field['min_date'] = sanitize_text_field( $field['min_date'] );
                }
                if ( isset( $field['max_date'] ) ) {
                    $sanitized_field['max_date'] = sanitize_text_field( $field['max_date'] );
                }
                if ( isset( $field['relative_date_rule'] ) ) {
                    $sanitized_field['relative_date_rule'] = sanitize_text_field( $field['relative_date_rule'] );
                }
                if ( isset( $field['relative_date_days'] ) ) {
                    $sanitized_field['relative_date_days'] = (int) $field['relative_date_days'];
                }
                if ( isset( $field['auto_fill_today'] ) ) {
                    $sanitized_field['auto_fill_today'] = (bool) $field['auto_fill_today'];
                }
                break;
                
            case 'time':
                if ( isset( $field['disabled'] ) ) {
                    $sanitized_field['disabled'] = (bool) $field['disabled'];
                }
                if ( isset( $field['time_format'] ) ) {
                    $sanitized_field['time_format'] = sanitize_text_field( $field['time_format'] );
                }
                if ( isset( $field['default_time'] ) ) {
                    $sanitized_field['default_time'] = sanitize_text_field( $field['default_time'] );
                }
                if ( isset( $field['custom_time_value'] ) ) {
                    $sanitized_field['custom_time_value'] = sanitize_text_field( $field['custom_time_value'] );
                }
                if ( isset( $field['time_step'] ) ) {
                    $sanitized_field['time_step'] = sanitize_text_field( $field['time_step'] );
                }
                if ( isset( $field['auto_fill_current_time'] ) ) {
                    $sanitized_field['auto_fill_current_time'] = (bool) $field['auto_fill_current_time'];
                }
                if ( isset( $field['time_source'] ) ) {
                    $sanitized_field['time_source'] = sanitize_text_field( $field['time_source'] );
                }
                if ( isset( $field['exclude_times'] ) ) {
                    $sanitized_field['exclude_times'] = sanitize_textarea_field( $field['exclude_times'] );
                }
                if ( isset( $field['exclude_times_list'] ) && is_array( $field['exclude_times_list'] ) ) {
                    $sanitized_exclude_times = array();
                    foreach ( $field['exclude_times_list'] as $time_range ) {
                        if ( is_array( $time_range ) ) {
                            $sanitized_exclude_times[] = array(
                                'from' => isset( $time_range['from'] ) ? sanitize_text_field( $time_range['from'] ) : '',
                                'to' => isset( $time_range['to'] ) ? sanitize_text_field( $time_range['to'] ) : '',
                                'label' => isset( $time_range['label'] ) ? sanitize_text_field( $time_range['label'] ) : ''
                            );
                        }
                    }
                    $sanitized_field['exclude_times_list'] = $sanitized_exclude_times;
                }
                // Legacy field support
                if ( isset( $field['business_hours_only'] ) ) {
                    $sanitized_field['business_hours_only'] = (bool) $field['business_hours_only'];
                }
                if ( isset( $field['business_start'] ) ) {
                    $sanitized_field['business_start'] = sanitize_text_field( $field['business_start'] );
                }
                if ( isset( $field['business_end'] ) ) {
                    $sanitized_field['business_end'] = sanitize_text_field( $field['business_end'] );
                }
                if ( isset( $field['autofill_current'] ) ) {
                    $sanitized_field['autofill_current'] = (bool) $field['autofill_current'];
                }
                break;
                
            case 'selectbox':
                if ( isset( $field['multi_select'] ) ) {
                    $sanitized_field['multi_select'] = (bool) $field['multi_select'];
                }
                if ( isset( $field['searchable'] ) ) {
                    $sanitized_field['searchable'] = (bool) $field['searchable'];
                }
                if ( isset( $field['min_selections'] ) ) {
                    $sanitized_field['min_selections'] = (int) $field['min_selections'];
                }
                if ( isset( $field['max_selections'] ) ) {
                    $sanitized_field['max_selections'] = (int) $field['max_selections'];
                }
                break;
                
            case 'checkbox':
                if ( isset( $field['min_selections'] ) ) {
                    $sanitized_field['min_selections'] = (int) $field['min_selections'];
                }
                if ( isset( $field['max_selections'] ) ) {
                    $sanitized_field['max_selections'] = (int) $field['max_selections'];
                }
                break;
        }
    }
    
    /**
     * Sanitize field data for saving.
     */
    private function sanitize_field_data( $field ) {
        if ( ! is_array( $field ) ) {
            return null;
        }
        
        $sanitized_field = array(
            'type' => sanitize_text_field( $field['type'] ?? 'textbox' ),
            'label' => sanitize_text_field( $field['label'] ?? '' ),
            'placeholder' => sanitize_text_field( $field['placeholder'] ?? '' ),
            'default_value' => sanitize_text_field( $field['default_value'] ?? '' ),
            'required' => (bool) ( $field['required'] ?? false ),
            'custom_class' => sanitize_text_field( $field['custom_class'] ?? '' ),
            'advanced_options' => (bool) ( $field['advanced_options'] ?? false ),
            'options' => array()
        );
        
        // Sanitize options for select, radio, and checkbox fields
        if ( isset( $field['options'] ) && is_array( $field['options'] ) ) {
            foreach ( $field['options'] as $option ) {
                // Handle both old format (string) and new format (object)
                if ( is_array( $option ) ) {
                    // New format with text, default, disabled properties
                    $sanitized_option = array(
                        'text' => sanitize_text_field( $option['text'] ?? '' ),
                        'default' => (bool) ( $option['default'] ?? false ),
                        'disabled' => (bool) ( $option['disabled'] ?? false )
                    );
                    if ( ! empty( $sanitized_option['text'] ) ) {
                        $sanitized_field['options'][] = $sanitized_option;
                    }
                } else {
                    // Old format (simple string) - convert to new format
                    $sanitized_option = sanitize_text_field( $option );
                    if ( ! empty( $sanitized_option ) ) {
                        $sanitized_field['options'][] = array(
                            'text' => $sanitized_option,
                            'default' => false,
                            'disabled' => false
                        );
                    }
                }
            }
        }
        
        // Sanitize advanced field properties based on field type
        if ( $sanitized_field['advanced_options'] ) {
            $this->sanitize_advanced_field_properties( $sanitized_field, $field );
        }
        
        return $sanitized_field;
    }

    /**
     * Handle form submissions from the frontend.
     */
    public function handle_form_submission() {
        // Only process POST requests with form submission data
        if ( ! isset( $_POST['fb_form_id'] ) || ! isset( $_POST['fb_form_nonce'] ) ) {
            return;
        }

        $form_id = (int) $_POST['fb_form_id'];
        
        // Verify nonce
        if ( ! wp_verify_nonce( $_POST['fb_form_nonce'], 'fb_submit_form_' . $form_id ) ) {
            return;
        }

        // Verify the form exists and is published
        $form_post = get_post( $form_id );
        if ( ! $form_post || $form_post->post_type !== 'fb_form' || ! in_array( $form_post->post_status, array( 'publish', 'private' ), true ) ) {
            return;
        }

        // Get form fields to validate submitted data
        $form_fields = get_post_meta( $form_id, '_fb_form_fields', true );
        $form_structure = get_post_meta( $form_id, '_fb_form_structure', true );
        
        if ( empty( $form_fields ) && empty( $form_structure ) ) {
            return;
        }

        // Collect and sanitize submission data
        $submission_data = array();
        $all_fields = array();
        
        // Get all fields from either format
        if ( ! empty( $form_structure ) && isset( $form_structure['fields'] ) ) {
            // New format with structure
            foreach ( $form_structure['fields'] as $item ) {
                if ( isset( $item['type'] ) ) {
                    if ( $item['type'] === 'field' && isset( $item['data'] ) ) {
                        $all_fields[] = $item['data'];
                    } elseif ( $item['type'] === 'grid' && isset( $item['columns'] ) ) {
                        // Extract fields from grid columns
                        foreach ( $item['columns'] as $column ) {
                            if ( is_array( $column ) ) {
                                $all_fields = array_merge( $all_fields, $column );
                            }
                        }
                    }
                }
            }
        } elseif ( ! empty( $form_fields ) ) {
            // Legacy format
            $all_fields = $form_fields;
        }

        // Process each field
        foreach ( $all_fields as $field ) {
            if ( ! is_array( $field ) || empty( $field['label'] ) ) {
                continue;
            }

            $field_name = $this->generate_field_name( $field );
            if ( ! $field_name ) {
                continue;
            }

            $field_value = '';
            if ( isset( $_POST[ $field_name ] ) ) {
                $field_value = $_POST[ $field_name ];
                
                // Sanitize based on field type
                if ( is_array( $field_value ) ) {
                    // Handle multiple values (checkboxes, multi-select)
                    $field_value = array_map( 'sanitize_text_field', $field_value );
                    $field_value = implode( ', ', $field_value );
                } else {
                    $field_value = sanitize_textarea_field( $field_value );
                }
            }

            $submission_data[ $field['label'] ] = $field_value;
        }

        // Create submission post
        $submission_title = sprintf( 
            __( 'Submission for "%s" - %s', 'form-builder' ), 
            $form_post->post_title, 
            current_time( 'mysql' ) 
        );

        $submission_id = wp_insert_post( array(
            'post_type'   => 'fb_submission',
            'post_title'  => $submission_title,
            'post_status' => 'publish',
            'post_author' => 0, // No specific author for frontend submissions
            'meta_input'  => array(
                '_fb_form_id' => $form_id,
                '_fb_form_title' => $form_post->post_title,
                '_fb_submission_data' => $submission_data,
                '_fb_submission_ip' => $this->get_user_ip(),
                '_fb_submission_user_agent' => sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] ?? '' )
            )
        ) );

        if ( ! is_wp_error( $submission_id ) ) {
            // Get form settings to determine thank you behavior
            $form_settings = get_post_meta( $form_id, '_fb_form_settings', true );
            if ( ! is_array( $form_settings ) ) {
                $form_settings = array();
            }
            
            $thank_you_behavior = isset( $form_settings['thank_you_behavior'] ) ? $form_settings['thank_you_behavior'] : 'message';
            
            if ( $thank_you_behavior === 'redirect' && ! empty( $form_settings['thank_you_redirect_page'] ) ) {
                // Redirect to specified page
                $redirect_page_id = (int) $form_settings['thank_you_redirect_page'];
                $redirect_url = get_permalink( $redirect_page_id );
                
                if ( $redirect_url ) {
                    wp_redirect( $redirect_url );
                    exit;
                }
            }
            
            // Default behavior: redirect to same page with success parameter (for message display)
            // Use the current URL from the hidden form field for the most reliable redirect
            $current_url = '';
            
            if ( ! empty( $_POST['fb_current_url'] ) ) {
                // Use the URL provided by the form (most reliable)
                $current_url = sanitize_url( $_POST['fb_current_url'] );
            } else {
                // Fallback methods
                $referer = wp_get_referer();
                if ( $referer && strpos( $referer, home_url() ) === 0 ) {
                    $current_url = $referer;
                } else {
                    // Final fallback: construct URL from server variables
                    $protocol = is_ssl() ? 'https://' : 'http://';
                    $host = $_SERVER['HTTP_HOST'] ?? '';
                    $uri = $_SERVER['REQUEST_URI'] ?? '';
                    
                    // Clean up the URI to remove any query parameters from POST
                    $uri = strtok( $uri, '?' );
                    
                    $current_url = $protocol . $host . $uri;
                    
                    // If this still doesn't look right, use home_url as final fallback
                    if ( empty( $host ) || empty( $uri ) ) {
                        $current_url = home_url();
                    }
                }
            }
            
            // Remove any existing fb_submitted parameter to prevent conflicts
            $current_url = remove_query_arg( array( 'fb_submitted', 'fb_form_id', 'fb_time' ), $current_url );
            
            // Add success parameters
            $redirect_url = add_query_arg( array(
                'fb_submitted' => '1',
                'fb_form_id' => $form_id,
                'fb_time' => time() // Add timestamp to prevent duplicate displays on refresh
            ), $current_url );
            
            wp_redirect( $redirect_url );
            exit;
        }
    }

    /**
     * Get the user's IP address.
     */
    private function get_user_ip() {
        $ip_keys = array( 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR' );
        
        foreach ( $ip_keys as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $ip = $_SERVER[ $key ];
                // Handle comma-separated IPs
                if ( strpos( $ip, ',' ) !== false ) {
                    $ip = trim( explode( ',', $ip )[0] );
                }
                if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
                    return $ip;
                }
            }
        }
        
        return sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' );
    }

    /**
     * Set custom columns for submission list view.
     */
    public function set_submission_columns( $columns ) {
        $columns = array(
            'cb'         => $columns['cb'],
            'title'      => __( 'Submission', 'form-builder' ),
            'form_name'  => __( 'Form', 'form-builder' ),
            'summary'    => __( 'Summary', 'form-builder' ),
            'date'       => __( 'Submitted', 'form-builder' ),
        );
        return $columns;
    }

    /**
     * Display content for custom submission columns.
     */
    public function submission_column_content( $column, $post_id ) {
        switch ( $column ) {
            case 'form_name':
                $form_id = get_post_meta( $post_id, '_fb_form_id', true );
                $form_title = get_post_meta( $post_id, '_fb_form_title', true );
                
                if ( $form_id && $form_title ) {
                    $form_post = get_post( $form_id );
                    if ( $form_post ) {
                        $edit_url = admin_url( 'post.php?post=' . $form_id . '&action=edit' );
                        echo '<a href="' . esc_url( $edit_url ) . '">' . esc_html( $form_title ) . '</a>';
                    } else {
                        echo esc_html( $form_title ) . ' <em>(' . __( 'deleted', 'form-builder' ) . ')</em>';
                    }
                } else {
                    echo '<em>' . __( 'Unknown', 'form-builder' ) . '</em>';
                }
                break;
                
            case 'summary':
                $submission_data = get_post_meta( $post_id, '_fb_submission_data', true );
                if ( is_array( $submission_data ) && ! empty( $submission_data ) ) {
                    $summary_parts = array();
                    $count = 0;
                    foreach ( $submission_data as $field_label => $field_value ) {
                        if ( $count >= 2 ) break; // Show only first 2 fields
                        if ( ! empty( $field_value ) ) {
                            $summary_parts[] = '<strong>' . esc_html( $field_label ) . ':</strong> ' . esc_html( wp_trim_words( $field_value, 5 ) );
                            $count++;
                        }
                    }
                    echo implode( '<br>', $summary_parts );
                    if ( count( $submission_data ) > 2 ) {
                        echo '<br><em>+ ' . ( count( $submission_data ) - 2 ) . ' ' . __( 'more fields', 'form-builder' ) . '</em>';
                    }
                } else {
                    echo '<em>' . __( 'No data', 'form-builder' ) . '</em>';
                }
                break;
        }
    }

}
