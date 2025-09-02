(function($){
    'use strict';
    
    // Form Builder Admin Class
    class FormBuilderAdmin {
        constructor() {
            this.formFields = [];
            this.fieldIndex = 0;
            this.currentTargetColumn = null;
            this.isProcessingFieldAdd = false;
            this.init();
        }
        
        init() {
            $(document).ready(() => {
                // Disable ALL jQuery UI animations for instant feedback
                $.fx.off = false; // Keep effects on for other parts, but control sortable specifically
                
                this.bindEvents();
                this.initSortable();
                this.initGridSortable();
                this.loadExistingFields();
                this.updateEmptyState();
                this.initFormSettings();
                this.updateDropMessages(); // Initialize drop messages for existing grids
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
					e.stopPropagation();
					
					// Prevent multiple rapid clicks
					if (this.isProcessingFieldAdd) {
						return;
					}
					this.isProcessingFieldAdd = true;
					
					const fieldType = $(e.currentTarget).data('type');
					this.addField(fieldType);
					this.hideFieldTypeModal();
					
					// Reset processing flag after a short delay
					setTimeout(() => {
						this.isProcessingFieldAdd = false;
					}, 300);
				});            // Tab switching
            $(document).on('click', '.fb-tab-button', (e) => {
                e.preventDefault();
                const $button = $(e.currentTarget);
                const tabId = $button.data('tab');
                this.switchTab(tabId);
            });
            
            // Grid layout selection
            $(document).on('click', '.fb-grid-layout', (e) => {
                e.preventDefault();
                const $layout = $(e.currentTarget);
                const layoutType = $layout.data('layout');
                this.addGridLayout(layoutType);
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
            
            // Grid delete
            $(document).on('click', '.fb-grid-delete-btn', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.deleteGrid($(e.currentTarget).closest('.fb-grid-container'));
            });
            
            // Grid column add field button
            $(document).on('click', '.fb-grid-add-field-btn', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const $button = $(e.currentTarget);
                this.currentTargetColumn = $button.closest('.fb-grid-drop-zone');
                this.showFieldTypeModal();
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
                const $optionRow = $(e.currentTarget).closest('.fb-option-row');
                const $fieldCard = $optionRow.closest('.fb-field-card');
                $optionRow.remove();
                // Update field data when option is removed
                this.updateFieldDataFromCard($fieldCard);
            });
            
            // Add/Remove exclude times
            $(document).on('click', '.fb-add-exclude-time', (e) => {
                e.preventDefault();
                this.addExcludeTime($(e.currentTarget).closest('.fb-exclude-times'));
            });
            
            $(document).on('click', '.fb-remove-exclude-time', (e) => {
                e.preventDefault();
                $(e.currentTarget).closest('.fb-exclude-time-row').remove();
            });
            
            // Option reordering
            $(document).on('click', '.fb-option-move-up', (e) => {
                e.preventDefault();
                this.moveOptionUp($(e.currentTarget).closest('.fb-option-row'));
            });
            
            $(document).on('click', '.fb-option-move-down', (e) => {
                e.preventDefault();
                this.moveOptionDown($(e.currentTarget).closest('.fb-option-row'));
            });
            
            // Default option selection (ensure only one is selected for radio)
            $(document).on('change', '.fb-option-default input[type="radio"]', (e) => {
                // For radio buttons, ensure only one default is selected
                const $fieldCard = $(e.target).closest('.fb-field-card');
                const $currentLabel = $(e.target).closest('.fb-option-default');
                
                // Remove 'selected' class from all radio default labels in this field
                $fieldCard.find('.fb-option-default').removeClass('selected');
                
                // Uncheck all other radio buttons
                $fieldCard.find('.fb-option-default input[type="radio"]').not(e.target).prop('checked', false);
                
                // Add 'selected' class to current label if checked
                if ($(e.target).is(':checked')) {
                    $currentLabel.addClass('selected');
                }
                
                // Update field data when default option changes
                this.updateFieldDataFromCard($fieldCard);
            });

            // Update field data when option values change
            $(document).on('input change', '.fb-option-value', (e) => {
                const $fieldCard = $(e.target).closest('.fb-field-card');
                this.updateFieldDataFromCard($fieldCard);
            });

            // Update field data when option default state changes (for checkboxes)
            $(document).on('change', '.fb-option-default input[type="checkbox"]', (e) => {
                const $fieldCard = $(e.target).closest('.fb-field-card');
                const $currentLabel = $(e.target).closest('.fb-option-default');
                
                // Toggle 'selected' class based on checked state
                if ($(e.target).is(':checked')) {
                    $currentLabel.addClass('selected');
                } else {
                    $currentLabel.removeClass('selected');
                }
                
                this.updateFieldDataFromCard($fieldCard);
            });

            // Update field data when option disabled state changes
            $(document).on('change', '.fb-option-disabled-input', (e) => {
                const $fieldCard = $(e.target).closest('.fb-field-card');
                const $currentLabel = $(e.target).closest('.fb-option-disabled');
                
                // Toggle 'selected' class based on checked state
                if ($(e.target).is(':checked')) {
                    $currentLabel.addClass('selected');
                } else {
                    $currentLabel.removeClass('selected');
                }
                
                this.updateFieldDataFromCard($fieldCard);
            });
            
            // Auto-save on form submit - collect all field data before submission
            $('form#post').on('submit', () => {
                // Save any currently editing fields before form submission
                $('.fb-field-card.fb-editing').each((index, element) => {
                    const $fieldCard = $(element);
                    const fieldData = this.getFieldDataFromCard($fieldCard);
                    // Update the field data immediately
                    $fieldCard.find('.fb-field-data').text(JSON.stringify(fieldData));
                });
                
                // Update the hidden field with all current data
                this.updateHiddenField();
            });
            
            // Handle validation rule change to show/hide conditional options
            $(document).on('change', '.fb-validation-rule-select', (e) => {
                const $select = $(e.target);
                const $fieldCard = $select.closest('.fb-field-card');
                const $autoFormatRow = $fieldCard.find('.fb-auto-format-row');
                const $customRegexRow = $fieldCard.find('.fb-custom-regex-row');
                
                // Handle auto-format for number fields
                if ($autoFormatRow.length > 0) {
                    if ($select.val() && $select.val() !== '') {
                        // Show auto-format when validation rule is not "None"
                        $autoFormatRow.show();
                    } else {
                        // Hide auto-format when validation rule is "None"
                        $autoFormatRow.hide();
                        // Also uncheck the auto-format checkbox
                        $fieldCard.find('.fb-field-auto-format').prop('checked', false);
                    }
                }
                
                // Handle custom regex for textarea fields
                if ($customRegexRow.length > 0) {
                    if ($select.val() === 'custom_regex') {
                        $customRegexRow.show();
                    } else {
                        $customRegexRow.hide();
                    }
                }
            });
            
            // Handle default time selection change to show/hide custom time input
            $(document).on('change', '.fb-field-default-time', (e) => {
                const $select = $(e.target);
                const $fieldCard = $select.closest('.fb-field-card');
                const $customTimeRow = $fieldCard.find('.fb-custom-time-row');
                
                if ($select.val() === 'custom') {
                    $customTimeRow.show();
                } else {
                    $customTimeRow.hide();
                }
            });
            
            // Handle auto-fill current time toggle to show/hide time source
            $(document).on('change', '.fb-field-auto-fill-current-time', (e) => {
                const $checkbox = $(e.target);
                const $fieldCard = $checkbox.closest('.fb-field-card');
                const $timeSourceRow = $fieldCard.find('.fb-time-source-row');
                
                if ($checkbox.is(':checked')) {
                    $timeSourceRow.show();
                } else {
                    $timeSourceRow.hide();
                }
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
            
            // Thank you behavior toggle
            $(document).on('change', '#fb-thank-you-behavior', (e) => {
                const $messageField = $('#fb-thank-you-message-field');
                const $redirectField = $('#fb-thank-you-redirect-field');
                if ($(e.target).val() === 'message') {
                    $messageField.show();
                    $redirectField.hide();
                } else if ($(e.target).val() === 'redirect') {
                    $messageField.hide();
                    $redirectField.show();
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
            
            // Multi-select toggle for selectbox
            $(document).on('change', '.fb-field-multi-select', (e) => {
                const $fieldCard = $(e.target).closest('.fb-field-card');
                const $multiSelectOptions = $fieldCard.find('.fb-multi-select-options');
                if ($(e.target).is(':checked')) {
                    $multiSelectOptions.show();
                } else {
                    $multiSelectOptions.hide();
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
                    items: '.fb-field-card, .fb-grid-container',
                    handle: '.fb-field-card-header, .fb-grid-header',
                    cancel: '.fb-field-actions, .fb-grid-actions, .fb-grid-delete-btn',
                    containment: '#fb-form-fields',
                    placeholder: 'ui-sortable-placeholder fb-layout-placeholder',
                    tolerance: 'pointer',
                    helper: 'original',
                    distance: 3,
                    delay: 0,
                    refreshPositions: true,
                    forceHelperSize: true,
                    forcePlaceholderSize: true,
                    revert: false, // Disable revert animation
                    scroll: false, // Disable auto-scroll animations
                    // Prevent grid containers from being dropped into grid zones
                    start: (e, ui) => {
                        // Set appropriate placeholder height based on item type
                        if (ui.item.hasClass('fb-grid-container')) {
                            ui.placeholder.height(Math.max(ui.item.height(), 120));
                            ui.placeholder.addClass('fb-grid-placeholder');
                            
                            // Completely hide placeholders in grid drop zones when dragging grids
                            $('.fb-grid-drop-zone').addClass('fb-no-grid-drop');
                        } else {
                            ui.placeholder.height(ui.item.height());
                        }
                        ui.item.addClass('fb-dragging');
                        $('#fb-form-fields').addClass('sortable-hover');
                        
                        // Temporarily disconnect grid zones to prevent nesting
                        if (ui.item.hasClass('fb-grid-container')) {
                            $('.fb-grid-drop-zone').sortable('option', 'disabled', true);
                        }
                    },
                    sort: (e, ui) => {
                        // Enhanced edge detection for better top/bottom dropping
                        if (ui.item.hasClass('fb-grid-container')) {
                            const container = $('#fb-form-fields')[0];
                            const containerRect = container.getBoundingClientRect();
                            const mouseY = e.clientY;
                            
                            // Check if mouse is over a grid drop zone
                            const elementUnderMouse = document.elementFromPoint(e.clientX, mouseY);
                            const isOverGridZone = $(elementUnderMouse).closest('.fb-grid-drop-zone').length > 0;
                            
                            // Hide placeholder if over invalid area
                            if (isOverGridZone) {
                                ui.placeholder.hide();
                                return;
                            } else {
                                ui.placeholder.show();
                            }
                            
                            // Enhanced top/bottom edge zones (50px from edges)
                            const topEdgeZone = containerRect.top + 50;
                            const bottomEdgeZone = containerRect.bottom - 50;
                            
                            // If dragging near top or bottom, increase placeholder visibility
                            if (mouseY < topEdgeZone || mouseY > bottomEdgeZone) {
                                ui.placeholder.css({
                                    'margin': '20px 0',
                                    'border-width': '4px'
                                });
                            } else {
                                ui.placeholder.css({
                                    'margin': '15px 0',
                                    'border-width': '3px'
                                });
                            }
                        }
                    },
                    stop: (e, ui) => {
                        ui.item.removeClass('fb-dragging');
                        $('#fb-form-fields').removeClass('sortable-hover');
                        
                        // Clean up grid drop zone state
                        $('.fb-grid-drop-zone').removeClass('fb-no-grid-drop');
                        
                        // Re-enable grid zones
                        $('.fb-grid-drop-zone').sortable('option', 'disabled', false);
                        
                        // Ensure placeholder is visible again
                        ui.placeholder.show();
                        
                        this.updateFieldIndices();
                        this.updateHiddenField();
                        this.updateEmptyState();
                        this.updateDropMessages(); // Update grid placeholders when items move
                    },
                    receive: (e, ui) => {
                        // Called when an item is moved into main area from grid
                        this.updateDropMessages();
                    },
                    remove: (e, ui) => {
                        // Called when an item is moved out of main area to grid
                        this.updateDropMessages();
                    }
                });
            }
        }
        
        initGridSortable() {
            if ($.fn.sortable) {
                // Make grid columns sortable and droppable
                $('.fb-grid-drop-zone').sortable({
                    items: '.fb-field-card',
                    handle: '.fb-field-card-header',
                    cancel: '.fb-field-actions',
                    connectWith: '.fb-grid-drop-zone, #fb-form-fields',
                    placeholder: 'ui-sortable-placeholder',
                    tolerance: 'pointer',
                    helper: 'original',
                    distance: 3,
                    delay: 0,
                    refreshPositions: true,
                    forceHelperSize: true,
                    forcePlaceholderSize: true,
                    // Only accept field cards, reject grid containers
                    accept: '.fb-field-card',
                    start: (e, ui) => {
                        ui.placeholder.height(ui.item.height());
                        ui.item.addClass('fb-dragging');
                        $('.fb-grid-drop-zone').addClass('sortable-active');
                        // Hide drop message when dragging starts
                        $('.fb-drop-message').hide();
                    },
                    stop: (e, ui) => {
                        ui.item.removeClass('fb-dragging');
                        $('.fb-grid-drop-zone').removeClass('sortable-active');
                        this.updateFieldIndices();
                        this.updateHiddenField();
                        this.updateEmptyState();
                        this.updateDropMessages();
                    },
                    receive: (e, ui) => {
                        // Reject grid containers if somehow they get here
                        if (ui.item.hasClass('fb-grid-container')) {
                            $(ui.sender).sortable('cancel');
                            return false;
                        }
                        // Called when an item is moved into this sortable from another
                        this.updateDropMessages();
                    },
                    remove: (e, ui) => {
                        // Called when an item is moved out of this sortable to another
                        this.updateDropMessages();
                    },
                    over: (e, ui) => {
                        // Reject grid containers
                        if (ui.item.hasClass('fb-grid-container')) {
                            return false;
                        }
                        $(e.target).addClass('ui-droppable-hover');
                    },
                    out: (e, ui) => {
                        $(e.target).removeClass('ui-droppable-hover');
                    }
                });
                
                // Update the main form fields sortable to connect with grid zones
                // But only for field cards, not grid containers
                $('#fb-form-fields').sortable('option', 'connectWith', '.fb-grid-drop-zone');
            }
        }
        
        updateDropMessages() {
            $('.fb-grid-drop-zone').each(function() {
                const $zone = $(this);
                const fieldCount = $zone.find('.fb-field-card').length;
                const columnIndex = $zone.closest('.fb-grid-column').data('column');
                
                // Always clean up existing placeholders and add buttons first
                $zone.find('.fb-drop-message').remove();
                $zone.find('.fb-grid-add-field-btn').remove();
                
                if (fieldCount === 0) {
                    // Empty column: Create centered placeholder with add button
                    const placeholderHtml = `
                        <p class="fb-drop-message">
                            Drop form fields here
                            <br>
                            <button type="button" class="fb-grid-add-field-btn" data-column="${columnIndex}" title="Add field to this column">+</button>
                        </p>
                    `;
                    $zone.append(placeholderHtml);
                } else {
                    // Non-empty column: Add bottom add button (always last element)
                    const bottomAddBtnHtml = `
                        <button type="button" class="fb-grid-add-field-btn fb-grid-add-field-btn-bottom" data-column="${columnIndex}" title="Add field to this column">
                            <span class="dashicons dashicons-plus"></span>
                        </button>
                    `;
                    $zone.append(bottomAddBtnHtml);
                }
            });
        }
        
        showFieldTypeModal() {
            $('#fb-field-types-modal').show();
        }
        
        hideFieldTypeModal() {
            $('#fb-field-types-modal').hide();
        }
        
        switchTab(tabId) {
            // Remove active class from all tabs and content
            $('.fb-tab-button').removeClass('active');
            $('.fb-tab-content').removeClass('active');
            
            // Add active class to selected tab and content
            $(`.fb-tab-button[data-tab="${tabId}"]`).addClass('active');
            $(`.fb-tab-content[data-tab="${tabId}"]`).addClass('active');
        }
        
        addGridLayout(layoutType) {
            // Define grid layout configurations
            const layoutConfigs = {
                '1-col': { columns: 1, widths: ['100%'] },
                '2-col': { columns: 2, widths: ['50%', '50%'] },
                '3-col': { columns: 3, widths: ['33.33%', '33.33%', '33.33%'] },
                '4-col': { columns: 4, widths: ['25%', '25%', '25%', '25%'] },
                '2-3_1-3': { columns: 2, widths: ['66.67%', '33.33%'] },
                '1-3_2-3': { columns: 2, widths: ['33.33%', '66.67%'] },
                '3-4_1-4': { columns: 2, widths: ['75%', '25%'] },
                '1-4_3-4': { columns: 2, widths: ['25%', '75%'] }
            };
            
            const config = layoutConfigs[layoutType];
            if (!config) return;
            
            // Generate unique ID for this grid
            const gridId = 'grid-' + Date.now();
            
            // Create grid HTML
            let gridHtml = `
                <div class="fb-grid-container" data-grid-id="${gridId}" data-layout="${layoutType}">
                    <div class="fb-grid-header" title="Drag to reorder grid">
                        <span class="fb-grid-drag-handle">
                            <span class="dashicons dashicons-move"></span>
                            Grid Layout: ${this.getGridLayoutLabel(layoutType)}
                        </span>
                        <button type="button" class="fb-grid-delete-btn">
                            <span class="dashicons dashicons-trash"></span>
                        </button>
                    </div>
                    <div class="fb-grid-content">
            `;
            
            for (let i = 0; i < config.columns; i++) {
                gridHtml += `
                    <div class="fb-grid-column" data-column="${i}">
                        <div class="fb-grid-column-content">
                            <div class="fb-grid-drop-zone">
                                <!-- Placeholder will be added dynamically by updateDropMessages() -->
                            </div>
                        </div>
                    </div>
                `;
            }
            
            gridHtml += `
                    </div>
                </div>
            `;
            
            // Add to form fields container
            $('#fb-form-fields').append(gridHtml);
            
            // Re-initialize sortable for new grid columns
            this.initGridSortable();
            
            // Update field indices and hidden field
            this.updateFieldIndices();
            this.updateHiddenField();
            this.updateEmptyState();
            this.updateDropMessages(); // Add placeholders to new empty columns
        }
        
        getGridLayoutLabel(layoutType) {
            const labels = {
                '1-col': '1 Column',
                '2-col': '2 Columns',
                '3-col': '3 Columns', 
                '4-col': '4 Columns',
                '2-3_1-3': '2/3 + 1/3',
                '1-3_2-3': '1/3 + 2/3',
                '3-4_1-4': '3/4 + 1/4',
                '1-4_3-4': '1/4 + 3/4'
            };
            return labels[layoutType] || 'Grid Layout';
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
                    options: [],
                    date_picker_ui: true,
                    date_format: 'YYYY-MM-DD',
                    disable_past_dates: false,
                    disable_future_dates: false,
                    min_date: '',
                    max_date: '',
                    relative_date_rule: '',
                    relative_date_days: '',
                    auto_fill_today: false,
                    disabled: false,
                    tooltip: '',
                    help_text: ''
                },
                time: {
                    type: 'time',
                    label: 'Time',
                    placeholder: '',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: [],
                    time_format: '24-hour',
                    default_time: '',
                    custom_time_value: '',
                    time_step: '15',
                    auto_fill_current_time: false,
                    time_source: 'local',
                    exclude_times_list: [],
                    disabled: false,
                    tooltip: '',
                    help_text: ''
                },
                selectbox: {
                    type: 'selectbox',
                    label: 'Select Option',
                    placeholder: 'Choose an option',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: [
                        { text: 'Option 1', default: false, disabled: false },
                        { text: 'Option 2', default: false, disabled: false },
                        { text: 'Option 3', default: false, disabled: false }
                    ]
                },
                radio: {
                    type: 'radio',
                    label: 'Choose One',
                    placeholder: '',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: [
                        { text: 'Option 1', default: false, disabled: false },
                        { text: 'Option 2', default: false, disabled: false },
                        { text: 'Option 3', default: false, disabled: false }
                    ]
                },
                checkbox: {
                    type: 'checkbox',
                    label: 'Select Multiple',
                    placeholder: '',
                    default_value: '',
                    required: false,
                    custom_class: '',
                    advanced_options: false,
                    options: [
                        { text: 'Option 1', default: false, disabled: false },
                        { text: 'Option 2', default: false, disabled: false },
                        { text: 'Option 3', default: false, disabled: false }
                    ]
                }
            };
            
            const field = defaultFields[fieldType] || defaultFields.textbox;
            const fieldHtml = this.generateFieldCard(field, this.fieldIndex);
            
            // Check if we're adding to a specific grid column
            if (this.currentTargetColumn && this.currentTargetColumn.length > 0) {
                // Store reference to the target column before clearing it
                const $targetColumn = this.currentTargetColumn;
                
                // First, explicitly remove any placeholder content from the target column
                $targetColumn.find('.fb-drop-message').remove();
                $targetColumn.find('.fb-grid-add-field-btn').remove();
                
                // Then add the field to the now-empty column
                $targetColumn.append(fieldHtml);
                
                // Immediately add a bottom add button to the column
                const columnIndex = $targetColumn.closest('.fb-grid-column').data('column');
                const bottomAddBtnHtml = `
                    <button type="button" class="fb-grid-add-field-btn fb-grid-add-field-btn-bottom" data-column="${columnIndex}" title="Add field to this column">
                        <span class="dashicons dashicons-plus"></span>
                    </button>
                `;
                $targetColumn.append(bottomAddBtnHtml);
                
                const newField = $targetColumn.find('.fb-field-card').last();
                this.editField(newField);
                
                // Clear the target column reference
                this.currentTargetColumn = null;
                
                // Update drop messages for all OTHER columns (not the one we just modified)
                $('.fb-grid-drop-zone').not($targetColumn).each(function() {
                    const $zone = $(this);
                    const fieldCount = $zone.find('.fb-field-card').length;
                    const colIndex = $zone.closest('.fb-grid-column').data('column');
                    
                    // Clean up existing placeholders and add buttons
                    $zone.find('.fb-drop-message').remove();
                    $zone.find('.fb-grid-add-field-btn').remove();
                    
                    if (fieldCount === 0) {
                        // Empty column: Create centered placeholder with add button
                        const placeholderHtml = `
                            <p class="fb-drop-message">
                                Drop form fields here
                                <br>
                                <button type="button" class="fb-grid-add-field-btn" data-column="${colIndex}" title="Add field to this column">+</button>
                            </p>
                        `;
                        $zone.append(placeholderHtml);
                    } else {
                        // Non-empty column: Add bottom add button (always last element)
                        const bottomBtnHtml = `
                            <button type="button" class="fb-grid-add-field-btn fb-grid-add-field-btn-bottom" data-column="${colIndex}" title="Add field to this column">
                                <span class="dashicons dashicons-plus"></span>
                            </button>
                        `;
                        $zone.append(bottomBtnHtml);
                    }
                });
            } else {
                // Default behavior - add to main form fields area
                $('#fb-form-fields').append(fieldHtml);
                const newField = $('#fb-form-fields .fb-field-card').last();
                this.editField(newField);
            }
            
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
            const optionsHtml = hasOptions ? this.generateOptionsHtml(field.options, field.type) : '';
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
                                ${field.type !== 'date' && field.type !== 'time' && field.type !== 'checkbox' && field.type !== 'radio' ? `
                                <tr>
                                    <td><label>Placeholder:</label></td>
                                    <td><input type="text" class="fb-field-placeholder" value="${this.escapeHtml(field.placeholder)}" /></td>
                                </tr>
                                ` : ''}
                                ${field.type !== 'time' && field.type !== 'checkbox' && field.type !== 'radio' && field.type !== 'selectbox' ? `
                                <tr>
                                    <td><label>${field.type === 'date' ? 'Default Date:' : 'Default Value:'}</label></td>
                                    <td><input type="${field.type === 'date' ? 'date' : 'text'}" class="fb-field-default-value" value="${this.escapeHtml(field.default_value)}" /></td>
                                </tr>
                                ` : ''}
                                <tr>
                                    <td><label>Required:</label></td>
                                    <td>
                                        <label class="fb-toggle">
                                            <input type="checkbox" class="fb-field-required" ${field.required ? 'checked' : ''} />
                                            <span class="fb-toggle-slider"></span>
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <td><label>Custom Class:</label></td>
                                    <td><input type="text" class="fb-field-custom-class" value="${this.escapeHtml(field.custom_class)}" placeholder="CSS class name" /></td>
                                </tr>
                                ${optionsRow}
                                <tr>
                                    <td><label>Advanced Options:</label></td>
                                    <td>
                                        <label class="fb-toggle">
                                            <input type="checkbox" class="fb-field-advanced-options" ${field.advanced_options ? 'checked' : ''} />
                                            <span class="fb-toggle-slider"></span>
                                        </label>
                                        <p class="description">Enable advanced field configuration options</p>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Advanced Options Panel -->
                            <div class="fb-advanced-options-panel" style="${field.advanced_options ? '' : 'display: none;'}">
                                <h4>Advanced Settings</h4>
                                <table class="fb-field-settings-table">
                                    ${this.generateAdvancedOptionsHtml(field)}
                                </table>
                            </div>
                            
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
        
        generateOptionsHtml(options, fieldType = 'selectbox') {
            if (!Array.isArray(options)) return '';
            
            return options.map((option, index) => {
                // Handle both string options (legacy) and object options (new format)
                const optionText = typeof option === 'string' ? option : option.text || '';
                const isDefault = typeof option === 'object' ? option.default : false;
                const isDisabled = typeof option === 'object' ? option.disabled : false;
                
                return `
                    <div class="fb-option-row" data-option-index="${index}">
                        <div class="fb-option-controls">
                            <button type="button" class="fb-option-move-up" title="Move Up">
                                <span class="dashicons dashicons-arrow-up-alt2"></span>
                            </button>
                            <button type="button" class="fb-option-move-down" title="Move Down">
                                <span class="dashicons dashicons-arrow-down-alt2"></span>
                            </button>
                        </div>
                        <input type="text" class="fb-option-value" value="${this.escapeHtml(optionText)}" placeholder="Option text" />
                        <div class="fb-option-settings">
                            <label class="fb-option-default${isDefault ? ' selected' : ''}" title="Default selected">
                                <input type="${fieldType === 'checkbox' ? 'checkbox' : 'radio'}" name="fb-default-option" ${isDefault ? 'checked' : ''} />
                                <span class="dashicons dashicons-yes"></span>
                            </label>
                            <label class="fb-option-disabled${isDisabled ? ' selected' : ''}" title="Disabled option">
                                <input type="checkbox" class="fb-option-disabled-input" ${isDisabled ? 'checked' : ''} />
                                <span class="dashicons dashicons-dismiss"></span>
                            </label>
                        </div>
                        <button type="button" class="fb-remove-option" title="Remove Option">
                            <span class="dashicons dashicons-no-alt"></span>
                        </button>
                    </div>
                `;
            }).join('');
        }
        
        generateAdvancedOptionsHtml(field) {
            switch (field.type) {
                case 'textbox':
                    return this.generateTextAdvancedOptions(field);
                case 'email':
                    return this.generateEmailAdvancedOptions(field);
                case 'number':
                    return this.generateNumberAdvancedOptions(field);
                case 'password':
                    return this.generatePasswordAdvancedOptions(field);
                case 'textarea':
                    return this.generateTextareaAdvancedOptions(field);
                case 'date':
                    return this.generateDateAdvancedOptions(field);
                case 'time':
                    return this.generateTimeAdvancedOptions(field);
                case 'selectbox':
                    return this.generateSelectboxAdvancedOptions(field);
                case 'radio':
                    return this.generateRadioAdvancedOptions(field);
                case 'checkbox':
                    return this.generateCheckboxAdvancedOptions(field);
                default:
                    return '';
            }
        }
        
        generateTextAdvancedOptions(field) {
            return `
                <tr>
                    <td><label>Min Length:</label></td>
                    <td><input type="number" class="fb-field-min-length" value="${field.min_length || ''}" min="0" placeholder="Minimum characters" /></td>
                </tr>
                <tr>
                    <td><label>Max Length:</label></td>
                    <td><input type="number" class="fb-field-max-length" value="${field.max_length || ''}" min="0" placeholder="Maximum characters" /></td>
                </tr>
                <tr>
                    <td><label>Character Counter:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-character-counter" ${field.character_counter ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Show character count vs maximum</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Read-Only:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-readonly" ${field.readonly ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Disabled:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-disabled" ${field.disabled ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Tooltip:</label></td>
                    <td><input type="text" class="fb-field-tooltip" value="${this.escapeHtml(field.tooltip || '')}" placeholder="Tooltip text on hover" /></td>
                </tr>
                <tr>
                    <td><label>Help Text:</label></td>
                    <td><textarea class="fb-field-help-text" rows="2" placeholder="Help text below field">${this.escapeHtml(field.help_text || '')}</textarea></td>
                </tr>
            `;
        }
        
        generateSelectboxAdvancedOptions(field) {
            return `
                <tr>
                    <td><label>Multi-Select:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-multi-select" ${field.multi_select ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Allow selecting multiple options</p>
                    </td>
                </tr>
                <tr class="fb-multi-select-options" style="${field.multi_select ? '' : 'display: none;'}">
                    <td><label>Min Selections:</label></td>
                    <td><input type="number" class="fb-field-min-selections" value="${field.min_selections || ''}" min="0" placeholder="Minimum selections required" /></td>
                </tr>
                <tr class="fb-multi-select-options" style="${field.multi_select ? '' : 'display: none;'}">
                    <td><label>Max Selections:</label></td>
                    <td><input type="number" class="fb-field-max-selections" value="${field.max_selections || ''}" min="0" placeholder="Maximum selections allowed" /></td>
                </tr>
                <tr>
                    <td><label>Searchable/Filterable:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-searchable" ${field.searchable ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Type-to-search when list is long</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Tooltip:</label></td>
                    <td><input type="text" class="fb-field-tooltip" value="${this.escapeHtml(field.tooltip || '')}" placeholder="Tooltip text on hover" /></td>
                </tr>
                <tr>
                    <td><label>Help Text:</label></td>
                    <td><textarea class="fb-field-help-text" rows="2" placeholder="Help text below field">${this.escapeHtml(field.help_text || '')}</textarea></td>
                </tr>
            `;
        }
        
        generateCheckboxAdvancedOptions(field) {
            return `
                <tr>
                    <td><label>Min Selections:</label></td>
                    <td><input type="number" class="fb-field-min-selections" value="${field.min_selections || ''}" min="0" placeholder="Minimum selections required" /></td>
                </tr>
                <tr>
                    <td><label>Max Selections:</label></td>
                    <td><input type="number" class="fb-field-max-selections" value="${field.max_selections || ''}" min="0" placeholder="Maximum selections allowed" /></td>
                </tr>
                <tr>
                    <td><label>Tooltip:</label></td>
                    <td><input type="text" class="fb-field-tooltip" value="${this.escapeHtml(field.tooltip || '')}" placeholder="Tooltip text on hover" /></td>
                </tr>
                <tr>
                    <td><label>Help Text:</label></td>
                    <td><textarea class="fb-field-help-text" rows="2" placeholder="Help text below field">${this.escapeHtml(field.help_text || '')}</textarea></td>
                </tr>
            `;
        }
        
        generateRadioAdvancedOptions(field) {
            return `
                <tr>
                    <td><label>Tooltip:</label></td>
                    <td><input type="text" class="fb-field-tooltip" value="${this.escapeHtml(field.tooltip || '')}" placeholder="Tooltip text on hover" /></td>
                </tr>
                <tr>
                    <td><label>Help Text:</label></td>
                    <td><textarea class="fb-field-help-text" rows="2" placeholder="Help text below field">${this.escapeHtml(field.help_text || '')}</textarea></td>
                </tr>
            `;
        }
        
        generateEmailAdvancedOptions(field) {
            return `
                <tr>
                    <td><label>Read-Only:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-readonly" ${field.readonly ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Disabled:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-disabled" ${field.disabled ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Confirm Email:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-confirm-email" ${field.confirm_email ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Require email confirmation field</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Block Email Domains:</label></td>
                    <td><input type="text" class="fb-field-domain-restriction" value="${this.escapeHtml(field.domain_restriction || '')}" placeholder="e.g., tempmail.com, 10minutemail.com" /></td>
                </tr>
                <tr>
                    <td><label>Block Disposable Email:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-blacklist-disposable" ${field.blacklist_disposable ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Block temporary/disposable email addresses</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Tooltip:</label></td>
                    <td><input type="text" class="fb-field-tooltip" value="${this.escapeHtml(field.tooltip || '')}" placeholder="Tooltip text on hover" /></td>
                </tr>
                <tr>
                    <td><label>Help Text:</label></td>
                    <td><textarea class="fb-field-help-text" rows="2" placeholder="Help text below field">${this.escapeHtml(field.help_text || '')}</textarea></td>
                </tr>
            `;
        }
        
        generateNumberAdvancedOptions(field) {
            // Auto Format should be visible only when validation rule is not "None"
            const showAutoFormat = field.validation_rule && field.validation_rule !== '';
            
            return `
                <tr>
                    <td><label>Min Value:</label></td>
                    <td><input type="number" class="fb-field-min-value" value="${field.min_value || ''}" placeholder="Minimum value" /></td>
                </tr>
                <tr>
                    <td><label>Max Value:</label></td>
                    <td><input type="number" class="fb-field-max-value" value="${field.max_value || ''}" placeholder="Maximum value" /></td>
                </tr>
                <tr>
                    <td><label>Step:</label></td>
                    <td><input type="number" class="fb-field-step" value="${field.step || ''}" step="0.01" placeholder="e.g., 0.01" /></td>
                </tr>
                <tr>
                    <td><label>Read-Only:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-readonly" ${field.readonly ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Disabled:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-disabled" ${field.disabled ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Validation Rule:</label></td>
                    <td>
                        <select class="fb-field-validation-rule fb-validation-rule-select">
                            <option value="" ${!field.validation_rule ? 'selected' : ''}>None</option>
                            <option value="positive" ${field.validation_rule === 'positive' ? 'selected' : ''}>Positive Numbers Only</option>
                            <option value="negative" ${field.validation_rule === 'negative' ? 'selected' : ''}>Negative Numbers Only</option>
                            <option value="integer" ${field.validation_rule === 'integer' ? 'selected' : ''}>Integers Only</option>
                            <option value="decimal" ${field.validation_rule === 'decimal' ? 'selected' : ''}>Decimals Only</option>
                        </select>
                    </td>
                </tr>
                <tr class="fb-auto-format-row" style="${showAutoFormat ? '' : 'display: none;'}">
                    <td><label>Auto-Format:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-auto-format" ${field.auto_format ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Format numbers based on validation rule on focus out</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Prefix:</label></td>
                    <td><input type="text" class="fb-field-prefix" value="${this.escapeHtml(field.prefix || '')}" placeholder="e.g., $" /></td>
                </tr>
                <tr>
                    <td><label>Suffix:</label></td>
                    <td><input type="text" class="fb-field-suffix" value="${this.escapeHtml(field.suffix || '')}" placeholder="e.g., %" /></td>
                </tr>
                <tr>
                    <td><label>Tooltip:</label></td>
                    <td><input type="text" class="fb-field-tooltip" value="${this.escapeHtml(field.tooltip || '')}" placeholder="Tooltip text on hover" /></td>
                </tr>
                <tr>
                    <td><label>Help Text:</label></td>
                    <td><textarea class="fb-field-help-text" rows="2" placeholder="Help text below field">${this.escapeHtml(field.help_text || '')}</textarea></td>
                </tr>
            `;
        }
        
        generatePasswordAdvancedOptions(field) {
            return `
                <tr>
                    <td><label>Min Length:</label></td>
                    <td><input type="number" class="fb-field-min-length" value="${field.min_length || ''}" min="0" placeholder="Minimum characters" /></td>
                </tr>
                <tr>
                    <td><label>Max Length:</label></td>
                    <td><input type="number" class="fb-field-max-length" value="${field.max_length || ''}" min="0" placeholder="Maximum characters" /></td>
                </tr>
                <tr>
                    <td><label>Character Counter:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-character-counter" ${field.character_counter ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Show character count vs maximum</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Password Strength:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-password-strength" ${field.password_strength ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Show password strength indicator</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Require Uppercase:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-require-uppercase" ${field.require_uppercase ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Require Lowercase:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-require-lowercase" ${field.require_lowercase ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Require Numbers:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-require-numbers" ${field.require_numbers ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Require Symbols:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-require-symbols" ${field.require_symbols ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Show/Hide Toggle:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-show-hide-toggle" ${field.show_hide_toggle ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Allow users to toggle password visibility</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Confirm Password:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-confirm-password" ${field.confirm_password ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Require password confirmation field</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Disallow Common:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-disallow-common" ${field.disallow_common ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Block common passwords</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Prevent Copy/Paste:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-prevent-copy-paste" ${field.prevent_copy_paste ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Disable copying and pasting</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Tooltip:</label></td>
                    <td><input type="text" class="fb-field-tooltip" value="${this.escapeHtml(field.tooltip || '')}" placeholder="Tooltip text on hover" /></td>
                </tr>
                <tr>
                    <td><label>Help Text:</label></td>
                    <td><textarea class="fb-field-help-text" rows="2" placeholder="Help text below field">${this.escapeHtml(field.help_text || '')}</textarea></td>
                </tr>
            `;
        }
        
        generateTextareaAdvancedOptions(field) {
            return `
                <tr>
                    <td><label>Min Length:</label></td>
                    <td><input type="number" class="fb-field-min-length" value="${field.min_length || ''}" min="0" placeholder="Minimum characters" /></td>
                </tr>
                <tr>
                    <td><label>Max Length:</label></td>
                    <td><input type="number" class="fb-field-max-length" value="${field.max_length || ''}" min="0" placeholder="Maximum characters" /></td>
                </tr>
                <tr>
                    <td><label>Character Counter:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-character-counter" ${field.character_counter ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Show character count vs maximum</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Read-Only:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-readonly" ${field.readonly ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Disabled:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-disabled" ${field.disabled ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Resizable:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-resizable" ${field.resizable !== false ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Allow users to resize textarea</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Rows:</label></td>
                    <td><input type="number" class="fb-field-rows" value="${field.rows || '4'}" min="1" max="20" placeholder="Number of rows" /></td>
                </tr>
                <tr>
                    <td><label>Validation Rule:</label></td>
                    <td>
                        <select class="fb-field-validation-rule fb-validation-rule-select">
                            <option value="" ${!field.validation_rule ? 'selected' : ''}>None</option>
                            <option value="no_links" ${field.validation_rule === 'no_links' ? 'selected' : ''}>No Links Allowed</option>
                            <option value="letters_only" ${field.validation_rule === 'letters_only' ? 'selected' : ''}>Letters Only</option>
                            <option value="no_html" ${field.validation_rule === 'no_html' ? 'selected' : ''}>No HTML Tags</option>
                            <option value="custom_regex" ${field.validation_rule === 'custom_regex' ? 'selected' : ''}>Custom Regex</option>
                        </select>
                    </td>
                </tr>
                <tr class="fb-custom-regex-row" style="${field.validation_rule === 'custom_regex' ? '' : 'display: none;'}">
                    <td><label>Custom Regex:</label></td>
                    <td><input type="text" class="fb-field-custom-validation-regex" value="${this.escapeHtml(field.custom_validation_regex || '')}" placeholder="Regular expression pattern" /></td>
                </tr>
                <tr>
                    <td><label>Tooltip:</label></td>
                    <td><input type="text" class="fb-field-tooltip" value="${this.escapeHtml(field.tooltip || '')}" placeholder="Tooltip text on hover" /></td>
                </tr>
                <tr>
                    <td><label>Help Text:</label></td>
                    <td><textarea class="fb-field-help-text" rows="2" placeholder="Help text below field">${this.escapeHtml(field.help_text || '')}</textarea></td>
                </tr>
            `;
        }
        
        generateDateAdvancedOptions(field) {
            return `
                <tr>
                    <td><label>Disabled:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-disabled" ${field.disabled ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Disable the date field completely</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Date Format:</label></td>
                    <td>
                        <select class="fb-field-date-format">
                            <option value="YYYY-MM-DD" ${field.date_format === 'YYYY-MM-DD' ? 'selected' : ''}>YYYY-MM-DD</option>
                            <option value="MM/DD/YYYY" ${field.date_format === 'MM/DD/YYYY' ? 'selected' : ''}>MM/DD/YYYY</option>
                            <option value="DD/MM/YYYY" ${field.date_format === 'DD/MM/YYYY' ? 'selected' : ''}>DD/MM/YYYY</option>
                            <option value="DD-MM-YYYY" ${field.date_format === 'DD-MM-YYYY' ? 'selected' : ''}>DD-MM-YYYY</option>
                        </select>
                    </td>
                </tr>
                <!-- Date Picker UI removed - now using custom date picker by default -->
                <tr>
                    <td><label>Disable Past Dates:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-disable-past-dates" ${field.disable_past_dates ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Disable Future Dates:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-disable-future-dates" ${field.disable_future_dates ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Min Date:</label></td>
                    <td><input type="date" class="fb-field-min-date" value="${field.min_date || ''}" /></td>
                </tr>
                <tr>
                    <td><label>Max Date:</label></td>
                    <td><input type="date" class="fb-field-max-date" value="${field.max_date || ''}" /></td>
                </tr>
                <tr>
                    <td><label>Relative Date Rule:</label></td>
                    <td>
                        <select class="fb-field-relative-date-rule">
                            <option value="" ${!field.relative_date_rule ? 'selected' : ''}>None</option>
                            <option value="days_from_today" ${field.relative_date_rule === 'days_from_today' ? 'selected' : ''}>X days from today</option>
                            <option value="days_before_today" ${field.relative_date_rule === 'days_before_today' ? 'selected' : ''}>X days before today</option>
                            <option value="within_days" ${field.relative_date_rule === 'within_days' ? 'selected' : ''}>Within X days of today</option>
                        </select>
                    </td>
                </tr>
                <tr class="fb-relative-date-days-row" style="${field.relative_date_rule ? '' : 'display: none;'}">
                    <td><label>Number of Days:</label></td>
                    <td><input type="number" class="fb-field-relative-date-days" value="${field.relative_date_days || ''}" placeholder="Number of days" min="0" /></td>
                </tr>
                <tr>
                    <td><label>Auto-fill Today:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-auto-fill-today" ${field.auto_fill_today ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Automatically fill with today's date</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Tooltip:</label></td>
                    <td><input type="text" class="fb-field-tooltip" value="${this.escapeHtml(field.tooltip || '')}" placeholder="Tooltip text on hover" /></td>
                </tr>
                <tr>
                    <td><label>Help Text:</label></td>
                    <td><textarea class="fb-field-help-text" rows="2" placeholder="Help text below field">${this.escapeHtml(field.help_text || '')}</textarea></td>
                </tr>
            `;
        }
        
        generateTimeAdvancedOptions(field) {
            return `
                <tr>
                    <td><label>Disabled:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-disabled" ${field.disabled ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                    </td>
                </tr>
                <tr>
                    <td><label>Time Format:</label></td>
                    <td>
                        <select class="fb-field-time-format">
                            <option value="24-hour" ${field.time_format === '24-hour' ? 'selected' : ''}>24 Hour (HH:MM)</option>
                            <option value="12-hour" ${field.time_format === '12-hour' ? 'selected' : ''}>12 Hour (h:MM AM/PM)</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td><label>Default Time:</label></td>
                    <td>
                        <select class="fb-field-default-time">
                            <option value="" ${field.default_time === '' ? 'selected' : ''}>None</option>
                            <option value="current" ${field.default_time === 'current' ? 'selected' : ''}>Current Time</option>
                            <option value="opening_hours" ${field.default_time === 'opening_hours' ? 'selected' : ''}>Opening Hours (9:00 AM)</option>
                            <option value="custom" ${field.default_time === 'custom' ? 'selected' : ''}>Custom Time</option>
                        </select>
                    </td>
                </tr>
                <tr class="fb-custom-time-row" style="${field.default_time === 'custom' ? '' : 'display: none;'}">
                    <td><label>Custom Time Value:</label></td>
                    <td><input type="time" class="fb-field-custom-time-value" value="${field.custom_time_value || ''}" placeholder="Select custom time" /></td>
                </tr>
                <tr>
                    <td><label>Time Step (Minutes):</label></td>
                    <td>
                        <select class="fb-field-time-step">
                            <option value="1" ${(field.time_step || '15') === '1' ? 'selected' : ''}>1 minute</option>
                            <option value="5" ${(field.time_step || '15') === '5' ? 'selected' : ''}>5 minutes</option>
                            <option value="10" ${(field.time_step || '15') === '10' ? 'selected' : ''}>10 minutes</option>
                            <option value="15" ${(field.time_step || '15') === '15' ? 'selected' : ''}>15 minutes</option>
                            <option value="30" ${(field.time_step || '15') === '30' ? 'selected' : ''}>30 minutes</option>
                        </select>
                        <p class="description">Time interval for the time picker dropdown</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Auto-fill Current Time:</label></td>
                    <td>
                        <label class="fb-toggle">
                            <input type="checkbox" class="fb-field-auto-fill-current-time" ${field.auto_fill_current_time ? 'checked' : ''} />
                            <span class="fb-toggle-slider"></span>
                        </label>
                        <p class="description">Automatically fill with current time</p>
                    </td>
                </tr>
                <tr class="fb-time-source-row" style="${field.auto_fill_current_time ? '' : 'display: none;'}">
                    <td><label>Time Source:</label></td>
                    <td>
                        <select class="fb-field-time-source">
                            <option value="local" ${(field.time_source || 'local') === 'local' ? 'selected' : ''}>Local Time (User's Computer)</option>
                            <option value="server" ${field.time_source === 'server' ? 'selected' : ''}>Server Time</option>
                        </select>
                        <p class="description">Choose whether to use local browser time or server time</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Exclude Times:</label></td>
                    <td>
                        <div class="fb-exclude-times">
                            ${this.generateExcludeTimesHtml(field.exclude_times_list || [])}
                            <button type="button" class="fb-add-exclude-time button button-small">
                                Add Exclude Time
                            </button>
                        </div>
                        <p class="description">Time ranges to exclude from selection</p>
                    </td>
                </tr>
                <tr>
                    <td><label>Tooltip:</label></td>
                    <td><input type="text" class="fb-field-tooltip" value="${this.escapeHtml(field.tooltip || '')}" placeholder="Tooltip text on hover" /></td>
                </tr>
                <tr>
                    <td><label>Help Text:</label></td>
                    <td><textarea class="fb-field-help-text" rows="2" placeholder="Help text below field">${this.escapeHtml(field.help_text || '')}</textarea></td>
                </tr>
                <tr>
                    <td colspan="2" style="text-align: center; padding-top: 15px; border-top: 1px solid #ddd;">
                        <button type="button" class="fb-reset-time-settings button button-secondary">
                            Reset Time Settings
                        </button>
                        <p class="description" style="margin-top: 5px; font-style: italic;">
                            Reset all time field settings to default values
                        </p>
                    </td>
                </tr>
            `;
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
            
            // Ensure advanced options panel state is correctly set based on checkbox
            const $advancedCheckbox = $fieldCard.find('.fb-field-advanced-options');
            const $advancedPanel = $fieldCard.find('.fb-advanced-options-panel');
            if ($advancedCheckbox.is(':checked')) {
                $advancedPanel.show();
            } else {
                $advancedPanel.hide();
            }
            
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
        
        updateFieldDataFromCard($fieldCard) {
            // Extract current field data from the card and update the stored JSON
            const fieldData = this.getFieldDataFromCard($fieldCard);
            $fieldCard.find('.fb-field-data').text(JSON.stringify(fieldData));
            
            // Update the hidden field for the form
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
                this.updateDropMessages(); // Update placeholders after field deletion
            }
        }
        
        deleteGrid($gridContainer) {
            if (confirm('Are you sure you want to delete this grid layout? All fields in this grid will also be deleted.')) {
                $gridContainer.remove();
                this.updateFieldIndices();
                this.updateHiddenField();
                this.updateEmptyState();
            }
        }
        
        addOption($optionsContainer) {
            // Get field type to determine radio vs checkbox for default selection
            const $fieldCard = $optionsContainer.closest('.fb-field-card');
            const fieldType = JSON.parse($fieldCard.find('.fb-field-data').text()).type;
            const newIndex = $optionsContainer.find('.fb-option-row').length;
            
            const optionHtml = `
                <div class="fb-option-row" data-option-index="${newIndex}">
                    <div class="fb-option-controls">
                        <button type="button" class="fb-option-move-up" title="Move Up">
                            <span class="dashicons dashicons-arrow-up-alt2"></span>
                        </button>
                        <button type="button" class="fb-option-move-down" title="Move Down">
                            <span class="dashicons dashicons-arrow-down-alt2"></span>
                        </button>
                    </div>
                    <input type="text" class="fb-option-value" value="" placeholder="Option text" />
                    <div class="fb-option-settings">
                        <label class="fb-option-default" title="Default selected">
                            <input type="${fieldType === 'checkbox' ? 'checkbox' : 'radio'}" name="fb-default-option" />
                            <span class="dashicons dashicons-yes"></span>
                        </label>
                        <label class="fb-option-disabled" title="Disabled option">
                            <input type="checkbox" class="fb-option-disabled-input" />
                            <span class="dashicons dashicons-dismiss"></span>
                        </label>
                    </div>
                    <button type="button" class="fb-remove-option" title="Remove Option">
                        <span class="dashicons dashicons-no-alt"></span>
                    </button>
                </div>
            `;
            
            $optionsContainer.find('.fb-add-option').before(optionHtml);
            
            // Focus on new option input
            $optionsContainer.find('.fb-option-value').last().focus();
            
            // Update field data when option is added
            const $parentFieldCard = $optionsContainer.closest('.fb-field-card');
            this.updateFieldDataFromCard($parentFieldCard);
        }
        
        moveOptionUp($optionRow) {
            const $prev = $optionRow.prev('.fb-option-row');
            if ($prev.length) {
                $optionRow.insertBefore($prev);
                this.updateOptionIndexes($optionRow.closest('.fb-field-options'));
                // Update field data when option order changes
                const $fieldCard = $optionRow.closest('.fb-field-card');
                this.updateFieldDataFromCard($fieldCard);
            }
        }
        
        moveOptionDown($optionRow) {
            const $next = $optionRow.next('.fb-option-row');
            if ($next.length) {
                $optionRow.insertAfter($next);
                this.updateOptionIndexes($optionRow.closest('.fb-field-options'));
                // Update field data when option order changes
                const $fieldCard = $optionRow.closest('.fb-field-card');
                this.updateFieldDataFromCard($fieldCard);
            }
        }
        
        updateOptionIndexes($optionsContainer) {
            $optionsContainer.find('.fb-option-row').each(function(index) {
                $(this).attr('data-option-index', index);
            });
        }
        
        generateExcludeTimesHtml(excludeTimes) {
            if (!Array.isArray(excludeTimes)) return '';
            
            return excludeTimes.map((timeRange, index) => {
                const fromTime = timeRange.from || '';
                const toTime = timeRange.to || '';
                const label = timeRange.label || '';
                
                return `
                    <div class="fb-exclude-time-row" data-exclude-index="${index}">
                        <input type="time" class="fb-exclude-from-time" value="${this.escapeHtml(fromTime)}" placeholder="From time" />
                        <span class="fb-exclude-time-separator">to</span>
                        <input type="time" class="fb-exclude-to-time" value="${this.escapeHtml(toTime)}" placeholder="To time" />
                        <input type="text" class="fb-exclude-time-label" value="${this.escapeHtml(label)}" placeholder="Label (optional)" />
                        <button type="button" class="fb-remove-exclude-time" title="Remove Time Range">
                            <span class="dashicons dashicons-no-alt"></span>
                        </button>
                    </div>
                `;
            }).join('');
        }
        
        addExcludeTime($excludeTimesContainer) {
            const newIndex = $excludeTimesContainer.find('.fb-exclude-time-row').length;
            
            const excludeTimeHtml = `
                <div class="fb-exclude-time-row" data-exclude-index="${newIndex}">
                    <input type="time" class="fb-exclude-from-time" value="" placeholder="From time" />
                    <span class="fb-exclude-time-separator">to</span>
                    <input type="time" class="fb-exclude-to-time" value="" placeholder="To time" />
                    <input type="text" class="fb-exclude-time-label" value="" placeholder="Label (optional)" />
                    <button type="button" class="fb-remove-exclude-time" title="Remove Time Range">
                        <span class="dashicons dashicons-no-alt"></span>
                    </button>
                </div>
            `;
            
            $excludeTimesContainer.find('.fb-add-exclude-time').before(excludeTimeHtml);
            
            // Focus on new from time input
            $excludeTimesContainer.find('.fb-exclude-from-time').last().focus();
        }
        
        parseExcludeTimesFromString(excludeTimesString) {
            if (!excludeTimesString) return [];
            
            const lines = excludeTimesString.split('\n');
            const excludeTimesList = [];
            
            lines.forEach(line => {
                line = line.trim();
                if (!line) return;
                
                // Match patterns like "12:00-13:00", "12:00-13:00 (lunch)", etc.
                const timeRangeMatch = line.match(/^(\d{1,2}:\d{2})-(\d{1,2}:\d{2})(?:\s*\(([^)]+)\))?/);
                if (timeRangeMatch) {
                    excludeTimesList.push({
                        from: timeRangeMatch[1],
                        to: timeRangeMatch[2],
                        label: timeRangeMatch[3] || ''
                    });
                } else {
                    // Handle single time or other formats
                    const singleTimeMatch = line.match(/^(\d{1,2}:\d{2})(?:\s*\(([^)]+)\))?/);
                    if (singleTimeMatch) {
                        excludeTimesList.push({
                            from: singleTimeMatch[1],
                            to: '',
                            label: singleTimeMatch[2] || ''
                        });
                    }
                }
            });
            
            return excludeTimesList;
        }
        
        getFieldDataFromCard($fieldCard) {
            const originalData = JSON.parse($fieldCard.find('.fb-field-data').text());
            
            const fieldData = {
                type: originalData.type,
                label: $fieldCard.find('.fb-field-label').val(),
                placeholder: $fieldCard.find('.fb-field-placeholder').length ? $fieldCard.find('.fb-field-placeholder').val() : '',
                default_value: $fieldCard.find('.fb-field-default-value').length ? $fieldCard.find('.fb-field-default-value').val() : '',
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
            $fieldCard.find('.fb-option-row').each(function() {
                const $optionRow = $(this);
                const value = $optionRow.find('.fb-option-value').val().trim();
                if (value) {
                    const isDefault = $optionRow.find('.fb-option-default input').is(':checked');
                    const isDisabled = $optionRow.find('.fb-option-disabled-input').is(':checked');
                    
                    fieldData.options.push({
                        text: value,
                        default: isDefault,
                        disabled: isDisabled
                    });
                }
            });
            
            // For backward compatibility, if options are simple strings, convert them
            if (fieldData.options.length === 0) {
                $fieldCard.find('.fb-option-value').each(function() {
                    const value = $(this).val().trim();
                    if (value) {
                        fieldData.options.push(value);
                    }
                });
            }
            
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
                    fieldData.min_selections = $fieldCard.find('.fb-field-min-selections').val();
                    fieldData.max_selections = $fieldCard.find('.fb-field-max-selections').val();
                    fieldData.searchable = $fieldCard.find('.fb-field-searchable').is(':checked');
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
                    fieldData.disabled = $fieldCard.find('.fb-field-disabled').is(':checked');
                    fieldData.date_format = $fieldCard.find('.fb-field-date-format').val();
                    // date_picker_ui is always true now - using custom date picker
                    fieldData.date_picker_ui = true;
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
                    fieldData.disabled = $fieldCard.find('.fb-field-disabled').is(':checked');
                    fieldData.time_format = $fieldCard.find('.fb-field-time-format').val();
                    fieldData.default_time = $fieldCard.find('.fb-field-default-time').val();
                    fieldData.custom_time_value = $fieldCard.find('.fb-field-custom-time-value').val();
                    fieldData.time_step = $fieldCard.find('.fb-field-time-step').val();
                    fieldData.auto_fill_current_time = $fieldCard.find('.fb-field-auto-fill-current-time').is(':checked');
                    fieldData.time_source = $fieldCard.find('.fb-field-time-source').val();
                    
                    // Collect exclude times from dynamic interface
                    const excludeTimesList = [];
                    $fieldCard.find('.fb-exclude-time-row').each(function() {
                        const fromTime = $(this).find('.fb-exclude-from-time').val();
                        const toTime = $(this).find('.fb-exclude-to-time').val();
                        const label = $(this).find('.fb-exclude-time-label').val();
                        
                        if (fromTime || toTime) {
                            excludeTimesList.push({
                                from: fromTime,
                                to: toTime,
                                label: label
                            });
                        }
                    });
                    fieldData.exclude_times_list = excludeTimesList;
                    
                    // Convert to old format for backward compatibility
                    fieldData.exclude_times = excludeTimesList.map(range => {
                        let timeStr = '';
                        if (range.from && range.to) {
                            timeStr = `${range.from}-${range.to}`;
                        } else if (range.from) {
                            timeStr = range.from;
                        } else if (range.to) {
                            timeStr = range.to;
                        }
                        return range.label ? `${timeStr} (${range.label})` : timeStr;
                    }).join('\n');
                    
                    fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
                    fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
                    break;
            }
        }
        
        populateFieldSettings($fieldCard, fieldData) {
            $fieldCard.find('.fb-field-label').val(fieldData.label || '');
            if ($fieldCard.find('.fb-field-placeholder').length) {
                $fieldCard.find('.fb-field-placeholder').val(fieldData.placeholder || '');
            }
            if ($fieldCard.find('.fb-field-default-value').length) {
                $fieldCard.find('.fb-field-default-value').val(fieldData.default_value || '');
            }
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
                const optionsHtml = this.generateOptionsHtml(fieldData.options, fieldData.type);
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
                    
                    // Trigger change event to properly update auto-format visibility
                    const $validationRuleSelect = $fieldCard.find('.fb-field-validation-rule');
                    setTimeout(() => {
                        $validationRuleSelect.trigger('change');
                    }, 100);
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
                    
                    // Trigger change event to properly update custom regex visibility
                    const $textareaValidationRuleSelect = $fieldCard.find('.fb-field-validation-rule');
                    setTimeout(() => {
                        $textareaValidationRuleSelect.trigger('change');
                    }, 100);
                    break;
                case 'selectbox':
                    $fieldCard.find('.fb-field-multi-select').prop('checked', fieldData.multi_select || false);
                    $fieldCard.find('.fb-field-min-selections').val(fieldData.min_selections || '');
                    $fieldCard.find('.fb-field-max-selections').val(fieldData.max_selections || '');
                    $fieldCard.find('.fb-field-searchable').prop('checked', fieldData.searchable || false);
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    
                    // Show/hide multi-select options based on multi_select value
                    const $multiSelectOptions = $fieldCard.find('.fb-multi-select-options');
                    if (fieldData.multi_select) {
                        $multiSelectOptions.show();
                    } else {
                        $multiSelectOptions.hide();
                    }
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
                    $fieldCard.find('.fb-field-disabled').prop('checked', fieldData.disabled || false);
                    $fieldCard.find('.fb-field-date-format').val(fieldData.date_format || 'YYYY-MM-DD');
                    // date_picker_ui is always true now - using custom date picker
                    $fieldCard.find('.fb-field-disable-past-dates').prop('checked', fieldData.disable_past_dates || false);
                    $fieldCard.find('.fb-field-disable-future-dates').prop('checked', fieldData.disable_future_dates || false);
                    $fieldCard.find('.fb-field-min-date').val(fieldData.min_date || '');
                    $fieldCard.find('.fb-field-max-date').val(fieldData.max_date || '');
                    $fieldCard.find('.fb-field-relative-date-rule').val(fieldData.relative_date_rule || '');
                    $fieldCard.find('.fb-field-relative-date-days').val(fieldData.relative_date_days || '');
                    $fieldCard.find('.fb-field-auto-fill-today').prop('checked', fieldData.auto_fill_today || false);
                    $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
                    $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
                    
                    // Show/hide relative date days row based on relative rule selection
                    const $relativeDateRule = $fieldCard.find('.fb-field-relative-date-rule');
                    const $relativeDateDaysRow = $fieldCard.find('.fb-relative-date-days-row');
                    if (fieldData.relative_date_rule) {
                        $relativeDateDaysRow.show();
                    } else {
                        $relativeDateDaysRow.hide();
                    }
                    break;
                case 'time':
                    $fieldCard.find('.fb-field-disabled').prop('checked', fieldData.disabled || false);
                    $fieldCard.find('.fb-field-time-format').val(fieldData.time_format || '24-hour');
                    $fieldCard.find('.fb-field-default-time').val(fieldData.default_time || '');
                    $fieldCard.find('.fb-field-custom-time-value').val(fieldData.custom_time_value || '');
                    $fieldCard.find('.fb-field-time-step').val(fieldData.time_step || '15');
                    $fieldCard.find('.fb-field-auto-fill-current-time').prop('checked', fieldData.auto_fill_current_time || false);
                    $fieldCard.find('.fb-field-time-source').val(fieldData.time_source || 'local');
                    
                    // Show/hide time source row based on auto-fill setting
                    const $timeSourceRow = $fieldCard.find('.fb-time-source-row');
                    if (fieldData.auto_fill_current_time) {
                        $timeSourceRow.show();
                    } else {
                        $timeSourceRow.hide();
                    }
                    
                    // Handle exclude times - populate dynamic interface
                    const $excludeTimesContainer = $fieldCard.find('.fb-exclude-times');
                    
                    // Clear existing exclude times
                    $excludeTimesContainer.find('.fb-exclude-time-row').remove();
                    
                    // Parse exclude times from old format if no new format exists
                    let excludeTimesList = fieldData.exclude_times_list || [];
                    if (!excludeTimesList.length && fieldData.exclude_times) {
                        excludeTimesList = this.parseExcludeTimesFromString(fieldData.exclude_times);
                    }
                    
                    // Generate and insert exclude times HTML
                    if (excludeTimesList.length > 0) {
                        const excludeTimesHtml = this.generateExcludeTimesHtml(excludeTimesList);
                        $excludeTimesContainer.find('.fb-add-exclude-time').before(excludeTimesHtml);
                    }
                    
                    // Show/hide custom time input based on default time selection
                    const $customTimeRow = $fieldCard.find('.fb-custom-time-row');
                    if (fieldData.default_time === 'custom') {
                        $customTimeRow.show();
                    } else {
                        $customTimeRow.hide();
                    }
                    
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
            const formData = {
                fields: [],
                grids: []
            };
            
            // Collect fields and grids in order
            $('#fb-form-fields').children().each(function() {
                const $element = $(this);
                
                if ($element.hasClass('fb-field-card')) {
                    // Regular field
                    const fieldData = JSON.parse($element.find('.fb-field-data').text());
                    formData.fields.push({
                        type: 'field',
                        data: fieldData
                    });
                } else if ($element.hasClass('fb-grid-container')) {
                    // Grid container
                    const gridData = {
                        type: 'grid',
                        id: $element.data('grid-id'),
                        layout: $element.data('layout'),
                        columns: []
                    };
                    
                    // Collect fields from each grid column
                    $element.find('.fb-grid-column').each(function(columnIndex) {
                        const columnFields = [];
                        $(this).find('.fb-grid-drop-zone .fb-field-card').each(function() {
                            const fieldData = JSON.parse($(this).find('.fb-field-data').text());
                            columnFields.push(fieldData);
                        });
                        gridData.columns.push(columnFields);
                    });
                    
                    formData.grids.push(gridData);
                    formData.fields.push(gridData);
                }
            });
            
            // For backward compatibility, also create the old format
            const allFields = [];
            this.collectAllFields($('#fb-form-fields'), allFields);
            
            // Save both formats
            $('#fb-form-fields-data').val(JSON.stringify(allFields));
            
            // Save the new grid-aware format to a separate hidden field
            if (!$('#fb-form-structure-data').length) {
                $('#fb-form-fields-data').after('<input type="hidden" id="fb-form-structure-data" name="fb_form_structure" value="">');
            }
            $('#fb-form-structure-data').val(JSON.stringify(formData));
        }
        
        collectAllFields($container, fieldsArray) {
            $container.find('.fb-field-card').each(function() {
                const fieldData = JSON.parse($(this).find('.fb-field-data').text());
                fieldsArray.push(fieldData);
            });
        }
        
        loadExistingFields() {
            try {
                // First try to load the new grid-aware structure
                const existingStructure = $('#fb-form-structure-data').val();
                if (existingStructure) {
                    const structure = JSON.parse(existingStructure);
                    if (structure && structure.fields && Array.isArray(structure.fields)) {
                        // Calculate field index based on all fields in the structure
                        let totalFields = 0;
                        structure.fields.forEach(item => {
                            if (item.type === 'field') {
                                totalFields++;
                            } else if (item.type === 'grid' && item.columns) {
                                item.columns.forEach(column => {
                                    if (Array.isArray(column)) {
                                        totalFields += column.length;
                                    }
                                });
                            }
                        });
                        this.fieldIndex = totalFields;
                        
                        // Initialize grid sortable since grids are already loaded from PHP
                        this.initGridSortable();
                        return;
                    }
                }
                
                // Fallback to legacy format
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
            
            // Initialize thank you behavior toggle on page load
            $('#fb-thank-you-behavior').trigger('change');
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
            
            // Reset thank you confirmation settings
            $('#fb-thank-you-behavior').val('message').trigger('change');
            $('#fb-thank-you-message').val('Thank you! Your form has been submitted successfully.');
            $('#fb-thank-you-redirect-page').val('').trigger('change');
        }
    }
    
    // Initialize Form Builder Admin
    new FormBuilderAdmin();
    
})(jQuery);
