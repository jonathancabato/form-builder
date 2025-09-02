<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Textbox field type.
 */
class Form_Builder_Field_Textbox extends Form_Builder_Field_Base {
    
    /**
     * Get the field type identifier.
     *
     * @return string Field type.
     */
    public function get_type() {
        return 'textbox';
    }
    
    /**
     * Render the textbox field HTML.
     *
     * @param array $field Field configuration.
     * @param int   $index Field index.
     * @return string Field HTML.
     */
    public function render( $field, $index ) {
        $field = wp_parse_args( $field, array(
            'default_value' => '',
            'placeholder' => '',
            'required' => false,
            'disabled' => false,
            'readonly' => false,
            'min_length' => '',
            'max_length' => '',
        ) );
        
        $attributes = $this->get_field_attributes( $field, $index );
        
        // Build advanced attributes
        $advanced_attrs = array();
        if ( $field['disabled'] ) {
            $advanced_attrs[] = 'disabled';
        }
        if ( $field['readonly'] ) {
            $advanced_attrs[] = 'readonly';
        }
        if ( ! empty( $field['min_length'] ) ) {
            $advanced_attrs[] = 'minlength="' . esc_attr( $field['min_length'] ) . '"';
        }
        if ( ! empty( $field['max_length'] ) ) {
            $advanced_attrs[] = 'maxlength="' . esc_attr( $field['max_length'] ) . '"';
        }
        
        $advanced_attrs_string = implode( ' ', $advanced_attrs );
        $required_attr = $attributes['required'] ? 'required' : '';
        
        $field_html = sprintf(
            '<input type="text" id="%s" name="%s" class="%s" value="%s" placeholder="%s" %s %s />',
            esc_attr( $attributes['id'] ),
            esc_attr( $attributes['name'] ),
            esc_attr( $attributes['class'] ),
            esc_attr( $field['default_value'] ),
            esc_attr( $attributes['placeholder'] ),
            $required_attr,
            $advanced_attrs_string
        );
        
        return $this->render_field_wrapper( $field, $index, $field_html );
    }
    
    /**
     * Render advanced options for the textbox field in admin.
     *
     * @param array $field Field configuration.
     * @return void
     */
    public function render_advanced_options( $field ) {
        $field = wp_parse_args( $field, array(
            'min_length' => '',
            'max_length' => '',
            'character_counter' => false,
            'readonly' => false,
            'disabled' => false,
            'tooltip' => '',
            'help_text' => ''
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Min Length:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-min-length" value="<?php echo esc_attr( $field['min_length'] ); ?>" min="0" placeholder="<?php esc_attr_e( 'Minimum characters', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Max Length:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-max-length" value="<?php echo esc_attr( $field['max_length'] ); ?>" min="0" placeholder="<?php esc_attr_e( 'Maximum characters', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Character Counter:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-character-counter" <?php checked( $field['character_counter'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Show character count vs maximum', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Read-Only:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-readonly" <?php checked( $field['readonly'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Disabled:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-disabled" <?php checked( $field['disabled'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <?php
        $this->render_common_advanced_options( $field );
    }
    
    /**
     * Sanitize textbox field properties.
     *
     * @param array $sanitized_field Sanitized field data (by reference).
     * @param array $field Original field data.
     * @return void
     */
    public function sanitize_advanced_properties( &$sanitized_field, $field ) {
        // Sanitize textbox-specific properties
        if ( isset( $field['min_length'] ) ) {
            $sanitized_field['min_length'] = absint( $field['min_length'] );
        }
        if ( isset( $field['max_length'] ) ) {
            $sanitized_field['max_length'] = absint( $field['max_length'] );
        }
        if ( isset( $field['character_counter'] ) ) {
            $sanitized_field['character_counter'] = (bool) $field['character_counter'];
        }
        if ( isset( $field['readonly'] ) ) {
            $sanitized_field['readonly'] = (bool) $field['readonly'];
        }
        if ( isset( $field['disabled'] ) ) {
            $sanitized_field['disabled'] = (bool) $field['disabled'];
        }
        
        // Sanitize common properties
        $this->sanitize_common_properties( $sanitized_field, $field );
    }
}