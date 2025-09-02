# Form Submission Storage

This document explains how the new form submission storage feature works in the Form Builder plugin.

## Overview

The Form Builder plugin now automatically stores all form submissions in a new custom post type called `fb_submission`. When users submit forms on your website, their data is safely stored in the WordPress database for later review.

## How It Works

### 1. Form Creation
- Create forms as usual in the WordPress admin under **Forms > Add New**
- Add fields, configure settings, and publish your form
- Copy the shortcode and place it in any post or page

### 2. Form Submission
- When a user submits a form, the plugin:
  - Validates the submission data
  - Creates a new submission entry in the database
  - Stores all field data as metadata
  - Records submission timestamp, IP address, and user agent
  - Redirects the user with a success message

### 3. Viewing Submissions
- Go to **Forms > Submissions** in the WordPress admin
- View a list of all form submissions with:
  - Submission title (includes form name and timestamp)
  - Source form name (with link to edit the form)
  - Summary of first 2 submitted fields
  - Submission date
- Click any submission to view full details

### 4. Submission Details
Each submission includes:
- **Submission Data**: All form fields and their values in a table format
- **Meta Information**: IP address, user agent, and submission timestamp
- **Form Information**: Link back to the original form

## Features

### Data Storage
- All submitted form data is stored as post metadata
- Form reference maintained (form ID and title)
- Submission metadata includes IP address and user agent
- Automatic timestamp tracking

### Admin Interface
- Submissions appear under the Forms menu
- Custom list view with helpful columns
- Detailed view with organized data display
- Link back to source form for easy management

### Security
- Nonce verification prevents unauthorized submissions
- Form validation ensures data integrity
- Sanitized input protects against malicious data
- IP address logging for security tracking

### User Experience
- Clean success message after submission
- Automatic redirect prevents duplicate submissions
- No JavaScript required - works with all browsers

## Technical Details

### Database Structure
- **Post Type**: `fb_submission`
- **Meta Fields**:
  - `_fb_form_id`: ID of the source form
  - `_fb_form_title`: Title of the source form
  - `_fb_submission_data`: Array of field labels and values
  - `_fb_submission_ip`: Submitter's IP address
  - `_fb_submission_user_agent`: Browser information

### Field Naming
- Form fields are named using the pattern: `fb_field_{sanitized_label}`
- Labels are sanitized to create consistent field names
- Special characters are removed and spaces become underscores

### Form Processing
- Forms submit via POST to the same page
- Hidden form ID field identifies the source form
- Nonce verification ensures request authenticity
- Submission data is sanitized before storage

## Compatibility

- Works with existing forms (no migration needed)
- Compatible with all field types
- Supports both legacy and new grid-based form structures
- No impact on existing form functionality

## Support

If you encounter any issues with form submissions:

1. Check that the form has a valid ID and is published
2. Verify that the submission appears in **Forms > Submissions**
3. Review the submission details for any error indicators
4. Ensure proper WordPress permissions for the `fb_submission` post type

The submission storage feature is designed to work seamlessly with existing forms and requires no additional configuration.