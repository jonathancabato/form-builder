jQuery(document).ready(function($) {
    let disposableEmailDomains = [];
    
    // Load disposable email domains
    if (formBuilderAjax.disposableDomainsUrl) {
        $.getJSON(formBuilderAjax.disposableDomainsUrl)
            .done(function(data) {
                disposableEmailDomains = data.map(domain => domain.toLowerCase());
            })
            .fail(function() {
                console.warn('Could not load disposable email domains list');
            });
    }
    
    // Email validation function
    function validateEmailField($field, fieldData) {
        const email = $field.val().trim().toLowerCase();
        const $wrapper = $field.closest('.fb-form-field');
        let isValid = true;
        let errorMessages = [];
        
        // Remove existing error messages
        $wrapper.find('.fb-email-error').remove();
        
        if (!email) {
            return true; // Don't validate empty emails (required validation handles this)
        }
        
        // Basic email format validation
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            errorMessages.push('Please enter a valid email address');
            isValid = false;
        }
        
        if (isValid && fieldData) {
            // Domain restriction validation (blacklist)
            if (fieldData.domain_restriction && fieldData.domain_restriction.trim()) {
                const restrictedDomains = fieldData.domain_restriction.trim().toLowerCase()
                    .split(',')
                    .map(domain => domain.trim().replace('@', ''))
                    .filter(domain => domain.length > 0);
                const emailDomain = email.split('@')[1];
                
                if (restrictedDomains.includes(emailDomain)) {
                    const domainList = restrictedDomains.map(domain => '@' + domain).join(', ');
                    errorMessages.push(`Email addresses from ${domainList} are not allowed`);
                    isValid = false;
                }
            }
            
            // Disposable email validation
            if (fieldData.blacklist_disposable && disposableEmailDomains.length > 0) {
                const emailDomain = email.split('@')[1];
                
                if (disposableEmailDomains.includes(emailDomain)) {
                    errorMessages.push('Disposable email addresses are not allowed');
                    isValid = false;
                }
            }
        }
        
        // Show error messages
        if (!isValid && errorMessages.length > 0) {
            const $errorDiv = $('<div class="fb-email-error" style="color: #dc3232; font-size: 12px; margin-top: 5px;"></div>');
            $errorDiv.text(errorMessages[0]); // Show first error
            $wrapper.append($errorDiv);
        }
        
        return isValid;
    }
    
    // Email confirmation validation
    function validateEmailConfirmation($field, $confirmField) {
        const email = $field.val().trim();
        const confirmEmail = $confirmField.val().trim();
        const $wrapper = $confirmField.closest('.fb-form-field');
        
        // Remove existing error messages
        $wrapper.find('.fb-email-confirm-error').remove();
        
        if (!confirmEmail) {
            return true; // Don't validate empty confirmation (required validation handles this)
        }
        
        if (email !== confirmEmail) {
            const $errorDiv = $('<div class="fb-email-confirm-error" style="color: #dc3232; font-size: 12px; margin-top: 5px;"></div>');
            $errorDiv.text('Email addresses do not match');
            $wrapper.append($errorDiv);
            return false;
        }
        
        return true;
    }
    
    // Attach validation to email fields
    $('.form-builder-form input[type="email"]').each(function() {
        const $field = $(this);
        const $wrapper = $field.closest('.fb-form-field');
        const fieldIndex = $wrapper.data('field-index');
        
        // Get field data from form wrapper
        let fieldData = null;
        const $formWrapper = $field.closest('.form-builder-wrapper');
        if ($formWrapper.length && window.formBuilderFieldsData) {
            fieldData = window.formBuilderFieldsData[fieldIndex];
        }
        
        // Real-time validation on blur
        $field.on('blur', function() {
            validateEmailField($field, fieldData);
            
            // Check for email confirmation
            const fieldName = $field.attr('name');
            if (fieldName && !fieldName.includes('_confirm')) {
                const $confirmField = $wrapper.find('input[name="' + fieldName + '_confirm"]');
                if ($confirmField.length > 0) {
                    validateEmailConfirmation($field, $confirmField);
                }
            }
        });
        
        // Email confirmation validation
        if ($field.attr('name') && $field.attr('name').includes('_confirm')) {
            const originalFieldName = $field.attr('name').replace('_confirm', '');
            const $originalField = $wrapper.find('input[name="' + originalFieldName + '"]');
            
            if ($originalField.length > 0) {
                $field.on('blur', function() {
                    validateEmailConfirmation($originalField, $field);
                });
            }
        }
    });
    
    // Form submission validation
    $('.form-builder-form').on('submit', function(e) {
        const $form = $(this);
        let formIsValid = true;
        
        // Validate all email fields
        $form.find('input[type="email"]').each(function() {
            const $field = $(this);
            const $wrapper = $field.closest('.fb-form-field');
            const fieldIndex = $wrapper.data('field-index');
            
            // Get field data
            let fieldData = null;
            if (window.formBuilderFieldsData) {
                fieldData = window.formBuilderFieldsData[fieldIndex];
            }
            
            // Skip confirmation fields for main validation
            if ($field.attr('name') && $field.attr('name').includes('_confirm')) {
                return;
            }
            
            if (!validateEmailField($field, fieldData)) {
                formIsValid = false;
            }
            
            // Check email confirmation if exists
            const fieldName = $field.attr('name');
            if (fieldName) {
                const $confirmField = $wrapper.find('input[name="' + fieldName + '_confirm"]');
                if ($confirmField.length > 0 && !validateEmailConfirmation($field, $confirmField)) {
                    formIsValid = false;
                }
            }
        });
        
        if (!formIsValid) {
            e.preventDefault();
            
            // Scroll to first error
            const $firstError = $form.find('.fb-email-error, .fb-email-confirm-error').first();
            if ($firstError.length > 0) {
                $('html, body').animate({
                    scrollTop: $firstError.offset().top - 50
                }, 500);
            }
        }
    });
});