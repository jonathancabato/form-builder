<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin assets management for Form Builder.
 */
class Form_Builder_Admin_Assets {

    /**
     * Initialize admin assets hooks.
     */
    public function init() {
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    /**
     * Enqueue admin assets.
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_admin_assets( $hook ) {
        // Load assets only on fb_form edit pages and plugin admin pages
        global $post_type;
        
        if ( 'fb_form' === $post_type || strpos( $hook, 'form-builder' ) !== false ) {
            $version = FORM_BUILDER_VERSION . '.' . time(); // Cache busting
            wp_enqueue_style( 'form-builder-admin', FORM_BUILDER_PLUGIN_URL . 'assets/css/admin.css', array(), $version );
            wp_enqueue_script( 'form-builder-admin', FORM_BUILDER_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable' ), $version, true );
            
            // Localize script for AJAX and translations
            wp_localize_script( 'form-builder-admin', 'fbAdmin', array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce( 'fb_admin_nonce' ),
                'strings' => array(
                    'confirm_delete' => __( 'Are you sure you want to delete this field?', 'form-builder' ),
                    'untitled_field' => __( 'Untitled Field', 'form-builder' ),
                    'add_option' => __( 'Add Option', 'form-builder' ),
                    'option_placeholder' => __( 'Option text', 'form-builder' )
                )
            ) );
        }
    }
}