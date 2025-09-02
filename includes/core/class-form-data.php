<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Form data management for Form Builder.
 */
class Form_Builder_Form_Data {

    /**
     * Form Builder instance.
     *
     * @var Form_Builder
     */
    private $form_builder;

    /**
     * Constructor.
     *
     * @param Form_Builder $form_builder Form Builder instance.
     */
    public function __construct( $form_builder ) {
        $this->form_builder = $form_builder;
    }

    /**
     * Initialize form data hooks.
     */
    public function init() {
        add_action( 'save_post', array( $this, 'save_form_fields' ) );
    }

    /**
     * Save form fields and settings.
     *
     * @param int $post_id Post ID.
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

        // Save form fields (legacy format)
        if ( isset( $_POST['fb_form_fields'] ) ) {
            $form_fields = json_decode( stripslashes( $_POST['fb_form_fields'] ), true );
            
            // Sanitize form fields - delegate to main class for now
            if ( is_array( $form_fields ) ) {
                $sanitized_fields = array();
                foreach ( $form_fields as $field ) {
                    if ( is_array( $field ) ) {
                        // Use existing sanitization method from main class
                        $sanitized_field = $this->form_builder->sanitize_field_data( $field );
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
                // Basic sanitization of structure
                $sanitized_structure = $this->sanitize_form_structure( $form_structure );
                update_post_meta( $post_id, '_fb_form_structure', $sanitized_structure );
            } else {
                delete_post_meta( $post_id, '_fb_form_structure' );
            }
        }
        
        // Save form settings
        if ( isset( $_POST['fb_form_settings_nonce'] ) && wp_verify_nonce( $_POST['fb_form_settings_nonce'], 'fb_save_form_settings' ) ) {
            $form_settings = array();
            
            // Basic form settings sanitization
            if ( isset( $_POST['fb_submit_button_text'] ) ) {
                $form_settings['submit_button_text'] = sanitize_text_field( $_POST['fb_submit_button_text'] );
            }
            
            if ( isset( $_POST['fb_show_reset_button'] ) ) {
                $form_settings['show_reset_button'] = (bool) $_POST['fb_show_reset_button'];
            }
            
            if ( isset( $_POST['fb_reset_button_text'] ) ) {
                $form_settings['reset_button_text'] = sanitize_text_field( $_POST['fb_reset_button_text'] );
            }
            
            if ( isset( $_POST['fb_enable_custom_styles'] ) ) {
                $form_settings['enable_custom_styles'] = (bool) $_POST['fb_enable_custom_styles'];
            }
            
            // Save additional settings - simplified for now
            // More complex form settings would be handled here
            
            update_post_meta( $post_id, '_fb_form_settings', $form_settings );
        }
    }

    /**
     * Sanitize form structure data.
     *
     * @param array $structure Form structure data.
     * @return array Sanitized structure.
     */
    private function sanitize_form_structure( $structure ) {
        $sanitized = array();
        
        if ( isset( $structure['fields'] ) && is_array( $structure['fields'] ) ) {
            $sanitized['fields'] = array();
            
            foreach ( $structure['fields'] as $item ) {
                if ( is_array( $item ) && isset( $item['type'] ) ) {
                    $sanitized_item = array(
                        'type' => sanitize_text_field( $item['type'] )
                    );
                    
                    if ( $item['type'] === 'field' && isset( $item['data'] ) ) {
                        $sanitized_item['data'] = $this->form_builder->sanitize_field_data( $item['data'] );
                    } elseif ( $item['type'] === 'grid' && isset( $item['columns'] ) ) {
                        $sanitized_item['columns'] = $this->sanitize_grid_columns( $item['columns'] );
                        if ( isset( $item['gridSettings'] ) ) {
                            $sanitized_item['gridSettings'] = $this->sanitize_grid_settings( $item['gridSettings'] );
                        }
                    }
                    
                    $sanitized['fields'][] = $sanitized_item;
                }
            }
        }
        
        return $sanitized;
    }

    /**
     * Sanitize grid columns.
     *
     * @param array $columns Grid columns data.
     * @return array Sanitized columns.
     */
    private function sanitize_grid_columns( $columns ) {
        if ( ! is_array( $columns ) ) {
            return array();
        }
        
        $sanitized_columns = array();
        foreach ( $columns as $column ) {
            if ( is_array( $column ) ) {
                $sanitized_column = array();
                foreach ( $column as $field ) {
                    if ( is_array( $field ) && isset( $field['type'] ) && $field['type'] === 'field' && isset( $field['data'] ) ) {
                        $sanitized_column[] = array(
                            'type' => 'field',
                            'data' => $this->form_builder->sanitize_field_data( $field['data'] )
                        );
                    }
                }
                $sanitized_columns[] = $sanitized_column;
            }
        }
        
        return $sanitized_columns;
    }

    /**
     * Sanitize grid settings.
     *
     * @param array $settings Grid settings.
     * @return array Sanitized settings.
     */
    private function sanitize_grid_settings( $settings ) {
        if ( ! is_array( $settings ) ) {
            return array();
        }
        
        $sanitized = array();
        
        if ( isset( $settings['columns'] ) ) {
            $sanitized['columns'] = absint( $settings['columns'] );
        }
        
        if ( isset( $settings['gap'] ) ) {
            $sanitized['gap'] = sanitize_text_field( $settings['gap'] );
        }
        
        return $sanitized;
    }
}