<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Field type registry to manage all form field types.
 */
class Form_Builder_Field_Registry {

    /**
     * Registered field types.
     *
     * @var array
     */
    private $field_types = array();

    /**
     * Singleton instance.
     *
     * @var Form_Builder_Field_Registry
     */
    private static $instance = null;

    /**
     * Get singleton instance.
     *
     * @return Form_Builder_Field_Registry
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor to enforce singleton.
     */
    private function __construct() {
        $this->register_core_field_types();
    }

    /**
     * Register core field types.
     */
    private function register_core_field_types() {
        // Load core field type classes
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-textbox-field.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-email-field.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-number-field.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-password-field.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-textarea-field.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-date-field.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-time-field.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-selectbox-field.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-radio-field.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-checkbox-field.php';

        // Register field types
        $this->register_field_type( new Form_Builder_Field_Textbox() );
        $this->register_field_type( new Form_Builder_Field_Email() );
        $this->register_field_type( new Form_Builder_Field_Number() );
        $this->register_field_type( new Form_Builder_Field_Password() );
        $this->register_field_type( new Form_Builder_Field_Textarea() );
        $this->register_field_type( new Form_Builder_Field_Date() );
        $this->register_field_type( new Form_Builder_Field_Time() );
        $this->register_field_type( new Form_Builder_Field_Selectbox() );
        $this->register_field_type( new Form_Builder_Field_Radio() );
        $this->register_field_type( new Form_Builder_Field_Checkbox() );
    }

    /**
     * Register a field type.
     *
     * @param Form_Builder_Field_Base $field_type Field type instance.
     */
    public function register_field_type( $field_type ) {
        if ( $field_type instanceof Form_Builder_Field_Base ) {
            $this->field_types[ $field_type->get_type() ] = $field_type;
        }
    }

    /**
     * Get a field type instance.
     *
     * @param string $type Field type.
     * @return Form_Builder_Field_Base|null
     */
    public function get_field_type( $type ) {
        return isset( $this->field_types[ $type ] ) ? $this->field_types[ $type ] : null;
    }

    /**
     * Get all registered field types.
     *
     * @return array
     */
    public function get_all_field_types() {
        return $this->field_types;
    }

    /**
     * Check if a field type is registered.
     *
     * @param string $type Field type.
     * @return bool
     */
    public function is_field_type_registered( $type ) {
        return isset( $this->field_types[ $type ] );
    }
}