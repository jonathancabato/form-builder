<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Frontend module coordinator for Form Builder.
 */
class Form_Builder_Frontend {

    /**
     * Form Builder instance.
     *
     * @var Form_Builder
     */
    private $form_builder;

    /**
     * Frontend assets instance.
     *
     * @var Form_Builder_Frontend_Assets
     */
    private $frontend_assets;

    /**
     * Form renderer instance.
     *
     * @var Form_Builder_Form_Renderer
     */
    private $form_renderer;

    /**
     * Constructor.
     *
     * @param Form_Builder $form_builder Form Builder instance.
     */
    public function __construct( $form_builder ) {
        $this->form_builder = $form_builder;
        
        // Load frontend modules
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/frontend/class-frontend-assets.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/frontend/class-form-renderer.php';
        
        // Initialize frontend modules
        $this->frontend_assets = new Form_Builder_Frontend_Assets();
        $this->form_renderer = new Form_Builder_Form_Renderer( $form_builder );
    }

    /**
     * Initialize frontend functionality.
     */
    public function init() {
        $this->frontend_assets->init();
        $this->form_renderer->init();
    }

    /**
     * Get frontend assets instance.
     *
     * @return Form_Builder_Frontend_Assets
     */
    public function get_frontend_assets() {
        return $this->frontend_assets;
    }

    /**
     * Get form renderer instance.
     *
     * @return Form_Builder_Form_Renderer
     */
    public function get_form_renderer() {
        return $this->form_renderer;
    }
}