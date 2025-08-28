# Custom Time Picker Feature

## Overview

The Form Builder plugin now includes a comprehensive custom time picker UI for time fields in the frontend. This feature replaces the native browser time input with a more user-friendly and feature-rich custom interface.

## Features

### 1. Time Format Support
- **24-hour format (HH:MM)**: Displays time in 24-hour format (e.g., 14:30)
- **12-hour format (h:MM AM/PM)**: Displays time in 12-hour format with AM/PM indicator (e.g., 2:30 PM)

### 2. Default Time Options
- **None**: No default time set
- **Current Time**: Automatically sets the current time
- **Opening Hours**: Sets default to 9:00 AM
- **Custom Time**: Allows setting a specific default time

### 3. Time Constraints
- **Min/Max Time**: Set minimum and maximum selectable times
- **Excluded Times**: Define specific time ranges that should be disabled in the picker
- **Time Step**: Configure the time interval (default: 15 minutes)

### 4. Auto-fill Current Time
- **Local Time**: Uses the user's browser/computer time
- **Server Time**: Uses the WordPress server time
- **Time Source Selection**: Hidden dropdown that appears when auto-fill is enabled

### 5. Excluded Times Management
- Define multiple time ranges to exclude from selection
- Add labels to excluded time ranges for better UX
- Support for both single times and time ranges
- Visual indication of disabled times in the picker

## Technical Implementation

### Frontend Components

#### Custom Time Picker Structure
```html
<div class="fb-time-input-wrapper">
    <input type="time" class="fb-time-field fb-time-native-input" style="display: none;" />
    <div class="fb-custom-time-picker">
        <div class="fb-time-display">
            <span class="fb-time-hours">--</span>
            <span class="fb-time-separator">:</span>
            <span class="fb-time-minutes">--</span>
            <span class="fb-time-period">AM</span>
        </div>
        <span class="fb-time-icon dashicons dashicons-clock"></span>
    </div>
</div>
```

#### Time Picker Dropdown
- Dynamic generation of time options based on step interval
- Respects min/max time constraints
- Visual indication of excluded/disabled times
- Keyboard navigation support
- Scroll to selected time functionality

### Backend Configuration

#### Admin Interface
- Time format selection (24-hour/12-hour)
- Default time configuration
- Min/Max time settings
- Auto-fill current time toggle with time source selection
- Exclude times management interface

#### Data Structure
```php
$time_config = array(
    'format' => '24-hour|12-hour',
    'auto_fill_current' => boolean,
    'time_source' => 'local|server',
    'exclude_times_list' => array(
        array(
            'from' => 'HH:MM',
            'to' => 'HH:MM',
            'label' => 'Optional label'
        )
    ),
    'min_time' => 'HH:MM',
    'max_time' => 'HH:MM',
    'time_step' => integer
);
```

## CSS Classes and Styling

### Main Container Classes
- `.fb-time-input-wrapper`: Main wrapper container
- `.fb-custom-time-picker`: Custom picker interface
- `.fb-time-picker-dropdown`: Dropdown container for time options

### Display Classes
- `.fb-time-display`: Time display area
- `.fb-time-hours`: Hours display
- `.fb-time-minutes`: Minutes display
- `.fb-time-period`: AM/PM period indicator

### Option Classes
- `.fb-time-option`: Individual time option in dropdown
- `.fb-time-option.selected`: Currently selected time option
- `.fb-time-option.disabled`: Disabled/excluded time option

### State Classes
- `.fb-custom-time-picker.active`: Active picker state
- `.fb-custom-time-picker.disabled`: Disabled picker state
- `.fb-form-field.error`: Error state for validation

## JavaScript Functions

### Core Functions
- `initializeTimeFields()`: Initialize all time fields on page
- `initCustomTimePicker()`: Initialize individual time picker
- `generateTimeOptions()`: Generate dropdown time options
- `updateTimeDisplay()`: Update the visual display
- `validateTimeField()`: Validate time against constraints

### Helper Functions
- `formatTimeForDisplay()`: Format time according to selected format
- `isTimeExcluded()`: Check if time is in excluded ranges
- `timeToMinutes()`: Convert time string to minutes for comparison
- `setInitialTimeValue()`: Set initial time based on configuration

## Usage Examples

### Basic Time Field
```php
// PHP - Field configuration
$field = array(
    'type' => 'time',
    'label' => 'Appointment Time',
    'time_format' => '12-hour',
    'required' => true
);
```

### Advanced Time Field with Constraints
```php
// PHP - Advanced configuration
$field = array(
    'type' => 'time',
    'label' => 'Meeting Time',
    'time_format' => '24-hour',
    'min_time' => '09:00',
    'max_time' => '17:00',
    'auto_fill_current_time' => true,
    'time_source' => 'local',
    'exclude_times_list' => array(
        array(
            'from' => '12:00',
            'to' => '13:00',
            'label' => 'Lunch Break'
        ),
        array(
            'from' => '15:00',
            'to' => '15:30',
            'label' => 'Coffee Break'
        )
    ),
    'time_step' => 30
);
```

## Browser Compatibility

- Modern browsers with ES6 support
- Fallback to native time input for unsupported browsers
- Responsive design for mobile devices
- Touch-friendly interface

## Accessibility Features

- Keyboard navigation support
- ARIA labels and roles
- Focus management
- Screen reader compatibility
- High contrast support

## Performance Considerations

- Lazy initialization of time pickers
- Efficient DOM manipulation
- Minimal memory footprint
- Fast time option generation
- Optimized for mobile devices

## Future Enhancements

- Time zone support
- Business hours templates
- Recurring time patterns
- Integration with calendar systems
- Advanced validation rules
