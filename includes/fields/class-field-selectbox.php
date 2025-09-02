<?php
// Placeholder for selectbox field type - to be implemented
class Form_Builder_Field_Selectbox extends Form_Builder_Field_Base {
    public function get_type() { return 'selectbox'; }
    public function render($field, $index) { return '<!-- selectbox field placeholder -->'; }
    public function render_advanced_options($field) { echo '<!-- selectbox advanced options placeholder -->'; }
    public function sanitize_advanced_properties(&$sanitized_field, $field) { $this->sanitize_common_properties($sanitized_field, $field); }
}
