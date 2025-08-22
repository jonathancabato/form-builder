# Edit/Minimize Toggle Feature

## Overview

Enhanced the Form Builder with a toggle functionality for the edit button. The pencil icon now transforms into a minimize icon when a field is being edited, providing intuitive visual feedback and toggle behavior.

## How It Works

### Icon Toggle Behavior
- **Default State**: Shows pencil icon (📝) with "Edit Field" tooltip
- **Editing State**: Shows minus icon (➖) with "Minimize Field" tooltip
- **Click Action**: Toggles between edit and minimize modes

### Visual States

#### Closed/Minimized State
- Field card shows only the compact header
- Pencil icon visible
- Button title: "Edit Field"
- CSS class: No `fb-editing` class

#### Open/Editing State  
- Field card body expanded showing settings
- Minus icon visible
- Button title: "Minimize Field"
- CSS class: `fb-editing` class applied

## Implementation Details

### CSS Classes and Icons
```css
/* Default state - show edit icon */
.fb-field-edit-icon {
    display: inline;
}

.fb-field-minimize-icon {
    display: none;
}

/* Editing state - show minimize icon */
.fb-field-card.fb-editing .fb-field-edit-icon {
    display: none;
}

.fb-field-card.fb-editing .fb-field-minimize-icon {
    display: inline;
}
```

### HTML Structure
Both PHP and JavaScript generate this structure:
```html
<button type="button" class="fb-field-edit" title="Edit Field">
    <span class="fb-field-edit-icon dashicons dashicons-edit"></span>
    <span class="fb-field-minimize-icon dashicons dashicons-minus"></span>
</button>
```

### JavaScript Functions

#### Toggle Function
```javascript
toggleFieldEdit($fieldCard) {
    if ($fieldCard.hasClass('fb-editing')) {
        this.minimizeField($fieldCard);
    } else {
        this.editField($fieldCard);
    }
}
```

#### Edit Function
```javascript
editField($fieldCard) {
    $fieldCard.addClass('fb-editing');
    $fieldCard.find('.fb-field-edit').attr('title', 'Minimize Field');
    // Show settings panel...
}
```

#### Minimize Function
```javascript
minimizeField($fieldCard) {
    $fieldCard.removeClass('fb-editing');
    $fieldCard.find('.fb-field-edit').attr('title', 'Edit Field');
    // Hide settings panel...
}
```

## User Experience

### Previous Behavior
- Click edit button → Opens field settings
- No visual indication of edit state
- No way to minimize without saving/canceling

### New Behavior
- Click pencil icon → Opens field settings, icon changes to minus
- Click minus icon → Minimizes field settings, icon changes back to pencil
- Clear visual feedback of current state
- Intuitive toggle interaction

### Additional Interaction Methods
1. **Edit Button**: Toggle between edit/minimize
2. **Header Click**: Opens field for editing (doesn't close)
3. **Save Button**: Saves changes and minimizes
4. **Cancel Button**: Discards changes and minimizes

## Benefits

1. **Clear Visual Feedback**: Icon changes indicate current state
2. **Intuitive Interface**: Minus icon clearly suggests "minimize/close"
3. **Consistent Behavior**: All state changes update both icon and tooltip
4. **Better UX**: Users can quickly minimize without saving/canceling
5. **Space Efficient**: Easy to collapse fields when not needed

## Files Modified

- ✅ `assets/css/admin.css` - Icon toggle styles
- ✅ `assets/js/admin.js` - Toggle functionality and title updates
- ✅ `includes/class-form-builder.php` - Dual icon HTML structure

This enhancement makes the form builder more intuitive and provides better visual feedback for the editing state.
