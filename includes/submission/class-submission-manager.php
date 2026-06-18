<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Submission management for Form Builder.
 */
class Form_Builder_Submission_Manager {

    /**
     * Initialize submission management hooks.
     */
    public function init() {
        // Customize submissions list view
        add_filter( 'manage_fb_submission_posts_columns', array( $this, 'set_submission_columns' ) );
        add_action( 'manage_fb_submission_posts_custom_column', array( $this, 'submission_column_content' ), 10, 2 );
    }

    /**
     * Set custom columns for submission list view.
     *
     * @param array $columns Existing columns.
     * @return array Modified columns.
     */
    public function set_submission_columns( $columns ) {
        $columns = array(
            'cb'         => $columns['cb'],
            'title'      => __( 'Submission', 'form-builder' ),
            'form_name'  => __( 'Form', 'form-builder' ),
            'summary'    => __( 'Summary', 'form-builder' ),
            'date'       => __( 'Submitted', 'form-builder' ),
        );
        return $columns;
    }

    /**
     * Render custom column content for submissions.
     *
     * @param string $column  Column name.
     * @param int    $post_id Post ID.
     */
    public function submission_column_content( $column, $post_id ) {
        switch ( $column ) {
            case 'form_name':
                $form_id = get_post_meta( $post_id, '_fb_form_id', true );
                $form_title = get_post_meta( $post_id, '_fb_form_title', true );
                
                if ( $form_id && $form_title ) {
                    $form_post = get_post( $form_id );
                    if ( $form_post ) {
                        $edit_url = get_edit_post_link( $form_id );
                        echo '<a href="' . esc_url( $edit_url ) . '">' . esc_html( $form_title ) . '</a>';
                    } else {
                        echo esc_html( $form_title ) . ' <em>(' . esc_html__( 'Form deleted', 'form-builder' ) . ')</em>';
                    }
                } else {
                    echo '<em>' . esc_html__( 'Unknown form', 'form-builder' ) . '</em>';
                }
                break;
                
            case 'summary':
                $submission_data = get_post_meta( $post_id, '_fb_submission_data', true );
                
                if ( is_array( $submission_data ) && ! empty( $submission_data ) ) {
                    $summary_items = array();
                    $count = 0;
                    
                    foreach ( $submission_data as $label => $value ) {
                        if ( $count >= 2 ) break; // Show only first 2 fields
                        
                        if ( ! empty( $value ) ) {
                            $short_value = strlen( $value ) > 30 ? substr( $value, 0, 30 ) . '...' : $value;
                            $summary_items[] = '<strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $short_value );
                            $count++;
                        }
                    }
                    
                    if ( ! empty( $summary_items ) ) {
                        echo implode( '<br>', $summary_items );
                        
                        if ( count( $submission_data ) > 2 ) {
                            echo '<br><em>' . sprintf( esc_html__( '... and %d more fields', 'form-builder' ), count( $submission_data ) - 2 ) . '</em>';
                        }
                    } else {
                        echo '<em>' . esc_html__( 'No data', 'form-builder' ) . '</em>';
                    }
                } else {
                    echo '<em>' . esc_html__( 'No data available', 'form-builder' ) . '</em>';
                }
                break;
        }
    }
}