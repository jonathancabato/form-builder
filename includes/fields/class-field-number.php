<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Number field type.
 */
class Form_Builder_Field_Number extends Form_Builder_Field_Base {
    
    /**
     * Get the field type identifier.
     *
     * @return string Field type.
     */
    public function get_type() {
        return 'number';
    }
    
    /**
     * Render the number field HTML.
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
            'min_value' => '',
            'max_value' => '',
            'step' => '',
            'prefix' => '',
            'suffix' => '',
            'validation_rule' => '',
            'auto_format' => false,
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
        if ( ! empty( $field['min_value'] ) ) {
            $advanced_attrs[] = 'min="' . esc_attr( $field['min_value'] ) . '"';
        }
        if ( ! empty( $field['max_value'] ) ) {
            $advanced_attrs[] = 'max="' . esc_attr( $field['max_value'] ) . '"';
        }
        if ( ! empty( $field['step'] ) ) {
            $advanced_attrs[] = 'step="' . esc_attr( $field['step'] ) . '"';
        }
        
        $advanced_attrs_string = implode( ' ', $advanced_attrs );
        $required_attr = $attributes['required'] ? 'required' : '';
        
        $field_html = '';
        
        // Check if we need a wrapper for prefix/suffix
        if ( ! empty( $field['prefix'] ) || ! empty( $field['suffix'] ) ) {
            $field_html .= sprintf(
                '<div class="fb-number-wrapper" data-validation-rule="%s" data-auto-format="%s" data-field-index="%s">',
                esc_attr( $field['validation_rule'] ),
                esc_attr( $field['auto_format'] ? '1' : '0' ),
                esc_attr( $index )
            );
            
            if ( ! empty( $field['prefix'] ) ) {
                $field_html .= '<span class="fb-number-prefix">' . esc_html( $field['prefix'] ) . '</span>';
            }
            
            $field_html .= sprintf(
                '<input type="number" id="%s" name="%s" class="fb-number-input" value="%s" placeholder="%s" data-validation-rule="%s" data-auto-format="%s" %s %s />',
                esc_attr( $attributes['id'] ),
                esc_attr( $attributes['name'] ),
                esc_attr( $field['default_value'] ),
                esc_attr( $attributes['placeholder'] ),
                esc_attr( $field['validation_rule'] ),
                esc_attr( $field['auto_format'] ? '1' : '0' ),
                $required_attr,
                $advanced_attrs_string
            );
            
            if ( ! empty( $field['suffix'] ) ) {
                $field_html .= '<span class="fb-number-suffix">' . esc_html( $field['suffix'] ) . '</span>';
            }
            
            $field_html .= '</div>';
        } else {
            $field_html = sprintf(
                '<input type="number" id="%s" name="%s" class="fb-number-input" value="%s" placeholder="%s" data-validation-rule="%s" data-auto-format="%s" data-field-index="%s" %s %s />',
                esc_attr( $attributes['id'] ),
                esc_attr( $attributes['name'] ),
                esc_attr( $field['default_value'] ),
                esc_attr( $attributes['placeholder'] ),
                esc_attr( $field['validation_rule'] ),
                esc_attr( $field['auto_format'] ? '1' : '0' ),
                esc_attr( $index ),
                $required_attr,
                $advanced_attrs_string
            );
        }
        
        return $this->render_field_wrapper( $field, $index, $field_html );
    }
    
    /**
     * Render advanced options for the number field in admin.
     *
     * @param array $field Field configuration.
     * @return void
     */
    public function render_advanced_options( $field ) {
        $field = wp_parse_args( $field, array(
            'min_value' => '',
            'max_value' => '',
            'step' => '',
            'readonly' => false,
            'disabled' => false,
            'validation_rule' => '',
            'auto_format' => false,
            'prefix' => '',
            'suffix' => '',
            'tooltip' => '',
            'help_text' => ''
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Min Value:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-min-value" value="<?php echo esc_attr( $field['min_value'] ); ?>" placeholder="<?php esc_attr_e( 'Minimum value', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Max Value:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-max-value" value="<?php echo esc_attr( $field['max_value'] ); ?>" placeholder="<?php esc_attr_e( 'Maximum value', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Step:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-step" value="<?php echo esc_attr( $field['step'] ); ?>" step="0.01" placeholder="<?php esc_attr_e( 'Step increment', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Prefix:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-prefix" value="<?php echo esc_attr( $field['prefix'] ); ?>" placeholder="<?php esc_attr_e( 'e.g., $', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Suffix:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-suffix" value="<?php echo esc_attr( $field['suffix'] ); ?>" placeholder="<?php esc_attr_e( 'e.g., %', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Auto Format:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-auto-format" <?php checked( $field['auto_format'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Format numbers with commas', 'form-builder' ); ?></p>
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
     * Sanitize number field properties.
     *
     * @param array $sanitized_field Sanitized field data (by reference).
     * @param array $field Original field data.
     * @return void
     */
    public function sanitize_advanced_properties( &$sanitized_field, $field ) {
        // Sanitize number-specific properties
        if ( isset( $field['min_value'] ) ) {
            $sanitized_field['min_value'] = sanitize_text_field( $field['min_value'] );
        }
        if ( isset( $field['max_value'] ) ) {
            $sanitized_field['max_value'] = sanitize_text_field( $field['max_value'] );
        }
        if ( isset( $field['step'] ) ) {
            $sanitized_field['step'] = sanitize_text_field( $field['step'] );
        }
        if ( isset( $field['prefix'] ) ) {
            $sanitized_field['prefix'] = sanitize_text_field( $field['prefix'] );
        }
        if ( isset( $field['suffix'] ) ) {
            $sanitized_field['suffix'] = sanitize_text_field( $field['suffix'] );
        }
        if ( isset( $field['validation_rule'] ) ) {
            $sanitized_field['validation_rule'] = sanitize_text_field( $field['validation_rule'] );
        }
        if ( isset( $field['auto_format'] ) ) {
            $sanitized_field['auto_format'] = (bool) $field['auto_format'];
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