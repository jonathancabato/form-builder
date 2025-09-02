<?php
/**
 * Plugin Name: Form Builder
 * Plugin URI: https://github.com/jonathancabato/form-builder
 * Description: A starting point for a form builder plugin. Add forms, render via shortcode, and extend as needed.
 * Version: 0.1.0
 * Author: Jonathan Cabato
 * Author URI: https://github.com/jonathancabato
 * Text Domain: form-builder
 * Domain Path: /languages
 * License: GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

define( 'FORM_BUILDER_VERSION', '0.1.0' );
define( 'FORM_BUILDER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FORM_BUILDER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Load main class
require_once FORM_BUILDER_PLUGIN_DIR . 'includes/class-form-builder.php';

/**
 * Initialize plugin.
 */
function form_builder_init() {
    $plugin = new Form_Builder();
    $plugin->init();
}

add_action( 'plugins_loaded', 'form_builder_init' );

// Activation / Deactivation hooks
function form_builder_activate() {
    // Setup default options if needed
    if ( false === get_option( 'form_builder_forms' ) ) {
        add_option( 'form_builder_forms', array() );
    }
    // Ensure custom post type is registered so rewrite rules can be flushed if necessary.
    if ( class_exists( 'Form_Builder' ) ) {
        $fb = new Form_Builder();
        if ( method_exists( $fb, 'register_post_type_forms' ) ) {
            $fb->register_post_type_forms();
        }
        if ( method_exists( $fb, 'register_post_type_submissions' ) ) {
            $fb->register_post_type_submissions();
        }
    }
    // Flush rewrite rules to be safe (no-op if none changed).
    flush_rewrite_rules();
}

function form_builder_deactivate() {
    // Intentionally left blank; uninstall should remove data if desired.
}

register_activation_hook( __FILE__, 'form_builder_activate' );
register_deactivation_hook( __FILE__, 'form_builder_deactivate' );
