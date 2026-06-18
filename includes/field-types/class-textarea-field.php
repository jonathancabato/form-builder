<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-field-base.php';

/**
 * Textarea field type.
 */
class Form_Builder_Field_Textarea extends Form_Builder_Field_Base {

    protected $type = 'textarea';

    protected function get_type_specific_defaults() {
        return array(
            'min_length' => '',
            'max_length' => '',
            'character_counter' => false,
            'rows' => 4,
        );
    }

    public function render_input( $field, $field_id, $field_name, $required_attr, $advanced_attrs_string, $index ) {
        $rows = ! empty( $field['rows'] ) ? intval( $field['rows'] ) : 4;
        ?>
        <textarea 
            id="<?php echo esc_attr( $field_id ); ?>" 
            name="<?php echo esc_attr( $field_name ); ?>" 
            placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
            rows="<?php echo esc_attr( $rows ); ?>"
            <?php echo $required_attr; ?>
            <?php echo $advanced_attrs_string; ?>
        ><?php echo esc_textarea( $field['default_value'] ); ?></textarea>
        <?php
    }

    public function render_advanced_options( $field ) {
        $field = wp_parse_args( $field, $this->get_default_properties() );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Rows:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-rows" value="<?php echo esc_attr( $field['rows'] ); ?>" min="2" max="20" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Min Length:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-min-length" value="<?php echo esc_attr( $field['min_length'] ); ?>" min="0" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Max Length:', 'form-builder' ); ?></label></td>
            <td><input type="number" class="fb-field-max-length" value="<?php echo esc_attr( $field['max_length'] ); ?>" min="0" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Character Counter:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-character-counter" <?php checked( $field['character_counter'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <?php
    }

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

    protected function sanitize_type_specific_properties( $sanitized, $field ) {
        $sanitized['rows'] = absint( $field['rows'] ?? 4 );
        $sanitized['min_length'] = absint( $field['min_length'] ?? 0 );
        $sanitized['max_length'] = absint( $field['max_length'] ?? 0 );
        $sanitized['character_counter'] = (bool) ( $field['character_counter'] ?? false );
        
        return $sanitized;
    }
}