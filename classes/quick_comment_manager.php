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
 * Manager for quick comments.
 *
 * MBS-7291: Handles CRUD operations for reusable quick comments.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quick_comment_manager {

    /** @var string Database table name. */
    private const TABLE = 'assignfeedback_annotpdf_cmnt';

    /** @var int User ID. */
    private int $userid;

    /** @var int|null Context ID for context-specific comments. */
    private ?int $contextid;

    /**
     * Constructor.
     *
     * @param int $userid The user ID.
     * @param int|null $contextid Optional context ID for context-specific comments.
     */
    public function __construct(int $userid, ?int $contextid = null) {
        $this->userid = $userid;
        $this->contextid = $contextid;
    }

    /**
     * Get all quick comments for the user.
     *
     * @return array Array of comment records.
     */
    public function get_all(): array {
        global $DB;

        $params = ['userid' => $this->userid];
        $where = 'userid = :userid';

        // Include context-specific comments if contextid is set.
        if ($this->contextid !== null) {
            $where .= ' AND (contextid IS NULL OR contextid = :contextid)';
            $params['contextid'] = $this->contextid;
        }

        $records = $DB->get_records_select(
            self::TABLE,
            $where,
            $params,
            'sortorder ASC, usagecount DESC'
        );

        $comments = [];
        foreach ($records as $record) {
            $comments[] = [
                'id' => (int) $record->id,
                'text' => $record->commenttext,
                'color' => $record->color ?? '#000000',
                'usagecount' => (int) $record->usagecount,
                'sortorder' => (int) $record->sortorder,
            ];
        }

        return $comments;
    }

    /**
     * Add a new quick comment.
     *
     * @param string $text The comment text.
     * @param string $color The comment color.
     * @return int The new comment ID.
     */
    public function add(string $text, string $color = '#000000'): int {
        global $DB;

        $record = new \stdClass();
        $record->userid = $this->userid;
        $record->contextid = $this->contextid;
        $record->commenttext = $text;
        $record->color = $color;
        $record->usagecount = 0;
        $record->sortorder = $this->get_next_sortorder();
        $record->timecreated = time();
        $record->timemodified = time();

        return $DB->insert_record(self::TABLE, $record);
    }

    /**
     * Update an existing quick comment.
     *
     * @param int $id The comment ID.
     * @param string $text The new comment text.
     * @param string|null $color The new comment color (null to keep existing).
     * @return bool True on success.
     */
    public function update(int $id, string $text, ?string $color = null): bool {
        global $DB;

        // Verify the comment belongs to this user.
        $comment = $DB->get_record(self::TABLE, [
            'id' => $id,
            'userid' => $this->userid,
        ]);

        if (!$comment) {
            return false;
        }

        $record = new \stdClass();
        $record->id = $id;
        $record->commenttext = $text;
        $record->timemodified = time();

        if ($color !== null) {
            $record->color = $color;
        }

        return $DB->update_record(self::TABLE, $record);
    }

    /**
     * Delete a quick comment.
     *
     * @param int $id The comment ID.
     * @return bool True on success.
     */
    public function delete(int $id): bool {
        global $DB;

        // Verify the comment belongs to this user.
        return $DB->delete_records(self::TABLE, [
            'id' => $id,
            'userid' => $this->userid,
        ]);
    }

    /**
     * Increment the usage count for a quick comment.
     *
     * @param int $id The comment ID.
     * @return bool True on success.
     */
    public function increment_usage(int $id): bool {
        global $DB;

        $sql = "UPDATE {" . self::TABLE . "}
                SET usagecount = usagecount + 1, timemodified = :time
                WHERE id = :id AND userid = :userid";

        return $DB->execute($sql, [
            'id' => $id,
            'userid' => $this->userid,
            'time' => time(),
        ]);
    }

    /**
     * Reorder quick comments.
     *
     * @param array $order Array of comment IDs in desired order.
     * @return bool True on success.
     */
    public function reorder(array $order): bool {
        global $DB;

        $transaction = $DB->start_delegated_transaction();

        try {
            foreach ($order as $sortorder => $id) {
                $DB->set_field(self::TABLE, 'sortorder', $sortorder, [
                    'id' => $id,
                    'userid' => $this->userid,
                ]);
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
            "SELECT MAX(sortorder) FROM {" . self::TABLE . "} WHERE userid = ?",
            [$this->userid]
        );

        return ($max ?? 0) + 1;
    }

    /**
     * Get a single quick comment by ID.
     *
     * @param int $id The comment ID.
     * @return array|null The comment data or null if not found.
     */
    public function get(int $id): ?array {
        global $DB;

        $record = $DB->get_record(self::TABLE, [
            'id' => $id,
            'userid' => $this->userid,
        ]);

        if (!$record) {
            return null;
        }

        return [
            'id' => (int) $record->id,
            'text' => $record->commenttext,
            'color' => $record->color ?? '#000000',
            'usagecount' => (int) $record->usagecount,
            'sortorder' => (int) $record->sortorder,
        ];
    }
}
