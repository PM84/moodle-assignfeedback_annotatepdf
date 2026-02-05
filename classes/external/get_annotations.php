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
 * Get annotations external function.
 *
 * MBS-7291: Retrieves all annotations for a feedback record.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_annotations extends external_api {

    /**
     * Define parameters.
     *
     * @return external_function_parameters The parameters definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'feedbackid' => new external_value(PARAM_INT, 'Feedback record ID'),
        ]);
    }

    /**
     * Execute the function.
     *
     * @param int $feedbackid The feedback ID.
     * @return array Result with annotations JSON and page count.
     */
    public static function execute(int $feedbackid): array {
        global $DB, $USER;

        // Validate parameters.
        $params = self::validate_parameters(self::execute_parameters(), [
            'feedbackid' => $feedbackid,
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

        // Check permissions - user can view their own feedback or needs grade capability.
        $grade = $DB->get_record('assign_grades', ['id' => $feedback->grade], '*', MUST_EXIST);

        if ($grade->userid !== $USER->id) {
            require_capability('assignfeedback/annotatepdf:grade', $context);
        } else {
            require_capability('assignfeedback/annotatepdf:view', $context);
        }

        // Get annotations using annotation manager.
        $manager = new \assignfeedback_annotatepdf\annotation_manager();
        $annotations = $manager->get_all_annotations_for_feedback($feedback->id);

        // Convert to JSON-serializable format organized by page.
        $result = [];
        foreach ($annotations as $annotation) {
            $pageno = $annotation->pageno;
            if (!isset($result[$pageno])) {
                $result[$pageno] = [];
            }

            $result[$pageno][] = [
                'id' => $annotation->id,
                'type' => $annotation->type,
                'data' => json_decode($annotation->annotationjson, true),
                'color' => $annotation->color,
            ];
        }

        return [
            'annotations' => json_encode($result),
            'numpages' => $feedback->numpages,
            'status' => $feedback->status,
        ];
    }

    /**
     * Define return value.
     *
     * @return external_single_structure The return definition.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'annotations' => new external_value(PARAM_RAW, 'Annotations as JSON, organized by page'),
            'numpages' => new external_value(PARAM_INT, 'Number of pages in the PDF'),
            'status' => new external_value(PARAM_ALPHA, 'Feedback status (pending, converting, ready, error)'),
        ]);
    }
}
