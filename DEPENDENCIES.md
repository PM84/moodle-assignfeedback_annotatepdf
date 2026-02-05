# PDF Annotation Plugins - Dependencies

This document lists all dependencies for the PDF Annotation plugin suite.

## Plugin Suite Overview

| Plugin | Component | Description |
|--------|-----------|-------------|
| `local_gotenberg` | Infrastructure | Gotenberg PDF service wrapper |
| `local_pdfannotate` | Library | PDF viewer and annotation tools |
| `assignfeedback_annotatepdf` | Integration | Assignment feedback plugin |

## System Requirements

### Moodle

| Requirement | Minimum | Recommended |
|-------------|---------|-------------|
| Moodle Version | 4.1 | 4.3+ |
| PHP Version | 8.1 | 8.2+ |
| Database | PostgreSQL 13 / MySQL 8.0 / MariaDB 10.6 | Latest stable |

### Gotenberg Service

| Requirement | Minimum | Recommended |
|-------------|---------|-------------|
| Gotenberg Version | 7.x | 8.x |
| Docker | 20.10+ | Latest stable |
| Memory | 512MB | 2GB+ |

## PHP Dependencies

### Required Extensions

```
ext-curl      - HTTP client for Gotenberg communication
ext-json      - JSON encoding/decoding for annotations
ext-mbstring  - Multi-byte string handling
ext-gd        - Image processing (optional, for stamp generation)
ext-zip       - Archive handling for multi-file submissions
```

### Composer Dependencies

The plugins use Moodle's bundled Guzzle HTTP client. No additional Composer dependencies are required.

## JavaScript Dependencies

### Bundled Libraries

| Library | Version | Purpose | License |
|---------|---------|---------|---------|
| PDF.js | 3.x | PDF rendering | Apache 2.0 |

### Browser Requirements

| Browser | Minimum Version | Notes |
|---------|-----------------|-------|
| Chrome | 90+ | Full support |
| Firefox | 88+ | Full support |
| Safari | 14+ | Full support |
| Edge | 90+ | Full support |
| Mobile Safari | iOS 14+ | Touch gestures |
| Chrome Mobile | Android 10+ | Touch gestures |

**Not Supported:**
- Internet Explorer (any version)
- Legacy Edge (EdgeHTML)

## External Services

### Gotenberg (Required)

PDF conversion service using LibreOffice and Chromium.

**Docker Compose Example:**

```yaml
services:
  gotenberg:
    image: gotenberg/gotenberg:8
    ports:
      - "3000:3000"
    environment:
      - CHROMIUM_DISABLE_JAVASCRIPT=false
    command:
      - "gotenberg"
      - "--chromium-allow-list=file:///.*"
      - "--api-timeout=120s"
    restart: unless-stopped
    mem_limit: 2g
    cpus: 1.0
```

**Standalone Docker:**

```bash
docker run -d \
  --name gotenberg \
  -p 3000:3000 \
  --memory=2g \
  gotenberg/gotenberg:8
```

### Optional Services

| Service | Purpose | Required |
|---------|---------|----------|
| Redis | Session locking, caching | Optional but recommended |
| RabbitMQ | Async conversion queue | Optional for large deployments |

## Moodle Plugin Dependencies

### Installation Order

1. `local_gotenberg` (no dependencies)
2. `local_pdfannotate` (no dependencies)
3. `assignfeedback_annotatepdf` (depends on both above)

### Dependency Matrix

```
assignfeedback_annotatepdf
├── local_gotenberg (required)
│   └── External: Gotenberg service
└── local_pdfannotate (required)
    └── Bundled: PDF.js
```

### version.php Dependencies

**local_gotenberg/version.php:**
```php
$plugin->requires = 2022112800; // Moodle 4.1
```

**local_pdfannotate/version.php:**
```php
$plugin->requires = 2022112800; // Moodle 4.1
```

**assignfeedback_annotatepdf/version.php:**
```php
$plugin->requires = 2022112800; // Moodle 4.1
$plugin->dependencies = [
    'local_gotenberg' => 2025010100,
    'local_pdfannotate' => 2025010100,
];
```

## Development Dependencies

### For Plugin Development

```
# Moodle development tools
moodle-local_codechecker    # Code style checking
moodle-local_moodlecheck    # PHPDoc checking

# Testing
phpunit/phpunit             # Unit testing (bundled with Moodle)
behat/behat                 # Acceptance testing (bundled with Moodle)

# JavaScript
grunt                       # AMD module building
eslint                      # JavaScript linting
```

### For Running Tests

```bash
# PHPUnit
php admin/tool/phpunit/cli/init.php

# Behat
php admin/tool/behat/cli/init.php
```

## Network Requirements

### Firewall Rules

| Source | Destination | Port | Protocol | Purpose |
|--------|-------------|------|----------|---------|
| Moodle web server | Gotenberg | 3000 | TCP | PDF conversion |
| User browsers | Moodle | 443 | TCP | HTTPS access |

### Internal Docker Network

If running in Docker:
```
Moodle container → Gotenberg container (port 3000)
```

## Storage Requirements

### Disk Space

| Component | Minimum | Notes |
|-----------|---------|-------|
| Plugin code | 10 MB | All three plugins |
| Moodledata | Varies | PDF files, annotations |
| Temp files | 500 MB | Conversion workspace |

### File Storage Areas

| Area | Purpose |
|------|---------|
| `filedir/` | Stored PDF files |
| `temp/` | Conversion temporary files |
| `trashdir/` | Deleted files pending cleanup |

## Performance Considerations

### Recommended Scaling

| Users | Gotenberg RAM | Gotenberg CPUs |
|-------|---------------|----------------|
| < 100 | 1 GB | 1 |
| 100-500 | 2 GB | 2 |
| 500-2000 | 4 GB | 4 |
| > 2000 | 8 GB+ | 8+ (horizontal scaling) |

### Caching

Enable Moodle caching for optimal performance:
- **Redis**: Recommended for production
- **APCu**: Good for single-server setups
- **File cache**: Fallback option

## Compatibility Matrix

| Moodle | PHP | local_gotenberg | local_pdfannotate | assignfeedback_annotatepdf |
|--------|-----|-----------------|-------------------|---------------------------|
| 4.1 | 8.1 | ✅ | ✅ | ✅ |
| 4.2 | 8.1, 8.2 | ✅ | ✅ | ✅ |
| 4.3 | 8.1, 8.2 | ✅ | ✅ | ✅ |
| 4.4 | 8.1, 8.2, 8.3 | ✅ | ✅ | ✅ |
| 4.5 | 8.2, 8.3 | ✅ | ✅ | ✅ |
| 5.0 | 8.3 | ✅ | ✅ | ✅ |
| 5.1 | 8.3 | ✅ | ✅ | ✅ |

---

**Last Updated:** January 2025
**Document Version:** 1.0.0
