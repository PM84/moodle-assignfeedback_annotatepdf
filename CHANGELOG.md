# Changelog

All notable changes to the PDF Annotation Plugins project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2025-01-XX

### Added

#### local_gotenberg
- Initial release of Gotenberg service wrapper
- LibreOffice document conversion (DOCX, PPTX, XLSX, ODT, ODS, ODP)
- Chromium-based HTML/Markdown to PDF conversion
- Image to PDF conversion (JPEG, PNG, GIF, TIFF, BMP, WebP)
- PDF merge functionality
- PDF/A format support
- Health check endpoint integration
- Configurable timeouts and connection pooling
- Privacy API implementation (null_provider - no user data stored)
- Comprehensive error handling with specific exception types

#### local_pdfannotate
- Initial release of PDF viewer and annotation library
- PDF.js integration for cross-browser PDF rendering
- Annotation tools:
  - Pen/freehand drawing with adjustable width and color
  - Highlighter with configurable opacity
  - Text annotations with font controls
  - Geometric shapes (rectangle, oval, arrow, line)
  - Stamp tool with predefined symbols
  - Eraser tool
- Multi-page navigation with thumbnails
- Zoom controls (fit width, fit height, percentage, pinch-to-zoom)
- Page rotation
- Full-text search within PDF
- Touch/gesture support for mobile devices
- Undo/redo functionality
- JSON-based annotation storage format
- Keyboard shortcuts for common actions
- AMD module architecture for easy integration
- Privacy API implementation (null_provider - library only)

#### assignfeedback_annotatepdf
- Initial release of assignment feedback plugin
- Integration with local_gotenberg for file conversion
- Integration with local_pdfannotate for annotation interface
- Database schema:
  - `assignfeedback_annotatepdf` - Main feedback records
  - `assignfeedback_annotpdf_annot` - Individual annotations
  - `assignfeedback_annotpdf_cmnt` - Quick comments
  - `assignfeedback_annotpdf_stamp` - Custom stamps
- Core manager classes:
  - `annotation_manager` - CRUD operations for annotations
  - `pdf_manager` - PDF generation and file handling
  - `quick_comment_manager` - Quick comment management
  - `stamp_manager` - Stamp library management
- Web services (8 endpoints):
  - Get/save/delete annotations
  - Get/save/delete quick comments
  - Get/save stamps
- Grading UI with real-time auto-save
- Quick comments panel with drag-and-drop
- Custom stamp creation and management
- Student feedback view with inline PDF display
- PDF download for offline review
- Event logging for annotations
- Capability-based access control
- Privacy API implementation (full GDPR compliance):
  - Metadata export
  - User data export
  - Context-based deletion
  - User-specific deletion
- Comprehensive language strings (English)
- Behat acceptance tests
- PHPUnit tests (34 tests, 100% passing)

### Dependencies
- Moodle 4.1 or higher
- PHP 8.1 or higher
- Gotenberg 8.x service (for local_gotenberg)
- Modern browser with ES6+ support

### Technical Notes
- MBS-7291: Internal tracking reference for this feature development
- Built using TDD methodology with comprehensive test coverage
- Follows Moodle coding standards and architecture patterns
- Compatible with PostgreSQL, MySQL, MariaDB databases

---

## Version History Summary

| Version | Date | Description |
|---------|------|-------------|
| 1.0.0 | 2025-01 | Initial public release |

---

## Migration Notes

### Installing from scratch

1. Install Gotenberg service (Docker recommended)
2. Install `local_gotenberg` and configure service URL
3. Install `local_pdfannotate`
4. Install `assignfeedback_annotatepdf`
5. Run Moodle upgrade
6. Enable "Annotate PDF" in assignment feedback settings

### Upgrading

N/A - This is the initial release.

---

## Known Issues

- Large PDF files (>100 pages) may experience performance degradation
- Some complex Word documents may not convert perfectly (LibreOffice limitation)
- Internet Explorer is not supported (requires ES6+ browser)

---

## Roadmap

### Planned for v1.1.0
- Collaborative annotation (multiple graders)
- Annotation templates
- Voice annotation support
- Batch export of all annotated PDFs
- Integration with Moodle's new grading interface

### Planned for v1.2.0
- AI-assisted feedback suggestions
- Annotation analytics and reporting
- Custom color palette configuration
- Multi-language stamp libraries
