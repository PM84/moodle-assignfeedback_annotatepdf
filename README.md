# assignfeedback_annotatepdf - Assignment Feedback with PDF Annotations

A Moodle assignment feedback plugin that enables teachers to annotate student PDF submissions directly in the browser, providing rich visual feedback with drawing tools, text comments, stamps, and more.

## Overview

This plugin integrates `local_gotenberg` (PDF conversion) and `local_pdfannotate` (PDF viewer/annotation) to provide a seamless PDF annotation experience within Moodle's assignment grading workflow.

## Features

### For Teachers
- **Rich Annotation Tools**: Pen, highlighter, text, shapes, stamps, eraser
- **Quick Comments**: Reusable comment templates with drag-and-drop
- **Custom Stamps**: Create and manage personal stamp libraries
- **Multi-file Support**: Automatically combines multiple submission files
- **Auto-save**: Annotations saved automatically as you work
- **Undo/Redo**: Full action history for annotation changes

### For Students
- **Inline Viewing**: View annotated feedback directly in Moodle
- **PDF Download**: Download the annotated PDF for offline review
- **Annotation Summary**: See annotation count and feedback status

### For Administrators
- **Default Stamps**: Configure institution-wide default stamps
- **Auto-conversion Settings**: Control automatic PDF conversion behavior
- **File Size Limits**: Set maximum file sizes for conversion

## Requirements

- Moodle 4.1 or higher
- PHP 8.1 or higher
- `local_gotenberg` plugin (with Gotenberg service configured)
- `local_pdfannotate` plugin

## Installation

### 1. Install Dependencies

First, install the required local plugins:

```bash
cd /path/to/moodle/local
git clone https://github.com/your-org/moodle-local_gotenberg.git gotenberg
git clone https://github.com/your-org/moodle-local_pdfannotate.git pdfannotate
```

### 2. Install This Plugin

```bash
cd /path/to/moodle/mod/assign/feedback
git clone https://github.com/your-org/moodle-assignfeedback_annotatepdf.git annotatepdf
```

### 3. Configure Gotenberg

Ensure the Gotenberg service is running and configured in:
**Site Administration → Plugins → Local plugins → Gotenberg**

### 4. Complete Installation

Visit Moodle's notifications page to complete the database upgrade.

## Configuration

### Plugin Settings

Navigate to **Site Administration → Plugins → Assignment plugins → Feedback plugins → Annotate PDF**:

| Setting | Description | Default |
|---------|-------------|---------|
| Enable by default | Enable for all new assignments | Yes |
| Auto-convert | Automatically convert submissions on first view | Yes |
| Maximum file size | Maximum file size for conversion (MB) | 50 |
| Enable default stamps | Include default stamp set | Yes |

### Assignment-Level Settings

When creating or editing an assignment:

1. Expand **Feedback types**
2. Enable **Annotate PDF**

## Usage Guide

### Grading Workflow

1. **Open Grading Panel**
   - Navigate to the assignment
   - Click **Grade** to view submissions

2. **Annotate Submissions**
   - The PDF viewer loads automatically with the student's submission
   - Use the toolbar to select annotation tools
   - Draw, write, stamp, or highlight on the PDF
   - Annotations save automatically

3. **Use Quick Comments**
   - Open the Quick Comments panel (right side)
   - Drag comments onto the PDF
   - Create new quick comments for reuse

4. **Apply Stamps**
   - Select the Stamp tool
   - Choose from default or custom stamps
   - Click on the PDF to apply

5. **Save and Continue**
   - Annotations are auto-saved
   - Navigate to the next student
   - Previous annotations are preserved

### Toolbar Reference

| Tool | Icon | Description |
|------|------|-------------|
| Pen | ✏️ | Freehand drawing |
| Highlighter | 🖍️ | Semi-transparent highlight |
| Text | T | Text annotation |
| Arrow | → | Arrow pointer |
| Rectangle | ▭ | Rectangle shape |
| Oval | ⬭ | Oval/circle shape |
| Stamp | 🔖 | Apply stamp |
| Eraser | ⌫ | Remove annotations |

### Color Palette

The default palette includes: Red, Blue, Green, Yellow, Orange, Purple, Black, White

### Keyboard Shortcuts

| Shortcut | Action |
|----------|--------|
| `Ctrl+S` | Force save |
| `Ctrl+Z` | Undo |
| `Ctrl+Y` | Redo |
| `←` / `→` | Previous/Next page |
| `+` / `-` | Zoom in/out |

### Student View

Students can view their feedback by:
1. Opening the assignment
2. Clicking **View feedback**
3. Viewing the annotated PDF inline
4. Downloading the annotated PDF

## Database Schema

The plugin creates four tables:

| Table | Purpose |
|-------|---------|
| `assignfeedback_annotatepdf` | Main feedback records |
| `assignfeedback_annotpdf_annot` | Individual annotations |
| `assignfeedback_annotpdf_cmnt` | Quick comments per user |
| `assignfeedback_annotpdf_stamp` | Custom stamps per user |

## Web Services

The plugin exposes the following web service functions:

| Function | Description |
|----------|-------------|
| `assignfeedback_annotatepdf_get_annotations` | Get annotations for a grade |
| `assignfeedback_annotatepdf_save_annotations` | Save annotation data |
| `assignfeedback_annotatepdf_delete_annotation` | Delete single annotation |
| `assignfeedback_annotatepdf_get_quick_comments` | Get user's quick comments |
| `assignfeedback_annotatepdf_save_quick_comment` | Save/update quick comment |
| `assignfeedback_annotatepdf_delete_quick_comment` | Delete quick comment |
| `assignfeedback_annotatepdf_get_stamps` | Get available stamps |
| `assignfeedback_annotatepdf_save_stamp` | Save custom stamp |

## Privacy (GDPR)

This plugin stores personal data and implements full GDPR compliance:

- **Metadata exported**: Annotations, quick comments, custom stamps
- **User data deletion**: All user data deleted on request
- **Data retention**: Data retained with assignment until explicitly deleted

See `classes/privacy/provider.php` for implementation details.

## Capabilities

| Capability | Description | Default Roles |
|------------|-------------|---------------|
| `assignfeedback/annotatepdf:grade` | Annotate student submissions | Teacher, Manager |
| `assignfeedback/annotatepdf:view` | View annotated feedback | Student, Teacher |
| `assignfeedback/annotatepdf:managestamps` | Create/delete custom stamps | Teacher |
| `assignfeedback/annotatepdf:managecomments` | Manage quick comments | Teacher |

## Events

The plugin triggers the following events:

| Event | Fired When |
|-------|------------|
| `\assignfeedback_annotatepdf\event\annotation_created` | Annotation added |
| `\assignfeedback_annotatepdf\event\annotation_updated` | Annotation modified |
| `\assignfeedback_annotatepdf\event\annotation_deleted` | Annotation removed |
| `\assignfeedback_annotatepdf\event\feedback_viewed` | Student views feedback |

## Troubleshooting

### Submission Not Converting

**Symptoms**: "Conversion pending" message that never completes

**Solutions**:
1. Check Gotenberg service is running:
   ```bash
   curl http://localhost:3000/health
   ```
2. Verify Gotenberg configuration in Site Administration
3. Check file format is supported (see local_gotenberg docs)
4. Check Moodle cron is running for async conversions

### Annotations Not Saving

**Symptoms**: Changes lost after refresh

**Solutions**:
1. Check browser console for JavaScript errors
2. Verify web services are enabled for your user
3. Check network requests for failed API calls
4. Clear browser cache and retry

### PDF Not Loading

**Symptoms**: Blank viewer or loading spinner

**Solutions**:
1. Ensure submission files exist
2. Check conversion completed successfully
3. Verify file permissions in Moodledata
4. Check browser supports PDF.js requirements

### Performance Issues

**Symptoms**: Slow loading, sluggish annotation

**Solutions**:
1. Reduce file size limits for large classes
2. Enable async conversion for better UX
3. Consider Redis caching for session data
4. Optimize Gotenberg resource limits

## Development

### Running Tests

```bash
# PHPUnit
vendor/bin/phpunit --filter assignfeedback_annotatepdf

# Behat
vendor/bin/behat --tags=@assignfeedback_annotatepdf
```

### Code Quality

```bash
# Moodle code checker
php local/codechecker/run.php --interactive mod/assign/feedback/annotatepdf

# PHPDoc checker
php local/moodlecheck/cli/moodlecheck.php -p mod/assign/feedback/annotatepdf
```

### Building AMD Modules

```bash
cd /path/to/moodle
grunt amd --plugin=assignfeedback_annotatepdf
```

## Upgrade Notes

### From v0.x to v1.0

- Database tables restructured
- Quick comments now per-user instead of per-assignment
- Stamps support image uploads
- New Privacy API implementation

## License

This plugin is licensed under the GNU GPL v3 or later.

Copyright © 2025 ISB Bayern

## Credits

- **Author**: Dr. Peter Mayer
- **Organization**: ISB Bayern
- **Moodle**: [moodle.org](https://moodle.org/)

## Support

For issues and feature requests, please use the GitHub issue tracker.

## Related Plugins

- [local_gotenberg](../../../local/gotenberg) - PDF Conversion Service Wrapper
- [local_pdfannotate](../../../local/pdfannotate) - PDF Viewer and Annotation Library
