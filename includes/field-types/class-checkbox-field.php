<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-field-base.php';

class Form_Builder_Field_Checkbox extends Form_Builder_Field_Base {
    protected $type = 'checkbox';
    protected function get_type_specific_defaults() {
        return array( 'options' => array() );
    }
    public function render_input( $field, $field_id, $field_name, $required_attr, $advanced_attrs_string, $index ) {
        ?>
        <div class="fb-checkbox-group">
            <?php foreach ( $field['options'] as $i => $option ) : ?>
                <label class="fb-checkbox-option">
                    <input type="checkbox" name="<?php echo esc_attr( $field_name ); ?>[]" 
                           value="<?php echo esc_attr( $option['value'] ); ?>" 
                           id="<?php echo esc_attr( $field_id . '_' . $i ); ?>"
                           <?php echo $required_attr; ?> />
                    <span><?php echo esc_html( $option['label'] ); ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php
    }
    public function render_advanced_options( $field ) {
        ?><tr><td colspan="2"><?php esc_html_e( 'Options managed in field settings', 'form-builder' ); ?></td></tr><?php
    }
    protected function sanitize_type_specific_properties( $sanitized, $field ) {
        $sanitized['options'] = $field['options'] ?? array();
        return $sanitized;
    }
}