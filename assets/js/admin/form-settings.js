/**
 * Form settings handler for admin interface.
 */
class FormBuilderFormSettings {
    constructor() {
        this.bindEvents();
        this.initFormSettings();
    }
    
    bindEvents() {
        // Form border style toggle
        $(document).on('change', '#fb-form-border-style', (e) => {
            const $customBorderFields = $('#fb-custom-border-fields');
            if ($(e.target).val() === 'custom') {
                $customBorderFields.show();
            } else {
                $customBorderFields.hide();
            }
        });
        
        // Form settings enable/disable toggle
        $(document).on('change', 'input[name="fb_enable_form_settings"]', (e) => {
            const $settingsPanels = $('.fb-form-settings-panel:not(.fb-form-settings-enable)');
            if ($(e.target).is(':checked')) {
                $settingsPanels.show().removeClass('disabled');
            } else {
                $settingsPanels.hide().addClass('disabled');
            }
        });
        
        // Button size custom fields toggle
        $(document).on('change', '#fb-submit-button-size', (e) => {
            const $customFields = $('#fb-custom-button-size-fields');
            if ($(e.target).val() === 'custom') {
                $customFields.show();
            } else {
                $customFields.hide();
            }
        });
        
        // Reset button toggle
        $(document).on('change', 'input[name="fb_show_reset_button"]', (e) => {
            const $resetTextField = $('#fb-reset-button-text-field');
            if ($(e.target).is(':checked')) {
                $resetTextField.show();
            } else {
                $resetTextField.hide();
            }
        });
        
        // Thank you behavior toggle
        $(document).on('change', '#fb-thank-you-behavior', (e) => {
            const $messageFields = $('#fb-thank-you-message-fields');
            const $redirectFields = $('#fb-thank-you-redirect-fields');
            
            if ($(e.target).val() === 'message') {
                $messageFields.show();
                $redirectFields.hide();
            } else if ($(e.target).val() === 'redirect') {
                $messageFields.hide();
                $redirectFields.show();
            } else {
                $messageFields.hide();
                $redirectFields.hide();
            }
        });
    }
    
    initFormSettings() {
        // Initialize border style toggle on page load
        $('#fb-form-border-style').trigger('change');
        
        // Initialize thank you behavior toggle on page load
        $('#fb-thank-you-behavior').trigger('change');
        
        // Initialize button size toggle on page load
        $('#fb-submit-button-size').trigger('change');
        
        // Initialize reset button toggle on page load
        $('input[name="fb_show_reset_button"]').trigger('change');
        
        // Initialize form settings toggle on page load
        $('input[name="fb_enable_form_settings"]').trigger('change');
    }
    
    resetFormSettings() {
        // Reset all form settings to defaults
        $('#fb-thank-you-behavior').val('message').trigger('change');
        $('#fb-thank-you-message').val('Thank you! Your form has been submitted successfully.');
        $('#fb-redirect-url').val('');
        $('#fb-submit-button-text').val('Submit');
        $('input[name="fb_show_reset_button"]').prop('checked', false).trigger('change');
        $('#fb-reset-button-text').val('Reset');
        $('#fb-submit-button-size').val('medium').trigger('change');
        $('#fb-submit-button-width').val('');
        $('#fb-submit-button-height').val('');
        $('#fb-form-border-style').val('default').trigger('change');
        $('#fb-form-border-width').val('');
        $('#fb-form-border-color').val('');
        $('#fb-form-border-radius').val('');
        $('input[name="fb_enable_form_settings"]').prop('checked', true).trigger('change');
    }
}