(function($){
    'use strict';
    
    // Form Builder Admin Class
    class FormBuilderAdmin {
        constructor() {
            this.formFields = [];
            this.fieldIndex = 0;
            this.init();
        }
        
        init() {
            $(document).ready(() => {
                this.bindEvents();
                this.initSortable();
                this.loadExistingFields();
                this.updateEmptyState();
                this.initFormSettings();
            });
        }
        
        bindEvents() {
            // Add field button
            $(document).on('click', '#fb-add-field-btn', (e) => {
                e.preventDefault();
                this.showFieldTypeModal();
            });
            
            // Modal close
            $(document).on('click', '.fb-modal-close, .fb-modal', (e) => {
                if (e.target === e.currentTarget) {
                    this.hideFieldTypeModal();
                }
            });
            
            // Field type selection
            $(document).on('click', '.fb-field-type', (e) => {
                e.preventDefault();
                const fieldType = $(e.currentTarget).data('type');
                this.addField(fieldType);
                this.hideFieldTypeModal();
            });
            
            // Field actions - Toggle edit/minimize
            $(document).on('click', '.fb-field-edit', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const $fieldCard = $(e.currentTarget).closest('.fb-field-card');
                this.toggleFieldEdit($fieldCard);
            });

            // Make field header clickable for editing (except when clicking on action buttons)
            $(document).on('click', '.fb-field-card-header', (e) => {
                if (!$(e.target).closest('.fb-field-actions').length) {
                    e.preventDefault();
                    const $fieldCard = $(e.currentTarget).closest('.fb-field-card');
                    if (!$fieldCard.hasClass('fb-editing')) {
                        this.editField($fieldCard);
                    }
                }
            });
            
            $(document).on('click', '.fb-field-delete', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.deleteField($(e.currentTarget).closest('.fb-field-card'));
            });
            
            // Field settings actions
            $(document).on('click', '.fb-save-field', (e) => {
                e.preventDefault();
                this.saveField($(e.currentTarget).closest('.fb-field-card'));
            });
            
            $(document).on('click', '.fb-cancel-field', (e) => {
                e.preventDefault();
                this.cancelEditField($(e.currentTarget).closest('.fb-field-card'));
            });
            
            // Add/Remove options
            $(document).on('click', '.fb-add-option', (e) => {
                e.preventDefault();
                this.addOption($(e.currentTarget).closest('.fb-field-options'));
            });
            
            $(document).on('click', '.fb-remove-option', (e) => {
                e.preventDefault();
                $(e.currentTarget).closest('.fb-option-row').remove();
            });
            
            // Auto-save on form submit
            $('form#post').on('submit', () => {
                this.updateHiddenField();
            });
            
            // ESC key to close modal
            $(document).on('keydown', (e) => {
                if (e.keyCode === 27) {
                    this.hideFieldTypeModal();
                }
            });
            
            // Form Settings handlers
            $(document).on('change', 'input[name="fb_show_reset_button"]', (e) => {
                const $resetButtonField = $('#fb-reset-button-text-field');
                if ($(e.target).is(':checked')) {
                    $resetButtonField.show();
                } else {
                    $resetButtonField.hide();
                }
            });
            
            // Custom error messages toggle
            $(document).on('change', 'input[name="fb_enable_custom_error_messages"]', (e) => {
                const $errorMessageField = $('#fb-custom-error-message-field');
                if ($(e.target).is(':checked')) {
                    $errorMessageField.show();
                } else {
                    $errorMessageField.hide();
                }
            });
            
            // Enable/Disable custom styles toggle
            $(document).on('change', 'input[name="fb_enable_custom_styles"]', (e) => {
                const $settingsPanels = $('#fb-form-settings-panels');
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
            
            // Box shadow toggle
            $(document).on('change', 'input[name="fb_form_box_shadow"]', (e) => {
                const $shadowSettings = $('#fb-box-shadow-settings');
                if ($(e.target).is(':checked')) {
                    $shadowSettings.show();
                } else {
                    $shadowSettings.hide();
                }
            });
            
            // Border style toggle - hide border settings when set to 'none'
            $(document).on('change', '#fb-form-border-style', (e) => {
                const $borderSettings = $('#fb-border-settings');
                if ($(e.target).val() === 'none') {
                    $borderSettings.hide();
                    // Clear and disable the hidden fields
                    $borderSettings.find('input').val('').prop('disabled', true);
                } else {
                    $borderSettings.show();
                    // Re-enable the fields
                    $borderSettings.find('input').prop('disabled', false);
                }
            });
            
            // Advanced options toggle
            $(document).on('change', '.fb-field-advanced-options', (e) => {
                const $fieldCard = $(e.target).closest('.fb-field-card');
                const $advancedPanel = $fieldCard.find('.fb-advanced-options-panel');
                if ($(e.target).is(':checked')) {
                    $advancedPanel.show();
                } else {
                    $advancedPanel.hide();
                }
            });
            
            // Textarea validation rule toggle
            $(document).on('change', '.fb-field-validation-rule', (e) => {
                const $fieldCard = $(e.target).closest('.fb-field-card');
                const $customRegexRow = $fieldCard.find('.fb-custom-regex-row');
                if ($(e.target).val() === 'custom_regex') {
                    $customRegexRow.show();
                } else {
                    $customRegexRow.hide();
                }
            });
            
            // Date relative rule toggle
            $(document).on('change', '.fb-field-relative-date-rule', (e) => {
                const $fieldCard = $(e.target).closest('.fb-field-card');
                const $relativeDaysRow = $fieldCard.find('.fb-relative-date-days-row');
                if ($(e.target).val()) {
                    $relativeDaysRow.show();
                } else {
                    $relativeDaysRow.hide();
                }
            });
            
            // Reset form settings button
            $(document).on('click', '#fb-reset-form-settings', (e) => {
                e.preventDefault();
                if (confirm('Are you sure you want to reset all form settings to default? This action cannot be undone.')) {
                    this.resetFormSettings();
                }
            });
        }
        
        initSortable() {
            if ($.fn.sortable) {
                $('#fb-form-fields').sortable({
                    items: '.fb-field-card',
                    handle: '.fb-field-card-header',
                    cancel: '.fb-field-actions',
                    containment: '#fb-form-fields',
                    placeholder: 'ui-sortable-placeholder',
                    tolerance: 'intersect',
                    helper: 'original',
                    distance: 5,
                    delay: 0,
                    refreshPositions: true,
                    forceHelperSize: true,
                    forcePlaceholderSize: true,
                    start: (e, ui) => {
                        ui.placeholder.height(ui.item.height());
                        ui.item.addClass('fb-dragging');
                        $('#fb-form-fields').addClass('sortable-hover');
                    },
                    stop: (e, ui) => {
                        ui.item.removeClass('fb-dragging');
                        $('#fb-form-fields').removeClass('sortable-hover');
                        this.updateFieldIndices();
                        this.updateHiddenField();
                        this.updateEmptyState();
                    }
                });
            }
        }
        
        showFieldTypeModal() {
            $('#fb-field-types-modal').fadeIn(300);
        }
        
        hideFieldTypeModal() {
            $('#fb-field-types-modal').fadeOut(300);
        }
        
        addField(fieldType) {
            const defaultFields = {
                textbox: {
                    type: 'textbox',
                    label: 'Text Input',
                    placeholder: 'Enter text here',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: []
                },
                email: {
                    type: 'email',
                    label: 'Email Address',
                    placeholder: 'Enter your email',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: []
                },
                number: {
                    type: 'number',
                    label: 'Number',
                    placeholder: 'Enter a number',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: []
                },
                password: {
                    type: 'password',
                    label: 'Password',
                    placeholder: 'Enter password',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: []
                },
                textarea: {
                    type: 'textarea',
                    label: 'Message',
                    placeholder: 'Enter your message here',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: []
                },
                date: {
                    type: 'date',
                    label: 'Date',
                    placeholder: '',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: []
                },
                time: {
                    type: 'time',
                    label: 'Time',
                    placeholder: '',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: []
                },
                selectbox: {
                    type: 'selectbox',
                    label: 'Select Option',
                    placeholder: 'Choose an option',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: ['Option 1', 'Option 2', 'Option 3']
                },
                radio: {
                    type: 'radio',
                    label: 'Choose One',
                    placeholder: '',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: ['Option 1', 'Option 2', 'Option 3']
                },
                checkbox: {
                    type: 'checkbox',
                    label: 'Select Multiple',
                    placeholder: '',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: ['Option 1', 'Option 2', 'Option 3']
                }
            };
            
            const field = defaultFields[fieldType] || defaultFields.textbox;
            const fieldHtml = this.generateFieldCard(field, this.fieldIndex);
            
            $('#fb-form-fields').append(fieldHtml);
            
            // Auto-edit new field
            const newField = $('#fb-form-fields .fb-field-card').last();
            this.editField(newField);
            
            this.fieldIndex++;
            this.updateHiddenField();
            this.updateEmptyState();
        }
        
        generateFieldCard(field, index) {
            const fieldTypeLabels = {
                textbox: 'Text Input',
                email: 'Email',
                number: 'Number',
                password: 'Password',
                textarea: 'Textarea',
                date: 'Date',
                time: 'Time',
                selectbox: 'Select Dropdown',
                radio: 'Radio Buttons',
                checkbox: 'Checkboxes'
            };
            
            const hasOptions = ['selectbox', 'radio', 'checkbox'].includes(field.type);
            const optionsHtml = hasOptions ? this.generateOptionsHtml(field.options) : '';
            const optionsRow = hasOptions ? `
                <tr>
                    <td><label>Options:</label></td>
                    <td>
                        <div class="fb-field-options">
                            ${optionsHtml}
                            <button type="button" class="fb-add-option button button-small">
                                Add Option
                            </button>
                        </div>
                    </td>
                </tr>
            ` : '';

            const fieldTypeLabel = fieldTypeLabels[field.type] || field.type;
            const fieldLabel = field.label || 'Untitled Field';
            const requiredIndicator = field.required ? '<span class="fb-required-indicator">*</span>' : '';
            
            return `
                <div class="fb-field-card" data-index="${index}">
                    <div class="fb-field-card-header">
                        <div class="fb-field-drag-handle">
                            <span class="dashicons dashicons-move"></span>
                        </div>
                        <div class="fb-field-type-label">
                            <span class="fb-field-type-name">${fieldTypeLabel}:</span> <span class="fb-field-label-name">${fieldLabel}</span>${requiredIndicator}
                        </div>
                        <div class="fb-field-actions">
                            <button type="button" class="fb-field-edit" title="Edit Field">
                                <span class="fb-field-edit-icon dashicons dashicons-edit"></span>
                                <span class="fb-field-minimize-icon dashicons dashicons-minus"></span>
                            </button>
                            <button type="button" class="fb-field-delete" title="Delete Field">
                                <span class="dashicons dashicons-trash"></span>
                            </button>
                        </div>
                    </div>
                    
                    <div class="fb-field-card-body">
                        <div class="fb-field-preview">
                            <strong>${field.label || 'Untitled Field'}</strong>
                            ${field.required ? '<span class="fb-required-indicator">*</span>' : ''}
                        </div>
                        
                        <div class="fb-field-settings" style="display: none;">
                            <table class="fb-field-settings-table">
                                <tr>
                                    <td><label>Label:</label></td>
                                    <td><input type="text" class="fb-field-label" value="${this.escapeHtml(field.label)}" /></td>
                                </tr>
                                <tr>
                                    <td><label>Placeholder:</label></td>
                                    <td><input type="text" class="fb-field-placeholder" value="${this.escapeHtml(field.placeholder)}" /></td>
                                </tr>
                                <tr>
                                    <td><label>Default Value:</label></td>
                                    <td><input type="text" class="fb-field-default-value" value="${this.escapeHtml(field.default_value)}" /></td>
                                </tr>
                                <tr>
                                    <td><label>Required:</label></td>
                                    <td>
                                        <label class="fb-toggle">
                                            <input type="checkbox" class="fb-field-required" ${field.required ? 'checked' : ''} />
                                            <span class="fb-toggle-slider"></span>
                                        </label>
                                    </td>
                                </tr>
                                ${optionsRow}
                            </table>
                            
                            <div class="fb-field-settings-actions">
                                <button type="button" class="fb-save-field button button-primary">Save</button>
                                <button type="button" class="fb-cancel-field button">Cancel</button>
                            </div>
                        </div>
                    </div>
                    
                    <script type="application/json" class="fb-field-data">${JSON.stringify(field)}</script>
                </div>
            `;
        }
        
        generateOptionsHtml(options) {
            if (!Array.isArray(options)) return '';
            
            return options.map(option => `
                <div class="fb-option-row">
                    <input type="text" class="fb-option-value" value="${this.escapeHtml(option)}" placeholder="Option text" />
                    <button type="button" class="fb-remove-option">
                        <span class="dashicons dashicons-no-alt"></span>
                    </button>
                </div>
            `).join('');
        }
        
        toggleFieldEdit($fieldCard) {
            if ($fieldCard.hasClass('fb-editing')) {
                // Currently editing, so minimize/close
                this.minimizeField($fieldCard);
            } else {
                // Not editing, so open for editing
                this.editField($fieldCard);
            }
        }
        
        minimizeField($fieldCard) {
            // Remove editing class to hide the field card body
            $fieldCard.removeClass('fb-editing');
            
            // Update button title
            $fieldCard.find('.fb-field-edit').attr('title', 'Edit Field');
            
            // Hide settings, show preview
            $fieldCard.find('.fb-field-settings').hide();
            $fieldCard.find('.fb-field-preview').show();
        }
        
        editField($fieldCard) {
            // Add editing class to show the field card body
            $fieldCard.addClass('fb-editing');
            
            // Update button title
            $fieldCard.find('.fb-field-edit').attr('title', 'Minimize Field');
            
            // Hide preview, show settings
            $fieldCard.find('.fb-field-preview').hide();
            $fieldCard.find('.fb-field-settings').show();
            
            // Focus on label field
            setTimeout(() => {
                $fieldCard.find('.fb-field-label').focus().select();
            }, 100);
        }
        
        saveField($fieldCard) {
            const fieldData = this.getFieldDataFromCard($fieldCard);
            
            // Get field type labels
            const fieldTypeLabels = {
                textbox: 'Text Input',
                email: 'Email',
                number: 'Number',
                password: 'Password',
                textarea: 'Textarea',
                date: 'Date',
                time: 'Time',
                selectbox: 'Select Dropdown',
                radio: 'Radio Buttons',
                checkbox: 'Checkboxes'
            };
            
            // Update header label with field type and field label
            const fieldTypeLabel = fieldTypeLabels[fieldData.type] || fieldData.type;
            const fieldLabel = fieldData.label || 'Untitled Field';
            const requiredIndicator = fieldData.required ? '<span class="fb-required-indicator">*</span>' : '';
            
            $fieldCard.find('.fb-field-type-label').html(
                `<span class="fb-field-type-name">${fieldTypeLabel}:</span> <span class="fb-field-label-name">${fieldLabel}</span>${requiredIndicator}`
            );
            
            // Update preview
            $fieldCard.find('.fb-field-preview').html(
                `<strong>${fieldData.label || 'Untitled Field'}</strong>${requiredIndicator}`
            );
            
            // Update JSON data
            $fieldCard.find('.fb-field-data').text(JSON.stringify(fieldData));
            
            // Remove editing class to hide the field card body
            $fieldCard.removeClass('fb-editing');
            
            // Update button title back to edit
            $fieldCard.find('.fb-field-edit').attr('title', 'Edit Field');
            
            // Hide settings, show preview
            $fieldCard.find('.fb-field-settings').hide();
            $fieldCard.find('.fb-field-preview').show();
            
            this.updateHiddenField();
        }
        
        cancelEditField($fieldCard) {
            // Restore original data
            const originalData = JSON.parse($fieldCard.find('.fb-field-data').text());
            this.populateFieldSettings($fieldCard, originalData);
            
            // Remove editing class to hide the field card body
            $fieldCard.removeClass('fb-editing');
            
            // Update button title back to edit
            $fieldCard.find('.fb-field-edit').attr('title', 'Edit Field');
            
            // Hide settings, show preview
            $fieldCard.find('.fb-field-settings').hide();
            $fieldCard.find('.fb-field-preview').show();
        }
        
        deleteField($fieldCard) {
            if (confirm('Are you sure you want to delete this field?')) {
                $fieldCard.remove();
                this.updateFieldIndices();
                this.updateHiddenField();
                this.updateEmptyState();
            }
        }
        
        addOption($optionsContainer) {
            const optionHtml = `
                <div class="fb-option-row">
                    <input type="text" class="fb-option-value" value="" placeholder="Option text" />
                    <button type="button" class="fb-remove-option">
                        <span class="dashicons dashicons-no-alt"></span>
                    </button>
                </div>
            `;
            
            $optionsContainer.find('.fb-add-option').before(optionHtml);
            
            // Focus on new option input
            $optionsContainer.find('.fb-option-value').last().focus();
        }
        
        getFieldDataFromCard($fieldCard) {
            const originalData = JSON.parse($fieldCard.find('.fb-field-data').text());
            
            const fieldData = {
                type: originalData.type,
                label: $fieldCard.find('.fb-field-label').val(),
                placeholder: $fieldCard.find('.fb-field-placeholder').val(),
                default_value: $fieldCard.find('.fb-field-default-value').val(),
                required: $fieldCard.find('.fb-field-required').is(':checked'),
                custom_class: $fieldCard.find('.fb-field-custom-class').val(),
                advanced_options: $fieldCard.find('.fb-field-advanced-options').is(':checked'),
                options: []
            };
            
            // Add advanced field options based on field type
            if (fieldData.advanced_options) {
                this.collectAdvancedFieldData($fieldCard, fieldData);
            }
            
            // Get options for select, radio, and checkbox fields
            $fieldCard.find('.fb-option-value').each(function() {
                const value = $(this).val().trim();
                if (value) {
                    fieldData.options.push(value);
                }
            });
            
            return fieldData;
        }
        
        collectAdvancedFieldData($fieldCard, fieldData) {
            // Collect advanced field data based on field type
            switch (fieldData.type) {
                case 'textbox':
                    fieldData.min_length = $fieldCard.find('.fb-field-min-length').val();
                    fieldData.max_length = $fieldCard.find('.fb-field-max-length').val();
                    fieldData.character_counter = $fieldCard.find('.fb-field-character-counter').is(':checked');
                    fieldData.readonly = $fieldCard.find('.fb-field-readonly').is(':checked');
                    fieldData.disabled = $fieldCard.find('.fb-field-disabled').is(':checked');
                    fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
                    fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
                    break;
                case 'number':
                    fieldData.min_value = $fieldCard.find('.fb-field-min-value').val();
                    fieldData.max_value = $fieldCard.find('.fb-field-max-value').val();
                    fieldData.step = $fieldCard.find('.fb-field-step').val();
                    fieldData.readonly = $fieldCard.find('.fb-field-readonly').is(':checked');
                    fieldData.disabled = $fieldCard.find('.fb-field-disabled').is(':checked');
                    fieldData.validation_rule = $fieldCard.find('.fb-field-validation-rule').val();
                    fieldData.auto_format = $fieldCard.find('.fb-field-auto-format').is(':checked');
                    fieldData.prefix = $fieldCard.find('.fb-field-prefix').val();
                    fieldData.suffix = $fieldCard.find('.fb-field-suffix').val();
                    fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
                    fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
                    break;
                case 'email':
                    fieldData.readonly = $fieldCard.find('.fb-field-readonly').is(':checked');
                    fieldData.disabled = $fieldCard.find('.fb-field-disabled').is(':checked');
                    fieldData.confirm_email = $fieldCard.find('.fb-field-confirm-email').is(':checked');
                    fieldData.domain_restriction = $fieldCard.find('.fb-field-domain-restriction').val();
                    fieldData.blacklist_disposable = $fieldCard.find('.fb-field-blacklist-disposable').is(':checked');
                    fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
                    fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
                    break;
                case 'password':
                    fieldData.min_length = $fieldCard.find('.fb-field-min-length').val();
                    fieldData.max_length = $fieldCard.find('.fb-field-max-length').val();
                    fieldData.character_counter = $fieldCard.find('.fb-field-character-counter').is(':checked');
                    fieldData.password_strength = $fieldCard.find('.fb-field-password-strength').is(':checked');
                    fieldData.require_uppercase = $fieldCard.find('.fb-field-require-uppercase').is(':checked');
                    fieldData.require_lowercase = $fieldCard.find('.fb-field-require-lowercase').is(':checked');
                    fieldData.require_numbers = $fieldCard.find('.fb-field-require-numbers').is(':checked');
                    fieldData.require_symbols = $fieldCard.find('.fb-field-require-symbols').is(':checked');
                    fieldData.show_hide_toggle = $fieldCard.find('.fb-field-show-hide-toggle').is(':checked');
                    fieldData.confirm_password = $fieldCard.find('.fb-field-confirm-password').is(':checked');
                    fieldData.disallow_common = $fieldCard.find('.fb-field-disallow-common').is(':checked');
                    fieldData.prevent_copy_paste = $fieldCard.find('.fb-field-prevent-copy-paste').is(':checked');
                    fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
                    fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
                    break;
                case 'textarea':
                    fieldData.min_length = $fieldCard.find('.fb-field-min-length').val();
                    fieldData.max_length = $fieldCard.find('.fb-field-max-length').val();
                    fieldData.character_counter = $fieldCard.find('.fb-field-character-counter').is(':checked');
                    fieldData.readonly = $fieldCard.find('.fb-field-readonly').is(':checked');
                    fieldData.disabled = $fieldCard.find('.fb-field-disabled').is(':checked');
                    fieldData.resizable = $fieldCard.find('.fb-field-resizable').is(':checked');
                    fieldData.rows = $fieldCard.find('.fb-field-rows').val();
                    fieldData.validation_rule = $fieldCard.find('.fb-field-validation-rule').val();
                    fieldData.custom_validation_regex = $fieldCard.find('.fb-field-custom-validation-regex').val();
                    fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
                    fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
                    break;
                case 'selectbox':
                    fieldData.multi_select = $fieldCard.find('.fb-field-multi-select').is(':checked');
                    fieldData.searchable = $fieldCard.find('.fb-field-searchable').is(':checked');
                    fieldData.option_grouping = $fieldCard.find('.fb-field-option-grouping').is(':checked');
                    fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
                    fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
                    break;
                case 'radio':
                    fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
                    fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
                    break;
                case 'checkbox':
                    fieldData.min_selections = $fieldCard.find('.fb-field-min-selections').val();
                    fieldData.max_selections = $fieldCard.find('.fb-field-max-selections').val();
                    fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
                    fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
                    break;
                case 'date':
                    fieldData.readonly = $fieldCard.find('.fb-field-readonly').is(':checked');
                    fieldData.disabled = $fieldCard.find('.fb-field-disabled').is(':checked');
                    fieldData.date_format = $fieldCard.find('.fb-field-date-format').val();
                    fieldData.date_picker_ui = $fieldCard.find('.fb-field-date-picker-ui').is(':checked');
                    fieldData.disable_past_dates = $fieldCard.find('.fb-field-disable-past-dates').is(':checked');
                    fieldData.disable_future_dates = $fieldCard.find('.fb-field-disable-future-dates').is(':checked');
                    fieldData.min_date = $fieldCard.find('.fb-field-min-date').val();
                    fieldData.max_date = $fieldCard.find('.fb-field-max-date').val();
                    fieldData.relative_date_rule = $fieldCard.find('.fb-field-relative-date-rule').val();
                    fieldData.relative_date_days = $fieldCard.find('.fb-field-relative-date-days').val();
                    fieldData.auto_fill_today = $fieldCard.find('.fb-field-auto-fill-today').is(':checked');
                    fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
                    fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
                    break;
                case 'time':
                    fieldData.readonly = $fieldCard.find('.fb-field-readonly').is(':checked');
                    fieldData.disabled = $fieldCard.find('.fb-field-disabled').is(':checked');
                    fieldData.time_format = $fieldCard.find('.fb-field-time-format').val();
                    fieldData.default_time = $fieldCard.find('.fb-field-default-time').val();
                    fieldData.min_time = $fieldCard.find('.fb-field-min-time').val();
                    fieldData.max_time = $fieldCard.find('.fb-field-max-time').val();
                    fieldData.time_step = $fieldCard.find('.fb-field-time-step').val();
                    fieldData.auto_fill_current_time = $fieldCard.find('.fb-field-auto-fill-current-time').is(':checked');
                    fieldData.exclude_times = $fieldCard.find('.fb-field-exclude-times').val();
                    fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
                    fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
                    break;
            }
        }
        
        populateFieldSettings($fieldCard, fieldData) {
            $fieldCard.find('.fb-field-label').val(fieldData.label || '');
            $fieldCard.find('.fb-field-placeholder').val(fieldData.placeholder || '');
            $fieldCard.find('.fb-field-default-value').val(fieldData.default_value || '');
            $fieldCard.find('.fb-field-required').prop('checked', fieldData.required || false);
            $fieldCard.find('.fb-field-custom-class').val(fieldData.custom_class || '');
            $fieldCard.find('.fb-field-advanced-options').prop('checked', fieldData.advanced_options || false);
            
            // Show/hide advanced options panel
            const $advancedPanel = $fieldCard.find('.fb-advanced-options-panel');
            if (fieldData.advanced_options) {
                $advancedPanel.show();
                this.populateAdvancedFieldSettings($fieldCard, fieldData);
            } else {
                $advancedPanel.hide();
            }
            
            // Populate options
            const $optionsContainer = $fieldCard.find('.fb-field-options');
            if ($optionsContainer.length && fieldData.options) {
                $optionsContainer.find('.fb-option-row').remove();
                const optionsHtml = this.generateOptionsHtml(fieldData.options);
                $optionsContainer.find('.fb-add-option').before(optionsHtml);
            }
        }
        
        populateAdvancedFieldSettings($fieldCard, fieldData) {
            // Populate advanced field settings based on field type
            switch (fieldData.type) {
                case 'textbox':
                    $fieldCard.find('.fb-field-min-length').val(fieldData.min_length || '');
                    $fieldCard.find('.fb-field-max-length').val(fieldData.max_length || '');
                    $fieldCard.find('.fb-field-character-counter').prop('checked', fieldData.character_counter || false);
                    $fieldCard.find('.fb-field-readonly').prop('checked', fieldData.readonly || false);
                    $fieldCard.find('.fb-field-disabled').prop('checked', fieldData.disabled || false);
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    break;
                case 'number':
                    $fieldCard.find('.fb-field-min-value').val(fieldData.min_value || '');
                    $fieldCard.find('.fb-field-max-value').val(fieldData.max_value || '');
                    $fieldCard.find('.fb-field-step').val(fieldData.step || '');
                    $fieldCard.find('.fb-field-readonly').prop('checked', fieldData.readonly || false);
                    $fieldCard.find('.fb-field-disabled').prop('checked', fieldData.disabled || false);
                    $fieldCard.find('.fb-field-validation-rule').val(fieldData.validation_rule || '');
                    $fieldCard.find('.fb-field-auto-format').prop('checked', fieldData.auto_format || false);
                    $fieldCard.find('.fb-field-prefix').val(fieldData.prefix || '');
                    $fieldCard.find('.fb-field-suffix').val(fieldData.suffix || '');
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    break;
                case 'email':
                    $fieldCard.find('.fb-field-readonly').prop('checked', fieldData.readonly || false);
                    $fieldCard.find('.fb-field-disabled').prop('checked', fieldData.disabled || false);
                    $fieldCard.find('.fb-field-confirm-email').prop('checked', fieldData.confirm_email || false);
                    $fieldCard.find('.fb-field-domain-restriction').val(fieldData.domain_restriction || '');
                    $fieldCard.find('.fb-field-blacklist-disposable').prop('checked', fieldData.blacklist_disposable || false);
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    break;
                case 'password':
                    $fieldCard.find('.fb-field-min-length').val(fieldData.min_length || '');
                    $fieldCard.find('.fb-field-max-length').val(fieldData.max_length || '');
                    $fieldCard.find('.fb-field-character-counter').prop('checked', fieldData.character_counter || false);
                    $fieldCard.find('.fb-field-password-strength').prop('checked', fieldData.password_strength || false);
                    $fieldCard.find('.fb-field-require-uppercase').prop('checked', fieldData.require_uppercase || false);
                    $fieldCard.find('.fb-field-require-lowercase').prop('checked', fieldData.require_lowercase || false);
                    $fieldCard.find('.fb-field-require-numbers').prop('checked', fieldData.require_numbers || false);
                    $fieldCard.find('.fb-field-require-symbols').prop('checked', fieldData.require_symbols || false);
                    $fieldCard.find('.fb-field-show-hide-toggle').prop('checked', fieldData.show_hide_toggle || false);
                    $fieldCard.find('.fb-field-confirm-password').prop('checked', fieldData.confirm_password || false);
                    $fieldCard.find('.fb-field-disallow-common').prop('checked', fieldData.disallow_common || false);
                    $fieldCard.find('.fb-field-prevent-copy-paste').prop('checked', fieldData.prevent_copy_paste || false);
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    break;
                case 'textarea':
                    $fieldCard.find('.fb-field-min-length').val(fieldData.min_length || '');
                    $fieldCard.find('.fb-field-max-length').val(fieldData.max_length || '');
                    $fieldCard.find('.fb-field-character-counter').prop('checked', fieldData.character_counter || false);
                    $fieldCard.find('.fb-field-readonly').prop('checked', fieldData.readonly || false);
                    $fieldCard.find('.fb-field-disabled').prop('checked', fieldData.disabled || false);
                    $fieldCard.find('.fb-field-resizable').prop('checked', fieldData.resizable !== false);
                    $fieldCard.find('.fb-field-rows').val(fieldData.rows || '4');
                    $fieldCard.find('.fb-field-validation-rule').val(fieldData.validation_rule || '');
                    $fieldCard.find('.fb-field-custom-validation-regex').val(fieldData.custom_validation_regex || '');
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    break;
                case 'selectbox':
                    $fieldCard.find('.fb-field-multi-select').prop('checked', fieldData.multi_select || false);
                    $fieldCard.find('.fb-field-searchable').prop('checked', fieldData.searchable || false);
                    $fieldCard.find('.fb-field-option-grouping').prop('checked', fieldData.option_grouping || false);
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    break;
                case 'radio':
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    break;
                case 'checkbox':
                    $fieldCard.find('.fb-field-min-selections').val(fieldData.min_selections || '');
                    $fieldCard.find('.fb-field-max-selections').val(fieldData.max_selections || '');
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    break;
                case 'date':
                    $fieldCard.find('.fb-field-readonly').prop('checked', fieldData.readonly || false);
                    $fieldCard.find('.fb-field-disabled').prop('checked', fieldData.disabled || false);
                    $fieldCard.find('.fb-field-date-format').val(fieldData.date_format || 'YYYY-MM-DD');
                    $fieldCard.find('.fb-field-date-picker-ui').prop('checked', fieldData.date_picker_ui !== false);
                    $fieldCard.find('.fb-field-disable-past-dates').prop('checked', fieldData.disable_past_dates || false);
                    $fieldCard.find('.fb-field-disable-future-dates').prop('checked', fieldData.disable_future_dates || false);
                    $fieldCard.find('.fb-field-min-date').val(fieldData.min_date || '');
                    $fieldCard.find('.fb-field-max-date').val(fieldData.max_date || '');
                    $fieldCard.find('.fb-field-relative-date-rule').val(fieldData.relative_date_rule || '');
                    $fieldCard.find('.fb-field-relative-date-days').val(fieldData.relative_date_days || '');
                    $fieldCard.find('.fb-field-auto-fill-today').prop('checked', fieldData.auto_fill_today || false);
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    break;
                case 'time':
                    $fieldCard.find('.fb-field-readonly').prop('checked', fieldData.readonly || false);
                    $fieldCard.find('.fb-field-disabled').prop('checked', fieldData.disabled || false);
                    $fieldCard.find('.fb-field-time-format').val(fieldData.time_format || '24-hour');
                    $fieldCard.find('.fb-field-default-time').val(fieldData.default_time || '');
                    $fieldCard.find('.fb-field-min-time').val(fieldData.min_time || '');
                    $fieldCard.find('.fb-field-max-time').val(fieldData.max_time || '');
                    $fieldCard.find('.fb-field-time-step').val(fieldData.time_step || '15');
                    $fieldCard.find('.fb-field-auto-fill-current-time').prop('checked', fieldData.auto_fill_current_time || false);
                    $fieldCard.find('.fb-field-exclude-times').val(fieldData.exclude_times || '');
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    break;
            }
        }
        
        updateFieldIndices() {
            $('#fb-form-fields .fb-field-card').each(function(index) {
                $(this).attr('data-index', index);
            });
        }
        
        updateHiddenField() {
            const formFields = [];
            
            $('#fb-form-fields .fb-field-card').each(function() {
                const fieldData = JSON.parse($(this).find('.fb-field-data').text());
                formFields.push(fieldData);
            });
            
            $('#fb-form-fields-data').val(JSON.stringify(formFields));
        }
        
        loadExistingFields() {
            try {
                const existingData = $('#fb-form-fields-data').val();
                if (existingData) {
                    const fields = JSON.parse(existingData);
                    if (Array.isArray(fields)) {
                        this.fieldIndex = fields.length;
                    }
                }
            } catch (e) {
                console.warn('Error loading existing fields:', e);
            }
        }
        
        updateEmptyState() {
            const $fieldsContainer = $('#fb-form-fields');
            const hasFields = $fieldsContainer.find('.fb-field-card').length > 0;
            
            // Debug logging
            console.log('updateEmptyState: hasFields =', hasFields);
            console.log('updateEmptyState: field count =', $fieldsContainer.find('.fb-field-card').length);
            
            // Show/hide the instruction message based on whether fields exist
            if (hasFields) {
                $fieldsContainer.removeClass('fb-fields-empty');
                console.log('updateEmptyState: removed fb-fields-empty class');
            } else {
                $fieldsContainer.addClass('fb-fields-empty');
                console.log('updateEmptyState: added fb-fields-empty class');
            }
        }
        
        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        initFormSettings() {
            // Initialize border style toggle on page load
            $('#fb-form-border-style').trigger('change');
        }
        
        resetFormSettings() {
            // Reset enable custom styles
            $('input[name="fb_enable_custom_styles"]').prop('checked', true).trigger('change');
            
            // Reset submit button settings
            $('#fb-submit-button-text').val('Submit');
            $('#fb-submit-button-size').val('medium').trigger('change');
            $('#fb-submit-button-custom-width').val('');
            $('#fb-submit-button-custom-height').val('');
            $('input[name="fb_show_reset_button"]').prop('checked', false).trigger('change');
            $('#fb-reset-button-text').val('Reset');
            
            // Reset form layout settings
            $('#fb-form-padding').val('');
            $('#fb-form-margin').val('');
            $('#fb-form-background-color').val('#FFFFFF');
            $('input[name="fb_form_box_shadow"]').prop('checked', true).trigger('change');
            
            // Reset box shadow settings
            $('#fb-form-box-shadow-horizontal').val('0');
            $('#fb-form-box-shadow-vertical').val('4');
            $('#fb-form-box-shadow-blur').val('8');
            $('#fb-form-box-shadow-spread').val('0');
            $('#fb-form-box-shadow-color').val('#000000');
            $('#fb-form-box-shadow-opacity').val('0.1');
            
            // Reset border settings
            $('#fb-form-border-width').val('');
            $('#fb-form-border-style').val('').trigger('change');
            $('#fb-form-border-color').val('');
            $('#fb-form-border-radius').val('');
            
            // Reset advanced settings
            $('#fb-field-spacing').val('');
            $('#fb-placeholder-color').val('');
            $('input[name="fb_placeholder_italic"]').prop('checked', false);
        }
    }
    
    // Initialize Form Builder Admin
    new FormBuilderAdmin();
    
})(jQuery);
