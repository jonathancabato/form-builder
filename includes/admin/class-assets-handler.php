<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Assets handler for admin and frontend.
 */
class Form_Builder_Assets_Handler {
    
    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
    }
    
    /**
     * Enqueue admin assets.
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_admin_assets( $hook ) {
        // Load assets only on fb_form edit pages and plugin admin pages
        if ( ( 'post.php' === $hook || 'post-new.php' === $hook ) && get_post_type() === 'fb_form' ) {
            $version = FORM_BUILDER_VERSION;
            
            wp_enqueue_style( 'form-builder-admin', FORM_BUILDER_PLUGIN_URL . 'assets/css/admin.css', array(), $version );
            
            // Enqueue modular JavaScript files
            wp_enqueue_script( 'form-builder-field-base', FORM_BUILDER_PLUGIN_URL . 'assets/js/fields/field-base.js', array( 'jquery' ), $version, true );
            wp_enqueue_script( 'form-builder-field-textbox', FORM_BUILDER_PLUGIN_URL . 'assets/js/fields/field-textbox.js', array( 'form-builder-field-base' ), $version, true );
            wp_enqueue_script( 'form-builder-field-email', FORM_BUILDER_PLUGIN_URL . 'assets/js/fields/field-email.js', array( 'form-builder-field-base' ), $version, true );
            wp_enqueue_script( 'form-builder-field-number', FORM_BUILDER_PLUGIN_URL . 'assets/js/fields/field-number.js', array( 'form-builder-field-base' ), $version, true );
            wp_enqueue_script( 'form-builder-field-textarea', FORM_BUILDER_PLUGIN_URL . 'assets/js/fields/field-textarea.js', array( 'form-builder-field-base' ), $version, true );
            wp_enqueue_script( 'form-builder-field-manager', FORM_BUILDER_PLUGIN_URL . 'assets/js/fields/field-manager.js', array( 'form-builder-field-textbox', 'form-builder-field-email', 'form-builder-field-number', 'form-builder-field-textarea' ), $version, true );
            wp_enqueue_script( 'form-builder-form-settings', FORM_BUILDER_PLUGIN_URL . 'assets/js/admin/form-settings.js', array( 'jquery' ), $version, true );
            wp_enqueue_script( 'form-builder-field-management', FORM_BUILDER_PLUGIN_URL . 'assets/js/admin/field-management.js', array( 'form-builder-field-manager', 'jquery', 'jquery-ui-sortable' ), $version, true );
            wp_enqueue_script( 'form-builder-admin', FORM_BUILDER_PLUGIN_URL . 'assets/js/admin.js', array( 'form-builder-field-management', 'form-builder-form-settings' ), $version, true );
            
            // Localize admin script
            wp_localize_script( 'form-builder-admin', 'fbAdmin', array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce( 'fb_admin_nonce' ),
                'strings' => array(
                    'delete_field' => __( 'Are you sure you want to delete this field?', 'form-builder' ),
                    'delete_grid' => __( 'Are you sure you want to delete this grid and all its fields?', 'form-builder' ),
                    'unsaved_changes' => __( 'You have unsaved changes. Are you sure you want to leave?', 'form-builder' ),
                )
            ) );
        }
        
        // Load assets on plugin admin pages
        if ( isset( $_GET['page'] ) && $_GET['page'] === 'form-builder' ) {
            wp_enqueue_style( 'form-builder-admin', FORM_BUILDER_PLUGIN_URL . 'assets/css/admin.css', array(), FORM_BUILDER_VERSION );
        }
    }
    
    /**
     * Enqueue frontend assets.
     */
    public function enqueue_frontend_assets() {
        global $post;
        
        // Only enqueue if the page contains a form_builder shortcode or we're on a page that might have forms
        if ( $post && ( has_shortcode( $post->post_content, 'form_builder' ) || is_singular() ) ) {
            wp_enqueue_style( 'dashicons' ); // Ensure dashicons are available on frontend
            
            // Enqueue Flatpickr for date/time fields
            wp_enqueue_style( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css', array(), '4.6.13' );
            wp_enqueue_script( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js', array(), '4.6.13', true );
            
            wp_enqueue_style( 'form-builder-frontend', FORM_BUILDER_PLUGIN_URL . 'assets/css/frontend.css', array( 'dashicons', 'flatpickr' ), FORM_BUILDER_VERSION );
            
            // Enqueue frontend JavaScript
            wp_enqueue_script( 'form-builder-frontend', FORM_BUILDER_PLUGIN_URL . 'assets/js/frontend.js', array( 'jquery', 'flatpickr' ), FORM_BUILDER_VERSION, true );
            
            // Localize frontend script
            wp_localize_script( 'form-builder-frontend', 'fbFrontend', array(
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'nonce' => wp_create_nonce( 'fb_frontend_nonce' ),
                'strings' => array(
                    'required_field' => __( 'This field is required.', 'form-builder' ),
                    'invalid_email' => __( 'Please enter a valid email address.', 'form-builder' ),
                    'email_mismatch' => __( 'Email addresses do not match.', 'form-builder' ),
                    'password_mismatch' => __( 'Passwords do not match.', 'form-builder' ),
                )
            ) );
        }
    }
}