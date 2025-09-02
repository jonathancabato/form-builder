/**
 * Field management handler for admin interface.
 */
class FormBuilderFieldManagement {
    constructor(fieldManager) {
        this.fieldManager = fieldManager;
        this.fieldIndex = 0;
        this.formFields = [];
        this.currentTargetColumn = null;
        this.isProcessingFieldAdd = false;
        
        this.bindEvents();
        this.initSortable();
    }
    
    bindEvents() {
        // Field type selection
        $(document).on('click', '.fb-field-type', (e) => {
            e.preventDefault();
            e.stopPropagation();
            
            // Prevent multiple rapid clicks
            if (this.isProcessingFieldAdd) {
                return;
            }
            
            this.isProcessingFieldAdd = true;
            
            setTimeout(() => {
                this.isProcessingFieldAdd = false;
            }, 300);
            
            const $fieldType = $(e.currentTarget);
            const fieldType = $fieldType.data('type');
            
            if (fieldType === 'grid') {
                // Handle grid type separately
                return;
            }
            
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
        
        // Field actions - Delete
        $(document).on('click', '.fb-field-delete', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const $fieldCard = $(e.currentTarget).closest('.fb-field-card');
            this.deleteField($fieldCard);
        });
        
        // Save field button
        $(document).on('click', '.fb-save-field', (e) => {
            e.preventDefault();
            const $fieldCard = $(e.currentTarget).closest('.fb-field-card');
            this.saveField($fieldCard);
        });
        
        // Cancel field edit
        $(document).on('click', '.fb-cancel-field', (e) => {
            e.preventDefault();
            const $fieldCard = $(e.currentTarget).closest('.fb-field-card');
            this.cancelEditField($fieldCard);
        });
    }
    
    initSortable() {
        // Initialize sortable for the main form builder area
        $('#fb-form-builder').sortable({
            items: '.fb-field-card, .fb-grid-container',
            handle: '.fb-field-drag-handle',
            placeholder: 'fb-sortable-placeholder',
            tolerance: 'pointer',
            start: function(event, ui) {
                ui.placeholder.height(ui.item.height());
                ui.placeholder.addClass('fb-field-card');
            },
            update: () => {
                this.updateFieldIndices();
                this.updateHiddenField();
            }
        });
    }
    
    addField(fieldType) {
        const field = {
            type: fieldType,
            label: this.getDefaultLabel(fieldType),
            placeholder: '',
            default_value: '',
            required: false,
            custom_class: '',
            advanced_options: false,
            options: fieldType === 'selectbox' || fieldType === 'radio' || fieldType === 'checkbox' ? ['Option 1', 'Option 2'] : []
        };
        
        const fieldHtml = this.generateFieldCard(field, this.fieldIndex);
        
        // Determine where to add the field
        if (this.currentTargetColumn && this.currentTargetColumn.length) {
            // Add to specific grid column
            this.currentTargetColumn.append(fieldHtml);
            this.currentTargetColumn = null; // Reset target
        } else {
            // Add to main form builder area
            $('#fb-form-builder').append(fieldHtml);
        }
        
        this.fieldIndex++;
        this.updateFieldIndices();
        this.updateHiddenField();
        this.updateEmptyState();
    }
    
    generateFieldCard(field, index) {
        const advancedClass = field.advanced_options ? 'fb-advanced-enabled' : '';
        const requiredIndicator = field.required ? ' <span class="fb-required">*</span>' : '';
        
        return `
            <div class="fb-field-card ${advancedClass}" data-field-type="${field.type}" data-field-index="${index}">
                <div class="fb-field-header">
                    <div class="fb-field-drag-handle">
                        <span class="dashicons dashicons-move"></span>
                    </div>
                    <div class="fb-field-type-icon">
                        <span class="dashicons dashicons-${this.getFieldIcon(field.type)}"></span>
                    </div>
                    <div class="fb-field-title">
                        <strong>${this.escapeHtml(field.label)}${requiredIndicator}</strong>
                        <span class="fb-field-type-label">${this.getFieldTypeLabel(field.type)}</span>
                    </div>
                    <div class="fb-field-actions">
                        <button type="button" class="fb-field-edit" title="Edit Field">
                            <span class="dashicons dashicons-edit"></span>
                        </button>
                        <button type="button" class="fb-field-delete" title="Delete Field">
                            <span class="dashicons dashicons-trash"></span>
                        </button>
                    </div>
                </div>
                
                <div class="fb-field-settings">
                    <div class="fb-field-settings-basic">
                        <h4>Basic Settings</h4>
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
                            <tr>
                                <td><label>Custom CSS Class:</label></td>
                                <td><input type="text" class="fb-field-custom-class" value="${this.escapeHtml(field.custom_class)}" /></td>
                            </tr>
                            <tr>
                                <td><label>Advanced Options:</label></td>
                                <td>
                                    <label class="fb-toggle">
                                        <input type="checkbox" class="fb-field-advanced-options" ${field.advanced_options ? 'checked' : ''} />
                                        <span class="fb-toggle-slider"></span>
                                    </label>
                                </td>
                            </tr>
                        </table>
                        
                        ${this.generateOptionsHtml(field.options, field.type)}
                    </div>
                    
                    <div class="fb-field-settings-advanced">
                        <h4>Advanced Settings</h4>
                        <table class="fb-field-settings-table">
                            ${this.fieldManager.generateAdvancedOptionsHtml(field)}
                        </table>
                    </div>
                    
                    <div class="fb-field-settings-actions">
                        <button type="button" class="fb-save-field button button-primary">Save</button>
                        <button type="button" class="fb-cancel-field button">Cancel</button>
                    </div>
                </div>
                
                <!-- Hidden field data -->
                <script type="application/json" class="fb-field-data">${JSON.stringify(field)}</script>
            </div>
        `;
    }
    
    getDefaultLabel(fieldType) {
        const labels = {
            'textbox': 'Text Field',
            'email': 'Email Field',
            'number': 'Number Field',
            'password': 'Password Field',
            'textarea': 'Textarea Field',
            'date': 'Date Field',
            'time': 'Time Field',
            'selectbox': 'Select Field',
            'radio': 'Radio Field',
            'checkbox': 'Checkbox Field'
        };
        return labels[fieldType] || 'Field';
    }
    
    getFieldIcon(fieldType) {
        const icons = {
            'textbox': 'text',
            'email': 'email',
            'number': 'calculator',
            'password': 'lock',
            'textarea': 'text',
            'date': 'calendar-alt',
            'time': 'clock',
            'selectbox': 'list-view',
            'radio': 'marker',
            'checkbox': 'yes'
        };
        return icons[fieldType] || 'text';
    }
    
    getFieldTypeLabel(fieldType) {
        const labels = {
            'textbox': 'Text',
            'email': 'Email',
            'number': 'Number',
            'password': 'Password',
            'textarea': 'Textarea',
            'date': 'Date',
            'time': 'Time',
            'selectbox': 'Select',
            'radio': 'Radio',
            'checkbox': 'Checkbox'
        };
        return labels[fieldType] || 'Field';
    }
    
    generateOptionsHtml(options, fieldType = 'selectbox') {
        if (!['selectbox', 'radio', 'checkbox'].includes(fieldType)) {
            return '';
        }
        
        const optionsHtml = options.map((option, index) => 
            `<div class="fb-option-row" data-index="${index}">
                <input type="text" class="fb-option-text" value="${this.escapeHtml(option.text || option)}" placeholder="Option ${index + 1}" />
                <button type="button" class="fb-option-up" title="Move Up"><span class="dashicons dashicons-arrow-up-alt2"></span></button>
                <button type="button" class="fb-option-down" title="Move Down"><span class="dashicons dashicons-arrow-down-alt2"></span></button>
                <button type="button" class="fb-option-delete" title="Delete"><span class="dashicons dashicons-trash"></span></button>
            </div>`
        ).join('');
        
        return `
            <tr class="fb-options-row">
                <td><label>Options:</label></td>
                <td>
                    <div class="fb-options-container">
                        ${optionsHtml}
                    </div>
                    <button type="button" class="fb-add-option button">Add Option</button>
                </td>
            </tr>
        `;
    }
    
    // Additional placeholder methods
    toggleFieldEdit($fieldCard) { /* Implementation */ }
    saveField($fieldCard) { /* Implementation */ }
    cancelEditField($fieldCard) { /* Implementation */ }
    deleteField($fieldCard) { /* Implementation */ }
    updateFieldIndices() { /* Implementation */ }
    updateHiddenField() { /* Implementation */ }
    updateEmptyState() { /* Implementation */ }
    hideFieldTypeModal() { /* Implementation */ }
    escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
    }
}