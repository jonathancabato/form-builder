<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Email field type.
 */
class Form_Builder_Field_Email extends Form_Builder_Field_Base {
    
    /**
     * Get the field type identifier.
     *
     * @return string Field type.
     */
    public function get_type() {
        return 'email';
    }
    
    /**
     * Render the email field HTML.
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
            'confirm_email' => false,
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
        
        $advanced_attrs_string = implode( ' ', $advanced_attrs );
        $required_attr = $attributes['required'] ? 'required' : '';
        
        $field_html = sprintf(
            '<input type="email" id="%s" name="%s" class="%s" value="%s" placeholder="%s" %s %s />',
            esc_attr( $attributes['id'] ),
            esc_attr( $attributes['name'] ),
            esc_attr( $attributes['class'] ),
            esc_attr( $field['default_value'] ),
            esc_attr( $attributes['placeholder'] ),
            $required_attr,
            $advanced_attrs_string
        );
        
        // Add confirm email field if enabled
        if ( ! empty( $field['confirm_email'] ) ) {
            $confirm_field_id = $attributes['id'] . '_confirm';
            $confirm_field_name = $attributes['name'] . '_confirm';
            
            $field_html .= sprintf(
                '<label for="%s" class="fb-field-label fb-confirm-email-label">%s (Confirm)%s%s</label>',
                esc_attr( $confirm_field_id ),
                esc_html( $field['label'] ),
                $field['required'] ? ' <span class="fb-required">*</span>' : '',
                ! empty( $field['tooltip'] ) ? '<span class="fb-tooltip-icon dashicons dashicons-info" data-tooltip="' . esc_attr( $field['tooltip'] ) . '"></span>' : ''
            );
            
            $field_html .= sprintf(
                '<input type="email" id="%s" name="%s" class="%s" value="" placeholder="Re-enter your email" %s %s />',
                esc_attr( $confirm_field_id ),
                esc_attr( $confirm_field_name ),
                esc_attr( $attributes['class'] ),
                $required_attr,
                $advanced_attrs_string
            );
        }
        
        return $this->render_field_wrapper( $field, $index, $field_html );
    }
    
    /**
     * Render advanced options for the email field in admin.
     *
     * @param array $field Field configuration.
     * @return void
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
        <?php
        $this->render_common_advanced_options( $field );
    }
    
    /**
     * Sanitize email field properties.
     *
     * @param array $sanitized_field Sanitized field data (by reference).
     * @param array $field Original field data.
     * @return void
     */
    public function sanitize_advanced_properties( &$sanitized_field, $field ) {
        // Sanitize email-specific properties
        if ( isset( $field['readonly'] ) ) {
            $sanitized_field['readonly'] = (bool) $field['readonly'];
        }
        if ( isset( $field['disabled'] ) ) {
            $sanitized_field['disabled'] = (bool) $field['disabled'];
        }
        if ( isset( $field['confirm_email'] ) ) {
            $sanitized_field['confirm_email'] = (bool) $field['confirm_email'];
        }
        if ( isset( $field['domain_restriction'] ) ) {
            $sanitized_field['domain_restriction'] = sanitize_text_field( $field['domain_restriction'] );
        }
        if ( isset( $field['blacklist_disposable'] ) ) {
            $sanitized_field['blacklist_disposable'] = (bool) $field['blacklist_disposable'];
        }
        if ( isset( $field['custom_regex'] ) ) {
            $sanitized_field['custom_regex'] = sanitize_text_field( $field['custom_regex'] );
        }
        
        // Sanitize common properties
        $this->sanitize_common_properties( $sanitized_field, $field );
    }
}