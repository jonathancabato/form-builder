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
                if ( isset( $_GET['fb_form_id'] ) ) {
                    $submitted_form_id = (int) $_GET['fb_form_id'];
                    $debug_info['submitted_form_id'] = $submitted_form_id;
                    $debug_info['current_form_id'] = $id;
                    
                    if ( $submitted_form_id == $id ) {
                        $debug_info['form_id_matches'] = true;
                        
                        // Check if submission was recent (within 5 minutes) to prevent showing on refresh
                        $submission_time = isset( $_GET['fb_time'] ) ? (int) $_GET['fb_time'] : 0;
                        $current_time = time();
                        $debug_info['submission_time'] = $submission_time;
                        $debug_info['current_time'] = $current_time;
                        $debug_info['time_diff'] = $current_time - $submission_time;
                        
                        // Only show message if submission was within last 5 minutes (prevents showing on refresh after some time)
                        if ( $submission_time > 0 && ( $current_time - $submission_time ) <= 300 ) {
                            $should_display_message = true;
                            $debug_info['message_decision'] = 'show_recent';
                        } else {
                            $should_display_message = false;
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
                            : __( 'Thank you for your submission!', 'form-builder' );
                        ?>
                        <div class="fb-success-message" style="background: #d4edda; color: #155724; padding: 15px; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px;">
                            <?php echo wp_kses_post( $thank_you_message ); ?>
                        </div>
                        <?php
                    } elseif ( $thank_you_behavior === 'redirect' && ! empty( $form_settings['thank_you_redirect_url'] ) ) {
                        // For redirect behavior, we would handle this in the submission processing
                        // But if someone manually visits the page with the parameters, show a fallback message
                        $thank_you_message = isset( $form_settings['thank_you_message'] ) && ! empty( $form_settings['thank_you_message'] ) 
                            ? $form_settings['thank_you_message'] 
                            : __( 'Thank you for your submission!', 'form-builder' );
                        ?>
                        <div class="fb-success-message" style="background: #d4edda; color: #155724; padding: 15px; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px;">
                            <?php echo wp_kses_post( $thank_you_message ); ?>
                        </div>
                        <?php
                        $should_display_message = true;
                        $debug_info['message_decision'] = 'show_fallback_no_timestamp';
                    } else {
                        $should_display_message = true;
                        $debug_info['message_decision'] = 'show_fallback_no_timestamp';
                    }
                }
                
                // Final debug info for admins/developers
                if ( current_user_can( 'manage_options' ) && isset( $_GET['fb_debug'] ) ) {
                    echo '<!-- Form Builder Final Debug Info: ' . wp_json_encode( $debug_info ) . ' -->';
                }
            }
            ?>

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
                                echo $this->form_builder->render_form_field( $item['data'], $field_index );
                                $field_index++;
                            elseif ( $item['type'] === 'grid' ) :
                                // Grid container
                                $grid_html = $this->form_builder->render_form_grid( $item, $field_index );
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
                    // Legacy format - render fields directly
                    if ( ! empty( $form_fields ) ) :
                        foreach ( $form_fields as $index => $field ) :
                            echo $this->form_builder->render_form_field( $field, $index );
                        endforeach;
                    else :
                        ?>
                        <p><em><?php esc_html_e( 'No fields found for this form.', 'form-builder' ); ?></em></p>
                        <?php
                    endif;
                endif;
                ?>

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
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
}