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

namespace assignfeedback_annotatepdf\task;

defined('MOODLE_INTERNAL') || die();

use core\task\adhoc_task;
use assignfeedback_annotatepdf\pdf_manager;

/**
 * Adhoc task to convert submission files to PDF.
 *
 * MBS-7291: Background task for PDF conversion using Gotenberg.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class convert_submission extends adhoc_task {

    /**
     * Get task name.
     *
     * @return string The name of the task.
     */
    public function get_name(): string {
        return get_string('task:convertsubmission', 'assignfeedback_annotatepdf');
    }

    /**
     * Execute the task.
     *
     * Converts submission files to a combined PDF for annotation.
     */
    public function execute(): void {
        global $DB;

        $data = $this->get_custom_data();

        if (!isset($data->feedbackid) || !isset($data->userid)) {
            mtrace("Error: Missing required data (feedbackid or userid)");
            return;
        }

        $feedbackid = $data->feedbackid;
        $userid = $data->userid;

        mtrace("Starting PDF conversion for feedback {$feedbackid}");

        try {
            // Get feedback record.
            $feedback = $DB->get_record('assignfeedback_annotatepdf', ['id' => $feedbackid], '*', MUST_EXIST);

            // Update status to converting.
            $feedback->status = 'converting';
            $feedback->timemodified = time();
            $DB->update_record('assignfeedback_annotatepdf', $feedback);

            // Get assignment context.
            $cm = get_coursemodule_from_instance('assign', $feedback->assignment);
            if (!$cm) {
                throw new \moodle_exception('invalidassignment', 'assignfeedback_annotatepdf');
            }

            $context = \context_module::instance($cm->id);
            $course = get_course($cm->course);

            // Get assign instance.
            $assign = new \assign($context, $cm, $course);

            // Get grade record.
            $grade = $DB->get_record('assign_grades', ['id' => $feedback->grade], '*', MUST_EXIST);

            // Get submission.
            $submission = $assign->get_user_submission($grade->userid, false);
            if (!$submission) {
                throw new \moodle_exception('nosubmission', 'assignfeedback_annotatepdf');
            }

            // Get submission files.
            $files = $this->get_submission_files($assign, $submission);

            if (empty($files)) {
                throw new \moodle_exception('nofilestoconvert', 'assignfeedback_annotatepdf');
            }

            // Convert files using pdf_manager.
            $pdfmanager = new pdf_manager($context);
            $combinedpdf = $pdfmanager->convert_and_combine_files($files, $feedback->grade);

            if (!$combinedpdf) {
                throw new \moodle_exception('conversionfailed', 'assignfeedback_annotatepdf');
            }

            // Get page count.
            $pagecount = $pdfmanager->get_page_count($combinedpdf);

            // Update feedback record with success status.
            $feedback->numpages = $pagecount;
            $feedback->numfiles = count($files);
            $feedback->status = 'ready';
            $feedback->timemodified = time();
            $DB->update_record('assignfeedback_annotatepdf', $feedback);

            // Trigger event.
            $event = \assignfeedback_annotatepdf\event\pdf_generated::create([
                'context' => $context,
                'objectid' => $feedbackid,
                'userid' => $userid,
                'other' => [
                    'pagecount' => $pagecount,
                    'filecount' => count($files),
                ],
            ]);
            $event->trigger();

            mtrace("Successfully converted submission for feedback {$feedbackid}. Pages: {$pagecount}");

        } catch (\Exception $e) {
            // Update status to error.
            $feedback = $DB->get_record('assignfeedback_annotatepdf', ['id' => $feedbackid]);
            if ($feedback) {
                $feedback->status = 'error';
                $feedback->timemodified = time();
                $DB->update_record('assignfeedback_annotatepdf', $feedback);
            }

            mtrace("Error converting submission for feedback {$feedbackid}: " . $e->getMessage());

            // Re-throw to mark task as failed.
            throw $e;
        }
    }

    /**
     * Get all files from submission plugins.
     *
     * @param \assign $assign The assignment instance.
     * @param \stdClass $submission The submission record.
     * @return array Array of stored_file objects.
     */
    private function get_submission_files(\assign $assign, \stdClass $submission): array {
        $files = [];

        // Get files from file submission plugin.
        $fileplugin = $assign->get_submission_plugin_by_type('file');
        if ($fileplugin && $fileplugin->is_enabled()) {
            $fs = get_file_storage();
            $context = $assign->get_context();

            $pluginfiles = $fs->get_area_files(
                $context->id,
                'assignsubmission_file',
                'submission_files',
                $submission->id,
                'timemodified',
                false
            );

            $files = array_merge($files, $pluginfiles);
        }

        // Get files from onlinetext plugin (if enabled, convert HTML to PDF).
        $textplugin = $assign->get_submission_plugin_by_type('onlinetext');
        if ($textplugin && $textplugin->is_enabled()) {
            $submissiontext = $this->get_onlinetext_content($assign, $submission);
            if (!empty($submissiontext)) {
                // Create temp HTML file for conversion.
                $fs = get_file_storage();
                $context = $assign->get_context();

                $htmlcontent = $this->wrap_html($submissiontext);

                $fileinfo = [
                    'contextid' => $context->id,
                    'component' => 'assignfeedback_annotatepdf',
                    'filearea' => 'temp',
                    'itemid' => $submission->id,
                    'filepath' => '/',
                    'filename' => 'onlinetext_' . $submission->id . '.html',
                ];

                // Delete existing temp file if any.
                $existingfile = $fs->get_file(
                    $fileinfo['contextid'],
                    $fileinfo['component'],
                    $fileinfo['filearea'],
                    $fileinfo['itemid'],
                    $fileinfo['filepath'],
                    $fileinfo['filename']
                );
                if ($existingfile) {
                    $existingfile->delete();
                }

                $htmlfile = $fs->create_file_from_string($fileinfo, $htmlcontent);
                $files[] = $htmlfile;
            }
        }

        return $files;
    }

    /**
     * Get online text content from submission.
     *
     * @param \assign $assign The assignment instance.
     * @param \stdClass $submission The submission record.
     * @return string The online text content.
     */
    private function get_onlinetext_content(\assign $assign, \stdClass $submission): string {
        global $DB;

        $textsubmission = $DB->get_record('assignsubmission_onlinetext', [
            'assignment' => $assign->get_instance()->id,
            'submission' => $submission->id,
        ]);

        if ($textsubmission) {
            return $textsubmission->onlinetext ?? '';
        }

        return '';
    }

    /**
     * Wrap text content in HTML document for PDF conversion.
     *
     * @param string $text The text content.
     * @return string Complete HTML document.
     */
    private function wrap_html(string $text): string {
        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12pt;
            line-height: 1.5;
            margin: 2cm;
        }
        img {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>
<body>' . $text . '</body>
</html>';
    }

    /**
     * Queue a conversion task for a feedback.
     *
     * @param int $feedbackid The feedback record ID.
     * @param int $userid The user ID initiating the conversion.
     */
    public static function queue(int $feedbackid, int $userid): void {
        $task = new self();
        $task->set_custom_data((object) [
            'feedbackid' => $feedbackid,
            'userid' => $userid,
        ]);
        $task->set_userid($userid);

        \core\task\manager::queue_adhoc_task($task, true); // True = unique.
    }
}
