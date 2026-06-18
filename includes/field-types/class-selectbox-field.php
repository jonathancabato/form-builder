<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-field-base.php';

class Form_Builder_Field_Selectbox extends Form_Builder_Field_Base {
    protected $type = 'selectbox';
    protected function get_type_specific_defaults() {
        return array( 'options' => array(), 'multi_select' => false );
    }
    public function render_input( $field, $field_id, $field_name, $required_attr, $advanced_attrs_string, $index ) {
        $multiple = ! empty( $field['multi_select'] ) ? 'multiple' : '';
        $name = ! empty( $field['multi_select'] ) ? $field_name . '[]' : $field_name;
        ?>
        <select id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $name ); ?>" 
                <?php echo $multiple; ?> <?php echo $required_attr; ?> <?php echo $advanced_attrs_string; ?>>
            <?php if ( empty( $field['multi_select'] ) ) : ?>
                <option value=""><?php echo esc_html( $field['placeholder'] ?: 'Select an option' ); ?></option>
            <?php endif; ?>
            <?php foreach ( $field['options'] as $option ) : ?>
                <option value="<?php echo esc_attr( $option['value'] ); ?>"><?php echo esc_html( $option['label'] ); ?></option>
            <?php endforeach; ?>
        </select>
        <?php
    }
    public function render_advanced_options( $field ) {
        ?>
        <tr><td><label><?php esc_html_e( 'Multi Select:', 'form-builder' ); ?></label></td>
        <td><label class="fb-toggle"><input type="checkbox" class="fb-field-multi-select" <?php checked( $field['multi_select'] ?? false ); ?> />
        <span class="fb-toggle-slider"></span></label></td></tr>
        <?php
    }
    protected function sanitize_type_specific_properties( $sanitized, $field ) {
        $sanitized['options'] = $field['options'] ?? array();
        $sanitized['multi_select'] = (bool) ( $field['multi_select'] ?? false );
        return $sanitized;
    }
}