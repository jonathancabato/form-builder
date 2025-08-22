# Form Builder (starter)

A minimal starting point for a WordPress Form Builder plugin.

Version: 0.1.0

Author: Jonathan Cabato
GitHub: https://github.com/jonathancabato

## Features

- Plugin bootstrap with activation/uninstall hooks
- Admin menu and basic admin assets
- Shortcode: [form_builder id="your-id"] to render a placeholder form

## Installation

1. Copy the `form-builder` folder into your WordPress `wp-content/plugins/` directory.
2. Activate the plugin from the WordPress admin Plugins screen.
3. Visit the "Form Builder" admin menu to get started.

## Development

- Expand `includes/class-form-builder.php` to add form storage, field builders, and renderers.
- Remove or extend the uninstall behavior in `uninstall.php` as needed.

## License

GPLv2 or later
