/**
 * Email field type JavaScript handler.
 */
class FormBuilderFieldEmail extends FormBuilderFieldBase {
    constructor() {
        super('email');
    }
    
    generateAdvancedOptionsHtml(field) {
        return `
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
            <tr>
                <td><label>Confirm Email Field:</label></td>
                <td>
                    ${this.generateToggleHtml('fb-field-confirm-email', field.confirm_email, 'Confirm Email Field', 'Add a second field for re-typing email')}
                </td>
            </tr>
            <tr>
                <td><label>Domain Restriction:</label></td>
                <td><input type="text" class="fb-field-domain-restriction" value="${this.escapeHtml(field.domain_restriction || '')}" placeholder="@company.com (comma separated)" /></td>
            </tr>
            <tr>
                <td><label>Block Disposable Emails:</label></td>
                <td>
                    ${this.generateToggleHtml('fb-field-blacklist-disposable', field.blacklist_disposable, 'Block Disposable Emails')}
                </td>
            </tr>
            ${this.generateCommonAdvancedOptions(field)}
        `;
    }
    
    collectAdvancedFieldData($fieldCard, fieldData) {
        fieldData = super.collectAdvancedFieldData($fieldCard, fieldData);
        
        // Email-specific properties
        fieldData.readonly = $fieldCard.find('.fb-field-readonly').is(':checked');
        fieldData.disabled = $fieldCard.find('.fb-field-disabled').is(':checked');
        fieldData.confirm_email = $fieldCard.find('.fb-field-confirm-email').is(':checked');
        fieldData.domain_restriction = $fieldCard.find('.fb-field-domain-restriction').val();
        fieldData.blacklist_disposable = $fieldCard.find('.fb-field-blacklist-disposable').is(':checked');
        
        return fieldData;
    }
    
    populateAdvancedFieldSettings($fieldCard, fieldData) {
        super.populateAdvancedFieldSettings($fieldCard, fieldData);
        
        // Email-specific properties
        $fieldCard.find('.fb-field-readonly').prop('checked', fieldData.readonly || false);
        $fieldCard.find('.fb-field-disabled').prop('checked', fieldData.disabled || false);
        $fieldCard.find('.fb-field-confirm-email').prop('checked', fieldData.confirm_email || false);
        $fieldCard.find('.fb-field-domain-restriction').val(fieldData.domain_restriction || '');
        $fieldCard.find('.fb-field-blacklist-disposable').prop('checked', fieldData.blacklist_disposable || false);
    }
}