<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Base class for form field types.
 */
abstract class Form_Builder_Field_Base implements Form_Builder_Field_Interface {
    
    /**
     * Generate field name for form submission.
     *
     * @param array $field Field configuration.
     * @return string Field name.
     */
    protected function generate_field_name( $field ) {
        $field_name = 'fb_field_';
        
        if ( ! empty( $field['label'] ) ) {
            $field_name .= sanitize_title( $field['label'] );
        } else {
            $field_name .= $field['type'] . '_' . time();
        }
        
        return $field_name;
    }
    
    /**
     * Generate field ID for HTML attributes.
     *
     * @param array $field Field configuration.
     * @param int   $index Field index.
     * @return string Field ID.
     */
    protected function generate_field_id( $field, $index ) {
        return 'fb_field_' . $index . '_' . sanitize_title( $field['label'] );
    }
    
    /**
     * Generate common field attributes.
     *
     * @param array $field Field configuration.
     * @param int   $index Field index.
     * @return array Field attributes.
     */
    protected function get_field_attributes( $field, $index ) {
        $field_name = $this->generate_field_name( $field );
        $field_id = $this->generate_field_id( $field, $index );
        
        return array(
            'name' => $field_name,
            'id' => $field_id,
            'class' => 'fb-input fb-' . $field['type'],
            'required' => ! empty( $field['required'] ),
            'placeholder' => ! empty( $field['placeholder'] ) ? $field['placeholder'] : '',
        );
    }
    
    /**
     * Render field wrapper with label and help text.
     *
     * @param array  $field Field configuration.
     * @param int    $index Field index.
     * @param string $field_html Inner field HTML.
     * @return string Complete field HTML.
     */
    protected function render_field_wrapper( $field, $index, $field_html ) {
        $field_id = $this->generate_field_id( $field, $index );
        $required_indicator = ! empty( $field['required'] ) ? ' <span class="fb-required">*</span>' : '';
        
        // Build field wrapper classes
        $field_classes = array( 'fb-form-field', 'fb-field-' . $field['type'] );
        if ( ! empty( $field['custom_class'] ) ) {
            $field_classes[] = esc_attr( $field['custom_class'] );
        }
        $field_class_string = implode( ' ', $field_classes );
        
        ob_start();
        ?>
        <div class="<?php echo esc_attr( $field_class_string ); ?>" data-field-index="<?php echo esc_attr( $index ); ?>">
            <?php if ( ! empty( $field['label'] ) ) : ?>
                <label for="<?php echo esc_attr( $field_id ); ?>" class="fb-field-label">
                    <?php echo esc_html( $field['label'] ); ?><?php echo $required_indicator; ?>
                    <?php if ( ! empty( $field['tooltip'] ) ) : ?>
                        <span class="fb-tooltip-wrapper">
                            <span class="fb-tooltip-icon dashicons dashicons-info" data-tooltip="<?php echo esc_attr( $field['tooltip'] ); ?>"></span>
                            <span class="fb-tooltip-bubble"><?php echo esc_html( $field['tooltip'] ); ?></span>
                        </span>
                    <?php endif; ?>
                </label>
            <?php endif; ?>
            
            <div class="fb-field-input">
                <?php echo $field_html; ?>
            </div>
            
            <?php if ( ! empty( $field['help_text'] ) ) : ?>
                <div class="fb-field-help"><?php echo esc_html( $field['help_text'] ); ?></div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render common advanced options (tooltip, help text).
     *
     * @param array $field Field configuration.
     * @return void
     */
    protected function render_common_advanced_options( $field ) {
        $field = wp_parse_args( $field, array(
            'tooltip' => '',
            'help_text' => '',
        ) );
        ?>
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
     * Sanitize common advanced properties.
     *
     * @param array $sanitized_field Sanitized field data (by reference).
     * @param array $field Original field data.
     * @return void
     */
    protected function sanitize_common_properties( &$sanitized_field, $field ) {
        if ( isset( $field['tooltip'] ) ) {
            $sanitized_field['tooltip'] = sanitize_text_field( $field['tooltip'] );
        }
        if ( isset( $field['help_text'] ) ) {
            $sanitized_field['help_text'] = sanitize_textarea_field( $field['help_text'] );
        }
    }
}