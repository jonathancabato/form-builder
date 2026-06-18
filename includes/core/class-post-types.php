<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Post types registration for Form Builder.
 */
class Form_Builder_Post_Types {

    /**
     * Initialize post types hooks.
     */
    public function init() {
        add_action( 'init', array( $this, 'register_post_type_forms' ) );
        add_action( 'init', array( $this, 'register_post_type_submissions' ) );
    }

    /**
     * Register a custom post type for forms.
     */
    public function register_post_type_forms() {
        $labels = array(
            'name'               => __( 'Forms', 'form-builder' ),
            'singular_name'      => __( 'Form', 'form-builder' ),
            'menu_name'          => __( 'Forms', 'form-builder' ),
            'name_admin_bar'     => __( 'Form', 'form-builder' ),
            'add_new'            => __( 'Add New', 'form-builder' ),
            'add_new_item'       => __( 'Add New Form', 'form-builder' ),
            'new_item'           => __( 'New Form', 'form-builder' ),
            'edit_item'          => __( 'Edit Form', 'form-builder' ),
            'view_item'          => __( 'View Form', 'form-builder' ),
            'all_items'          => __( 'All Forms', 'form-builder' ),
            'search_items'       => __( 'Search Forms', 'form-builder' ),
            'not_found'          => __( 'No forms found.', 'form-builder' ),
            'not_found_in_trash' => __( 'No forms found in Trash.', 'form-builder' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => 'form-builder', // Place under the plugin top-level menu
            'capability_type'    => 'post',
            'supports'           => array( 'title' ),
            'has_archive'        => false,
            'rewrite'            => false,
        );

        register_post_type( 'fb_form', $args );
    }

    /**
     * Register a custom post type for form submissions.
     */
    public function register_post_type_submissions() {
        $labels = array(
            'name'               => __( 'Submissions', 'form-builder' ),
            'singular_name'      => __( 'Form Submission', 'form-builder' ),
            'menu_name'          => __( 'Submissions', 'form-builder' ),
            'name_admin_bar'     => __( 'Form Submission', 'form-builder' ),
            'add_new'            => __( 'Add New', 'form-builder' ),
            'add_new_item'       => __( 'Add New Submission', 'form-builder' ),
            'new_item'           => __( 'New Submission', 'form-builder' ),
            'edit_item'          => __( 'View Submission', 'form-builder' ),
            'view_item'          => __( 'View Submission', 'form-builder' ),
            'all_items'          => __( 'All Submissions', 'form-builder' ),
            'search_items'       => __( 'Search Submissions', 'form-builder' ),
            'not_found'          => __( 'No submissions found.', 'form-builder' ),
            'not_found_in_trash' => __( 'No submissions found in Trash.', 'form-builder' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'show_ui'            => true,
            'show_in_menu'       => 'form-builder', // Place under the form builder menu
            'capability_type'    => 'post',
            'capabilities'       => array(
                'create_posts' => 'do_not_allow', // Prevents manual creation
            ),
            'map_meta_cap'       => true,
            'supports'           => array( 'title' ),
            'has_archive'        => false,
            'rewrite'            => false,
        );

        register_post_type( 'fb_submission', $args );
    }
}