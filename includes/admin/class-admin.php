<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Main admin functionality coordinator for Form Builder.
 */
class Form_Builder_Admin {

    /**
     * Form Builder instance.
     *
     * @var Form_Builder
     */
    private $form_builder;

    /**
     * Admin menu instance.
     *
     * @var Form_Builder_Admin_Menu
     */
    private $admin_menu;

    /**
     * Admin assets instance.
     *
     * @var Form_Builder_Admin_Assets
     */
    private $admin_assets;

    /**
     * Admin meta boxes instance.
     *
     * @var Form_Builder_Admin_Meta_Boxes
     */
    private $admin_meta_boxes;

    /**
     * Constructor.
     *
     * @param Form_Builder $form_builder Form Builder instance.
     */
    public function __construct( $form_builder ) {
        $this->form_builder = $form_builder;
        
        // Load admin modules
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/admin/class-admin-menu.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/admin/class-admin-assets.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/admin/class-admin-meta-boxes.php';
        
        // Initialize admin modules
        $this->admin_menu = new Form_Builder_Admin_Menu();
        $this->admin_assets = new Form_Builder_Admin_Assets();
        $this->admin_meta_boxes = new Form_Builder_Admin_Meta_Boxes( $form_builder );
    }

    /**
     * Initialize admin functionality.
     */
    public function init() {
        // Only initialize in admin area
        if ( ! is_admin() ) {
            return;
        }

        $this->admin_menu->init();
        $this->admin_assets->init();
        $this->admin_meta_boxes->init();
    }

    /**
     * Get admin menu instance.
     *
     * @return Form_Builder_Admin_Menu
     */
    public function get_admin_menu() {
        return $this->admin_menu;
    }

    /**
     * Get admin assets instance.
     *
     * @return Form_Builder_Admin_Assets
     */
    public function get_admin_assets() {
        return $this->admin_assets;
    }

    /**
     * Get admin meta boxes instance.
     *
     * @return Form_Builder_Admin_Meta_Boxes
     */
    public function get_admin_meta_boxes() {
        return $this->admin_meta_boxes;
    }
}