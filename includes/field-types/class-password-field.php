<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-field-base.php';

/**
 * Password field type.
 */
class Form_Builder_Field_Password extends Form_Builder_Field_Base {

    protected $type = 'password';

    /**
     * Get type-specific default properties.
     */
    protected function get_type_specific_defaults() {
        return array(
            'password_strength' => false,
            'require_uppercase' => false,
            'require_lowercase' => false,
            'require_numbers' => false,
            'require_symbols' => false,
            'show_hide_toggle' => false,
            'confirm_password' => false,
            'disallow_common' => false,
            'prevent_copy_paste' => false,
            'min_length' => '',
            'max_length' => '',
        );
    }

    /**
     * Render the field input HTML.
     */
    public function render_input( $field, $field_id, $field_name, $required_attr, $advanced_attrs_string, $index ) {
        // Add password-specific classes and data attributes
        $password_classes = array( 'fb-password-input' );
        if ( ! empty( $field['password_strength'] ) ) {
            $password_classes[] = 'fb-password-strength';
        }
        if ( ! empty( $field['show_hide_toggle'] ) ) {
            $password_classes[] = 'fb-password-toggle';
        }
        $password_class_string = implode( ' ', $password_classes );
        ?>
        <div class="fb-password-wrapper" data-field-index="<?php echo esc_attr( $index ); ?>">
            <input 
                type="password" 
                id="<?php echo esc_attr( $field_id ); ?>" 
                name="<?php echo esc_attr( $field_name ); ?>" 
                value="<?php echo esc_attr( $field['default_value'] ); ?>"
                placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
                class="<?php echo esc_attr( $password_class_string ); ?>"
                data-password-strength="<?php echo esc_attr( $field['password_strength'] ? '1' : '0' ); ?>"
                data-require-uppercase="<?php echo esc_attr( $field['require_uppercase'] ? '1' : '0' ); ?>"
                data-require-lowercase="<?php echo esc_attr( $field['require_lowercase'] ? '1' : '0' ); ?>"
                data-require-numbers="<?php echo esc_attr( $field['require_numbers'] ? '1' : '0' ); ?>"
                data-require-symbols="<?php echo esc_attr( $field['require_symbols'] ? '1' : '0' ); ?>"
                data-disallow-common="<?php echo esc_attr( $field['disallow_common'] ? '1' : '0' ); ?>"
                data-prevent-copy-paste="<?php echo esc_attr( $field['prevent_copy_paste'] ? '1' : '0' ); ?>"
                <?php echo $required_attr; ?>
                <?php echo $advanced_attrs_string; ?>
            />
            <?php if ( ! empty( $field['show_hide_toggle'] ) ) : ?>
                <button type="button" class="fb-password-toggle-btn" aria-label="<?php esc_attr_e( 'Show/Hide Password', 'form-builder' ); ?>">
                    <span class="dashicons dashicons-visibility"></span>
                </button>
            <?php endif; ?>
        </div>
        
        <?php if ( ! empty( $field['password_strength'] ) ) : ?>
            <div class="fb-password-strength-meter">
                <div class="fb-password-strength-bar"></div>
                <div class="fb-password-strength-text"><?php esc_html_e( 'Password strength', 'form-builder' ); ?></div>
            </div>
        <?php endif; ?>
        
        <?php
        // Render confirm password field if enabled
        if ( ! empty( $field['confirm_password'] ) ) {
            $confirm_field_id = $field_id . '_confirm';
            $confirm_field_name = $field_name . '_confirm';
            ?>
            <label for="<?php echo esc_attr( $confirm_field_id ); ?>" class="fb-field-label fb-confirm-password-label">
                <?php echo esc_html( $field['label'] ); ?> (Confirm)
                <?php if ( $field['required'] ) : ?>
                    <span class="fb-required">*</span>
                <?php endif; ?>
            </label>
            <input 
                type="password" 
                id="<?php echo esc_attr( $confirm_field_id ); ?>" 
                name="<?php echo esc_attr( $confirm_field_name ); ?>" 
                value=""
                placeholder="Re-enter your password"
                class="fb-password-confirm"
                <?php echo $required_attr; ?>
                <?php echo $advanced_attrs_string; ?>
            />
            <?php
        }
    }

    /**
     * Render advanced options for password field.
     */
    public function render_advanced_options( $field ) {
        $field = wp_parse_args( $field, $this->get_default_properties() );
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
            <td><label><?php esc_html_e( 'Password Strength Meter:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-password-strength" <?php checked( $field['password_strength'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Show/Hide Toggle:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-show-hide-toggle" <?php checked( $field['show_hide_toggle'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Confirm Password Field:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-confirm-password" <?php checked( $field['confirm_password'] ); ?> />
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
     * Get advanced attributes for password field.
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
        $sanitized['password_strength'] = (bool) ( $field['password_strength'] ?? false );
        $sanitized['require_uppercase'] = (bool) ( $field['require_uppercase'] ?? false );
        $sanitized['require_lowercase'] = (bool) ( $field['require_lowercase'] ?? false );
        $sanitized['require_numbers'] = (bool) ( $field['require_numbers'] ?? false );
        $sanitized['require_symbols'] = (bool) ( $field['require_symbols'] ?? false );
        $sanitized['show_hide_toggle'] = (bool) ( $field['show_hide_toggle'] ?? false );
        $sanitized['confirm_password'] = (bool) ( $field['confirm_password'] ?? false );
        $sanitized['disallow_common'] = (bool) ( $field['disallow_common'] ?? false );
        $sanitized['prevent_copy_paste'] = (bool) ( $field['prevent_copy_paste'] ?? false );
        $sanitized['min_length'] = absint( $field['min_length'] ?? 0 );
        $sanitized['max_length'] = absint( $field['max_length'] ?? 0 );
        
        return $sanitized;
    }
}