<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Form submission handler for Form Builder.
 */
class Form_Builder_Submission_Handler {

    /**
     * Initialize submission handling hooks.
     */
    public function init() {
        add_action( 'wp', array( $this, 'handle_form_submission' ) );
    }

    /**
     * Handle form submission.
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
            // New format with grids
            foreach ( $form_structure['fields'] as $item ) {
                if ( isset( $item['type'] ) ) {
                    if ( $item['type'] === 'field' && isset( $item['data'] ) ) {
                        $all_fields[] = $item['data'];
                    } elseif ( $item['type'] === 'grid' && isset( $item['columns'] ) ) {
                        foreach ( $item['columns'] as $column ) {
                            if ( is_array( $column ) ) {
                                foreach ( $column as $field ) {
                                    if ( isset( $field['type'] ) && $field['type'] === 'field' && isset( $field['data'] ) ) {
                                        $all_fields[] = $field['data'];
                                    }
                                }
                            }
                        }
                    }
                }
            }
        } else {
            // Legacy format
            $all_fields = $form_fields;
        }

        // Process each field
        foreach ( $all_fields as $field ) {
            if ( ! isset( $field['label'] ) || empty( $field['label'] ) ) {
                continue;
            }

            $field_name = $this->generate_field_name( $field );
            $field_value = '';

            if ( isset( $_POST[ $field_name ] ) ) {
                if ( is_array( $_POST[ $field_name ] ) ) {
                    // Handle multi-value fields (checkboxes, multi-select)
                    $field_value = array_map( 'sanitize_text_field', $_POST[ $field_name ] );
                    $field_value = implode( ', ', $field_value );
                } else {
                    $field_value = sanitize_text_field( $_POST[ $field_name ] );
                }
            }

            // Handle confirm fields (email, password)
            $confirm_field_name = $field_name . '_confirm';
            if ( isset( $_POST[ $confirm_field_name ] ) ) {
                $confirm_value = sanitize_text_field( $_POST[ $confirm_field_name ] );
                // You could add validation here to ensure values match
            }

            $submission_data[ $field['label'] ] = $field_value;
        }

        // Create submission post
        $submission_post_data = array(
            'post_title'  => sprintf( '%s - %s', $form_post->post_title, date( 'M j, Y @ g:i A' ) ),
            'post_type'   => 'fb_submission',
            'post_status' => 'private', // Keep submissions private
            'post_content' => '', // We'll store data in meta
        );

        $submission_id = wp_insert_post( $submission_post_data );

        if ( $submission_id && ! is_wp_error( $submission_id ) ) {
            // Store submission metadata
            update_post_meta( $submission_id, '_fb_form_id', $form_id );
            update_post_meta( $submission_id, '_fb_form_title', $form_post->post_title );
            update_post_meta( $submission_id, '_fb_submission_data', $submission_data );
            update_post_meta( $submission_id, '_fb_submission_ip', $this->get_user_ip() );
            update_post_meta( $submission_id, '_fb_submission_user_agent', sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );

            // Redirect to prevent duplicate submissions and show success message
            $redirect_url = add_query_arg( array(
                'fb_submitted' => '1',
                'fb_form_id' => $form_id,
                'fb_time' => time()
            ), wp_get_referer() ?: home_url() );

            wp_redirect( $redirect_url );
            exit;
        }
    }

    /**
     * Generate field name from field data.
     *
     * @param array $field Field data.
     * @return string
     */
    private function generate_field_name( $field ) {
        // Create a sanitized field name based on the label
        $base_name = sanitize_title( $field['label'] );
        $base_name = str_replace( '-', '_', $base_name );
        
        // Ensure it starts with 'fb_field_' for consistency
        if ( strpos( $base_name, 'fb_field_' ) !== 0 ) {
            $base_name = 'fb_field_' . $base_name;
        }
        
        return $base_name;
    }

    /**
     * Get the user's IP address.
     *
     * @return string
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
}