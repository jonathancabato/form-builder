<?php
/**
 * Uninstall handler for Form Builder plugin.
 *
 * This file is executed when the plugin is uninstalled via the WordPress admin.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Remove plugin options and data. Adjust keys as plugin expands.
delete_option( 'form_builder_forms' );
