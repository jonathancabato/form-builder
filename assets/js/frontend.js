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
    
    // Initialize custom date pickers
    function initializeDatePickers() {
        $('.fb-date-picker').each(function() {
            const $input = $(this);
            
            // Skip if already initialized or disabled
            if ($input.data('flatpickr-initialized') || $input.prop('disabled')) {
                return;
            }
            
            const config = $input.data('date-config') || {};
            
            // Parse the config
            const dateFormat = config.format || 'YYYY-MM-DD';
            const disablePast = config.disable_past || false;
            const disableFuture = config.disable_future || false;
            const minDate = config.min_date || null;
            const maxDate = config.max_date || null;
            const relativeRule = config.relative_rule || '';
            const relativeDays = parseInt(config.relative_days) || 0;
            
            // Convert format to Flatpickr format
            let flatpickrFormat = 'Y-m-d';
            if (dateFormat === 'MM/DD/YYYY') {
                flatpickrFormat = 'm/d/Y';
            } else if (dateFormat === 'DD/MM/YYYY') {
                flatpickrFormat = 'd/m/Y';
            } else if (dateFormat === 'DD-MM-YYYY') {
                flatpickrFormat = 'd-m-Y';
            }
            
            // Build flatpickr options
            const flatpickrOptions = {
                dateFormat: flatpickrFormat,
                allowInput: true,
                clickOpens: true,
                altInput: false,
                showMonths: 1,
                static: false,
                defaultDate: $input.val() || null, // Set default date from input value
                // Add navigation for easier year selection
                enableTime: false,
                nextArrow: '&gt;',
                prevArrow: '&lt;',
                shorthandCurrentMonth: false,
                inline: false
            };
            
            // Handle date restrictions - order matters!
            const today = new Date();
            const disabledDates = [];
            
            // First set min/max dates if specified
            if (minDate && minDate.trim() !== '') {
                const parsedMinDate = new Date(minDate);
                if (!isNaN(parsedMinDate.getTime())) {
                    flatpickrOptions.minDate = parsedMinDate;
                }
            }
            
            if (maxDate && maxDate.trim() !== '') {
                const parsedMaxDate = new Date(maxDate);
                if (!isNaN(parsedMaxDate.getTime())) {
                    flatpickrOptions.maxDate = parsedMaxDate;
                }
            }
            
            // Then handle past/future restrictions (these will take precedence if more restrictive)
            if (disablePast) {
                if (!flatpickrOptions.minDate || today > flatpickrOptions.minDate) {
                    flatpickrOptions.minDate = today;
                }
            }
            
            if (disableFuture) {
                if (!flatpickrOptions.maxDate || today < flatpickrOptions.maxDate) {
                    flatpickrOptions.maxDate = today;
                }
            }
            
            // Handle relative date rules (but don't override explicit min/max dates)
            if (relativeRule && relativeRule.trim() !== '' && relativeDays > 0) {
                const targetDate = new Date();
                
                switch (relativeRule) {
                    case 'days_from_today':
                        targetDate.setDate(today.getDate() + relativeDays);
                        // Only set if no explicit dates are already set
                        if (!flatpickrOptions.minDate) {
                            flatpickrOptions.minDate = targetDate;
                        }
                        if (!flatpickrOptions.maxDate) {
                            flatpickrOptions.maxDate = targetDate;
                        }
                        break;
                    case 'days_before_today':
                        targetDate.setDate(today.getDate() - relativeDays);
                        if (!flatpickrOptions.minDate) {
                            flatpickrOptions.minDate = targetDate;
                        }
                        if (!flatpickrOptions.maxDate) {
                            flatpickrOptions.maxDate = targetDate;
                        }
                        break;
                    case 'within_days':
                        const beforeDate = new Date();
                        const afterDate = new Date();
                        beforeDate.setDate(today.getDate() - relativeDays);
                        afterDate.setDate(today.getDate() + relativeDays);
                        if (!flatpickrOptions.minDate) {
                            flatpickrOptions.minDate = beforeDate;
                        }
                        if (!flatpickrOptions.maxDate) {
                            flatpickrOptions.maxDate = afterDate;
                        }
                        break;
                }
            }
            
            // Initialize Flatpickr
            if (typeof flatpickr !== 'undefined') {
                const fp = flatpickr($input[0], flatpickrOptions);
                
                // Convert year input to dropdown after initialization
                setTimeout(function() {
                    convertYearToDropdown(fp);
                }, 100);
                
                // Mark as initialized
                $input.data('flatpickr-initialized', true);
                
                // Store flatpickr instance for calendar icon click
                $input.data('flatpickr-instance', fp);
            } else {
                console.warn('Flatpickr library not loaded');
            }
        });
    }
    
    // Initialize date pickers when DOM is ready
    initializeDatePickers();
    
    // Initialize time fields with custom time picker
    function initializeTimeFields() {
        $('.fb-time-field').each(function() {
            const $input = $(this);
            
            // Skip if already initialized or disabled
            if ($input.data('time-initialized') || $input.prop('disabled')) {
                return;
            }
            
            const $wrapper = $input.closest('.fb-time-input-wrapper');
            const $customPicker = $wrapper.find('.fb-custom-time-picker');
            
            if ($customPicker.length === 0) {
                return; // Skip if no custom picker wrapper found
            }
            
            // Get configuration from data attributes
            const config = $input.data('time-config') || {};
            
            // Initialize the custom time picker
            initCustomTimePicker($input, $wrapper, $customPicker, config);
            
            // Mark as initialized
            $input.data('time-initialized', true);
        });
    }
    
    // Initialize custom time picker
    function initCustomTimePicker($input, $wrapper, $customPicker, config) {
        const fieldId = $customPicker.data('field-id');
        const timeFormat = config.format || '24-hour';
        const autoFillCurrent = config.auto_fill_current || false;
        const timeSource = config.time_source || 'local';
        const excludeTimes = config.exclude_times_list || [];
        const minTime = config.min_time || '';
        const maxTime = config.max_time || '';
        const timeStep = parseInt(config.time_step) || 15;
        const defaultTime = config.default_time || '';
        const customTimeValue = config.custom_time_value || '';
        
        // Create dropdown container
        const $dropdown = $('<div class="fb-time-picker-dropdown"></div>');
        $wrapper.append($dropdown);
        
        // Generate time options
        generateTimeOptions($dropdown, timeFormat, timeStep, minTime, maxTime, excludeTimes);
        
        // Set initial value based on configuration
        setInitialTimeValue($input, $customPicker, config);
        
        // Update display from input value
        updateTimeDisplay($input, $customPicker, timeFormat);
        
        // Handle click on custom picker to open dropdown
        $customPicker.on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if ($customPicker.hasClass('disabled')) {
                return;
            }
            
            // Close other dropdowns
            $('.fb-time-picker-dropdown').removeClass('active');
            
            // Toggle this dropdown
            $dropdown.toggleClass('active');
            $customPicker.toggleClass('active');
            
            // Scroll to selected option
            if ($dropdown.hasClass('active')) {
                const currentValue = $input.val();
                if (currentValue) {
                    const $selectedOption = $dropdown.find('.fb-time-option[data-value="' + currentValue + '"]');
                    if ($selectedOption.length) {
                        $selectedOption.addClass('selected');
                        $dropdown.scrollTop($selectedOption.position().top - 50);
                    }
                }
            }
        });
        
        // Handle time option selection
        $dropdown.on('click', '.fb-time-option:not(.disabled)', function(e) {
            e.preventDefault();
            const selectedValue = $(this).data('value');
            
            // Update input value
            $input.val(selectedValue);
            
            // Update display
            updateTimeDisplay($input, $customPicker, timeFormat);
            
            // Close dropdown
            $dropdown.removeClass('active');
            $customPicker.removeClass('active');
            
            // Trigger change event
            $input.trigger('change');
            
            // Update selected option
            $dropdown.find('.fb-time-option').removeClass('selected');
            $(this).addClass('selected');
        });
        
        // Close dropdown when clicking outside
        $(document).on('click', function(e) {
            if (!$wrapper.is(e.target) && $wrapper.has(e.target).length === 0) {
                $dropdown.removeClass('active');
                $customPicker.removeClass('active');
            }
        });
        
        // Handle keyboard navigation
        $customPicker.on('keydown', function(e) {
            if ($customPicker.hasClass('disabled')) {
                return;
            }
            
            if (e.keyCode === 13 || e.keyCode === 32) { // Enter or Space
                e.preventDefault();
                $customPicker.click();
            } else if (e.keyCode === 27) { // Escape
                $dropdown.removeClass('active');
                $customPicker.removeClass('active');
            }
        });
        
        // Make custom picker focusable
        $customPicker.attr('tabindex', '0');
        
        // Handle form validation
        $input.on('invalid', function() {
            $wrapper.closest('.fb-form-field').addClass('error');
        });
        
        $input.on('input change', function() {
            $wrapper.closest('.fb-form-field').removeClass('error');
            validateTimeField($input);
        });
    }
    
    // Generate time options for dropdown
    function generateTimeOptions($dropdown, timeFormat, timeStep, minTime, maxTime, excludeTimes) {
        $dropdown.empty();
        
        const is24Hour = timeFormat === '24-hour';
        const startHour = 0;
        const endHour = 23;
        
        // Convert min/max times to minutes for comparison
        const minMinutes = minTime ? timeToMinutes(minTime) : 0;
        const maxMinutes = maxTime ? timeToMinutes(maxTime) : 24 * 60 - 1;
        
        for (let hour = startHour; hour <= endHour; hour++) {
            for (let minute = 0; minute < 60; minute += timeStep) {
                const totalMinutes = hour * 60 + minute;
                
                // Check if time is within min/max range
                if (totalMinutes < minMinutes || totalMinutes > maxMinutes) {
                    continue;
                }
                
                const timeValue = String(hour).padStart(2, '0') + ':' + String(minute).padStart(2, '0');
                const displayTime = formatTimeForDisplay(timeValue, timeFormat);
                
                // Check if time is excluded
                const isExcluded = isTimeExcluded(timeValue, excludeTimes);
                
                const $option = $('<div class="fb-time-option' + (isExcluded ? ' disabled' : '') + '">')
                    .attr('data-value', timeValue)
                    .text(displayTime);
                
                $dropdown.append($option);
            }
        }
    }
    
    // Set initial time value based on configuration
    function setInitialTimeValue($input, $customPicker, config) {
        let initialValue = $input.val();
        
        if (!initialValue) {
            if (config.auto_fill_current) {
                if (config.time_source === 'local') {
                    // Use local browser time
                    const now = new Date();
                    const hours = String(now.getHours()).padStart(2, '0');
                    const minutes = String(now.getMinutes()).padStart(2, '0');
                    initialValue = `${hours}:${minutes}`;
                } else {
                    // Server time is already set in PHP for server source
                    initialValue = $input.val();
                }
            } else if (config.default_time === 'current') {
                const now = new Date();
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                initialValue = `${hours}:${minutes}`;
            } else if (config.default_time === 'opening_hours') {
                initialValue = '09:00';
            } else if (config.default_time === 'custom' && config.custom_time_value) {
                initialValue = config.custom_time_value;
            }
            
            if (initialValue) {
                $input.val(initialValue);
            }
        }
    }
    
    // Update time display in custom picker
    function updateTimeDisplay($input, $customPicker, timeFormat) {
        const timeValue = $input.val();
        const $hoursSpan = $customPicker.find('.fb-time-hours');
        const $minutesSpan = $customPicker.find('.fb-time-minutes');
        const $periodSpan = $customPicker.find('.fb-time-period');
        
        if (!timeValue || timeValue === '') {
            $hoursSpan.text('--');
            $minutesSpan.text('--');
            $periodSpan.text('AM');
            return;
        }
        
        const [hours, minutes] = timeValue.split(':').map(Number);
        
        if (timeFormat === '12-hour') {
            let displayHours = hours;
            let period = 'AM';
            
            if (hours === 0) {
                displayHours = 12;
            } else if (hours > 12) {
                displayHours = hours - 12;
                period = 'PM';
            } else if (hours === 12) {
                period = 'PM';
            }
            
            $hoursSpan.text(String(displayHours));
            $minutesSpan.text(String(minutes).padStart(2, '0'));
            $periodSpan.text(period).show();
        } else {
            $hoursSpan.text(String(hours).padStart(2, '0'));
            $minutesSpan.text(String(minutes).padStart(2, '0'));
            $periodSpan.hide();
        }
    }
    
    // Format time for display in dropdown
    function formatTimeForDisplay(timeValue, timeFormat) {
        const [hours, minutes] = timeValue.split(':').map(Number);
        
        if (timeFormat === '12-hour') {
            let displayHours = hours;
            let period = 'AM';
            
            if (hours === 0) {
                displayHours = 12;
            } else if (hours > 12) {
                displayHours = hours - 12;
                period = 'PM';
            } else if (hours === 12) {
                period = 'PM';
            }
            
            return `${displayHours}:${String(minutes).padStart(2, '0')} ${period}`;
        } else {
            return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}`;
        }
    }
    
    // Check if time is excluded
    function isTimeExcluded(timeValue, excludeTimes) {
        if (!excludeTimes || excludeTimes.length === 0) {
            return false;
        }
        
        const timeMinutes = timeToMinutes(timeValue);
        
        for (const excludeRange of excludeTimes) {
            if (excludeRange.from && excludeRange.to) {
                const fromMinutes = timeToMinutes(excludeRange.from);
                const toMinutes = timeToMinutes(excludeRange.to);
                
                // Check for overnight range (e.g., 23:30 to 03:00)
                if (toMinutes < fromMinutes) {
                    // Overnight range: time is excluded if it's after 'from' OR before 'to'
                    if (timeMinutes >= fromMinutes || timeMinutes <= toMinutes) {
                        return true;
                    }
                } else {
                    // Normal range: time is excluded if it's between 'from' and 'to'
                    if (timeMinutes >= fromMinutes && timeMinutes <= toMinutes) {
                        return true;
                    }
                }
            } else if (excludeRange.from && !excludeRange.to) {
                // Single excluded time
                if (timeValue === excludeRange.from) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    // Convert time string to minutes since midnight
    function timeToMinutes(timeStr) {
        if (!timeStr) return 0;
        
        const parts = timeStr.split(':');
        if (parts.length !== 2) return 0;
        
        const hours = parseInt(parts[0]);
        const minutes = parseInt(parts[1]);
        
        if (isNaN(hours) || isNaN(minutes)) return 0;
        
        return hours * 60 + minutes;
    }
    
    // Time field validation function
    function validateTimeField($field) {
        const timeValue = $field.val();
        const config = $field.data('time-config') || {};
        const excludeTimes = config.exclude_times_list || [];
        const $wrapper = $field.closest('.fb-form-field');
        
        // Remove existing error messages
        $wrapper.find('.fb-time-error').remove();
        
        if (!timeValue || excludeTimes.length === 0) {
            return true;
        }
        
        // Check if time is excluded
        if (isTimeExcluded(timeValue, excludeTimes)) {
            const excludeRange = excludeTimes.find(range => {
                if (range.from && range.to) {
                    const timeMinutes = timeToMinutes(timeValue);
                    const fromMinutes = timeToMinutes(range.from);
                    const toMinutes = timeToMinutes(range.to);
                    return timeMinutes >= fromMinutes && timeMinutes <= toMinutes;
                } else if (range.from && !range.to) {
                    return timeValue === range.from;
                }
                return false;
            });
            
            let errorMessage = `Time ${timeValue} is not available.`;
            if (excludeRange && excludeRange.label) {
                errorMessage = `Time ${timeValue} is not available (${excludeRange.label}).`;
            } else if (excludeRange && excludeRange.from && excludeRange.to) {
                errorMessage = `Time ${timeValue} is not available during ${excludeRange.from} - ${excludeRange.to}.`;
            }
            
            showTimeError($wrapper, errorMessage);
            return false;
        }
        
        return true;
    }
    
    // Show time error message
    function showTimeError($wrapper, message) {
        const $errorMsg = $('<div class="fb-time-error fb-error-message">' + message + '</div>');
        $wrapper.append($errorMsg);
    }
    
    // Initialize time fields when DOM is ready
    initializeTimeFields();
    
    // Apply disabled class to wrapper for disabled date inputs (for better CSS support)
    $('.fb-date-picker:disabled').closest('.fb-date-input-wrapper').addClass('disabled');
    
    // Handle calendar icon clicks
    $(document).on('click', '.fb-date-icon', function() {
        const $input = $(this).siblings('.fb-date-picker');
        
        // Don't open if disabled
        if ($input.prop('disabled')) {
            return false;
        }
        
        const fp = $input.data('flatpickr-instance');
        if (fp) {
            fp.open();
        }
    });
    
    // Re-initialize date pickers and time fields when new content is added (for AJAX-loaded content)
    $(document).on('DOMNodeInserted', function(e) {
        if ($(e.target).find('.fb-date-picker').length || $(e.target).hasClass('fb-date-picker')) {
            setTimeout(initializeDatePickers, 100);
        }
        if ($(e.target).find('.fb-time-field').length || $(e.target).hasClass('fb-time-field')) {
            setTimeout(initializeTimeFields, 100);
        }
    });
    
    // Function to convert year input to dropdown
    function convertYearToDropdown(instance) {
        if (!instance || !instance.calendarContainer) return;
        
        const yearInput = instance.calendarContainer.querySelector('.cur-year');
        const numInputWrapper = instance.calendarContainer.querySelector('.numInputWrapper');
        
        if (yearInput && numInputWrapper && !numInputWrapper.dataset.converted) {
            const currentYear = parseInt(yearInput.value) || new Date().getFullYear();
            
            // Determine year range based on min/max dates
            const currentDateYear = new Date().getFullYear();
            let minYear = currentDateYear - 100; // Default to 100 years back
            let maxYear = currentDateYear + 15; // Limit to 15 years ahead
            
            if (instance.config.minDate) {
                minYear = Math.max(minYear, instance.config.minDate.getFullYear());
            }
            if (instance.config.maxDate) {
                maxYear = Math.min(maxYear, instance.config.maxDate.getFullYear());
            }
            
            // Create year dropdown
            const yearSelect = document.createElement('select');
            yearSelect.className = 'flatpickr-monthDropdown-months flatpickr-yearDropdown';
            yearSelect.setAttribute('aria-label', 'Year');
            yearSelect.setAttribute('tabindex', '-1');
            
            // Populate year options
            for (let year = minYear; year <= maxYear; year++) {
                const option = document.createElement('option');
                option.className = 'flatpickr-monthDropdown-month';
                option.value = year;
                option.textContent = year;
                option.setAttribute('tabindex', '-1');
                
                if (year === currentYear) {
                    option.selected = true;
                }
                
                yearSelect.appendChild(option);
            }
            
            // Handle year selection change
            yearSelect.addEventListener('change', function() {
                const selectedYear = parseInt(this.value);
                if (instance.changeYear) {
                    instance.changeYear(selectedYear);
                } else {
                    // Fallback method
                    const currentDate = instance.selectedDates[0] || new Date();
                    currentDate.setFullYear(selectedYear);
                    instance.setDate(currentDate, false);
                }
            });
            
            // Replace the numInputWrapper with the select
            numInputWrapper.style.display = 'none';
            numInputWrapper.parentNode.insertBefore(yearSelect, numInputWrapper.nextSibling);
            
            // Mark as converted to prevent re-conversion
            numInputWrapper.dataset.converted = 'true';
        }
    }
    
    // Also re-initialize on form updates (if needed)
    $(document).on('fb-form-updated', function() {
        setTimeout(initializeDatePickers, 100);
        setTimeout(initializeTimeFields, 100);
    });
    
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

    // Password validation function
    function validatePasswordField($field, fieldData) {
        const password = $field.val();
        const $wrapper = $field.closest('.fb-form-field');
        let isValid = true;
        let errorMessages = [];

        // Remove existing error messages
        $wrapper.find('.fb-password-error').remove();

        if (!password) {
            return true; // Don't validate empty passwords (required validation handles this)
        }

        if (fieldData) {
            // Validation rules
            if (fieldData.require_uppercase && !/[A-Z]/.test(password)) {
                errorMessages.push('Password must contain at least one uppercase letter');
                isValid = false;
            }

            if (fieldData.require_lowercase && !/[a-z]/.test(password)) {
                errorMessages.push('Password must contain at least one lowercase letter');
                isValid = false;
            }

            if (fieldData.require_numbers && !/\d/.test(password)) {
                errorMessages.push('Password must contain at least one number');
                isValid = false;
            }

            if (fieldData.require_symbols && !/[^A-Za-z0-9]/.test(password)) {
                errorMessages.push('Password must contain at least one symbol');
                isValid = false;
            }

            // Check against common passwords
            if (fieldData.disallow_common) {
                const commonPasswords = [
                    'password', '123456', '123456789', 'qwerty', 'abc123', 'password123',
                    'admin', 'letmein', 'welcome', 'monkey', '1234567890', 'qwertyuiop',
                    'password1', '123123', '1234567', 'iloveyou', 'welcome123', 'admin123'
                ];
                
                if (commonPasswords.includes(password.toLowerCase())) {
                    errorMessages.push('This password is too common. Please choose a stronger password');
                    isValid = false;
                }
            }
        }

        // Show error messages
        if (!isValid && errorMessages.length > 0) {
            const $errorDiv = $('<div class="fb-password-error" style="color: #dc3232; font-size: 12px; margin-top: 5px;"></div>');
            $errorDiv.text(errorMessages[0]); // Show first error
            $wrapper.append($errorDiv);
        }

        return isValid;
    }

    // Password confirmation validation
    function validatePasswordConfirmation($field, $confirmField) {
        const password = $field.val();
        const confirmPassword = $confirmField.val();
        const $wrapper = $confirmField.closest('.fb-form-field');

        // Remove existing error messages
        $wrapper.find('.fb-password-confirm-error').remove();

        if (!confirmPassword) {
            return true; // Don't validate empty confirmation (required validation handles this)
        }

        if (password !== confirmPassword) {
            const $errorDiv = $('<div class="fb-password-confirm-error" style="color: #dc3232; font-size: 12px; margin-top: 5px;"></div>');
            $errorDiv.text('Passwords do not match');
            $wrapper.append($errorDiv);
            return false;
        }

        return true;
    }

    // Password strength meter
    function updatePasswordStrength($field, fieldData) {
        if (!fieldData.password_strength) return;

        const password = $field.val();
        const $wrapper = $field.closest('.fb-form-field');
        let $strengthMeter = $wrapper.find('.fb-password-strength-meter');

        if ($strengthMeter.length === 0) {
            $strengthMeter = $('<div class="fb-password-strength-meter" style="margin-top: 5px;"><div class="fb-strength-bar" style="height: 4px; border-radius: 2px; background: #e0e0e0; overflow: hidden;"><div class="fb-strength-fill" style="height: 100%; transition: all 0.3s ease;"></div></div><div class="fb-strength-text" style="font-size: 12px; margin-top: 2px;"></div></div>');
            $wrapper.append($strengthMeter);
        }

        const $strengthFill = $strengthMeter.find('.fb-strength-fill');
        const $strengthText = $strengthMeter.find('.fb-strength-text');

        if (!password) {
            $strengthMeter.hide();
            return;
        }

        $strengthMeter.show();

        // Calculate strength score
        let score = 0;
        let feedback = '';

        if (password.length >= 8) score++;
        if (password.length >= 12) score++;
        if (/[a-z]/.test(password)) score++;
        if (/[A-Z]/.test(password)) score++;
        if (/\d/.test(password)) score++;
        if (/[^A-Za-z0-9]/.test(password)) score++;

        // Set strength level and styling
        if (score < 3) {
            $strengthFill.css({
                'width': '33%',
                'background-color': '#dc3232'
            });
            $strengthText.text('Weak').css('color', '#dc3232');
        } else if (score < 5) {
            $strengthFill.css({
                'width': '66%',
                'background-color': '#ffb900'
            });
            $strengthText.text('Medium').css('color', '#ffb900');
        } else {
            $strengthFill.css({
                'width': '100%',
                'background-color': '#46b450'
            });
            $strengthText.text('Strong').css('color', '#46b450');
        }
    }

    // Show/Hide password toggle
    function addPasswordToggle($field, fieldData) {
        if (!fieldData.show_hide_toggle) return;

        const $wrapper = $field.closest('.fb-form-field');
        let $toggleButton = $wrapper.find('.fb-password-toggle');

        if ($toggleButton.length === 0) {
            $toggleButton = $('<button type="button" class="fb-password-toggle" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; font-size: 14px; color: #666;">👁</button>');
            
            // Make the input wrapper relative positioned
            const $inputWrapper = $field.parent();
            $inputWrapper.css('position', 'relative');
            $inputWrapper.append($toggleButton);

            $toggleButton.on('click', function(e) {
                e.preventDefault();
                const currentType = $field.attr('type');
                if (currentType === 'password') {
                    $field.attr('type', 'text');
                    $toggleButton.text('🙈');
                } else {
                    $field.attr('type', 'password');
                    $toggleButton.text('👁');
                }
            });
        }
    }

    // Prevent copy/paste functionality
    function preventCopyPaste($field, fieldData) {
        if (!fieldData.prevent_copy_paste) return;

        $field.on('copy paste cut', function(e) {
            e.preventDefault();
            return false;
        });

        // Also prevent context menu
        $field.on('contextmenu', function(e) {
            e.preventDefault();
            return false;
        });
    }

    // Initialize password fields
    $('.form-builder-form input[type="password"]').each(function() {
        const $field = $(this);
        const $wrapper = $field.closest('.fb-form-field');
        const fieldIndex = $wrapper.data('field-index');

        if (typeof window.formBuilderFieldsData !== 'undefined' && window.formBuilderFieldsData[fieldIndex]) {
            const fieldData = window.formBuilderFieldsData[fieldIndex];

            // Add password features
            addPasswordToggle($field, fieldData);
            preventCopyPaste($field, fieldData);

            // Set up validation on input
            $field.on('input', function() {
                validatePasswordField($field, fieldData);
                updatePasswordStrength($field, fieldData);
            });

            // Set up confirmation validation if confirm field exists
            const confirmFieldName = $field.attr('name') + '_confirm';
            const $confirmField = $('.form-builder-form').find(`input[name="${confirmFieldName}"]`);
            
            if ($confirmField.length > 0) {
                $confirmField.on('input', function() {
                    validatePasswordConfirmation($field, $confirmField);
                });
                
                // Also validate confirmation when main password changes
                $field.on('input', function() {
                    if ($confirmField.val()) {
                        validatePasswordConfirmation($field, $confirmField);
                    }
                });
            }

            // Initialize strength meter on page load if field has value
            if ($field.val()) {
                updatePasswordStrength($field, fieldData);
            }
        }
    });

    // Add password validation to form submission
    $('.form-builder-form').on('submit', function(e) {
        let passwordValid = true;

        $(this).find('input[type="password"]').each(function() {
            const $field = $(this);
            const $wrapper = $field.closest('.fb-form-field');
            const fieldIndex = $wrapper.data('field-index');

            if (typeof window.formBuilderFieldsData !== 'undefined' && window.formBuilderFieldsData[fieldIndex]) {
                const fieldData = window.formBuilderFieldsData[fieldIndex];
                
                if (!validatePasswordField($field, fieldData)) {
                    passwordValid = false;
                }

                // Validate confirmation if exists
                const confirmFieldName = $field.attr('name') + '_confirm';
                const $confirmField = $('.form-builder-form').find(`input[name="${confirmFieldName}"]`);
                
                if ($confirmField.length > 0 && !validatePasswordConfirmation($field, $confirmField)) {
                    passwordValid = false;
                }
            }
        });

        if (!passwordValid) {
            e.preventDefault();
        }
    });

    // Textarea validation function
    function validateTextareaField($field) {
        const value = $field.val();
        const $wrapper = $field.closest('.fb-form-field');
        const validationRule = $field.data('validation-rule');
        const customRegex = $field.data('custom-regex');
        let isValid = true;
        let errorMessage = '';
        
        // Remove existing error messages
        $wrapper.find('.fb-textarea-error').remove();
        $field.removeClass('fb-validation-error');
        
        if (!value.trim()) {
            return true; // Don't validate empty fields (required validation handles this)
        }
        
        if (validationRule && validationRule.trim() !== '') {
            switch (validationRule.trim()) {
                case 'no_links':
                    // Check for URLs/links (http, https, www, or typical link patterns)
                    const urlPattern = /(https?:\/\/[^\s]+|www\.[^\s]+|[^\s]+\.[^\s]{2,})/gi;
                    if (urlPattern.test(value)) {
                        errorMessage = 'Links are not allowed in this field';
                        isValid = false;
                    }
                    break;
                case 'letters_only':
                case 'alpha': // Backward compatibility
                    if (!/^[a-zA-Z\s]*$/.test(value)) {
                        errorMessage = 'Only letters and spaces are allowed';
                        isValid = false;
                    }
                    break;
                case 'alphanumeric':
                    if (!/^[a-zA-Z0-9\s]*$/.test(value)) {
                        errorMessage = 'Only letters, numbers, and spaces are allowed';
                        isValid = false;
                    }
                    break;
                case 'no_html':
                    // More comprehensive HTML detection - checks for any HTML tags
                    if (/<[^>]*>/g.test(value)) {
                        errorMessage = 'HTML tags are not allowed';
                        isValid = false;
                    }
                    break;
                case 'custom_regex':
                    if (customRegex && customRegex.trim() !== '') {
                        try {
                            const regex = new RegExp(customRegex.trim());
                            if (!regex.test(value)) {
                                errorMessage = 'Input does not match the required format';
                                isValid = false;
                            }
                        } catch (e) {
                            errorMessage = 'Invalid validation pattern';
                            isValid = false;
                        }
                    }
                    break;
            }
        }
        
        if (!isValid) {
            $field.addClass('fb-validation-error');
            const $errorDiv = $('<div class="fb-textarea-error" style="color: #dc3232; font-size: 12px; margin-top: 5px;"></div>');
            $errorDiv.text(errorMessage);
            $wrapper.append($errorDiv);
        }
        
        return isValid;
    }
    
    // Handle textarea field validation
    $(document).on('blur', 'textarea', function() {
        const $field = $(this);
        const validationRule = $field.data('validation-rule');
        
        // Only validate if there's actually a validation rule set
        if (validationRule && validationRule.trim() !== '') {
            validateTextareaField($field);
        }
    });
    
    // Clear validation errors on input
    $(document).on('input', 'textarea', function() {
        const $field = $(this);
        if ($field.hasClass('fb-validation-error')) {
            const $wrapper = $field.closest('.fb-form-field');
            $wrapper.find('.fb-textarea-error').remove();
            $field.removeClass('fb-validation-error');
        }
    });
    
    // Form validation for textarea fields
    $(document).on('submit', '.form-builder-form', function(e) {
        const $form = $(this);
        let textareaValid = true;
        
        // Validate all textarea fields with validation rules
        $form.find('textarea').each(function() {
            const $field = $(this);
            const validationRule = $field.data('validation-rule');
            
            if (validationRule && validationRule.trim() !== '') {
                if (!validateTextareaField($field)) {
                    textareaValid = false;
                }
            }
        });
        
        if (!textareaValid) {
            e.preventDefault();
            
            // Scroll to first error
            const $firstError = $form.find('.fb-textarea-error').first();
            if ($firstError.length > 0) {
                $('html, body').animate({
                    scrollTop: $firstError.offset().top - 50
                }, 500);
            }
        }
    });
    
    // Initialize custom selectboxes
    function initializeCustomSelectboxes() {
        $('.fb-custom-selectbox').each(function() {
            const $selectbox = $(this);
            
            // Skip if already initialized
            if ($selectbox.data('fb-selectbox-initialized')) {
                return;
            }
            
            const config = $selectbox.data('config') || {};
            const fieldId = $selectbox.data('field-id');
            const $hiddenInput = $('#' + fieldId);
            const $trigger = $selectbox.find('.fb-selectbox-trigger');
            const $dropdown = $selectbox.find('.fb-selectbox-dropdown');
            const $placeholder = $selectbox.find('.fb-selectbox-placeholder');
            const $selectedItems = $selectbox.find('.fb-selectbox-selected-items');
            const $searchInput = $selectbox.find('.fb-selectbox-search-input');
            const $options = $selectbox.find('.fb-selectbox-option');
            
            let selectedValues = [];
            let isOpen = false;
            
            // Parse initial values
            const initialValue = $hiddenInput.val();
            if (initialValue) {
                selectedValues = initialValue.split(',').filter(val => val.trim() !== '');
            }
            
            // Update display
            function updateDisplay() {
                $selectedItems.empty();
                
                if (selectedValues.length === 0) {
                    $placeholder.show();
                } else {
                    $placeholder.hide();
                    
                    selectedValues.forEach(value => {
                        if (config.multi_select) {
                            // Multi-select: show as tags
                            const $tag = $(`
                                <div class="fb-selectbox-selected-item">
                                    <span>${escapeHtml(value)}</span>
                                    <span class="fb-remove-item dashicons dashicons-no-alt"></span>
                                </div>
                            `);
                            // Set the data-value attribute directly to avoid any escaping issues
                            $tag.find('.fb-remove-item').attr('data-value', value);
                            $selectedItems.append($tag);
                        } else {
                            // Single select: show as text
                            $selectedItems.text(value);
                            return; // Only show first value for single select
                        }
                    });
                }
                
                // Update hidden input
                if (config.multi_select) {
                    // For multi-select, update the hidden input name to include []
                    const inputName = $hiddenInput.attr('name');
                    if (!inputName.endsWith('[]')) {
                        $hiddenInput.attr('name', inputName + '[]');
                    }
                    
                    // Create multiple hidden inputs for multi-select
                    $hiddenInput.siblings('input[type="hidden"][name*="[]"]').remove();
                    selectedValues.forEach(value => {
                        const $multiInput = $hiddenInput.clone();
                        $multiInput.val(value);
                        $multiInput.insertAfter($hiddenInput);
                    });
                    
                    // Keep the main input with a value for required validation
                    // Use comma-separated values or first value for validation
                    $hiddenInput.val(selectedValues.length > 0 ? selectedValues.join(',') : '');
                } else {
                    $hiddenInput.val(selectedValues[0] || '');
                }
                
                // Trigger validation events
                $hiddenInput.trigger('change').trigger('input');
                
                // Update option states
                $options.each(function() {
                    const $option = $(this);
                    const optionValue = $option.data('value');
                    const isSelected = selectedValues.includes(optionValue);
                    
                    $option.toggleClass('selected', isSelected);
                });
            }
            
            // Toggle dropdown
            function toggleDropdown() {
                isOpen = !isOpen;
                $selectbox.toggleClass('open', isOpen);
                
                if (isOpen) {
                    // Focus search input if available
                    if ($searchInput.length) {
                        setTimeout(() => $searchInput.focus(), 100);
                    }
                    
                    // Close other selectboxes
                    $('.fb-custom-selectbox').not($selectbox).removeClass('open');
                } else {
                    // Clear search
                    if ($searchInput.length) {
                        $searchInput.val('');
                        filterOptions('');
                    }
                }
            }
            
            // Filter options based on search
            function filterOptions(searchTerm) {
                const term = searchTerm.toLowerCase();
                let hasVisibleOptions = false;
                
                $options.each(function() {
                    const $option = $(this);
                    const optionText = $option.find('.fb-selectbox-option-text').text().toLowerCase();
                    const matches = optionText.includes(term);
                    
                    $option.toggleClass('hidden', !matches);
                    if (matches && !$option.hasClass('disabled')) {
                        hasVisibleOptions = true;
                    }
                });
                
                // Show/hide no results message
                let $noResults = $selectbox.find('.fb-selectbox-no-results');
                if (!hasVisibleOptions && searchTerm.trim() !== '') {
                    if ($noResults.length === 0) {
                        $noResults = $('<div class="fb-selectbox-no-results">No options found</div>');
                        $selectbox.find('.fb-selectbox-options').append($noResults);
                    }
                    $noResults.show();
                } else {
                    $noResults.hide();
                }
            }
            
            // Select/deselect option
            function selectOption(value, isSelected) {
                if (config.multi_select) {
                    if (isSelected) {
                        // Add to selection
                        if (!selectedValues.includes(value)) {
                            // Check max selections
                            if (config.max_selections > 0 && selectedValues.length >= config.max_selections) {
                                return false;
                            }
                            selectedValues.push(value);
                        }
                    } else {
                        // Remove from selection
                        selectedValues = selectedValues.filter(v => v !== value);
                    }
                } else {
                    // Single select
                    if (isSelected) {
                        selectedValues = [value];
                        toggleDropdown(); // Close dropdown for single select
                    } else {
                        selectedValues = [];
                    }
                }
                
                updateDisplay();
                return true;
            }
            
            // Event handlers - Order matters! More specific handlers first
            
            // Remove selected item (multi-select) - Handle this FIRST
            $selectbox.on('click', '.fb-remove-item', function(e) {
                e.preventDefault();
                e.stopImmediatePropagation(); // Stop all other event handlers
                
                const $removeBtn = $(this);
                const value = $removeBtn.attr('data-value');
                
                if (value !== undefined && value !== null && value !== '') {
                    selectOption(value, false);
                }
                
                return false; // Extra safety to prevent bubbling
            });
            
            // Prevent individual selected items from triggering dropdown
            $selectbox.on('click', '.fb-selectbox-selected-item', function(e) {
                e.preventDefault();
                e.stopPropagation();
            });
            
            // Prevent selected items area from triggering dropdown
            $selectbox.on('click', '.fb-selectbox-selected-items', function(e) {
                e.preventDefault();
                e.stopPropagation();
            });
            
            // Event handlers
            $trigger.on('click', function(e) {
                // Don't trigger if clicking on selected items or their children
                if ($(e.target).closest('.fb-selectbox-selected-items').length > 0) {
                    return;
                }
                
                e.preventDefault();
                e.stopPropagation();
                toggleDropdown();
            });
            
            // Option click
            $selectbox.on('click', '.fb-selectbox-option', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const $option = $(this);
                if ($option.hasClass('disabled') || $option.hasClass('hidden')) {
                    return;
                }
                
                const value = $option.data('value');
                const wasSelected = $option.hasClass('selected');
                
                if (config.multi_select) {
                    // Multi-select: toggle selection
                    selectOption(value, !wasSelected);
                } else {
                    // Single select: always select (deselect if already selected)
                    selectOption(value, !wasSelected);
                }
            });
            
            // Search functionality
            if ($searchInput.length) {
                $searchInput.on('input', function() {
                    filterOptions($(this).val());
                });
                
                $searchInput.on('keydown', function(e) {
                    // Prevent dropdown from closing when typing
                    e.stopPropagation();
                });
            }
            
            // Close dropdown when clicking outside
            $(document).on('click', function(e) {
                if (!$selectbox.is(e.target) && $selectbox.has(e.target).length === 0) {
                    if (isOpen) {
                        toggleDropdown();
                    }
                }
            });
            
            // Keyboard navigation
            $selectbox.on('keydown', function(e) {
                if (!isOpen && (e.key === 'Enter' || e.key === ' ')) {
                    e.preventDefault();
                    toggleDropdown();
                } else if (isOpen && e.key === 'Escape') {
                    e.preventDefault();
                    toggleDropdown();
                }
            });
            
            // Make the selectbox focusable
            $selectbox.attr('tabindex', '0');
            
            // Initialize display
            updateDisplay();
            
            // Mark as initialized
            $selectbox.data('fb-selectbox-initialized', true);
        });
    }
    
    // Helper function to escape HTML
    function escapeHtml(unsafe) {
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
    
    // Initialize custom selectboxes on page load
    initializeCustomSelectboxes();
    
    // Custom selectbox validation
    function validateCustomSelectbox($hiddenInput) {
        const $wrapper = $hiddenInput.closest('.fb-form-field');
        const $selectbox = $wrapper.find('.fb-custom-selectbox');
        const isRequired = $hiddenInput.prop('required');
        const value = $hiddenInput.val();
        let isValid = true;
        
        // Clear previous errors
        $wrapper.removeClass('error');
        $wrapper.find('.fb-selectbox-error').remove();
        
        if (isRequired && (!value || value.trim() === '')) {
            isValid = false;
            $wrapper.addClass('error');
            
            // Add error message
            const errorMessage = $('<div class="fb-selectbox-error" style="color: #dc3232; font-size: 12px; margin-top: 5px;">This field is required.</div>');
            $selectbox.after(errorMessage);
        }
        
        return isValid;
    }
    
    // Handle custom selectbox validation on change
    $(document).on('change input', '.fb-custom-selectbox-wrapper input[type="hidden"]', function() {
        const $hiddenInput = $(this);
        if ($hiddenInput.closest('.fb-custom-selectbox-wrapper').length > 0) {
            validateCustomSelectbox($hiddenInput);
        }
    });
    
    // Form validation for custom selectboxes
    $(document).on('submit', '.form-builder-form', function(e) {
        const $form = $(this);
        let selectboxValid = true;
        
        // Validate all custom selectboxes
        $form.find('.fb-custom-selectbox-wrapper input[type="hidden"]').each(function() {
            const $hiddenInput = $(this);
            // Only validate the main hidden input, not the cloned ones for multi-select
            if (!$hiddenInput.attr('name').includes('[]') || $hiddenInput.is(':first-of-type')) {
                if (!validateCustomSelectbox($hiddenInput)) {
                    selectboxValid = false;
                }
            }
        });
        
        if (!selectboxValid) {
            e.preventDefault();
            
            // Scroll to first error
            const $firstError = $form.find('.fb-selectbox-error').first();
            if ($firstError.length > 0) {
                $('html, body').animate({
                    scrollTop: $firstError.offset().top - 50
                }, 500);
            }
        }
    });
    
    // Re-initialize after dynamic content changes
    $(document).on('fb-form-updated', function() {
        initializeCustomSelectboxes();
    });
});