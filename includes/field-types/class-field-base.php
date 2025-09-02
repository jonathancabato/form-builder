<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Base class for form field types.
 */
abstract class Form_Builder_Field_Base {

    /**
     * Field type identifier.
     *
     * @var string
     */
    protected $type = '';

    /**
     * Default field properties.
     *
     * @var array
     */
    protected $default_properties = array(
        'type' => '',
        'label' => '',
        'placeholder' => '',
        'default_value' => '',
        'required' => false,
        'custom_class' => '',
        'tooltip' => '',
        'help_text' => '',
        'disabled' => false,
        'readonly' => false,
    );

    /**
     * Get field type.
     *
     * @return string
     */
    public function get_type() {
        return $this->type;
    }

    /**
     * Get default properties for this field type.
     *
     * @return array
     */
    public function get_default_properties() {
        $defaults = $this->default_properties;
        $defaults['type'] = $this->type;
        return array_merge( $defaults, $this->get_type_specific_defaults() );
    }

    /**
     * Get type-specific default properties.
     *
     * @return array
     */
    protected function get_type_specific_defaults() {
        return array();
    }

    /**
     * Render the field input HTML.
     *
     * @param array  $field Field configuration.
     * @param string $field_id Field ID.
     * @param string $field_name Field name.
     * @param string $required_attr Required attribute string.
     * @param string $advanced_attrs_string Advanced attributes string.
     * @param int    $index Field index.
     */
    abstract public function render_input( $field, $field_id, $field_name, $required_attr, $advanced_attrs_string, $index );

    /**
     * Render advanced options for this field type.
     *
     * @param array $field Field configuration.
     */
    abstract public function render_advanced_options( $field );

    /**
     * Get advanced attributes for this field type.
     *
     * @param array $field Field configuration.
     * @return array
     */
    public function get_advanced_attributes( $field ) {
        $advanced_attrs = array();
        
        if ( $field['disabled'] ) {
            $advanced_attrs[] = 'disabled';
        }
        if ( $field['readonly'] ) {
            $advanced_attrs[] = 'readonly';
        }
        
        return $advanced_attrs;
    }

    /**
     * Sanitize field data for this field type.
     *
     * @param array $field Field data to sanitize.
     * @return array
     */
    public function sanitize_field_data( $field ) {
        $sanitized = array();
        
        // Sanitize common properties
        $sanitized['type'] = sanitize_text_field( $field['type'] ?? $this->type );
        $sanitized['label'] = sanitize_text_field( $field['label'] ?? '' );
        $sanitized['placeholder'] = sanitize_text_field( $field['placeholder'] ?? '' );
        $sanitized['default_value'] = sanitize_text_field( $field['default_value'] ?? '' );
        $sanitized['required'] = (bool) ( $field['required'] ?? false );
        $sanitized['custom_class'] = sanitize_text_field( $field['custom_class'] ?? '' );
        $sanitized['tooltip'] = sanitize_text_field( $field['tooltip'] ?? '' );
        $sanitized['help_text'] = sanitize_textarea_field( $field['help_text'] ?? '' );
        $sanitized['disabled'] = (bool) ( $field['disabled'] ?? false );
        $sanitized['readonly'] = (bool) ( $field['readonly'] ?? false );
        
        // Allow child classes to sanitize type-specific properties
        return $this->sanitize_type_specific_properties( $sanitized, $field );
    }

    /**
     * Sanitize type-specific properties.
     *
     * @param array $sanitized Already sanitized common properties.
     * @param array $field Original field data.
     * @return array
     */
    protected function sanitize_type_specific_properties( $sanitized, $field ) {
        return $sanitized;
    }
}