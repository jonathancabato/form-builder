<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin menu management for Form Builder.
 */
class Form_Builder_Admin_Menu {

    /**
     * Initialize admin menu hooks.
     */
    public function init() {
        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
    }

    /**
     * Register admin menu.
     */
    public function register_admin_menu() {
        add_menu_page( 'Form Builder', 'Form Builder', 'manage_options', 'form-builder', array( $this, 'admin_page' ), 'dashicons-feedback', 26 );
    }

    /**
     * Render admin page.
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>Form Builder</h1>
            <p>Welcome to the Form Builder starter plugin by Jonathan Cabato.</p>
            <p>Use the <code>[form_builder id="your-id"]</code> shortcode to render a form.</p>
            <!-- Minimal UI to be extended. -->
        </div>
        <?php
    }
}