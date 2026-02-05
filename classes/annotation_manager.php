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

use coding_exception;

/**
 * Annotation Manager for assignfeedback_annotatepdf.
 *
 * MBS-7291: Handles CRUD operations for annotations stored in the database.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class annotation_manager {
    /** @var string Database table for annotations. */
    private const TABLE = 'assignfeedback_annotpdf_annot';

    /** @var string Database table for main feedback record. */
    private const TABLE_FEEDBACK = 'assignfeedback_annotatepdf';

    /** @var array Valid annotation types. */
    public const ANNOTATION_TYPES = [
        'path',
        'text',
        'highlight',
        'stamp',
        'arrow',
        'rectangle',
        'oval',
    ];

    /**
     * Create a new annotation.
     *
     * @param int $feedbackid The feedback record ID.
     * @param int $pageno The page number (1-indexed).
     * @param string $type The annotation type.
     * @param array $data The annotation data.
     * @param string|null $color The annotation color.
     * @param int $userid The user ID who created the annotation.
     * @return int The new annotation ID.
     * @throws coding_exception If type is invalid.
     */
    public function create_annotation(
        int $feedbackid,
        int $pageno,
        string $type,
        array $data,
        ?string $color,
        int $userid
    ): int {
        global $DB;

        if (!in_array($type, self::ANNOTATION_TYPES, true)) {
            throw new coding_exception("Invalid annotation type: {$type}");
        }

        $record = new \stdClass();
        $record->feedback = $feedbackid;
        $record->pageno = $pageno;
        $record->type = $type;
        $record->annotationjson = json_encode($data);
        $record->color = $color;
        $record->userid = $userid;
        $record->timecreated = time();
        $record->timemodified = time();

        $id = $DB->insert_record(self::TABLE, $record);

        // Update annotation count in feedback record.
        $this->update_annotation_count($feedbackid);

        return $id;
    }

    /**
     * Get an annotation by ID.
     *
     * @param int $id The annotation ID.
     * @return \stdClass|null The annotation record or null.
     */
    public function get_annotation(int $id): ?\stdClass {
        global $DB;

        return $DB->get_record(self::TABLE, ['id' => $id]) ?: null;
    }

    /**
     * Update an annotation's data.
     *
     * @param int $id The annotation ID.
     * @param array $data The new annotation data.
     * @return bool True on success.
     */
    public function update_annotation(int $id, array $data): bool {
        global $DB;

        $existing = $this->get_annotation($id);
        if (!$existing) {
            return false;
        }

        // Merge with existing data if needed.
        $existingdata = json_decode($existing->annotationjson, true) ?: [];
        $mergeddata = array_merge($existingdata, $data);

        $record = new \stdClass();
        $record->id = $id;
        $record->annotationjson = json_encode($mergeddata);
        $record->timemodified = time();

        return $DB->update_record(self::TABLE, $record);
    }

    /**
     * Update an annotation's color.
     *
     * @param int $id The annotation ID.
     * @param string $color The new color.
     * @return bool True on success.
     */
    public function update_annotation_color(int $id, string $color): bool {
        global $DB;

        if (!$this->get_annotation($id)) {
            return false;
        }

        $record = new \stdClass();
        $record->id = $id;
        $record->color = $color;
        $record->timemodified = time();

        return $DB->update_record(self::TABLE, $record);
    }

    /**
     * Delete an annotation.
     *
     * @param int $id The annotation ID.
     * @return bool True on success.
     */
    public function delete_annotation(int $id): bool {
        global $DB;

        $annotation = $this->get_annotation($id);
        if (!$annotation) {
            return false;
        }

        $result = $DB->delete_records(self::TABLE, ['id' => $id]);

        if ($result) {
            $this->update_annotation_count($annotation->feedback);
        }

        return $result;
    }

    /**
     * Get all annotations for a specific page.
     *
     * @param int $feedbackid The feedback ID.
     * @param int $pageno The page number.
     * @return array Array of annotation records.
     */
    public function get_annotations_for_page(int $feedbackid, int $pageno): array {
        global $DB;

        return $DB->get_records(self::TABLE, [
            'feedback' => $feedbackid,
            'pageno' => $pageno,
        ], 'id ASC');
    }

    /**
     * Get all annotations for a feedback record.
     *
     * @param int $feedbackid The feedback ID.
     * @return array Array of annotation records.
     */
    public function get_all_annotations(int $feedbackid): array {
        global $DB;

        return $DB->get_records(self::TABLE, ['feedback' => $feedbackid], 'pageno ASC, id ASC');
    }

    /**
     * Count annotations for a feedback record.
     *
     * @param int $feedbackid The feedback ID.
     * @return int The annotation count.
     */
    public function count_annotations(int $feedbackid): int {
        global $DB;

        return $DB->count_records(self::TABLE, ['feedback' => $feedbackid]);
    }

    /**
     * Delete all annotations for a feedback record.
     *
     * @param int $feedbackid The feedback ID.
     */
    public function delete_all_annotations(int $feedbackid): void {
        global $DB;

        $DB->delete_records(self::TABLE, ['feedback' => $feedbackid]);

        $this->update_annotation_count($feedbackid);
    }

    /**
     * Export all annotations as JSON.
     *
     * @param int $feedbackid The feedback ID.
     * @return string JSON string.
     */
    public function export_as_json(int $feedbackid): string {
        $annotations = $this->get_all_annotations($feedbackid);

        $pages = [];
        foreach ($annotations as $annotation) {
            $pageno = (string) $annotation->pageno;
            if (!isset($pages[$pageno])) {
                $pages[$pageno] = [];
            }

            $pages[$pageno][] = [
                'id' => $annotation->id,
                'type' => $annotation->type,
                'data' => json_decode($annotation->annotationjson, true),
                'color' => $annotation->color,
                'userid' => $annotation->userid,
                'timecreated' => $annotation->timecreated,
                'timemodified' => $annotation->timemodified,
            ];
        }

        return json_encode([
            'feedbackid' => $feedbackid,
            'pages' => $pages,
            'exported' => time(),
        ], JSON_PRETTY_PRINT);
    }

    /**
     * Import annotations from JSON.
     *
     * This replaces all existing annotations for the feedback.
     *
     * @param int $feedbackid The feedback ID.
     * @param string $json The JSON string.
     * @param int $userid The user ID for new annotations.
     * @return bool True on success.
     */
    public function import_from_json(int $feedbackid, string $json, int $userid): bool {
        $data = json_decode($json, true);

        if ($data === null || !isset($data['pages'])) {
            return false;
        }

        // Delete existing annotations.
        $this->delete_all_annotations($feedbackid);

        // Import new annotations.
        foreach ($data['pages'] as $pageno => $annotations) {
            foreach ($annotations as $annotation) {
                $type = $annotation['type'] ?? 'path';
                $annotationdata = $annotation['data'] ?? [];
                $color = $annotation['color'] ?? null;

                try {
                    $this->create_annotation(
                        $feedbackid,
                        (int) $pageno,
                        $type,
                        $annotationdata,
                        $color,
                        $userid
                    );
                } catch (\Throwable $e) {
                    debugging('Failed to import annotation: ' . $e->getMessage(), DEBUG_DEVELOPER);
                    // Continue with other annotations.
                }
            }
        }

        return true;
    }

    /**
     * Get annotation statistics for a feedback.
     *
     * @param int $feedbackid The feedback ID.
     * @return array Statistics array.
     */
    public function get_statistics(int $feedbackid): array {
        global $DB;

        $sql = "SELECT type, COUNT(*) as count
                  FROM {" . self::TABLE . "}
                 WHERE feedback = :feedbackid
              GROUP BY type";

        $typecounts = $DB->get_records_sql($sql, ['feedbackid' => $feedbackid]);

        $stats = [
            'total' => 0,
            'by_type' => [],
            'by_page' => [],
        ];

        foreach ($typecounts as $record) {
            $stats['by_type'][$record->type] = (int) $record->count;
            $stats['total'] += (int) $record->count;
        }

        // Get per-page counts.
        $sql = "SELECT pageno, COUNT(*) as count
                  FROM {" . self::TABLE . "}
                 WHERE feedback = :feedbackid
              GROUP BY pageno
              ORDER BY pageno";

        $pagecounts = $DB->get_records_sql($sql, ['feedbackid' => $feedbackid]);
        foreach ($pagecounts as $record) {
            $stats['by_page'][$record->pageno] = (int) $record->count;
        }

        return $stats;
    }

    /**
     * Update the annotation count in the feedback record.
     *
     * @param int $feedbackid The feedback ID.
     */
    private function update_annotation_count(int $feedbackid): void {
        global $DB;

        $count = $this->count_annotations($feedbackid);

        $DB->set_field(self::TABLE_FEEDBACK, 'numannotations', $count, ['id' => $feedbackid]);
        $DB->set_field(self::TABLE_FEEDBACK, 'timemodified', time(), ['id' => $feedbackid]);
    }
}
