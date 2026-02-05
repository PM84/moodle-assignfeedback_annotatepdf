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

namespace assignfeedback_annotatepdf\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Update quick comment external function.
 *
 * MBS-7291: Updates an existing quick comment.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_quick_comment extends external_api {

    /**
     * Define parameters.
     *
     * @return external_function_parameters The parameters definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'id' => new external_value(PARAM_INT, 'Comment ID'),
            'text' => new external_value(PARAM_RAW, 'New comment text'),
            'color' => new external_value(PARAM_RAW, 'New comment color', VALUE_DEFAULT, null),
        ]);
    }

    /**
     * Execute the function.
     *
     * @param int $id The comment ID.
     * @param string $text The new comment text.
     * @param string|null $color The new comment color.
     * @return array Result with success status.
     */
    public static function execute(int $id, string $text, ?string $color = null): array {
        global $USER, $DB;

        // Validate parameters.
        $params = self::validate_parameters(self::execute_parameters(), [
            'id' => $id,
            'text' => $text,
            'color' => $color,
        ]);

        // Get the comment to find its context.
        $comment = $DB->get_record('assignfeedback_annotpdf_cmnt', ['id' => $params['id']], '*', MUST_EXIST);

        // Verify ownership.
        if ($comment->userid !== $USER->id) {
            throw new \moodle_exception('nopermission');
        }

        // Validate context if the comment has one.
        if ($comment->contextid) {
            $context = \context::instance_by_id($comment->contextid);
            self::validate_context($context);
            require_capability('assignfeedback/annotatepdf:managecomments', $context);
        }

        // Validate text is not empty.
        $text = trim($params['text']);
        if (empty($text)) {
            throw new \invalid_parameter_exception('Comment text cannot be empty');
        }

        // Update the comment.
        $manager = new \assignfeedback_annotatepdf\quick_comment_manager($USER->id, $comment->contextid);
        $success = $manager->update($params['id'], $text, $params['color']);

        return [
            'success' => $success,
        ];
    }

    /**
     * Define return value.
     *
     * @return external_single_structure The return definition.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether update was successful'),
        ]);
    }
}
