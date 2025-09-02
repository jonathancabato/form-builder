<?php
// Placeholder for time field type - to be implemented
class Form_Builder_Field_Time extends Form_Builder_Field_Base {
    public function get_type() { return 'time'; }
    public function render($field, $index) { return '<!-- time field placeholder -->'; }
    public function render_advanced_options($field) { echo '<!-- time advanced options placeholder -->'; }
    public function sanitize_advanced_properties(&$sanitized_field, $field) { $this->sanitize_common_properties($sanitized_field, $field); }
}
