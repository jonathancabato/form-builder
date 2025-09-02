<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-field-base.php';

/**
 * Textbox field type.
 */
class Form_Builder_Field_Textbox extends Form_Builder_Field_Base {

    protected $type = 'textbox';

    /**
     * Get type-specific default properties.
     *
     * @return array
     */
    protected function get_type_specific_defaults() {
        return array(
            'min_length' => '',
            'max_length' => '',
            'character_counter' => false,
        );
    }

    /**
     * Render the field input HTML.
     */
    public function render_input( $field, $field_id, $field_name, $required_attr, $advanced_attrs_string, $index ) {
        ?>
        <input 
            type="text" 
            id="<?php echo esc_attr( $field_id ); ?>" 
            name="<?php echo esc_attr( $field_name ); ?>" 
            value="<?php echo esc_attr( $field['default_value'] ); ?>"
            placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
            <?php echo $required_attr; ?>
            <?php echo $advanced_attrs_string; ?>
        />
        <?php
    }

    /**
     * Render advanced options for textbox field.
     */
    public function render_advanced_options( $field ) {
        // Set default values for advanced options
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
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
        </tr>
        <?php
    }

    /**
     * Get advanced attributes for textbox field.
     */
    public function get_advanced_attributes( $field ) {
        $advanced_attrs = parent::get_advanced_attributes( $field );
        
        if ( ! empty( $field['min_length'] ) ) {
            $advanced_attrs[] = 'minlength="' . esc_attr( $field['min_length'] ) . '"';
        }
        if ( ! empty( $field['max_length'] ) ) {
            $advanced_attrs[] = 'maxlength="' . esc_attr( $field['max_length'] ) . '"';
        }
        
        return $advanced_attrs;
    }

    /**
     * Sanitize type-specific properties.
     */
    protected function sanitize_type_specific_properties( $sanitized, $field ) {
        $sanitized['min_length'] = absint( $field['min_length'] ?? 0 );
        $sanitized['max_length'] = absint( $field['max_length'] ?? 0 );
        $sanitized['character_counter'] = (bool) ( $field['character_counter'] ?? false );
        
        return $sanitized;
    }
}