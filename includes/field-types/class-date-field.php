<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once FORM_BUILDER_PLUGIN_DIR . 'includes/field-types/class-field-base.php';

/**
 * Date field type.
 */
class Form_Builder_Field_Date extends Form_Builder_Field_Base {

    protected $type = 'date';

    protected function get_type_specific_defaults() {
        return array(
            'date_format' => 'DD/MM/YYYY',
            'min_date' => '',
            'max_date' => '',
            'disable_weekends' => false,
            'disable_past_dates' => false,
            'disable_future_dates' => false,
        );
    }

    public function render_input( $field, $field_id, $field_name, $required_attr, $advanced_attrs_string, $index ) {
        ?>
        <input 
            type="date" 
            id="<?php echo esc_attr( $field_id ); ?>" 
            name="<?php echo esc_attr( $field_name ); ?>" 
            value="<?php echo esc_attr( $field['default_value'] ); ?>"
            placeholder="<?php echo esc_attr( $field['placeholder'] ); ?>"
            class="fb-date-input"
            data-date-format="<?php echo esc_attr( $field['date_format'] ); ?>"
            data-min-date="<?php echo esc_attr( $field['min_date'] ); ?>"
            data-max-date="<?php echo esc_attr( $field['max_date'] ); ?>"
            data-disable-weekends="<?php echo esc_attr( $field['disable_weekends'] ? '1' : '0' ); ?>"
            data-disable-past-dates="<?php echo esc_attr( $field['disable_past_dates'] ? '1' : '0' ); ?>"
            data-disable-future-dates="<?php echo esc_attr( $field['disable_future_dates'] ? '1' : '0' ); ?>"
            <?php echo $required_attr; ?>
            <?php echo $advanced_attrs_string; ?>
        />
        <?php
    }

    public function render_advanced_options( $field ) {
        $field = wp_parse_args( $field, $this->get_default_properties() );
        ?>
        <tr>
            <td><label><?php esc_html_e( 'Date Format:', 'form-builder' ); ?></label></td>
            <td>
                <select class="fb-field-date-format">
                    <option value="DD/MM/YYYY" <?php selected( $field['date_format'], 'DD/MM/YYYY' ); ?>>DD/MM/YYYY</option>
                    <option value="MM/DD/YYYY" <?php selected( $field['date_format'], 'MM/DD/YYYY' ); ?>>MM/DD/YYYY</option>
                    <option value="YYYY-MM-DD" <?php selected( $field['date_format'], 'YYYY-MM-DD' ); ?>>YYYY-MM-DD</option>
                </select>
            </td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Min Date:', 'form-builder' ); ?></label></td>
            <td><input type="date" class="fb-field-min-date" value="<?php echo esc_attr( $field['min_date'] ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Max Date:', 'form-builder' ); ?></label></td>
            <td><input type="date" class="fb-field-max-date" value="<?php echo esc_attr( $field['max_date'] ); ?>" /></td>
        </tr>
        <tr>
            <td><label><?php esc_html_e( 'Disable Weekends:', 'form-builder' ); ?></label></td>
            <td>
                <label class="fb-toggle">
                    <input type="checkbox" class="fb-field-disable-weekends" <?php checked( $field['disable_weekends'] ); ?> />
                    <span class="fb-toggle-slider"></span>
                </label>
            </td>
        </tr>
        <?php
    }

    protected function sanitize_type_specific_properties( $sanitized, $field ) {
        $sanitized['date_format'] = sanitize_text_field( $field['date_format'] ?? 'DD/MM/YYYY' );
        $sanitized['min_date'] = sanitize_text_field( $field['min_date'] ?? '' );
        $sanitized['max_date'] = sanitize_text_field( $field['max_date'] ?? '' );
        $sanitized['disable_weekends'] = (bool) ( $field['disable_weekends'] ?? false );
        $sanitized['disable_past_dates'] = (bool) ( $field['disable_past_dates'] ?? false );
        $sanitized['disable_future_dates'] = (bool) ( $field['disable_future_dates'] ?? false );
        
        return $sanitized;
    }
}