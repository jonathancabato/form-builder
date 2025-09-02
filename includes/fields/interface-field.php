<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Interface for form field types.
 */
interface Form_Builder_Field_Interface {
    
    /**
     * Render the field HTML.
     *
     * @param array $field Field configuration.
     * @param int   $index Field index.
     * @return string Field HTML.
     */
    public function render( $field, $index );
    
    /**
     * Render advanced options for the field in admin.
     *
     * @param array $field Field configuration.
     * @return void
     */
    public function render_advanced_options( $field );
    
    /**
     * Sanitize field properties.
     *
     * @param array $sanitized_field Sanitized field data (by reference).
     * @param array $field Original field data.
     * @return void
     */
    public function sanitize_advanced_properties( &$sanitized_field, $field );
    
    /**
     * Get the field type identifier.
     *
     * @return string Field type.
     */
    public function get_type();
}