<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace assignfeedback_annotatepdf;

defined('MOODLE_INTERNAL') || die();

use context;
use moodle_url;
use stored_file;

/**
 * PDF Manager for assignfeedback_annotatepdf.
 *
 * MBS-7291: Handles PDF conversion orchestration and file storage.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pdf_manager {
    /** @var string Component name. */
    public const COMPONENT = 'assignfeedback_annotatepdf';

    /** @var string File area for combined source PDFs. */
    public const FILEAREA_COMBINED = 'combined';

    /** @var string File area for annotated PDFs. */
    public const FILEAREA_ANNOTATED = 'annotated';

    /** @var array Supported MIME types for conversion. */
    private const SUPPORTED_TYPES = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document', // DOCX.
        'application/vnd.oasis.opendocument.text', // ODT.
        'application/msword', // DOC.
        'text/html',
        'image/jpeg',
        'image/png',
        'image/gif',
    ];

    /** @var array MIME types that require conversion to PDF. */
    private const NEEDS_CONVERSION = [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.oasis.opendocument.text',
        'application/msword',
        'text/html',
        'image/jpeg',
        'image/png',
        'image/gif',
    ];

    /** @var context The context for file operations. */
    private context $context;

    /** @var \local_gotenberg\converter|null The Gotenberg converter instance. */
    private ?\local_gotenberg\converter $converter = null;

    /**
     * Constructor.
     *
     * @param context $context The context for file operations.
     */
    public function __construct(context $context) {
        $this->context = $context;
    }

    /**
     * Check if the Gotenberg converter is available.
     *
     * @return bool True if converter is available.
     */
    public function is_converter_available(): bool {
        try {
            $converter = $this->get_converter();
            return $converter->is_available();
        } catch (\Throwable $e) {
            debugging('Gotenberg availability check failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    public function get_supported_types(): array {
        return self::SUPPORTED_TYPES;
    }

    public function needs_conversion(string $mimetype): bool {
        return in_array($mimetype, self::NEEDS_CONVERSION, true);
    }

    /**
     * Store a combined PDF for a grade.
     *
     * @param int $gradeid The grade ID.
     * @param string $content The PDF content.
     * @param string $filename The filename.
     * @return bool True on success.
     */
    public function store_combined_pdf(int $gradeid, string $content, string $filename): bool {
        return $this->store_file(self::FILEAREA_COMBINED, $gradeid, $content, $filename);
    }

    public function get_combined_pdf(int $gradeid): ?stored_file {
        return $this->get_file(self::FILEAREA_COMBINED, $gradeid);
    }

    /**
     * Get the URL for the combined PDF.
     *
     * @param int $gradeid The grade ID.
     * @return moodle_url|null The URL or null if no file.
     */
    public function get_combined_pdf_url(int $gradeid): ?moodle_url {
        $file = $this->get_combined_pdf($gradeid);
        if (!$file) {
            return null;
        }

        return moodle_url::make_pluginfile_url(
            $this->context->id,
            self::COMPONENT,
            self::FILEAREA_COMBINED,
            $gradeid,
            $file->get_filepath(),
            $file->get_filename()
        );
    }

    /**
     * Store an annotated PDF for a grade.
     *
     * @param int $gradeid The grade ID.
     * @param string $content The PDF content.
     * @param string $filename The filename.
     * @return bool True on success.
     */
    public function store_annotated_pdf(int $gradeid, string $content, string $filename): bool {
        return $this->store_file(self::FILEAREA_ANNOTATED, $gradeid, $content, $filename);
    }

    public function get_annotated_pdf(int $gradeid): ?stored_file {
        return $this->get_file(self::FILEAREA_ANNOTATED, $gradeid);
    }

    /**
     * Get the URL for the annotated PDF.
     *
     * @param int $gradeid The grade ID.
     * @return moodle_url|null The URL or null if no file.
     */
    public function get_annotated_pdf_url(int $gradeid): ?moodle_url {
        $file = $this->get_annotated_pdf($gradeid);
        if (!$file) {
            return null;
        }

        return moodle_url::make_pluginfile_url(
            $this->context->id,
            self::COMPONENT,
            self::FILEAREA_ANNOTATED,
            $gradeid,
            $file->get_filepath(),
            $file->get_filename()
        );
    }

    /**
     * Get the page count from a PDF file.
     *
     * @param stored_file $file The PDF file.
     * @return int The page count (0 if unable to determine).
     */
    public function get_page_count(stored_file $file): int {
        $content = $file->get_content();

        // Simple regex to find page count in PDF.
        // This is a basic approach; for production, use a proper PDF library.
        if (preg_match('/\/Count\s+(\d+)/', $content, $matches)) {
            return (int) $matches[1];
        }

        // Alternative: count page objects.
        if (preg_match_all('/\/Type\s*\/Page[^s]/', $content, $matches)) {
            return count($matches[0]);
        }

        return 0;
    }

    /**
     * Delete all PDF files for a grade.
     *
     * @param int $gradeid The grade ID.
     */
    public function delete_files_for_grade(int $gradeid): void {
        $fs = get_file_storage();

        // Delete combined PDF.
        $fs->delete_area_files(
            $this->context->id,
            self::COMPONENT,
            self::FILEAREA_COMBINED,
            $gradeid
        );

        // Delete annotated PDF.
        $fs->delete_area_files(
            $this->context->id,
            self::COMPONENT,
            self::FILEAREA_ANNOTATED,
            $gradeid
        );
    }

    /**
     * Convert submission files to a combined PDF.
     *
     * @param int $gradeid The grade ID.
     * @param array $files Array of stored_file objects.
     * @return bool True on success.
     */
    public function convert_submission_files(int $gradeid, array $files): bool {
        if (empty($files)) {
            return false;
        }

        try {
            $converter = $this->get_converter();
            $pdffiles = [];

            foreach ($files as $file) {
                if (!$file instanceof stored_file || $file->is_directory()) {
                    continue;
                }

                $mimetype = $file->get_mimetype();

                if ($mimetype === 'application/pdf') {
                    // Already a PDF, use directly.
                    $pdffiles[] = $file;
                } else if ($this->needs_conversion($mimetype)) {
                    // Convert to PDF.
                    $pdfcontent = $converter->convert_stored_file($file);
                    if ($pdfcontent) {
                        // Create a temporary file record for the converted PDF.
                        $pdffiles[] = $this->create_temp_pdf($file->get_filename() . '.pdf', $pdfcontent);
                    }
                }
            }

            if (empty($pdffiles)) {
                return false;
            }

            // Merge PDFs if multiple files.
            if (count($pdffiles) === 1) {
                $combinedcontent = reset($pdffiles) instanceof stored_file
                    ? reset($pdffiles)->get_content()
                    : reset($pdffiles);
            } else {
                $combinedcontent = $converter->merge_pdfs($pdffiles);
            }

            if (!$combinedcontent) {
                return false;
            }

            // Store the combined PDF.
            return $this->store_combined_pdf($gradeid, $combinedcontent, 'combined.pdf');
        } catch (\Throwable $e) {
            debugging('PDF conversion failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * Store a file in the specified file area.
     *
     * @param string $filearea The file area.
     * @param int $itemid The item ID (grade ID).
     * @param string $content The file content.
     * @param string $filename The filename.
     * @return bool True on success.
     */
    private function store_file(string $filearea, int $itemid, string $content, string $filename): bool {
        $fs = get_file_storage();

        // Delete any existing file first.
        $fs->delete_area_files(
            $this->context->id,
            self::COMPONENT,
            $filearea,
            $itemid
        );

        $filerecord = [
            'contextid' => $this->context->id,
            'component' => self::COMPONENT,
            'filearea' => $filearea,
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => $filename,
        ];

        try {
            $fs->create_file_from_string($filerecord, $content);
            return true;
        } catch (\Throwable $e) {
            debugging('Failed to store file: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * Get a file from the specified file area.
     *
     * @param string $filearea The file area.
     * @param int $itemid The item ID (grade ID).
     * @return stored_file|null The stored file or null if not found.
     */
    private function get_file(string $filearea, int $itemid): ?stored_file {
        $fs = get_file_storage();

        $files = $fs->get_area_files(
            $this->context->id,
            self::COMPONENT,
            $filearea,
            $itemid,
            'id',
            false
        );

        if (empty($files)) {
            return null;
        }

        return reset($files);
    }

    /**
     * Get the Gotenberg converter instance.
     *
     * @return \local_gotenberg\converter The converter.
     */
    private function get_converter(): \local_gotenberg\converter {
        if ($this->converter === null) {
            $this->converter = new \local_gotenberg\converter();
        }
        return $this->converter;
    }

    private function create_temp_pdf(string $filename, string $content): string {
        return $content;
    }
}
