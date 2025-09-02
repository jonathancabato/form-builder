(function($){
    'use strict';
    
    // Form Builder Admin Class - Now modular and delegating to specialized components
    class FormBuilderAdmin {
        constructor() {
            this.fieldManager = null;
            this.fieldManagement = null;
            this.formSettings = null;
            this.init();
        }
        
        init() {
            $(document).ready(() => {
                // Disable ALL jQuery UI animations for instant feedback
                $.fx.off = false; // Keep effects on for other parts, but control sortable specifically
                
                // Initialize modular components
                this.fieldManager = new FormBuilderFieldManager();
                this.fieldManagement = new FormBuilderFieldManagement(this.fieldManager);
                this.formSettings = new FormBuilderFormSettings();
                
                this.bindEvents();
                this.loadExistingFields();
                this.updateEmptyState();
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
            
            // Tab switching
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
        }
        
        showFieldTypeModal() {
            $('.fb-field-type-modal').show();
        }
        
        hideFieldTypeModal() {
            $('.fb-field-type-modal').hide();
        }
        
        switchTab(tabId) {
            // Hide all tab content
            $('.fb-tab-content').hide();
            $('.fb-tab-button').removeClass('active');
            
            // Show selected tab
            $(`#${tabId}`).show();
            $(`.fb-tab-button[data-tab="${tabId}"]`).addClass('active');
        }
        
        addGridLayout(layoutType) {
            // Simplified grid layout addition
            const gridHtml = this.generateGridHtml(layoutType);
            $('#fb-form-builder').append(gridHtml);
            
            this.initGridSortable();
            this.updateHiddenField();
            this.updateEmptyState();
            this.updateDropMessages();
        }
        
        generateGridHtml(layoutType) {
            const gridId = 'grid_' + Date.now();
            const columnCount = layoutType === '2-col' ? 2 : (layoutType === '3-col' ? 3 : 1);
            
            let columnsHtml = '';
            for (let i = 0; i < columnCount; i++) {
                columnsHtml += `
                    <div class="fb-grid-column" data-column="${i}">
                        <div class="fb-grid-drop-message">
                            <span class="dashicons dashicons-plus"></span>
                            <p>Drop fields here</p>
                        </div>
                    </div>
                `;
            }
            
            return `
                <div class="fb-grid-container" data-layout="${layoutType}" data-grid-id="${gridId}">
                    <div class="fb-grid-header">
                        <div class="fb-grid-title">
                            <span class="dashicons dashicons-grid-view"></span>
                            <strong>${this.getGridLayoutLabel(layoutType)}</strong>
                        </div>
                        <div class="fb-grid-actions">
                            <button type="button" class="fb-grid-delete" title="Delete Grid">
                                <span class="dashicons dashicons-trash"></span>
                            </button>
                        </div>
                    </div>
                    <div class="fb-grid fb-grid-${layoutType}">
                        ${columnsHtml}
                    </div>
                </div>
            `;
        }
        
        getGridLayoutLabel(layoutType) {
            const labels = {
                '2-col': '2 Columns',
                '3-col': '3 Columns',
                '1-col': '1 Column'
            };
            return labels[layoutType] || 'Grid';
        }
        
        initGridSortable() {
            // Initialize sortable for grid columns
            $('.fb-grid-column').sortable({
                items: '.fb-field-card',
                connectWith: '.fb-grid-column, #fb-form-builder',
                handle: '.fb-field-drag-handle',
                placeholder: 'fb-sortable-placeholder',
                tolerance: 'pointer',
                start: function(event, ui) {
                    ui.placeholder.height(ui.item.height());
                    ui.placeholder.addClass('fb-field-card');
                },
                update: () => {
                    this.updateHiddenField();
                    this.updateDropMessages();
                }
            });
        }
        
        updateDropMessages() {
            $('.fb-grid-column').each(function() {
                const $column = $(this);
                const $dropMessage = $column.find('.fb-grid-drop-message');
                
                if ($column.find('.fb-field-card').length > 0) {
                    $dropMessage.hide();
                } else {
                    $dropMessage.show();
                }
            });
        }
        
        loadExistingFields() {
            // Load existing fields from the hidden input
            const existingFields = $('#fb-form-fields-data').val();
            const existingStructure = $('#fb-form-structure-data').val();
            
            if (existingStructure) {
                try {
                    const structure = JSON.parse(existingStructure);
                    this.renderExistingStructure(structure);
                } catch (e) {
                    console.warn('Could not parse existing form structure');
                }
            } else if (existingFields) {
                try {
                    const fields = JSON.parse(existingFields);
                    this.renderExistingFields(fields);
                } catch (e) {
                    console.warn('Could not parse existing form fields');
                }
            }
        }
        
        renderExistingStructure(structure) {
            // Simplified rendering of existing structure
            if (structure.fields && Array.isArray(structure.fields)) {
                structure.fields.forEach((item, index) => {
                    if (item.type === 'field' && item.data) {
                        const fieldHtml = this.fieldManagement.generateFieldCard(item.data, index);
                        $('#fb-form-builder').append(fieldHtml);
                    } else if (item.type === 'grid') {
                        const gridHtml = this.generateGridHtml(item.layout);
                        $('#fb-form-builder').append(gridHtml);
                        
                        // Add fields to grid columns
                        if (item.columns && Array.isArray(item.columns)) {
                            item.columns.forEach((column, columnIndex) => {
                                if (Array.isArray(column)) {
                                    const $gridColumn = $('#fb-form-builder .fb-grid-container').last().find('.fb-grid-column').eq(columnIndex);
                                    column.forEach((field, fieldIndex) => {
                                        const fieldHtml = this.fieldManagement.generateFieldCard(field, fieldIndex);
                                        $gridColumn.append(fieldHtml);
                                    });
                                }
                            });
                        }
                    }
                });
            }
            
            this.initGridSortable();
        }
        
        renderExistingFields(fields) {
            // Render legacy format fields
            fields.forEach((field, index) => {
                const fieldHtml = this.fieldManagement.generateFieldCard(field, index);
                $('#fb-form-builder').append(fieldHtml);
            });
        }
        
        updateHiddenField() {
            // Collect all form data and update hidden field
            const formData = this.collectAllFields($('#fb-form-builder'), []);
            $('#fb-form-structure-data').val(JSON.stringify(formData));
        }
        
        collectAllFields($container, fieldsArray) {
            const structure = { fields: [] };
            
            $container.children('.fb-field-card, .fb-grid-container').each(function() {
                const $item = $(this);
                
                if ($item.hasClass('fb-field-card')) {
                    // Regular field
                    const fieldData = $item.find('.fb-field-data').text();
                    if (fieldData) {
                        try {
                            const field = JSON.parse(fieldData);
                            structure.fields.push({
                                type: 'field',
                                data: field
                            });
                        } catch (e) {
                            console.warn('Could not parse field data');
                        }
                    }
                } else if ($item.hasClass('fb-grid-container')) {
                    // Grid container
                    const layout = $item.data('layout');
                    const columns = [];
                    
                    $item.find('.fb-grid-column').each(function() {
                        const columnFields = [];
                        $(this).find('.fb-field-card').each(function() {
                            const fieldData = $(this).find('.fb-field-data').text();
                            if (fieldData) {
                                try {
                                    const field = JSON.parse(fieldData);
                                    columnFields.push(field);
                                } catch (e) {
                                    console.warn('Could not parse field data');
                                }
                            }
                        });
                        columns.push(columnFields);
                    });
                    
                    structure.fields.push({
                        type: 'grid',
                        layout: layout,
                        columns: columns
                    });
                }
            });
            
            return structure;
        }
        
        updateEmptyState() {
            const $formBuilder = $('#fb-form-builder');
            const $emptyState = $('.fb-empty-state');
            
            if ($formBuilder.children('.fb-field-card, .fb-grid-container').length === 0) {
                if ($emptyState.length === 0) {
                    $formBuilder.append(`
                        <div class="fb-empty-state">
                            <span class="dashicons dashicons-feedback"></span>
                            <h3>No fields added yet</h3>
                            <p>Click "Add Form Field" to get started building your form.</p>
                        </div>
                    `);
                }
            } else {
                $emptyState.remove();
            }
        }
    }

    // Initialize the admin interface
    new FormBuilderAdmin();

})(jQuery);