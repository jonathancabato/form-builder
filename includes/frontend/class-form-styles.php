<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Form styles generator for Form Builder.
 */
class Form_Builder_Form_Styles {

    /**
     * Generate custom CSS styles for form based on settings.
     *
     * @param array  $settings Form settings.
     * @param string $form_id  Form ID.
     * @return string Generated CSS styles.
     */
    public function generate_custom_form_styles( $settings, $form_id = '' ) {
        if ( empty( $settings ) || ( isset( $settings['enable_custom_styles'] ) && ! $settings['enable_custom_styles'] ) ) {
            return '';
        }
        
        $css = '';
        
        // Create form-specific selector if form ID is available
        $form_selector = ! empty( $form_id ) ? '.fb-form-' . esc_attr( $form_id ) : '.form-builder-form';
        
        // Form container styles
        $form_styles = array();
        
        if ( ! empty( $settings['form_padding'] ) ) {
            $form_styles[] = 'padding: ' . $this->ensure_css_unit( $settings['form_padding'] ) . ' !important;';
        }
        
        if ( ! empty( $settings['form_margin'] ) ) {
            $form_styles[] = 'margin: ' . $this->ensure_css_unit( $settings['form_margin'] ) . ' !important;';
        }
        
        if ( ! empty( $settings['form_background_color'] ) ) {
            $form_styles[] = 'background-color: ' . esc_attr( $settings['form_background_color'] ) . ' !important;';
        }
        
        if ( ! empty( $settings['form_border_width'] ) || ! empty( $settings['form_border_style'] ) || ! empty( $settings['form_border_color'] ) ) {
            $border_parts = array();
            
            if ( ! empty( $settings['form_border_width'] ) ) {
                $border_parts[] = $this->ensure_css_unit( $settings['form_border_width'] );
            }
            
            if ( ! empty( $settings['form_border_style'] ) ) {
                $border_parts[] = esc_attr( $settings['form_border_style'] );
            }
            
            if ( ! empty( $settings['form_border_color'] ) ) {
                $border_parts[] = esc_attr( $settings['form_border_color'] );
            }
            
            if ( ! empty( $border_parts ) ) {
                $form_styles[] = 'border: ' . implode( ' ', $border_parts ) . ' !important;';
            }
        }
        
        if ( ! empty( $settings['form_border_radius'] ) ) {
            $form_styles[] = 'border-radius: ' . $this->ensure_css_unit( $settings['form_border_radius'] ) . ' !important;';
        }
        
        // Box shadow
        if ( isset( $settings['form_box_shadow'] ) && $settings['form_box_shadow'] ) {
            $shadow_parts = array();
            
            $shadow_h = ! empty( $settings['form_box_shadow_horizontal'] ) ? $this->ensure_css_unit( $settings['form_box_shadow_horizontal'] ) : '0px';
            $shadow_v = ! empty( $settings['form_box_shadow_vertical'] ) ? $this->ensure_css_unit( $settings['form_box_shadow_vertical'] ) : '4px';
            $shadow_b = ! empty( $settings['form_box_shadow_blur'] ) ? $this->ensure_css_unit( $settings['form_box_shadow_blur'] ) : '8px';
            $shadow_s = ! empty( $settings['form_box_shadow_spread'] ) ? $this->ensure_css_unit( $settings['form_box_shadow_spread'] ) : '0px';
            $shadow_color = ! empty( $settings['form_box_shadow_color'] ) ? esc_attr( $settings['form_box_shadow_color'] ) : 'rgba(0, 0, 0, 0.1)';
            
            // Convert hex to rgba if opacity is set
            $shadow_opacity = isset( $settings['form_box_shadow_opacity'] ) ? floatval( $settings['form_box_shadow_opacity'] ) / 100 : 0.1;
            if ( strpos( $shadow_color, '#' ) === 0 ) {
                $shadow_color = $this->hex_to_rgba( $shadow_color, $shadow_opacity );
            }
            
            $form_styles[] = 'box-shadow: ' . implode( ' ', array( $shadow_h, $shadow_v, $shadow_b, $shadow_s, $shadow_color ) ) . ' !important;';
        }
        
        if ( ! empty( $form_styles ) ) {
            $css .= $form_selector . ' { ' . implode( ' ', $form_styles ) . ' }' . "\n";
        }
        
        // Submit button styles
        $submit_styles = array();
        $submit_selector = $form_selector . ' .fb-submit-btn';
        
        // Button size handling
        $button_size = isset( $settings['submit_button_size'] ) ? $settings['submit_button_size'] : 'medium';
        
        switch ( $button_size ) {
            case 'small':
                $submit_styles[] = 'padding: 8px 16px !important;';
                $submit_styles[] = 'font-size: 14px !important;';
                break;
            case 'large':
                $submit_styles[] = 'padding: 16px 32px !important;';
                $submit_styles[] = 'font-size: 18px !important;';
                break;
            case 'full-width':
                $submit_styles[] = 'width: 100% !important;';
                $submit_styles[] = 'padding: 12px 24px !important;';
                break;
            case 'custom':
                $custom_styles = array();
                if ( ! empty( $settings['submit_button_custom_width'] ) ) {
                    $custom_styles[] = 'width: ' . $this->ensure_css_unit( $settings['submit_button_custom_width'] ) . ' !important;';
                }
                if ( ! empty( $settings['submit_button_custom_height'] ) ) {
                    $custom_styles[] = 'height: ' . $this->ensure_css_unit( $settings['submit_button_custom_height'] ) . ' !important;';
                }
                if ( ! empty( $custom_styles ) ) {
                    $submit_styles = array_merge( $submit_styles, $custom_styles );
                }
                break;
            default:
                // Medium is the default, no need to override
                break;
        }
        
        if ( ! empty( $submit_styles ) ) {
            $css .= $submit_selector . ' { ' . implode( ' ', $submit_styles ) . ' }' . "\n";
        }
        
        return $css;
    }

    /**
     * Ensure CSS unit is present (add px if needed).
     *
     * @param string $value CSS value.
     * @return string CSS value with unit.
     */
    private function ensure_css_unit( $value ) {
        $value = trim( $value );
        
        // If value is empty or 0, return as is
        if ( empty( $value ) || $value === '0' ) {
            return $value;
        }
        
        // If value already has a unit (px, em, rem, %, etc.), return as is
        if ( preg_match( '/\d+(px|em|rem|%|vh|vw|ch|ex|cm|mm|in|pt|pc)$/', $value ) ) {
            return $value;
        }
        
        // If value is just a number, add px
        if ( is_numeric( $value ) ) {
            return $value . 'px';
        }
        
        // Return as is for other cases (like calc() values)
        return $value;
    }

    /**
     * Convert hex color to rgba.
     *
     * @param string $hex     Hex color code.
     * @param float  $opacity Opacity value (0-1).
     * @return string RGBA color string.
     */
    private function hex_to_rgba( $hex, $opacity = 1 ) {
        // Remove # if present
        $hex = str_replace( '#', '', $hex );
        
        // Handle 3-character hex codes
        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        
        // Convert to RGB
        if ( strlen( $hex ) === 6 ) {
            $r = hexdec( substr( $hex, 0, 2 ) );
            $g = hexdec( substr( $hex, 2, 2 ) );
            $b = hexdec( substr( $hex, 4, 2 ) );
            
            return "rgba($r, $g, $b, $opacity)";
        }
        
        // Fallback
        return $hex;
    }
}