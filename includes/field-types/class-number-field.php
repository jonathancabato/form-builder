<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-field-base.php';

/**
 * Number field type.
 */
class Form_Builder_Field_Number extends Form_Builder_Field_Base {

    protected $type = 'number';

    /**
     * Get type-specific default properties.
     */
    protected function get_type_specific_defaults() {
        return array(
            'min_value' => '',
            'max_value' => '',
            'step' => '',
            'validation_rule' => '',
            'auto_format' => false,
            'prefix' => '',
            'suffix' => '',
        );
    }

    /**
     * Render the field input HTML.
     */
    public function render_input( $field, $field_id, $field_name, $required_attr, $advanced_attrs_string, $index ) {
        ?>
        <?php if ( ! empty( $field['prefix'] ) || ! empty( $field['suffix'] ) ) : ?>
            <div class="fb-number-wrapper" 
                 data-validation-rule="<?php echo esc_attr( $field['validation_rule'] ); ?>"
                 data-auto-format="<?php echo esc_attr( $field['auto_format'] ? '1' : '0' ); ?>"
                 data-field-index="<?php echo esc_attr( $index ); ?>">
                <?php if ( ! empty( $field['prefix'] ) ) : ?>
                    <span class="fb-number-prefix"><?php echo esc_html( $field['prefix'] ); ?></span>
                <?php endif; ?>
                <input 
                    type="number" 
                    id="<?php echo esc_attr( $field_id ); ?>" 
                    name="<?php echo esc_attr( $field_name ); ?>" 
                    value="<?php echo esc_attr( $field['default_value'] ); ?>"
                    placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
                    class="fb-number-input"
                    data-validation-rule="<?php echo esc_attr( $field['validation_rule'] ); ?>"
                    data-auto-format="<?php echo esc_attr( $field['auto_format'] ? '1' : '0' ); ?>"
                    <?php echo $required_attr; ?>
                    <?php echo $advanced_attrs_string; ?>
                />
                <?php if ( ! empty( $field['suffix'] ) ) : ?>
                    <span class="fb-number-suffix"><?php echo esc_html( $field['suffix'] ); ?></span>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <input 
                type="number" 
                id="<?php echo esc_attr( $field_id ); ?>" 
                name="<?php echo esc_attr( $field_name ); ?>" 
                value="<?php echo esc_attr( $field['default_value'] ); ?>"
                placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
                class="fb-number-input"
                data-validation-rule="<?php echo esc_attr( $field['validation_rule'] ); ?>"
                data-auto-format="<?php echo esc_attr( $field['auto_format'] ? '1' : '0' ); ?>"
                data-field-index="<?php echo esc_attr( $index ); ?>"
                <?php echo $required_attr; ?>
                <?php echo $advanced_attrs_string; ?>
            />
        <?php endif; ?>
        <?php
    }

    /**
     * Render advanced options for number field.
     */
    public function render_advanced_options( $field ) {
        $field = wp_parse_args( $field, array(
            'min_value' => '',
            'max_value' => '',
            'step' => '',
            'validation_rule' => '',
            'auto_format' => false,
            'prefix' => '',
            'suffix' => '',
            'readonly' => false,
            'disabled' => false,
            'tooltip' => '',
            'help_text' => ''
        ) );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Min Value:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-min-value" value="<?php echo esc_attr( $field['min_value'] ); ?>" placeholder="<?php esc_attr_e( 'Minimum allowed value', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Max Value:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-max-value" value="<?php echo esc_attr( $field['max_value'] ); ?>" placeholder="<?php esc_attr_e( 'Maximum allowed value', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Step:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-step" value="<?php echo esc_attr( $field['step'] ); ?>" step="any" placeholder="<?php esc_attr_e( 'Step increment (e.g., 0.01)', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Validation Rule:', 'form-builder' ); ?></label></td>
            <td>
                <select class="fb-field-validation-rule">
                    <option value="" <?php selected( $field['validation_rule'], '' ); ?>><?php esc_html_e( 'None', 'form-builder' ); ?></option>
                    <option value="integer" <?php selected( $field['validation_rule'], 'integer' ); ?>><?php esc_html_e( 'Integer Only', 'form-builder' ); ?></option>
                    <option value="decimal" <?php selected( $field['validation_rule'], 'decimal' ); ?>><?php esc_html_e( 'Decimal (2 places)', 'form-builder' ); ?></option>
                    <option value="currency" <?php selected( $field['validation_rule'], 'currency' ); ?>><?php esc_html_e( 'Currency', 'form-builder' ); ?></option>
                    <option value="percentage" <?php selected( $field['validation_rule'], 'percentage' ); ?>><?php esc_html_e( 'Percentage', 'form-builder' ); ?></option>
                </select>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Auto Format:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-auto-format" <?php checked( $field['auto_format'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Format numbers based on validation rule', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Prefix:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-prefix" value="<?php echo esc_attr( $field['prefix'] ); ?>" placeholder="<?php esc_attr_e( '$ or ₱', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Suffix:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-suffix" value="<?php echo esc_attr( $field['suffix'] ); ?>" placeholder="<?php esc_attr_e( '% or units', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Tooltip:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-tooltip" value="<?php echo esc_attr( $field['tooltip'] ); ?>" placeholder="<?php esc_attr_e( 'Tooltip text on hover', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Help Text:', 'form-builder' ); ?></label></td>
            <td><textarea class="fb-field-help-text" rows="2" placeholder="<?php esc_attr_e( 'Help text below field', 'form-builder' ); ?>"><?php echo esc_textarea( $field['help_text'] ); ?></textarea></td>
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
    }

    /**
     * Get advanced attributes for number field.
     */
    public function get_advanced_attributes( $field ) {
        $advanced_attrs = parent::get_advanced_attributes( $field );
        
        if ( ! empty( $field['min_value'] ) ) {
            $advanced_attrs[] = 'min="' . esc_attr( $field['min_value'] ) . '"';
        }
        if ( ! empty( $field['max_value'] ) ) {
            $advanced_attrs[] = 'max="' . esc_attr( $field['max_value'] ) . '"';
        }
        if ( ! empty( $field['step'] ) ) {
            $advanced_attrs[] = 'step="' . esc_attr( $field['step'] ) . '"';
        }
        
        return $advanced_attrs;
    }

    /**
     * Sanitize type-specific properties.
     */
    protected function sanitize_type_specific_properties( $sanitized, $field ) {
        $sanitized['min_value'] = sanitize_text_field( $field['min_value'] ?? '' );
        $sanitized['max_value'] = sanitize_text_field( $field['max_value'] ?? '' );
        $sanitized['step'] = sanitize_text_field( $field['step'] ?? '' );
        $sanitized['validation_rule'] = sanitize_text_field( $field['validation_rule'] ?? '' );
        $sanitized['auto_format'] = (bool) ( $field['auto_format'] ?? false );
        $sanitized['prefix'] = sanitize_text_field( $field['prefix'] ?? '' );
        $sanitized['suffix'] = sanitize_text_field( $field['suffix'] ?? '' );
        
        return $sanitized;
    }
}