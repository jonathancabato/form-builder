<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Field manager class to handle all form field types.
 */
class Form_Builder_Field_Manager {
    
    /**
     * Array of registered field types.
     *
     * @var array
     */
    private $field_types = array();
    
    /**
     * Constructor.
     */
    public function __construct() {
        $this->load_field_types();
    }
    
    /**
     * Load all field type classes.
     */
    private function load_field_types() {
        // Load field interface and base class
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/fields/interface-field.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/fields/class-field-base.php';
        
        // Load field type classes
        $field_types = array(
            'textbox',
            'email',
            'number',
            'password', 
            'textarea',
            'date',
            'time',
            'selectbox',
            'radio',
            'checkbox'
        );
        
        foreach ( $field_types as $type ) {
            $file_path = FORM_BUILDER_PLUGIN_DIR . 'includes/fields/class-field-' . $type . '.php';
            if ( file_exists( $file_path ) ) {
                require_once $file_path;
                
                $class_name = 'Form_Builder_Field_' . ucfirst( $type );
                if ( class_exists( $class_name ) ) {
                    $this->field_types[ $type ] = new $class_name();
                }
            }
        }
    }
    
    /**
     * Get a field type instance.
     *
     * @param string $type Field type.
     * @return Form_Builder_Field_Interface|null Field instance or null if not found.
     */
    public function get_field_type( $type ) {
        return isset( $this->field_types[ $type ] ) ? $this->field_types[ $type ] : null;
    }
    
    /**
     * Check if a field type is registered.
     *
     * @param string $type Field type.
     * @return bool True if registered, false otherwise.
     */
    public function has_field_type( $type ) {
        return isset( $this->field_types[ $type ] );
    }
    
    /**
     * Get all registered field types.
     *
     * @return array Array of field type identifiers.
     */
    public function get_field_types() {
        return array_keys( $this->field_types );
    }
    
    /**
     * Render a field.
     *
     * @param array $field Field configuration.
     * @param int   $index Field index.
     * @return string Field HTML or empty string if field type not found.
     */
    public function render_field( $field, $index ) {
        $field_type = $this->get_field_type( $field['type'] );
        
        if ( $field_type ) {
            return $field_type->render( $field, $index );
        }
        
        return '';
    }
    
    /**
     * Render advanced options for a field.
     *
     * @param array $field Field configuration.
     * @return void
     */
    public function render_field_advanced_options( $field ) {
        $field_type = $this->get_field_type( $field['type'] );
        
        if ( $field_type ) {
            $field_type->render_advanced_options( $field );
        }
    }
    
    /**
     * Sanitize field advanced properties.
     *
     * @param array $sanitized_field Sanitized field data (by reference).
     * @param array $field Original field data.
     * @return void
     */
    public function sanitize_field_advanced_properties( &$sanitized_field, $field ) {
        $field_type = $this->get_field_type( $field['type'] );
        
        if ( $field_type ) {
            $field_type->sanitize_advanced_properties( $sanitized_field, $field );
        }
    }
}