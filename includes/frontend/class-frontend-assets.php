<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Frontend assets management for Form Builder.
 */
class Form_Builder_Frontend_Assets {

    /**
     * Initialize frontend assets hooks.
     */
    public function init() {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
    }

    /**
     * Enqueue frontend assets.
     */
    public function enqueue_frontend_assets() {
        // Enqueue styles and scripts on pages that have the shortcode
        if ( has_shortcode( get_post()->post_content ?? '', 'form_builder' ) ) {
            wp_enqueue_style( 'dashicons' ); // Ensure dashicons are available on frontend
            
            // Enqueue Flatpickr for custom date picker - use specific version to avoid CDN caching issues
            wp_enqueue_style( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css', array(), '4.6.13' );
            wp_enqueue_script( 'flatpickr', 'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js', array(), '4.6.13', true );
            
            wp_enqueue_style( 'form-builder-frontend', FORM_BUILDER_PLUGIN_URL . 'assets/css/frontend.css', array( 'dashicons', 'flatpickr' ), FORM_BUILDER_VERSION );
            
            // Enqueue frontend JavaScript for validation
            wp_enqueue_script( 'form-builder-frontend', FORM_BUILDER_PLUGIN_URL . 'assets/js/frontend.js', array( 'jquery', 'flatpickr' ), FORM_BUILDER_VERSION, true );
            
            // Pass disposable email domains to frontend
            wp_localize_script( 'form-builder-frontend', 'formBuilderAjax', array(
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'disposableDomainsUrl' => FORM_BUILDER_PLUGIN_URL . 'assets/js/disposable-email-domains.json'
            ) );
        }
    }
}