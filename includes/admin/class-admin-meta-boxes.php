<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Meta boxes handler for admin.
 */
class Form_Builder_Admin_Meta_Boxes {
    
    /**
     * Field manager instance.
     *
     * @var Form_Builder_Field_Manager
     */
    private $field_manager;
    
    /**
     * Constructor.
     *
     * @param Form_Builder_Field_Manager $field_manager Field manager instance.
     */
    public function __construct( $field_manager ) {
        $this->field_manager = $field_manager;
        
        add_action( 'add_meta_boxes', array( $this, 'add_shortcode_meta_box' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_submission_meta_boxes' ) );
        add_action( 'save_post', array( $this, 'save_form_fields' ) );
    }
    
    /**
     * Add shortcode meta box to form edit pages.
     */
    public function add_shortcode_meta_box() {
        add_meta_box(
            'fb_shortcode',
            __( 'Form Shortcode', 'form-builder' ),
            array( $this, 'render_shortcode_meta_box' ),
            'fb_form',
            'side',
            'high'
        );
    }
    
    /**
     * Add submission meta boxes.
     */
    public function add_submission_meta_boxes() {
        add_meta_box(
            'fb_submission_data',
            __( 'Submission Data', 'form-builder' ),
            array( $this, 'render_submission_data_meta_box' ),
            'fb_submission',
            'normal',
            'high'
        );
        
        add_meta_box(
            'fb_submission_info',
            __( 'Submission Info', 'form-builder' ),
            array( $this, 'render_submission_info_meta_box' ),
            'fb_submission',
            'side',
            'high'
        );
    }
    
    /**
     * Render shortcode meta box.
     *
     * @param WP_Post $post Post object.
     */
    public function render_shortcode_meta_box( $post ) {
        $shortcode = '[form_builder id="' . $post->ID . '"]';
        ?>
        <p><?php esc_html_e( 'Use this shortcode to display the form:', 'form-builder' ); ?></p>
        <input type="text" readonly value="<?php echo esc_attr( $shortcode ); ?>" onclick="this.select();" style="width: 100%;" />
        <p class="description"><?php esc_html_e( 'Copy and paste this shortcode into any post, page, or widget.', 'form-builder' ); ?></p>
        <?php
    }
    
    /**
     * Render submission data meta box.
     *
     * @param WP_Post $post Post object.
     */
    public function render_submission_data_meta_box( $post ) {
        $submission_data = get_post_meta( $post->ID, '_fb_submission_data', true );
        
        if ( ! empty( $submission_data ) && is_array( $submission_data ) ) {
            echo '<table class="widefat">';
            foreach ( $submission_data as $label => $value ) {
                echo '<tr>';
                echo '<th style="width: 30%;">' . esc_html( $label ) . '</th>';
                echo '<td>' . esc_html( $value ) . '</td>';
                echo '</tr>';
            }
            echo '</table>';
        } else {
            echo '<p>' . esc_html__( 'No submission data found.', 'form-builder' ) . '</p>';
        }
    }
    
    /**
     * Render submission info meta box.
     *
     * @param WP_Post $post Post object.
     */
    public function render_submission_info_meta_box( $post ) {
        $form_id = get_post_meta( $post->ID, '_fb_form_id', true );
        $ip_address = get_post_meta( $post->ID, '_fb_submission_ip', true );
        $user_agent = get_post_meta( $post->ID, '_fb_submission_user_agent', true );
        $user_id = get_post_meta( $post->ID, '_fb_submission_user_id', true );
        
        ?>
        <table class="form-table">
            <?php if ( $form_id ) : 
                $form_post = get_post( $form_id );
                $form_edit_url = $form_post ? admin_url( 'post.php?post=' . $form_id . '&action=edit' ) : null;
            ?>
            <tr>
                <th><?php esc_html_e( 'Form:', 'form-builder' ); ?></th>
                <td>
                    <?php if ( $form_edit_url ) : ?>
                        <a href="<?php echo esc_url( $form_edit_url ); ?>">
                            <?php echo esc_html( $form_post->post_title ); ?>
                        </a>
                    <?php else : ?>
                        <?php printf( esc_html__( 'Form #%d', 'form-builder' ), $form_id ); ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endif; ?>
            
            <?php if ( $ip_address ) : ?>
            <tr>
                <th><?php esc_html_e( 'IP Address:', 'form-builder' ); ?></th>
                <td><?php echo esc_html( $ip_address ); ?></td>
            </tr>
            <?php endif; ?>
            
            <?php if ( $user_agent ) : ?>
            <tr>
                <th><?php esc_html_e( 'User Agent:', 'form-builder' ); ?></th>
                <td><?php echo esc_html( $user_agent ); ?></td>
            </tr>
            <?php endif; ?>
            
            <?php if ( $user_id ) : 
                $user = get_user_by( 'id', $user_id );
            ?>
            <tr>
                <th><?php esc_html_e( 'User:', 'form-builder' ); ?></th>
                <td>
                    <?php if ( $user ) : ?>
                        <?php echo esc_html( $user->display_name ); ?> (<?php echo esc_html( $user->user_email ); ?>)
                    <?php else : ?>
                        <?php printf( esc_html__( 'User #%d', 'form-builder' ), $user_id ); ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endif; ?>
        </table>
        <?php
    }
    
    /**
     * Save form fields when form is saved.
     *
     * @param int $post_id Post ID.
     */
    public function save_form_fields( $post_id ) {
        // Only process fb_form post type
        if ( get_post_type( $post_id ) !== 'fb_form' ) {
            return;
        }

        // Check if this is an autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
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

        // Save form fields (legacy format)
        if ( isset( $_POST['fb_form_fields'] ) ) {
            $form_fields = json_decode( stripslashes( $_POST['fb_form_fields'] ), true );
            
            // Sanitize form fields
            if ( is_array( $form_fields ) ) {
                $sanitized_fields = array();
                foreach ( $form_fields as $field ) {
                    if ( is_array( $field ) ) {
                        $sanitized_field = $this->sanitize_field( $field );
                        $sanitized_fields[] = $sanitized_field;
                    }
                }
                update_post_meta( $post_id, '_fb_form_fields', $sanitized_fields );
            } else {
                delete_post_meta( $post_id, '_fb_form_fields' );
            }
        }

        // Save form structure (new format with grids)
        if ( isset( $_POST['fb_form_structure'] ) ) {
            $form_structure = json_decode( stripslashes( $_POST['fb_form_structure'] ), true );
            
            if ( is_array( $form_structure ) ) {
                $sanitized_structure = $this->sanitize_form_structure( $form_structure );
                update_post_meta( $post_id, '_fb_form_structure', $sanitized_structure );
            } else {
                delete_post_meta( $post_id, '_fb_form_structure' );
            }
        }

        // Save form settings
        if ( isset( $_POST['fb_form_settings'] ) ) {
            $form_settings = json_decode( stripslashes( $_POST['fb_form_settings'] ), true );
            
            if ( is_array( $form_settings ) ) {
                $sanitized_settings = $this->sanitize_form_settings( $form_settings );
                update_post_meta( $post_id, '_fb_form_settings', $sanitized_settings );
            } else {
                delete_post_meta( $post_id, '_fb_form_settings' );
            }
        }
    }
    
    /**
     * Sanitize a single field.
     *
     * @param array $field Field data.
     * @return array Sanitized field data.
     */
    private function sanitize_field( $field ) {
        $sanitized_field = array(
            'type' => sanitize_text_field( $field['type'] ?? 'textbox' ),
            'label' => sanitize_text_field( $field['label'] ?? '' ),
            'placeholder' => sanitize_text_field( $field['placeholder'] ?? '' ),
            'default_value' => sanitize_text_field( $field['default_value'] ?? '' ),
            'required' => (bool) ( $field['required'] ?? false ),
            'custom_class' => sanitize_text_field( $field['custom_class'] ?? '' ),
            'advanced_options' => (bool) ( $field['advanced_options'] ?? false ),
        );
        
        // Sanitize options for select/radio/checkbox fields
        if ( isset( $field['options'] ) && is_array( $field['options'] ) ) {
            $sanitized_field['options'] = array();
            foreach ( $field['options'] as $option ) {
                if ( is_string( $option ) ) {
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
            $this->field_manager->sanitize_field_advanced_properties( $sanitized_field, $field );
        }
        
        return $sanitized_field;
    }
    
    /**
     * Sanitize form structure.
     *
     * @param array $structure Form structure data.
     * @return array Sanitized structure.
     */
    private function sanitize_form_structure( $structure ) {
        // Implement structure sanitization
        return $structure; // Placeholder
    }
    
    /**
     * Sanitize form settings.
     *
     * @param array $settings Form settings data.
     * @return array Sanitized settings.
     */
    private function sanitize_form_settings( $settings ) {
        // Implement settings sanitization
        return $settings; // Placeholder
    }
}