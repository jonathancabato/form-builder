<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Meta boxes management for Form Builder.
 */
class Form_Builder_Admin_Meta_Boxes {

    /**
     * Form Builder instance for accessing methods.
     *
     * @var Form_Builder
     */
    private $form_builder;

    /**
     * Constructor.
     *
     * @param Form_Builder $form_builder Form Builder instance.
     */
    public function __construct( $form_builder ) {
        $this->form_builder = $form_builder;
    }

    /**
     * Initialize meta boxes hooks.
     */
    public function init() {
        add_action( 'add_meta_boxes', array( $this, 'add_shortcode_meta_box' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_submission_meta_boxes' ) );
    }

    /**
     * Add shortcode meta box.
     */
    public function add_shortcode_meta_box() {
        // Shortcode meta box
        add_meta_box(
            'fb_form_shortcode',
            __( 'Form Shortcode', 'form-builder' ),
            array( $this, 'render_shortcode_meta_box' ),
            'fb_form',
            'side',
            'high'
        );
        
        // Form Settings meta box
        add_meta_box(
            'fb_form_settings',
            __( 'Form Settings', 'form-builder' ),
            array( $this->form_builder, 'render_form_settings_meta_box' ),
            'fb_form',
            'side',
            'low'
        );
        
        // Form Builder meta box (main content area)
        add_meta_box(
            'fb_form_builder',
            __( 'Form Builder', 'form-builder' ),
            array( $this->form_builder, 'render_form_builder_meta_box' ),
            'fb_form',
            'normal',
            'high'
        );
    }

    /**
     * Add submission meta boxes.
     */
    public function add_submission_meta_boxes() {
        add_meta_box(
            'fb_submission_details',
            __( 'Submission Details', 'form-builder' ),
            array( $this->form_builder, 'render_submission_details_meta_box' ),
            'fb_submission',
            'normal',
            'high'
        );

        add_meta_box(
            'fb_submission_form_info',
            __( 'Form Information', 'form-builder' ),
            array( $this->form_builder, 'render_submission_form_info_meta_box' ),
            'fb_submission',
            'side',
            'high'
        );
    }

    /**
     * Render shortcode meta box.
     *
     * @param WP_Post $post Post object.
     */
    public function render_shortcode_meta_box( $post ) {
        ?>
        <p><strong><?php esc_html_e( 'Use this shortcode to display the form:', 'form-builder' ); ?></strong></p>
        <input type="text" value="[form_builder id=&quot;<?php echo esc_attr( $post->ID ); ?>&quot;]" readonly="readonly" style="width: 100%;" onclick="this.select();" />
        <p><em><?php esc_html_e( 'Copy and paste this shortcode into any post, page, or widget.', 'form-builder' ); ?></em></p>
        <?php
    }
}