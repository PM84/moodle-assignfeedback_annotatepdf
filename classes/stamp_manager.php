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

/**
 * Manager for stamps.
 *
 * MBS-7291: Handles default and custom stamps for PDF annotations.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class stamp_manager {

    /** @var string Database table name. */
    private const TABLE = 'assignfeedback_annotpdf_stamp';

    /** @var int Context ID. */
    private int $contextid;

    /** @var array Default stamps shipped with the plugin. */
    private const DEFAULT_STAMPS = [
        'checkmark' => ['name' => 'stamp:checkmark', 'file' => 'pix/stamps/checkmark.svg'],
        'cross' => ['name' => 'stamp:cross', 'file' => 'pix/stamps/cross.svg'],
        'question' => ['name' => 'stamp:questionmark', 'file' => 'pix/stamps/question.svg'],
        'star' => ['name' => 'stamp:star', 'file' => 'pix/stamps/star.svg'],
    ];

    /**
     * Constructor.
     *
     * @param int $contextid Context ID.
     */
    public function __construct(int $contextid) {
        $this->contextid = $contextid;
    }

    /**
     * Get all stamps (default + custom).
     *
     * @return array Array of stamp data.
     */
    public function get_all(): array {
        $stamps = $this->get_default_stamps();
        $custom = $this->get_custom_stamps();

        return array_merge($stamps, $custom);
    }

    /**
     * Get default stamps shipped with the plugin.
     *
     * @return array Array of default stamp data.
     */
    public function get_default_stamps(): array {
        global $CFG;

        $stamps = [];

        foreach (self::DEFAULT_STAMPS as $id => $stamp) {
            $filepath = $CFG->dirroot . '/mod/assign/feedback/annotatepdf/' . $stamp['file'];

            if (file_exists($filepath)) {
                $stamps[] = [
                    'id' => 'default_' . $id,
                    'name' => get_string($stamp['name'], 'assignfeedback_annotatepdf'),
                    'url' => (new \moodle_url('/mod/assign/feedback/annotatepdf/' . $stamp['file']))->out(false),
                    'isdefault' => true,
                ];
            }
        }

        return $stamps;
    }

    /**
     * Get custom stamps for this context.
     *
     * @return array Array of custom stamp data.
     */
    public function get_custom_stamps(): array {
        global $DB;

        $records = $DB->get_records(self::TABLE, [
            'contextid' => $this->contextid,
        ], 'sortorder ASC');

        $stamps = [];
        $fs = get_file_storage();

        foreach ($records as $record) {
            $file = $fs->get_file_by_id($record->fileid);

            if ($file) {
                $stamps[] = [
                    'id' => 'custom_' . $record->id,
                    'name' => $record->name,
                    'url' => \moodle_url::make_pluginfile_url(
                        $this->contextid,
                        'assignfeedback_annotatepdf',
                        'stamp',
                        $record->id,
                        $file->get_filepath(),
                        $file->get_filename()
                    )->out(false),
                    'isdefault' => false,
                ];
            }
        }

        return $stamps;
    }

    /**
     * Add a custom stamp.
     *
     * @param string $name Stamp name.
     * @param \stored_file $file Image file.
     * @return int New stamp ID.
     * @throws \invalid_parameter_exception If file type is invalid.
     */
    public function add(string $name, \stored_file $file): int {
        global $DB;

        // Validate file type.
        $mimetype = $file->get_mimetype();
        $allowed = ['image/png', 'image/svg+xml', 'image/jpeg', 'image/gif'];

        if (!in_array($mimetype, $allowed, true)) {
            throw new \invalid_parameter_exception('Invalid stamp image type: ' . $mimetype);
        }

        // Create record first to get ID.
        $record = new \stdClass();
        $record->contextid = $this->contextid;
        $record->name = $name;
        $record->fileid = 0; // Will update after storing file.
        $record->sortorder = $this->get_next_sortorder();
        $record->timecreated = time();

        $id = $DB->insert_record(self::TABLE, $record);

        // Store file in our area with the stamp ID.
        $fs = get_file_storage();
        $fileinfo = [
            'contextid' => $this->contextid,
            'component' => 'assignfeedback_annotatepdf',
            'filearea' => 'stamp',
            'itemid' => $id,
            'filepath' => '/',
            'filename' => $file->get_filename(),
        ];

        $storedfile = $fs->create_file_from_storedfile($fileinfo, $file);

        // Update record with file ID.
        $DB->set_field(self::TABLE, 'fileid', $storedfile->get_id(), ['id' => $id]);

        return $id;
    }

    /**
     * Delete a custom stamp.
     *
     * @param int $id Stamp ID.
     * @return bool True on success.
     */
    public function delete(int $id): bool {
        global $DB;

        $record = $DB->get_record(self::TABLE, [
            'id' => $id,
            'contextid' => $this->contextid,
        ]);

        if (!$record) {
            return false;
        }

        // Delete file.
        $fs = get_file_storage();
        $fs->delete_area_files($this->contextid, 'assignfeedback_annotatepdf', 'stamp', $id);

        // Delete record.
        return $DB->delete_records(self::TABLE, ['id' => $id]);
    }

    /**
     * Reorder stamps.
     *
     * @param array $order Array of stamp IDs in desired order.
     * @return bool True on success.
     */
    public function reorder(array $order): bool {
        global $DB;

        $transaction = $DB->start_delegated_transaction();

        try {
            foreach ($order as $sortorder => $id) {
                // Only update custom stamps (not default ones).
                if (!str_starts_with($id, 'default_')) {
                    $stampid = (int) str_replace('custom_', '', $id);
                    $DB->set_field(self::TABLE, 'sortorder', $sortorder, [
                        'id' => $stampid,
                        'contextid' => $this->contextid,
                    ]);
                }
            }

            $transaction->allow_commit();
            return true;

        } catch (\Exception $e) {
            $transaction->rollback($e);
            return false;
        }
    }

    /**
     * Get the next sort order value.
     *
     * @return int The next sort order.
     */
    private function get_next_sortorder(): int {
        global $DB;

        $max = $DB->get_field_sql(
            "SELECT MAX(sortorder) FROM {" . self::TABLE . "} WHERE contextid = ?",
            [$this->contextid]
        );

        return ($max ?? 0) + 1;
    }

    /**
     * Get a stamp by its ID.
     *
     * @param string $stampid The stamp ID (e.g., 'default_checkmark' or 'custom_123').
     * @return array|null The stamp data or null if not found.
     */
    public function get_stamp(string $stampid): ?array {
        $allstamps = $this->get_all();

        foreach ($allstamps as $stamp) {
            if ($stamp['id'] === $stampid) {
                return $stamp;
            }
        }

        return null;
    }
}
