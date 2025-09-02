<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-field-base.php';

class Form_Builder_Field_Time extends Form_Builder_Field_Base {
    protected $type = 'time';
    protected function get_type_specific_defaults() {
        return array(
            'time_format' => '24-hour',
            'min_time' => '',
            'max_time' => '',
            'time_step' => '15',
        );
    }
    public function render_input( $field, $field_id, $field_name, $required_attr, $advanced_attrs_string, $index ) {
        ?>
        <input type="time" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $field_name ); ?>" 
               value="<?php echo esc_attr( $field['default_value'] ); ?>" class="fb-time-input"
               data-time-format="<?php echo esc_attr( $field['time_format'] ); ?>"
               <?php echo $required_attr; ?> <?php echo $advanced_attrs_string; ?> />
        <?php
    }
    public function render_advanced_options( $field ) {
        ?>
        <tr><td><label><?php esc_html_e( 'Time Format:', 'form-builder' ); ?></label></td>
        <td><select class="fb-field-time-format">
        <option value="24-hour" <?php selected( $field['time_format'] ?? '24-hour', '24-hour' ); ?>>24 Hour</option>
        <option value="12-hour" <?php selected( $field['time_format'] ?? '24-hour', '12-hour' ); ?>>12 Hour</option>
        </select></td></tr>
        <?php
    }
    protected function sanitize_type_specific_properties( $sanitized, $field ) {
        $sanitized['time_format'] = sanitize_text_field( $field['time_format'] ?? '24-hour' );
        return $sanitized;
    }
}