/**
 * JavaScript field manager to handle all field types.
 */
class FormBuilderFieldManager {
    constructor() {
        this.fieldTypes = {};
        this.loadFieldTypes();
    }
    
    /**
     * Load all field type handlers.
     */
    loadFieldTypes() {
        // Register field types
        this.registerFieldType(new FormBuilderFieldTextbox());
        this.registerFieldType(new FormBuilderFieldEmail());
        this.registerFieldType(new FormBuilderFieldNumber());
        this.registerFieldType(new FormBuilderFieldTextarea());
        
        // Placeholder field types for fields not yet implemented
        this.registerPlaceholderFields(['password', 'date', 'time', 'selectbox', 'radio', 'checkbox']);
    }
    
    /**
     * Register a field type handler.
     */
    registerFieldType(fieldHandler) {
        this.fieldTypes[fieldHandler.getType()] = fieldHandler;
    }
    
    /**
     * Register placeholder field types.
     */
    registerPlaceholderFields(types) {
        types.forEach(type => {
            this.fieldTypes[type] = new FormBuilderFieldBase(type);
        });
    }
    
    /**
     * Get a field type handler.
     */
    getFieldType(type) {
        return this.fieldTypes[type] || this.fieldTypes['textbox']; // Fallback to textbox
    }
    
    /**
     * Generate advanced options HTML for a field.
     */
    generateAdvancedOptionsHtml(field) {
        const fieldHandler = this.getFieldType(field.type);
        return fieldHandler.generateAdvancedOptionsHtml(field);
    }
    
    /**
     * Collect advanced field data.
     */
    collectAdvancedFieldData($fieldCard, fieldData) {
        const fieldHandler = this.getFieldType(fieldData.type);
        return fieldHandler.collectAdvancedFieldData($fieldCard, fieldData);
    }
    
    /**
     * Populate advanced field settings.
     */
    populateAdvancedFieldSettings($fieldCard, fieldData) {
        const fieldHandler = this.getFieldType(fieldData.type);
        fieldHandler.populateAdvancedFieldSettings($fieldCard, fieldData);
    }
}