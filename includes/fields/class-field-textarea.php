<?php
// Placeholder for textarea field type - to be implemented
class Form_Builder_Field_Textarea extends Form_Builder_Field_Base {
    public function get_type() { return 'textarea'; }
    public function render($field, $index) { return '<!-- textarea field placeholder -->'; }
    public function render_advanced_options($field) { echo '<!-- textarea advanced options placeholder -->'; }
    public function sanitize_advanced_properties(&$sanitized_field, $field) { $this->sanitize_common_properties($sanitized_field, $field); }
}
