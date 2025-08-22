# Form Builder Frontend Settings

This document describes the new form settings functionality added to the Form Builder plugin.

## Overview

A new settings panel has been added to the form edit screen, allowing users to customize the frontend appearance of their forms without writing CSS.

## Location

The Form Settings panel appears in the sidebar (right side) when editing a form in the WordPress admin.

## Features

### Submit Button Settings
- **Button Text**: Customize the submit button text (default: "Submit")
- **Button Size**: Choose from Small, Medium, Large, or Custom sizes
- **Reset Button**: Toggle to show/hide a reset button alongside the submit button
- **Reset Button Text**: Customize the reset button text (default: "Reset")

### Form Layout Settings
- **Padding**: Set custom padding for the form container (e.g., "30px")
- **Margin**: Set custom margin for the form container (e.g., "20px 0")
- **Background Color**: Choose a custom background color using color picker
- **Box Shadow**: Toggle to enable/disable the form box shadow

### Border Settings
- **Border Width**: Set border thickness (e.g., "1px")
- **Border Style**: Choose from Solid, Dashed, Dotted, or None
- **Border Color**: Choose border color using color picker
- **Border Radius**: Set border radius for rounded corners (e.g., "8px")

### Advanced Settings
- **Field Spacing**: Control the gap between form fields (e.g., "20px")
- **Placeholder Color**: Customize placeholder text color
- **Italic Placeholder**: Toggle to make placeholder text italic

## How It Works

1. **Inheritance**: All settings inherit the current CSS styles as defaults
2. **Override Only**: Changes only apply when you specify custom values
3. **Form-Specific**: Each form can have its own unique settings
4. **Inline CSS**: Custom styles are applied as inline CSS for specificity

## Usage

1. Edit a form in the WordPress admin
2. Look for the "Form Settings" panel in the sidebar
3. Adjust any settings as desired
4. Save/Update the form
5. View the form on the frontend to see your changes

## Technical Details

- Settings are stored as post meta in `_fb_form_settings`
- CSS is generated dynamically and applied inline
- Form-specific CSS selectors ensure no conflicts between forms
- All user input is properly sanitized and escaped

## Example

When you set:
- Submit button size: "Large"
- Background color: "#f0f0f0"
- Border radius: "15px"

The form will automatically apply these styles on the frontend while maintaining all existing functionality.