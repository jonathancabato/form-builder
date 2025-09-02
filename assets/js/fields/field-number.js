/**
 * Number field type JavaScript handler.
 */
class FormBuilderFieldNumber extends FormBuilderFieldBase {
    constructor() {
        super('number');
    }
    
    generateAdvancedOptionsHtml(field) {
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
                <td><input type="number" class="fb-field-step" value="${field.step || ''}" step="0.01" placeholder="Step increment" /></td>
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
                <td><label>Auto Format:</label></td>
                <td>
                    ${this.generateToggleHtml('fb-field-auto-format', field.auto_format, 'Auto Format', 'Format numbers with commas')}
                </td>
            </tr>
            <tr>
                <td><label>Read-Only:</label></td>
                <td>
                    ${this.generateToggleHtml('fb-field-readonly', field.readonly, 'Read-Only')}
                </td>
            </tr>
            <tr>
                <td><label>Disabled:</label></td>
                <td>
                    ${this.generateToggleHtml('fb-field-disabled', field.disabled, 'Disabled')}
                </td>
            </tr>
            ${this.generateCommonAdvancedOptions(field)}
        `;
    }
    
    collectAdvancedFieldData($fieldCard, fieldData) {
        fieldData = super.collectAdvancedFieldData($fieldCard, fieldData);
        
        // Number-specific properties
        fieldData.min_value = $fieldCard.find('.fb-field-min-value').val();
        fieldData.max_value = $fieldCard.find('.fb-field-max-value').val();
        fieldData.step = $fieldCard.find('.fb-field-step').val();
        fieldData.prefix = $fieldCard.find('.fb-field-prefix').val();
        fieldData.suffix = $fieldCard.find('.fb-field-suffix').val();
        fieldData.auto_format = $fieldCard.find('.fb-field-auto-format').is(':checked');
        fieldData.readonly = $fieldCard.find('.fb-field-readonly').is(':checked');
        fieldData.disabled = $fieldCard.find('.fb-field-disabled').is(':checked');
        
        return fieldData;
    }
    
    populateAdvancedFieldSettings($fieldCard, fieldData) {
        super.populateAdvancedFieldSettings($fieldCard, fieldData);
        
        // Number-specific properties
        $fieldCard.find('.fb-field-min-value').val(fieldData.min_value || '');
        $fieldCard.find('.fb-field-max-value').val(fieldData.max_value || '');
        $fieldCard.find('.fb-field-step').val(fieldData.step || '');
        $fieldCard.find('.fb-field-prefix').val(fieldData.prefix || '');
        $fieldCard.find('.fb-field-suffix').val(fieldData.suffix || '');
        $fieldCard.find('.fb-field-auto-format').prop('checked', fieldData.auto_format || false);
        $fieldCard.find('.fb-field-readonly').prop('checked', fieldData.readonly || false);
        $fieldCard.find('.fb-field-disabled').prop('checked', fieldData.disabled || false);
    }
}