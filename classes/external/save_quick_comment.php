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
 * Save quick comment external function.
 *
 * MBS-7291: Saves a new quick comment for the current user.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_quick_comment extends external_api {

    /**
     * Define parameters.
     *
     * @return external_function_parameters The parameters definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context ID'),
            'text' => new external_value(PARAM_RAW, 'Comment text'),
            'color' => new external_value(PARAM_RAW, 'Comment color', VALUE_DEFAULT, '#000000'),
        ]);
    }

    /**
     * Execute the function.
     *
     * @param int $contextid The context ID.
     * @param string $text The comment text.
     * @param string $color The comment color.
     * @return array Result with new comment ID.
     */
    public static function execute(int $contextid, string $text, string $color = '#000000'): array {
        global $USER;

        // Validate parameters.
        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
            'text' => $text,
            'color' => $color,
        ]);

        // Validate context.
        $context = \context::instance_by_id($params['contextid']);
        self::validate_context($context);
        require_capability('assignfeedback/annotatepdf:managecomments', $context);

        // Validate text is not empty.
        $text = trim($params['text']);
        if (empty($text)) {
            throw new \invalid_parameter_exception('Comment text cannot be empty');
        }

        // Save quick comment.
        $manager = new \assignfeedback_annotatepdf\quick_comment_manager($USER->id, $params['contextid']);
        $id = $manager->add($text, $params['color']);

        return [
            'id' => $id,
            'success' => true,
        ];
    }

    /**
     * Define return value.
     *
     * @return external_single_structure The return definition.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'New comment ID'),
            'success' => new external_value(PARAM_BOOL, 'Whether save was successful'),
        ]);
    }
}
