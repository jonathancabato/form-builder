<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Form submission handler class.
 */
class Form_Builder_Submission_Handler {
    
    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'wp', array( $this, 'handle_form_submission' ) );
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
        $all_fields = $this->extract_all_fields( $form_fields, $form_structure );

        // Process each field
        foreach ( $all_fields as $field ) {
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
        $submission_id = $this->create_submission( $form_id, $form_post, $submission_data );
        
        if ( $submission_id ) {
            // Handle thank you behavior
            $this->handle_thank_you_behavior( $form_id );
        }
    }
    
    /**
     * Extract all fields from form data.
     *
     * @param array $form_fields Legacy form fields.
     * @param array $form_structure New form structure.
     * @return array All fields.
     */
    private function extract_all_fields( $form_fields, $form_structure ) {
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
        } else {
            // Legacy format - just individual fields
            $all_fields = ! empty( $form_fields ) ? $form_fields : array();
        }
        
        return $all_fields;
    }
    
    /**
     * Generate field name for form submission.
     *
     * @param array $field Field configuration.
     * @return string Field name.
     */
    private function generate_field_name( $field ) {
        $field_name = 'fb_field_';
        
        if ( ! empty( $field['label'] ) ) {
            $field_name .= sanitize_title( $field['label'] );
        } else {
            $field_name .= $field['type'] . '_' . time();
        }
        
        return $field_name;
    }
    
    /**
     * Create a submission post.
     *
     * @param int    $form_id Form ID.
     * @param object $form_post Form post object.
     * @param array  $submission_data Submission data.
     * @return int|false Submission ID on success, false on failure.
     */
    private function create_submission( $form_id, $form_post, $submission_data ) {
        $submission_title = sprintf( 
            __( 'Submission for "%s" - %s', 'form-builder' ), 
            $form_post->post_title, 
            current_time( 'mysql' ) 
        );

        $submission_id = wp_insert_post( array(
            'post_type'   => 'fb_submission',
            'post_title'  => $submission_title,
            'post_status' => 'publish',
            'post_content' => wp_json_encode( $submission_data ),
            'meta_input'  => array(
                '_fb_form_id' => $form_id,
                '_fb_submission_data' => $submission_data,
                '_fb_submission_ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                '_fb_submission_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                '_fb_submission_timestamp' => current_time( 'timestamp' ),
                '_fb_submission_user_id' => get_current_user_id()
            )
        ) );
        
        return $submission_id;
    }
    
    /**
     * Handle thank you behavior after submission.
     *
     * @param int $form_id Form ID.
     */
    private function handle_thank_you_behavior( $form_id ) {
        $form_settings = get_post_meta( $form_id, '_fb_form_settings', true );
        
        if ( ! empty( $form_settings ) ) {
            $thank_you_behavior = $form_settings['thank_you_behavior'] ?? 'message';
            
            if ( $thank_you_behavior === 'redirect' && ! empty( $form_settings['redirect_url'] ) ) {
                // Add submission success parameter to the redirect URL
                $redirect_url = add_query_arg( 'fb_submitted', '1', $form_settings['redirect_url'] );
                wp_redirect( $redirect_url );
                exit;
            } else {
                // For message display, we'll add a query parameter and let the form display handle it
                $current_url = remove_query_arg( array( 'fb_submitted', 'fb_form_id' ) );
                $redirect_url = add_query_arg( array(
                    'fb_submitted' => '1',
                    'fb_form_id' => $form_id
                ), $current_url );
                wp_redirect( $redirect_url );
                exit;
            }
        }
        
        // Default behavior - redirect to current page with success parameter
        $current_url = remove_query_arg( array( 'fb_submitted', 'fb_form_id' ) );
        $redirect_url = add_query_arg( array(
            'fb_submitted' => '1',
            'fb_form_id' => $form_id
        ), $current_url );
        wp_redirect( $redirect_url );
        exit;
    }
}