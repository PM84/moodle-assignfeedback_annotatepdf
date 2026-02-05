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
 * Generate annotated PDF external function.
 *
 * MBS-7291: Generates an annotated PDF with burned-in annotations and returns URL.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class generate_annotated_pdf extends external_api {

    /**
     * Define parameters.
     *
     * @return external_function_parameters The parameters definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'feedbackid' => new external_value(PARAM_INT, 'Feedback record ID'),
            'regenerate' => new external_value(PARAM_BOOL, 'Force regeneration of PDF', VALUE_DEFAULT, false),
        ]);
    }

    /**
     * Execute the function.
     *
     * @param int $feedbackid The feedback ID.
     * @param bool $regenerate Whether to force regeneration.
     * @return array Result with success status and download URL.
     */
    public static function execute(int $feedbackid, bool $regenerate = false): array {
        global $DB;

        // Validate parameters.
        $params = self::validate_parameters(self::execute_parameters(), [
            'feedbackid' => $feedbackid,
            'regenerate' => $regenerate,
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

        // Check if annotated PDF already exists and regeneration not requested.
        $pdfmanager = new \assignfeedback_annotatepdf\pdf_manager($context);
        $annotatedpdf = $pdfmanager->get_annotated_pdf($feedback->grade);

        if (!$annotatedpdf || $params['regenerate']) {
            // Generate new annotated PDF.
            $exporter = new \assignfeedback_annotatepdf\pdf_exporter($context, $feedback->id);
            $annotatedpdf = $exporter->export();
        }

        if (!$annotatedpdf) {
            return [
                'success' => false,
                'downloadurl' => '',
                'error' => get_string('exportfailed', 'assignfeedback_annotatepdf'),
            ];
        }

        // Build download URL.
        $downloadurl = new \moodle_url('/mod/assign/feedback/annotatepdf/download.php', [
            'feedbackid' => $feedback->id,
            'sesskey' => sesskey(),
        ]);

        return [
            'success' => true,
            'downloadurl' => $downloadurl->out(false),
            'error' => '',
        ];
    }

    /**
     * Define return value.
     *
     * @return external_single_structure The return definition.
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether generation was successful'),
            'downloadurl' => new external_value(PARAM_URL, 'URL to download the annotated PDF'),
            'error' => new external_value(PARAM_TEXT, 'Error message if failed', VALUE_OPTIONAL),
        ]);
    }
}
