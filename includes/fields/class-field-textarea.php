<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Textarea field type.
 */
class Form_Builder_Field_Textarea extends Form_Builder_Field_Base {
    
    /**
     * Get the field type identifier.
     *
     * @return string Field type.
     */
    public function get_type() {
        return 'textarea';
    }
    
    /**
     * Render the textarea field HTML.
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
            'rows' => 4,
            'resizable' => true,
            'validation_rule' => '',
            'custom_validation_regex' => '',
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
        
        // Add validation data attributes
        if ( ! empty( $field['validation_rule'] ) ) {
            $advanced_attrs[] = 'data-validation-rule="' . esc_attr( $field['validation_rule'] ) . '"';
        }
        if ( ! empty( $field['custom_validation_regex'] ) ) {
            $advanced_attrs[] = 'data-custom-regex="' . esc_attr( $field['custom_validation_regex'] ) . '"';
        }
        
        $advanced_attrs_string = implode( ' ', $advanced_attrs );
        $required_attr = $attributes['required'] ? 'required' : '';
        
        // Handle resizable style
        $resizable_style = '';
        if ( isset( $field['resizable'] ) && ! $field['resizable'] ) {
            $resizable_style = ' style="resize: none;"';
        }
        
        $rows = ! empty( $field['rows'] ) ? (int) $field['rows'] : 4;
        
        $field_html = sprintf(
            '<textarea id="%s" name="%s" class="%s" placeholder="%s" rows="%s" %s %s%s>%s</textarea>',
            esc_attr( $attributes['id'] ),
            esc_attr( $attributes['name'] ),
            esc_attr( $attributes['class'] ),
            esc_attr( $attributes['placeholder'] ),
            esc_attr( $rows ),
            $required_attr,
            $advanced_attrs_string,
            $resizable_style,
            esc_textarea( $field['default_value'] )
        );
        
        return $this->render_field_wrapper( $field, $index, $field_html );
    }
    
    /**
     * Render advanced options for the textarea field in admin.
     *
     * @param array $field Field configuration.
     * @return void
     */
    public function render_advanced_options( $field ) {
        $field = wp_parse_args( $field, array(
            'min_length' => '',
            'max_length' => '',
            'rows' => 4,
            'resizable' => true,
            'character_counter' => false,
            'readonly' => false,
            'disabled' => false,
            'validation_rule' => '',
            'custom_validation_regex' => '',
            'tooltip' => '',
            'help_text' => ''
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Rows:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-rows" value="<?php echo esc_attr( $field['rows'] ); ?>" min="2" max="20" placeholder="<?php esc_attr_e( 'Number of rows', 'form-builder' ); ?>" /></td>
        </tr>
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
            <td><label><?php esc_html_e( 'Resizable:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-resizable" <?php checked( $field['resizable'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Allow users to resize the textarea', 'form-builder' ); ?></p>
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
     * Sanitize textarea field properties.
     *
     * @param array $sanitized_field Sanitized field data (by reference).
     * @param array $field Original field data.
     * @return void
     */
    public function sanitize_advanced_properties( &$sanitized_field, $field ) {
        // Sanitize textarea-specific properties
        if ( isset( $field['min_length'] ) ) {
            $sanitized_field['min_length'] = absint( $field['min_length'] );
        }
        if ( isset( $field['max_length'] ) ) {
            $sanitized_field['max_length'] = absint( $field['max_length'] );
        }
        if ( isset( $field['rows'] ) ) {
            $sanitized_field['rows'] = absint( $field['rows'] );
        }
        if ( isset( $field['resizable'] ) ) {
            $sanitized_field['resizable'] = (bool) $field['resizable'];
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
        if ( isset( $field['validation_rule'] ) ) {
            $sanitized_field['validation_rule'] = sanitize_text_field( $field['validation_rule'] );
        }
        if ( isset( $field['custom_validation_regex'] ) ) {
            $sanitized_field['custom_validation_regex'] = sanitize_text_field( $field['custom_validation_regex'] );
        }
        
        // Sanitize common properties
        $this->sanitize_common_properties( $sanitized_field, $field );
    }
}
