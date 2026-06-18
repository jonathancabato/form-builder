<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Form renderer for Form Builder frontend.
 */
class Form_Builder_Form_Renderer {

    /**
     * Form Builder instance.
     *
     * @var Form_Builder
     */
    private $form_builder;

    /**
     * Form styles generator.
     *
     * @var Form_Builder_Form_Styles
     */
    private $form_styles;

    /**
     * Constructor.
     *
     * @param Form_Builder $form_builder Form Builder instance.
     */
    public function __construct( $form_builder ) {
        $this->form_builder = $form_builder;
        
        // Load form styles
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/frontend/class-form-styles.php';
        $this->form_styles = new Form_Builder_Form_Styles();
    }

    /**
     * Initialize form renderer hooks.
     */
    public function init() {
        add_action( 'init', array( $this, 'register_shortcodes' ) );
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
     * @param array  $atts    Shortcode attributes.
     * @param string $content Shortcode content.
     * @return string Rendered form HTML.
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
        $custom_styles = $this->form_styles->generate_custom_form_styles( $form_settings, $id );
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
                        $debug_info['message_decision'] = 'show_within_5min';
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
                // Use field registry to render the field
                $field_registry = Form_Builder_Field_Registry::get_instance();
                $field_type = $field_registry->get_field_type( $field['type'] );
                if ( $field_type ) {
                    // Get advanced attributes specific to this field type
                    $field_specific_attrs = $field_type->get_advanced_attributes( $field );
                    $all_advanced_attrs = array_merge( 
                        explode( ' ', $advanced_attrs_string ), 
                        $field_specific_attrs 
                    );
                    $combined_advanced_attrs = implode( ' ', array_filter( $all_advanced_attrs ) );
                    
                    // Render the field using the field type class
                    $field_type->render_input( $field, $field_id, $field_name, $required_attr, $combined_advanced_attrs, $index );
                } else {
                    // Fallback for unknown field types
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
                    <!-- Unknown field type: <?php echo esc_html( $field['type'] ); ?> -->
                    <?php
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
                <div class="fb-form-grid-column" data-column="<?php echo $i; ?>" style="width: <?php echo $config['widths'][$i]; ?>">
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
}