<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Submission module coordinator for Form Builder.
 */
class Form_Builder_Submission {

    /**
     * Submission handler instance.
     *
     * @var Form_Builder_Submission_Handler
     */
    private $submission_handler;

    /**
     * Submission manager instance.
     *
     * @var Form_Builder_Submission_Manager
     */
    private $submission_manager;

    /**
     * Constructor.
     */
    public function __construct() {
        // Load submission modules
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/submission/class-submission-handler.php';
        require_once FORM_BUILDER_PLUGIN_DIR . 'includes/submission/class-submission-manager.php';
        
        // Initialize submission modules
        $this->submission_handler = new Form_Builder_Submission_Handler();
        $this->submission_manager = new Form_Builder_Submission_Manager();
    }

    /**
     * Initialize submission functionality.
     */
    public function init() {
        $this->submission_handler->init();
        $this->submission_manager->init();
    }

    /**
     * Get submission handler instance.
     *
     * @return Form_Builder_Submission_Handler
     */
    public function get_submission_handler() {
        return $this->submission_handler;
    }

    /**
     * Get submission manager instance.
     *
     * @return Form_Builder_Submission_Manager
     */
    public function get_submission_manager() {
        return $this->submission_manager;
    }
}