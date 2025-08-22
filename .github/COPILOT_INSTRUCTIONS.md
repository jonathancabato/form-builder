# GitHub Copilot Instructions for WordPress Form Builder Plugin

## Overview

This document provides comprehensive guidelines for AI assistants (including GitHub Copilot) working on the WordPress Form Builder plugin. Follow these instructions to ensure consistency, security, and maintainability across the codebase.

## 📁 File Organization & Structure

### New Features
- **Organize files in folders** to maintain clean project structure
- Create logical groupings based on functionality
- Use the existing folder structure as a guide:
  ```
  /assets/
    /css/         # Stylesheets
    /js/          # JavaScript files
  /docs/          # Documentation
  /includes/      # PHP classes and core functionality
  ```

### Existing Features
- **Follow the same folder structure** and naming conventions as the original code
- Maintain consistency with existing file organization
- Do not reorganize existing files without explicit requirements

## 🏷️ Naming Conventions & Prefixes

### Required Prefixes
**Always use prefixes** to avoid conflicts with other plugins or themes:

- **PHP Classes**: `Form_Builder_*` (e.g., `Form_Builder_Admin`, `Form_Builder_Frontend`)
- **Functions**: `fb_*` or `form_builder_*` (e.g., `fb_sanitize_field()`, `form_builder_init()`)
- **Database/Meta Keys**: `_fb_*` (e.g., `_fb_form_fields`, `_fb_settings`)
- **CSS Classes**: `fb-*` (e.g., `fb-form-builder`, `fb-field-card`)
- **JavaScript Objects**: `FormBuilder*` (e.g., `FormBuilderAdmin`, `FormBuilderField`)
- **WordPress Hooks**: `form_builder_*` (e.g., `form_builder_before_save`)
- **Post Types**: `fb_*` (e.g., `fb_form`)
- **Options**: `form_builder_*` (e.g., `form_builder_settings`)

### Text Domain
- Use `form-builder` as the text domain for all translatable strings
- Example: `__( 'Add New Form', 'form-builder' )`

## 📋 WordPress Coding Standards

### Follow WordPress Guidelines
- Adhere to [WordPress PHP Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/)
- Use WordPress formatting and style conventions
- Follow WordPress naming conventions for hooks, filters, and functions

### Code Structure
- Use proper indentation (tabs, not spaces)
- Include proper PHPDoc comments for classes and methods
- Follow WordPress hook naming patterns
- Use WordPress APIs instead of direct database queries when possible

### Examples
```php
/**
 * Sanitize form field data.
 *
 * @param array $field Raw field data.
 * @return array Sanitized field data.
 */
function fb_sanitize_form_field( $field ) {
    return array(
        'type'          => sanitize_text_field( $field['type'] ?? 'textbox' ),
        'label'         => sanitize_text_field( $field['label'] ?? '' ),
        'placeholder'   => sanitize_text_field( $field['placeholder'] ?? '' ),
        'required'      => (bool) ( $field['required'] ?? false ),
    );
}
```

## 📚 Documentation Requirements

### When to Document
- **Document new features only** - Do not create documentation for minor improvements or small changes
- Focus on user-facing features and significant functionality changes
- Document API changes and new developer hooks

### Documentation Location
- All documentation must be placed in the `/docs` folder
- Use descriptive filenames (e.g., `api-integration.md`, `custom-field-types.md`)
- Follow the existing documentation structure and style

### Documentation Style
- Use clear, concise language
- Include code examples where applicable
- Provide step-by-step instructions for complex features
- Include screenshots for UI features when possible

## 🔒 Security Best Practices

### Input Sanitization & Validation
**Always sanitize and validate user inputs** to prevent security vulnerabilities:

```php
// Sanitize text inputs
$field_label = sanitize_text_field( $_POST['field_label'] );

// Sanitize arrays
$field_options = array_map( 'sanitize_text_field', $_POST['field_options'] );

// Validate required fields
if ( empty( $field_label ) ) {
    wp_die( 'Field label is required.' );
}
```

### Database Security
**Always use prepared statements** for database queries to prevent SQL injection:

```php
// Use WordPress meta API (preferred)
update_post_meta( $post_id, '_fb_form_fields', $sanitized_fields );

// For custom queries, use $wpdb->prepare()
$results = $wpdb->get_results( $wpdb->prepare(
    "SELECT * FROM {$wpdb->posts} WHERE post_type = %s AND post_status = %s",
    'fb_form',
    'publish'
) );
```

### Output Escaping
**Always escape output data** to prevent XSS attacks:

```php
// Escape HTML attributes
echo '<input type="text" value="' . esc_attr( $field_value ) . '">';

// Escape HTML content
echo '<p>' . esc_html( $field_label ) . '</p>';

// Escape URLs
echo '<a href="' . esc_url( $form_url ) . '">View Form</a>';

// For complex HTML, use wp_kses()
echo wp_kses( $field_description, array(
    'strong' => array(),
    'em'     => array(),
    'br'     => array(),
) );
```

### Nonce Verification
**Always use nonce verification** for CSRF protection:

```php
// Create nonce
wp_nonce_field( 'fb_save_form_fields', 'fb_form_fields_nonce' );

// Verify nonce
if ( ! isset( $_POST['fb_form_fields_nonce'] ) || 
     ! wp_verify_nonce( $_POST['fb_form_fields_nonce'], 'fb_save_form_fields' ) ) {
    wp_die( 'Security check failed.' );
}
```

### Capability Checks
**Always verify user permissions**:

```php
// Check user capabilities
if ( ! current_user_can( 'edit_posts' ) ) {
    wp_die( 'You do not have permission to perform this action.' );
}
```

## ✅ Testing Requirements

### Write Tests for All Code
- Create unit tests for new functions and methods
- Include integration tests for complex features
- Test security measures (sanitization, validation, nonce verification)
- Ensure tests cover edge cases and error conditions

### Test Structure
- Place tests in appropriate test directories
- Follow WordPress testing conventions
- Include both positive and negative test cases
- Mock external dependencies when necessary

### Example Test
```php
/**
 * Test form field sanitization.
 */
public function test_fb_sanitize_form_field() {
    $input = array(
        'type'        => '<script>alert("xss")</script>textbox',
        'label'       => 'First Name<script>',
        'required'    => '1',
    );
    
    $expected = array(
        'type'        => 'textbox',
        'label'       => 'First Name',
        'required'    => true,
    );
    
    $result = fb_sanitize_form_field( $input );
    $this->assertEquals( $expected, $result );
}
```

## 💬 Code Comments

### When to Comment
- Explain complex logic and algorithms
- Document security considerations
- Clarify non-obvious code behavior
- Explain why specific approaches were chosen

### Comment Style
```php
/**
 * Process form field options for select/radio/checkbox fields.
 * 
 * Sanitizes each option and removes empty values to prevent
 * rendering issues in the frontend form.
 *
 * @param array $options Raw options array from user input.
 * @return array Cleaned options array.
 */
private function fb_process_field_options( $options ) {
    // Remove empty options to prevent UI issues
    $cleaned_options = array_filter( array_map( 'sanitize_text_field', $options ) );
    
    // Ensure at least one option exists for select fields
    if ( empty( $cleaned_options ) ) {
        $cleaned_options = array( __( 'Option 1', 'form-builder' ) );
    }
    
    return $cleaned_options;
}
```

## 🎯 WordPress-Specific Best Practices

### Use WordPress APIs
- Leverage WordPress functions instead of custom implementations
- Use WordPress hooks and filters for extensibility
- Follow WordPress database conventions

### Performance Considerations
- Use WordPress caching mechanisms
- Minimize database queries
- Load assets conditionally (only where needed)

### Accessibility
- Follow WCAG guidelines
- Include proper ARIA labels
- Ensure keyboard navigation support

## 🚫 What NOT to Do

- **Don't** create global variables without prefixes
- **Don't** use direct database queries without sanitization
- **Don't** output unsanitized user data
- **Don't** ignore WordPress coding standards
- **Don't** create documentation for minor changes
- **Don't** modify core WordPress files
- **Don't** use deprecated WordPress functions

## 📋 Code Review Checklist

Before submitting code, ensure:

- [ ] All functions, classes, and variables use proper prefixes
- [ ] User inputs are sanitized and validated
- [ ] Output is properly escaped
- [ ] Nonce verification is implemented for forms
- [ ] User capabilities are checked
- [ ] Code follows WordPress coding standards
- [ ] Tests are written and passing
- [ ] Documentation is updated (for features only)
- [ ] Security best practices are followed
- [ ] No deprecated WordPress functions are used

## 🔄 Continuous Improvement

These guidelines should evolve with the project. When updating:
- Maintain backward compatibility
- Document any changes to conventions
- Update existing code gradually to match new standards
- Ensure all team members are aware of updates

---

*Last updated: August 22, 2024*
*For questions about these guidelines, please open an issue in the repository.*