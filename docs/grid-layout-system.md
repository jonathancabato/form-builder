# Grid Layout System

## Overview

The Form Builder plugin includes a powerful grid layout system that allows users to create multi-column form layouts with responsive design. This feature enables better organization of form fields and improved user experience on both desktop and mobile devices.

## Features

### Admin Interface
- **Visual Grid Selector**: Choose from 8 predefined grid layouts
- **Drag & Drop**: Move fields between grid columns and regular form area
- **Real-time Preview**: See grid layout as you build
- **Responsive Design**: Automatically stacks columns on mobile devices

### Supported Grid Layouts
1. **1 Column** (100%) - Single full-width column
2. **2 Columns** (50% / 50%) - Equal split layout
3. **3 Columns** (33% / 33% / 33%) - Three equal columns
4. **4 Columns** (25% / 25% / 25% / 25%) - Four equal columns
5. **2/3 + 1/3** (66% / 33%) - Wide left, narrow right
6. **1/3 + 2/3** (33% / 66%) - Narrow left, wide right
7. **3/4 + 1/4** (75% / 25%) - Very wide left, narrow right
8. **1/4 + 3/4** (25% / 75%) - Narrow left, very wide right

## Technical Implementation

### Data Structure

#### New Format (with Grid Support)
Grid data is stored in the `_fb_form_structure` post meta:

```json
{
  "fields": [
    {
      "type": "field",
      "data": {
        "type": "textbox",
        "label": "Name",
        "required": true
      }
    },
    {
      "type": "grid",
      "id": "grid-1693526400",
      "layout": "2-col",
      "columns": [
        [
          {
            "type": "email",
            "label": "Email",
            "required": true
          }
        ],
        [
          {
            "type": "textbox",
            "label": "Phone",
            "required": false
          }
        ]
      ]
    }
  ]
}
```

#### Legacy Format (backward compatible)
Simple field array stored in `_fb_form_fields` post meta:

```json
[
  {
    "type": "textbox",
    "label": "Name",
    "required": true
  },
  {
    "type": "email",
    "label": "Email",
    "required": true
  }
]
```

### Frontend Rendering

Grid containers are rendered with the following HTML structure:

```html
<div class="fb-form-grid-container" data-grid-id="grid-123" data-layout="2-col">
  <div class="fb-form-grid-column" data-column="0">
    <!-- Field 1 -->
  </div>
  <div class="fb-form-grid-column" data-column="1">
    <!-- Field 2 -->
  </div>
</div>
```

The CSS uses CSS Grid for layout:

```css
.fb-form-grid-container {
    display: grid;
    gap: 20px;
}

.fb-form-grid-container[data-layout="2-col"] {
    grid-template-columns: 1fr 1fr;
}
```

### CSS Classes

#### Grid Container
- `.fb-form-grid-container` - Main grid wrapper
- Uses CSS Grid layout with 20px gap between columns
- Layout-specific `grid-template-columns` via data attributes
- Responsive breakpoints at 768px and 480px

#### Grid Columns
- `.fb-form-grid-column` - Individual column wrapper
- Width controlled by CSS Grid, not inline styles
- Stacks vertically on mobile devices
- `min-width: 0` prevents overflow issues

#### Admin Interface
- `.fb-grid-container` - Admin grid wrapper
- `.fb-grid-column` - Admin column wrapper
- `.fb-grid-drop-zone` - Sortable drop area for fields

## Browser Support

### Desktop
- Chrome 70+
- Firefox 65+
- Safari 12+
- Edge 79+

### Mobile
- iOS Safari 12+
- Chrome Mobile 70+
- Samsung Internet 10+

## Responsive Behavior

### Desktop (> 768px)
- Full grid layout with specified column widths
- 20px gap between columns
- Maintains aspect ratios

### Tablet (≤ 768px)
- Columns stack vertically
- Full width columns
- Reduced spacing between sections

### Mobile (≤ 480px)
- Single column layout
- Optimized touch targets
- Minimal spacing

## Usage Instructions

### Creating a Grid Layout

1. **Access Form Builder**
   - Navigate to Forms > Add New or edit existing form
   - Click "Add Form Field" button

2. **Select Grid Layout**
   - Switch to "Grid Layouts" tab in modal
   - Choose desired layout from visual options
   - Grid container appears in form builder

3. **Add Fields to Grid**
   - Drag existing fields into grid columns
   - Or add new fields directly to columns
   - Use drag handles to reorder fields

4. **Configure Fields**
   - Click field headers to edit settings
   - All field types supported in grids
   - Advanced options available per field

5. **Save and Preview**
   - Save form to preserve grid structure
   - Preview on frontend to test responsive behavior

### Best Practices

#### Field Distribution
- Balance field types across columns
- Consider field label lengths
- Group related fields together

#### Mobile Optimization
- Test on various screen sizes
- Ensure touch targets are adequate
- Consider vertical spacing

#### Performance
- Limit to 3-4 columns maximum
- Avoid deeply nested layouts
- Test loading times

## Troubleshooting

### Common Issues

#### Grid Not Saving
- Ensure JavaScript is enabled
- Check for console errors
- Verify nonce validation

#### Fields Not Appearing
- Confirm grid structure in database
- Check CSS conflicts
- Validate HTML output

#### Mobile Layout Issues
- Test responsive breakpoints
- Verify CSS media queries
- Check viewport meta tag

### Debug Information

#### Admin Debug
```javascript
// Check grid structure data
console.log(window.formBuilderStructureData);

// Verify sortable initialization
$('.fb-grid-drop-zone').sortable('option');
```

#### Frontend Debug
```javascript
// Check rendered structure
console.log(window.formBuilderStructureData);

// Verify grid containers
document.querySelectorAll('.fb-form-grid-container');
```

## Security Considerations

### Input Sanitization
- All grid data is sanitized before saving
- Field data validation remains intact
- XSS prevention maintained

### Capability Checks
- Edit permissions required for grid creation
- Nonce verification for all operations
- User capability validation

### Data Integrity
- Backward compatibility maintained
- Graceful degradation for legacy data
- Error handling for malformed structures

## Future Enhancements

### Planned Features
- Custom grid layouts
- Nested grid support
- Visual grid editor
- Grid templates

### API Extensions
- Grid manipulation hooks
- Custom layout registration
- Developer documentation

## Version History

### v1.0.0
- Initial grid layout implementation
- 8 predefined layouts
- Responsive design support
- Backward compatibility

---

For technical support or feature requests, please refer to the plugin documentation or contact the development team.
