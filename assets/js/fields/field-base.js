/**
 * Base class for field type JavaScript handlers.
 */
class FormBuilderFieldBase {
    constructor(type) {
        this.type = type;
    }
    
    /**
     * Get the field type identifier.
     */
    getType() {
        return this.type;
    }
    
    /**
     * Generate advanced options HTML for this field type.
     * Should be overridden by specific field types.
     */
    generateAdvancedOptionsHtml(field) {
        return this.generateCommonAdvancedOptions(field);
    }
    
    /**
     * Generate common advanced options (tooltip, help text).
     */
    generateCommonAdvancedOptions(field) {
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
    
    /**
     * Collect advanced field data from form elements.
     * Should be overridden by specific field types to add field-specific data.
     */
    collectAdvancedFieldData($fieldCard, fieldData) {
        // Common advanced properties
        fieldData.tooltip = $fieldCard.find('.fb-field-tooltip').val();
        fieldData.help_text = $fieldCard.find('.fb-field-help-text').val();
        
        return fieldData;
    }
    
    /**
     * Populate advanced field settings in the form.
     * Should be overridden by specific field types to populate field-specific settings.
     */
    populateAdvancedFieldSettings($fieldCard, fieldData) {
        // Common advanced properties
        $fieldCard.find('.fb-field-tooltip').val(fieldData.tooltip || '');
        $fieldCard.find('.fb-field-help-text').val(fieldData.help_text || '');
    }
    
    /**
     * Escape HTML for safe output.
     */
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
    
    /**
     * Generate toggle HTML helper.
     */
    generateToggleHtml(className, checked, label, description = '') {
        const checkedAttr = checked ? 'checked' : '';
        const descriptionHtml = description ? `<p class="description">${description}</p>` : '';
        
        return `
            <label class="fb-toggle">
                <input type="checkbox" class="${className}" ${checkedAttr} />
                <span class="fb-toggle-slider"></span>
            </label>
            ${descriptionHtml}
        `;
    }
}