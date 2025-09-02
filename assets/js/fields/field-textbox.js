/**
 * Textbox field type JavaScript handler.
 */
class FormBuilderFieldTextbox extends FormBuilderFieldBase {
    constructor() {
        super('textbox');
    }
    
    generateAdvancedOptionsHtml(field) {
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
                    ${this.generateToggleHtml('fb-field-character-counter', field.character_counter, 'Character Counter', 'Show character count vs maximum')}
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
        
        // Textbox-specific properties
        fieldData.min_length = $fieldCard.find('.fb-field-min-length').val();
        fieldData.max_length = $fieldCard.find('.fb-field-max-length').val();
        fieldData.character_counter = $fieldCard.find('.fb-field-character-counter').is(':checked');
        fieldData.readonly = $fieldCard.find('.fb-field-readonly').is(':checked');
        fieldData.disabled = $fieldCard.find('.fb-field-disabled').is(':checked');
        
        return fieldData;
    }
    
    populateAdvancedFieldSettings($fieldCard, fieldData) {
        super.populateAdvancedFieldSettings($fieldCard, fieldData);
        
        // Textbox-specific properties
        $fieldCard.find('.fb-field-min-length').val(fieldData.min_length || '');
        $fieldCard.find('.fb-field-max-length').val(fieldData.max_length || '');
        $fieldCard.find('.fb-field-character-counter').prop('checked', fieldData.character_counter || false);
        $fieldCard.find('.fb-field-readonly').prop('checked', fieldData.readonly || false);
        $fieldCard.find('.fb-field-disabled').prop('checked', fieldData.disabled || false);
    }
}