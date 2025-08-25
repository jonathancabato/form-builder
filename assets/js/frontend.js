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
    
    // Number field validation and auto-formatting
    function validateNumberField($field, validationRule) {
        const value = $field.val().trim();
        const $wrapper = $field.closest('.fb-form-field');
        let isValid = true;
        let errorMessage = '';
        
        // Remove existing error messages
        $wrapper.find('.fb-validation-message').remove();
        $field.removeClass('fb-validation-error');
        
        if (!value) {
            return true; // Don't validate empty fields (required validation handles this)
        }
        
        // Remove commas for parsing to handle formatted numbers like 1,000
        const numValue = parseFloat(value.replace(/,/g, ''));
        
        if (isNaN(numValue)) {
            errorMessage = 'Please enter a valid number';
            isValid = false;
        } else {
            switch (validationRule) {
                case 'positive':
                    if (numValue <= 0) {
                        errorMessage = 'Please enter a positive number';
                        isValid = false;
                    }
                    break;
                case 'negative':
                    if (numValue >= 0) {
                        errorMessage = 'Please enter a negative number';
                        isValid = false;
                    }
                    break;
                case 'integer':
                    if (numValue !== Math.floor(numValue)) {
                        errorMessage = 'Please enter a whole number (no decimals)';
                        isValid = false;
                    }
                    break;
                case 'decimal':
                    // This rule allows both integers and decimals, just checking it's a valid number
                    // Already checked above with isNaN
                    break;
            }
        }
        
        if (!isValid) {
            $field.addClass('fb-validation-error');
            const $errorSpan = $('<span class="fb-validation-message">' + errorMessage + '</span>');
            $field.after($errorSpan);
            
            // If field is in wrapper, add error class to wrapper too
            const $numberWrapper = $field.closest('.fb-number-wrapper');
            if ($numberWrapper.length > 0) {
                $numberWrapper.addClass('fb-validation-error');
            }
        } else {
            // Remove error class from wrapper if validation passes
            const $numberWrapper = $field.closest('.fb-number-wrapper');
            if ($numberWrapper.length > 0) {
                $numberWrapper.removeClass('fb-validation-error');
            }
        }
        
        return isValid;
    }
    
    function autoFormatNumber($field, validationRule) {
        const value = $field.val().trim();
        const $wrapper = $field.closest('.fb-form-field');
        
        if (!value || isNaN(parseFloat(value.replace(/,/g, '')))) {
            return;
        }
        
        const numValue = parseFloat(value.replace(/,/g, ''));
        let formattedValue = value;
        
        // Remove existing auto-format messages
        $wrapper.find('.fb-auto-format-message').remove();
        
        // Check if field has prefix/suffix for currency or percentage formatting
        const $numberWrapper = $field.closest('.fb-number-wrapper');
        const hasPrefix = $numberWrapper.find('.fb-number-prefix').length > 0;
        const hasSuffix = $numberWrapper.find('.fb-number-suffix').length > 0;
        const prefix = hasPrefix ? $numberWrapper.find('.fb-number-prefix').text() : '';
        const suffix = hasSuffix ? $numberWrapper.find('.fb-number-suffix').text() : '';
        
        switch (validationRule) {
            case 'positive':
            case 'negative':
                // Currency formatting with commas for whole numbers, or detect percentage
                if (suffix.includes('%')) {
                    // Percentage formatting
                    if (numValue % 1 !== 0) {
                        formattedValue = numValue.toFixed(2);
                    } else {
                        formattedValue = numValue.toString();
                    }
                } else if (prefix.includes('$') || prefix.includes('£') || prefix.includes('€') || prefix.includes('¥')) {
                    // Currency formatting with commas for thousands
                    if (numValue % 1 !== 0) {
                        formattedValue = numValue.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                    } else {
                        formattedValue = Math.floor(numValue).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                    }
                } else {
                    // Regular number formatting with commas for thousands
                    if (numValue % 1 !== 0) {
                        formattedValue = numValue.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                    } else {
                        formattedValue = Math.floor(numValue).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                    }
                }
                break;
            case 'decimal':
                // Format decimals with proper comma separation
                if (suffix.includes('%')) {
                    // Percentage - always show decimals
                    formattedValue = numValue.toFixed(2);
                } else {
                    // Regular decimal formatting with commas
                    formattedValue = numValue.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                }
                break;
            case 'integer':
                // Format as integer with comma separation
                formattedValue = Math.floor(numValue).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                break;
        }
        
        if (formattedValue !== value) {
            $field.val(formattedValue);
            
            // Show auto-format message briefly
            let formatType = 'Number';
            if (suffix.includes('%')) formatType = 'Percentage';
            else if (prefix.includes('$') || prefix.includes('£') || prefix.includes('€') || prefix.includes('¥')) formatType = 'Currency';
            
            const $messageSpan = $(`<span class="fb-auto-format-message">${formatType} automatically formatted</span>`);
            $field.after($messageSpan);
            
            // Remove the message after 3 seconds
            setTimeout(function() {
                $messageSpan.fadeOut(300, function() {
                    $messageSpan.remove();
                });
            }, 3000);
        }
    }
    
    // Handle number field validation and auto-formatting
    $(document).on('focusout', '.fb-number-input', function() {
        const $field = $(this);
        const validationRule = $field.data('validation-rule');
        const autoFormat = $field.data('auto-format') === '1';
        
        if (validationRule && validationRule !== '') {
            validateNumberField($field, validationRule);
            
            if (autoFormat) {
                // Only auto-format if validation passes
                if (!$field.hasClass('fb-validation-error')) {
                    autoFormatNumber($field, validationRule);
                }
            }
        }
    });
    
    // Handle number field real-time validation on input
    $(document).on('input', '.fb-number-input', function() {
        const $field = $(this);
        const validationRule = $field.data('validation-rule');
        
        // Clear previous error states immediately on input
        if ($field.hasClass('fb-validation-error')) {
            const $wrapper = $field.closest('.fb-form-field');
            $wrapper.find('.fb-validation-message').remove();
            $field.removeClass('fb-validation-error');
            
            const $numberWrapper = $field.closest('.fb-number-wrapper');
            if ($numberWrapper.length > 0) {
                $numberWrapper.removeClass('fb-validation-error');
            }
        }
    });
    
    // Form validation for number fields
    $(document).on('submit', '.form-builder-form', function(e) {
        const $form = $(this);
        let formIsValid = true;
        
        // Validate all number fields with validation rules
        $form.find('.fb-number-input').each(function() {
            const $field = $(this);
            const validationRule = $field.data('validation-rule');
            
            if (validationRule && validationRule !== '') {
                if (!validateNumberField($field, validationRule)) {
                    formIsValid = false;
                }
            }
        });
        
        if (!formIsValid) {
            e.preventDefault();
            
            // Scroll to first error
            const $firstError = $form.find('.fb-validation-message').first();
            if ($firstError.length > 0) {
                $('html, body').animate({
                    scrollTop: $firstError.offset().top - 50
                }, 500);
            }
        }
    });
});