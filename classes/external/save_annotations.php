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
 * Save annotations external function.
 *
 * MBS-7291: Saves annotations for a feedback record via AJAX.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_annotations extends external_api {

    /**
     * Define parameters.
     *
     * @return external_function_parameters The parameters definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'feedbackid' => new external_value(PARAM_INT, 'Feedback record ID'),
            'annotations' => new external_value(PARAM_RAW, 'Annotations as JSON string'),
        ]);
    }

    /**
     * Execute the function.
     *
     * @param int $feedbackid The feedback ID.
     * @param string $annotations The annotations JSON string.
     * @return array Result with success status and timestamp.
     */
    public static function execute(int $feedbackid, string $annotations): array {
        global $DB, $USER;

        // Validate parameters.
        $params = self::validate_parameters(self::execute_parameters(), [
            'feedbackid' => $feedbackid,
            'annotations' => $annotations,
        ]);

        // Get feedback record.
        $feedback = $DB->get_record('assignfeedback_annotatepdf', [
            'id' => $params['feedbackid'],
        ], '*', MUST_EXIST);

        // Get assignment and validate context.
        $cm = get_coursemodule_from_instance('assign', $feedback->assignment);
        if (!$cm) {
            throw new \moodle_exception('invalidassignment', 'assignfeedback_annotatepdf');
        }

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('assignfeedback/annotatepdf:grade', $context);

        // Parse and validate annotations JSON.
        $annotationsdata = json_decode($params['annotations'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \invalid_parameter_exception('Invalid annotations JSON: ' . json_last_error_msg());
        }

        // Use annotation manager to save annotations.
        $manager = new \assignfeedback_annotatepdf\annotation_manager();

        // Delete existing annotations for this feedback.
        $manager->delete_all_annotations($feedback->id);

        // Save new annotations.
        $totalcount = 0;
        foreach ($annotationsdata as $pageno => $pageannotations) {
            if (!is_array($pageannotations)) {
                continue;
            }

            foreach ($pageannotations as $annotation) {
                $manager->create_annotation(
                    $feedback->id,
                    (int) $pageno,
                    $annotation['type'] ?? 'unknown',
                    $annotation['data'] ?? [],
                    $annotation['color'] ?? null,
                    $USER->id
                );
                $totalcount++;
            }
        }

        // Update feedback record.
        $feedback->numannotations = $totalcount;
        $feedback->timemodified = time();
        $DB->update_record('assignfeedback_annotatepdf', $feedback);

        // Trigger event.
        $event = \assignfeedback_annotatepdf\event\annotation_updated::create([
            'context' => $context,
            'objectid' => $feedback->id,
            'userid' => $USER->id,
            'other' => [
                'count' => $totalcount,
            ],
        ]);
        $event->trigger();

        return [
            'success' => true,
            'timestamp' => time(),
            'count' => $totalcount,
        ];
    }

    /**
     * Define return value.
     *
     * @return external_single_structure The return definition.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether save was successful'),
            'timestamp' => new external_value(PARAM_INT, 'Save timestamp'),
            'count' => new external_value(PARAM_INT, 'Number of annotations saved'),
        ]);
    }
}
