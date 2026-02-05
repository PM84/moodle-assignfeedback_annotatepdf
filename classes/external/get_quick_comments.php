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
use core_external\external_multiple_structure;
use core_external\external_value;

/**
 * Get quick comments external function.
 *
 * MBS-7291: Retrieves quick comments for the current user.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_quick_comments extends external_api {

    /**
     * Define parameters.
     *
     * @return external_function_parameters The parameters definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context ID for context-specific comments', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Execute the function.
     *
     * @param int $contextid The context ID (0 for user-level comments).
     * @return array Result with list of quick comments.
     */
    public static function execute(int $contextid = 0): array {
        global $USER;

        // Validate parameters.
        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
        ]);

        // Validate context if provided.
        if ($params['contextid'] > 0) {
            $context = \context::instance_by_id($params['contextid']);
            self::validate_context($context);
        } else {
            $context = \context_user::instance($USER->id);
            self::validate_context($context);
        }

        // Get quick comments using manager.
        $manager = new \assignfeedback_annotatepdf\quick_comment_manager(
            $USER->id,
            $params['contextid'] > 0 ? $params['contextid'] : null
        );

        $comments = $manager->get_all();

        return [
            'comments' => array_values($comments),
        ];
    }

    /**
     * Define return value.
     *
     * @return external_single_structure The return definition.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'comments' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Comment ID'),
                    'text' => new external_value(PARAM_RAW, 'Comment text'),
                    'color' => new external_value(PARAM_RAW, 'Comment color'),
                    'usagecount' => new external_value(PARAM_INT, 'Usage count'),
                    'sortorder' => new external_value(PARAM_INT, 'Sort order'),
                ])
            ),
        ]);
    }
}
