<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-field-base.php';

/**
 * Email field type.
 */
class Form_Builder_Field_Email extends Form_Builder_Field_Base {

    protected $type = 'email';

    /**
     * Get type-specific default properties.
     *
     * @return array
     */
    protected function get_type_specific_defaults() {
        return array(
            'confirm_email' => false,
            'domain_restriction' => '',
            'blacklist_disposable' => false,
            'custom_regex' => ''
        );
    }

    /**
     * Render the field input HTML.
     */
    public function render_input( $field, $field_id, $field_name, $required_attr, $advanced_attrs_string, $index ) {
        ?>
        <input 
            type="email" 
            id="<?php echo esc_attr( $field_id ); ?>" 
            name="<?php echo esc_attr( $field_name ); ?>" 
            value="<?php echo esc_attr( $field['default_value'] ); ?>"
            placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
            <?php echo $required_attr; ?>
            <?php echo $advanced_attrs_string; ?>
        />
        <?php
        // Render confirm email field if enabled
        if ( ! empty( $field['confirm_email'] ) ) {
            $confirm_field_id = $field_id . '_confirm';
            $confirm_field_name = $field_name . '_confirm';
            ?>
            <label for="<?php echo esc_attr( $confirm_field_id ); ?>" class="fb-field-label fb-confirm-email-label">
                <?php echo esc_html( $field['label'] ); ?> (Confirm)
                <?php if ( $field['required'] ) : ?>
                    <span class="fb-required">*</span>
                <?php endif; ?>
                <?php if ( ! empty( $field['tooltip'] ) ) : ?>
                    <span class="fb-tooltip-icon dashicons dashicons-info" data-tooltip="<?php echo esc_attr( $field['tooltip'] ); ?>"></span>
                <?php endif; ?>
            </label>
            <input 
                type="email" 
                id="<?php echo esc_attr( $confirm_field_id ); ?>" 
                name="<?php echo esc_attr( $confirm_field_name ); ?>" 
                value=""
                placeholder="Re-enter your email"
                <?php echo $required_attr; ?>
                <?php echo $advanced_attrs_string; ?>
            />
            <?php
        }
    }

    /**
     * Render advanced options for email field.
     */
    public function render_advanced_options( $field ) {
        $field = wp_parse_args( $field, array(
            'readonly' => false,
            'disabled' => false,
            'tooltip' => '',
            'help_text' => '',
            'confirm_email' => false,
            'domain_restriction' => '',
            'blacklist_disposable' => false,
            'custom_regex' => ''
        ) );
        ?>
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
            <td><label><?php esc_html_e( 'Confirm Email Field:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-confirm-email" <?php checked( $field['confirm_email'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
                <p class="description"><?php esc_html_e( 'Add a second field for re-typing email', 'form-builder' ); ?></p>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Domain Restriction:', 'form-builder' ); ?></label></td>
            <td><input type="text" class="fb-field-domain-restriction" value="<?php echo esc_attr( $field['domain_restriction'] ); ?>" placeholder="<?php esc_attr_e( '@company.com (comma separated)', 'form-builder' ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Block Disposable Emails:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-blacklist-disposable" <?php checked( $field['blacklist_disposable'] ); ?> />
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
     * Sanitize type-specific properties.
     */
    protected function sanitize_type_specific_properties( $sanitized, $field ) {
        $sanitized['confirm_email'] = (bool) ( $field['confirm_email'] ?? false );
        $sanitized['domain_restriction'] = sanitize_text_field( $field['domain_restriction'] ?? '' );
        $sanitized['blacklist_disposable'] = (bool) ( $field['blacklist_disposable'] ?? false );
        $sanitized['custom_regex'] = sanitize_text_field( $field['custom_regex'] ?? '' );
        
        return $sanitized;
    }
}