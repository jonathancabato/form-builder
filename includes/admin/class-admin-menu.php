<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin menu and pages handler.
 */
class Form_Builder_Admin_Menu {
    
    /**
     * Constructor.
     */
    public function __construct() {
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
            <h1><?php esc_html_e( 'Form Builder', 'form-builder' ); ?></h1>
            <p><?php esc_html_e( 'Manage your forms using the Forms post type.', 'form-builder' ); ?></p>
            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=fb_form' ) ); ?>" class="button button-primary">
                <?php esc_html_e( 'Create New Form', 'form-builder' ); ?>
            </a>
            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=fb_form' ) ); ?>" class="button">
                <?php esc_html_e( 'View All Forms', 'form-builder' ); ?>
            </a>
            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=fb_submission' ) ); ?>" class="button">
                <?php esc_html_e( 'View Submissions', 'form-builder' ); ?>
            </a>
        </div>
        <?php
    }
}