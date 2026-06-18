<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Core module coordinator for Form Builder.
 */
class Form_Builder_Core {

    /**
     * Form Builder instance.
     *
     * @var Form_Builder
     */
    private $form_builder;

    /**
     * Post types instance.
     *
     * @var Form_Builder_Post_Types
     */
    private $post_types;

    /**
     * Form data instance.
     *
     * @var Form_Builder_Form_Data
     */
    private $form_data;

    /**
     * Constructor.
     *
     * @param Form_Builder $form_builder Form Builder instance.
     */
    public function __construct( $form_builder ) {
        $this->form_builder = $form_builder;
        
        // Load core modules
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/core/class-post-types.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/core/class-form-data.php';
        
        // Initialize core modules
        $this->post_types = new Form_Builder_Post_Types();
        $this->form_data = new Form_Builder_Form_Data( $form_builder );
    }

    /**
     * Initialize core functionality.
     */
    public function init() {
        $this->post_types->init();
        $this->form_data->init();
    }

    /**
     * Get post types instance.
     *
     * @return Form_Builder_Post_Types
     */
    public function get_post_types() {
        return $this->post_types;
    }

    /**
     * Get form data instance.
     *
     * @return Form_Builder_Form_Data
     */
    public function get_form_data() {
        return $this->form_data;
    }
}