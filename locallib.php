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

/**
 * Local library functions for assignfeedback_annotatepdf.
 *
 * MBS-7291: Main plugin class extending assign_feedback_plugin.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/assign/feedbackplugin.php');

use assignfeedback_annotatepdf\pdf_manager;
use assignfeedback_annotatepdf\annotation_manager;
use assignfeedback_annotatepdf\quick_comment_manager;
use assignfeedback_annotatepdf\stamp_manager;
use assignfeedback_annotatepdf\output\grading_panel;
use assignfeedback_annotatepdf\output\student_view;

/**
 * Assignment feedback plugin for PDF annotation.
 *
 * Allows teachers to annotate student submissions directly on PDF.
 */
class assign_feedback_annotatepdf extends assign_feedback_plugin {
    /** @var pdf_manager PDF manager instance. */
    private ?pdf_manager $pdfmanager = null;

    /** @var annotation_manager Annotation manager instance. */
    private ?annotation_manager $annotationmanager = null;

    /** @var quick_comment_manager Quick comment manager instance. */
    private ?quick_comment_manager $quickcommentmanager = null;

    /** @var stamp_manager Stamp manager instance. */
    private ?stamp_manager $stampmanager = null;

    public function get_name(): string {
        return get_string('pluginname', 'assignfeedback_annotatepdf');
    }

    /**
     * Get the settings for the plugin.
     *
     * @param MoodleQuickForm $mform The form to add elements to.
     * @return void
     */
    public function get_settings(MoodleQuickForm $mform): void {
        // Auto-convert setting.
        $mform->addElement(
            'selectyesno',
            'assignfeedback_annotatepdf_autoconvert',
            get_string('setting:autoconvert', 'assignfeedback_annotatepdf')
        );
        $mform->addHelpButton(
            'assignfeedback_annotatepdf_autoconvert',
            'setting:autoconvert',
            'assignfeedback_annotatepdf'
        );
        $mform->setDefault('assignfeedback_annotatepdf_autoconvert', 1);
        $mform->hideIf(
            'assignfeedback_annotatepdf_autoconvert',
            'assignfeedback_annotatepdf_enabled',
            'notchecked'
        );

        // Default stamps setting.
        $mform->addElement(
            'selectyesno',
            'assignfeedback_annotatepdf_stamps',
            get_string('setting:defaultstamps', 'assignfeedback_annotatepdf')
        );
        $mform->addHelpButton(
            'assignfeedback_annotatepdf_stamps',
            'setting:defaultstamps',
            'assignfeedback_annotatepdf'
        );
        $mform->setDefault('assignfeedback_annotatepdf_stamps', 1);
        $mform->hideIf(
            'assignfeedback_annotatepdf_stamps',
            'assignfeedback_annotatepdf_enabled',
            'notchecked'
        );
    }

    /**
     * Save the settings for the plugin.
     *
     * @param stdClass $data The form data.
     * @return bool True on success.
     */
    public function save_settings(stdClass $data): bool {
        $this->set_config('autoconvert', $data->assignfeedback_annotatepdf_autoconvert ?? 1);
        $this->set_config('stamps', $data->assignfeedback_annotatepdf_stamps ?? 1);
        return true;
    }

    /**
     * Get form elements for the grading form.
     *
     * @param stdClass $grade The grade record.
     * @param MoodleQuickForm $mform The form to add elements to.
     * @param stdClass $data The form data.
     * @param int $userid The user ID being graded.
     * @return bool True if elements were added.
     */
    public function get_form_elements_for_user($grade, MoodleQuickForm $mform, stdClass $data, $userid): bool {
        global $PAGE;

        // Ensure PDF is prepared for annotation.
        $this->prepare_pdf_for_annotation($grade);

        $feedback = $this->get_or_create_feedback_record($grade->id);
        $context = $this->assignment->get_context();
        $pdfmanager = $this->get_pdf_manager();
        $annotationmanager = $this->get_annotation_manager();
        $quickcommentmanager = $this->get_quick_comment_manager();
        $stampmanager = $this->get_stamp_manager();

        // Get PDF URL.
        $pdfurl = '';
        $pdfurlobj = $pdfmanager->get_combined_pdf_url($grade->id);
        if ($pdfurlobj) {
            $pdfurl = $pdfurlobj->out(false);
        }

        // Get current annotations.
        $annotations = $annotationmanager->get_all_annotations($feedback->id);

        // Create grading panel output.
        $gradingpanel = new grading_panel(
            $this->assignment,
            $grade,
            $feedback,
            $userid
        );

        // Render the grading panel.
        $renderer = $PAGE->get_renderer('assignfeedback_annotatepdf');
        $html = $renderer->render($gradingpanel);

        // Add rendered HTML to form.
        $mform->addElement('html', $html);

        // Hidden field for annotation data (updated via JS).
        $mform->addElement('hidden', 'annotatepdf_annotations', '');
        $mform->setType('annotatepdf_annotations', PARAM_RAW);

        return true;
    }

    /**
     * Save feedback for a user.
     *
     * @param stdClass $grade The grade record.
     * @param stdClass $data The form data.
     * @return bool True on success.
     */
    public function save(stdClass $grade, stdClass $data): bool {
        global $DB;

        $feedback = $this->get_feedback_record($grade->id);

        if ($feedback) {
            $feedback->timemodified = time();
            $DB->update_record('assignfeedback_annotatepdf', $feedback);
        } else {
            $feedback = new stdClass();
            $feedback->assignment = $this->assignment->get_instance()->id;
            $feedback->grade = $grade->id;
            $feedback->numfiles = 0;
            $feedback->numpages = 0;
            $feedback->numannotations = 0;
            $feedback->status = 'pending';
            $feedback->timecreated = time();
            $feedback->timemodified = time();

            $DB->insert_record('assignfeedback_annotatepdf', $feedback);
        }

        return true;
    }

    /**
     * Display the feedback to the student (view mode).
     *
     * @param stdClass $grade The grade record.
     * @return string HTML output.
     */
    public function view(stdClass $grade): string {
        global $PAGE;

        $feedback = $this->get_feedback_record($grade->id);

        if (!$feedback || $feedback->numannotations == 0) {
            return get_string('noannotations', 'assignfeedback_annotatepdf');
        }

        $context = $this->assignment->get_context();
        $pdfmanager = $this->get_pdf_manager();

        // Get PDF URL.
        $pdfurl = '';
        $pdfurlobj = $pdfmanager->get_combined_pdf_url($grade->id);
        if ($pdfurlobj) {
            $pdfurl = $pdfurlobj->out(false);
        }

        // Create student view output.
        $studentview = new student_view(
            $feedback,
            $context,
            $this->assignment->get_instance()->id,
            $grade->userid,
            $grade->attemptnumber ?? 0,
            $pdfurl
        );

        // Render the student view.
        $renderer = $PAGE->get_renderer('assignfeedback_annotatepdf');
        return $renderer->render($studentview);
    }

    /**
     * Display a summary of the feedback.
     *
     * @param stdClass $grade The grade record.
     * @param bool $showviewlink Whether to show a view link.
     * @return string HTML summary.
     */
    public function view_summary(stdClass $grade, &$showviewlink): string {
        $feedback = $this->get_feedback_record($grade->id);

        if (!$feedback || $feedback->numannotations == 0) {
            $showviewlink = false;
            return get_string('noannotations', 'assignfeedback_annotatepdf');
        }

        $showviewlink = true;
        return get_string('annotationcount', 'assignfeedback_annotatepdf', $feedback->numannotations);
    }

    /**
     * Check if the plugin has feedback for a grade.
     *
     * @param stdClass $grade The grade record.
     * @param stdClass $data The form data.
     * @return bool True if feedback exists.
     */
    public function is_feedback_modified(stdClass $grade, stdClass $data): bool {
        $feedback = $this->get_feedback_record($grade->id);

        return $feedback && $feedback->numannotations > 0;
    }

    public function is_enabled(): bool {
        return $this->get_config('enabled');
    }

    /**
     * Get the feedback record for a grade.
     *
     * @param int $gradeid The grade ID.
     * @return stdClass|false The feedback record or false.
     */
    public function get_feedback_record(int $gradeid) {
        global $DB;

        return $DB->get_record('assignfeedback_annotatepdf', ['grade' => $gradeid]);
    }

    /**
     * Get or create a feedback record for a grade.
     *
     * @param int $gradeid The grade ID.
     * @return stdClass The feedback record.
     */
    public function get_or_create_feedback_record(int $gradeid): stdClass {
        global $DB;

        $feedback = $this->get_feedback_record($gradeid);

        if (!$feedback) {
            $feedback = new stdClass();
            $feedback->assignment = $this->assignment->get_instance()->id;
            $feedback->grade = $gradeid;
            $feedback->numfiles = 0;
            $feedback->numpages = 0;
            $feedback->numannotations = 0;
            $feedback->status = 'pending';
            $feedback->timecreated = time();
            $feedback->timemodified = time();

            $feedback->id = $DB->insert_record('assignfeedback_annotatepdf', $feedback);
        }

        return $feedback;
    }

    /**
     * Delete feedback for a grade.
     *
     * @param stdClass $grade The grade record.
     * @return bool True on success.
     */
    public function delete_instance(): bool {
        global $DB;

        $assignmentid = $this->assignment->get_instance()->id;

        // Get all feedback records for this assignment.
        $feedbacks = $DB->get_records('assignfeedback_annotatepdf', ['assignment' => $assignmentid]);

        foreach ($feedbacks as $feedback) {
            // Delete annotations.
            $DB->delete_records('assignfeedback_annotpdf_annot', ['feedback' => $feedback->id]);
        }

        // Delete feedback records.
        $DB->delete_records('assignfeedback_annotatepdf', ['assignment' => $assignmentid]);

        // Delete files.
        $context = $this->assignment->get_context();
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'assignfeedback_annotatepdf');

        return true;
    }

    public function get_pdf_manager(): pdf_manager {
        return $this->pdfmanager ??= new pdf_manager($this->assignment->get_context());
    }

    public function get_annotation_manager(): annotation_manager {
        return $this->annotationmanager ??= new annotation_manager();
    }

    public function get_quick_comment_manager(): quick_comment_manager {
        global $USER;
        return $this->quickcommentmanager ??= new quick_comment_manager(
            $USER->id,
            $this->assignment->get_context()->id
        );
    }

    public function get_stamp_manager(): stamp_manager {
        return $this->stampmanager ??= new stamp_manager($this->assignment->get_context()->id);
    }

    /**
     * Prepare PDF for annotation.
     *
     * Converts submission files to combined PDF if needed.
     *
     * @param stdClass $grade The grade record.
     * @return bool True if PDF is ready for annotation.
     */
    public function prepare_pdf_for_annotation(stdClass $grade): bool {
        global $DB;

        $feedback = $this->get_or_create_feedback_record($grade->id);
        $pdfmanager = $this->get_pdf_manager();

        // Check if combined PDF already exists.
        $existingpdf = $pdfmanager->get_combined_pdf($grade->id);
        if ($existingpdf) {
            return true;
        }

        // Get submission files.
        $submission = $this->get_submission($grade->userid);
        if (!$submission) {
            $feedback->status = 'error';
            $DB->update_record('assignfeedback_annotatepdf', $feedback);
            return false;
        }

        $files = $this->get_submission_files($submission);
        if (empty($files)) {
            $feedback->status = 'error';
            $DB->update_record('assignfeedback_annotatepdf', $feedback);
            return false;
        }

        // Update status to converting.
        $feedback->status = 'converting';
        $feedback->numfiles = count($files);
        $DB->update_record('assignfeedback_annotatepdf', $feedback);

        // Convert files to combined PDF.
        $result = $pdfmanager->convert_submission_files($grade->id, $files);

        if ($result) {
            $combinedpdf = $pdfmanager->get_combined_pdf($grade->id);
            $pagecount = $combinedpdf ? $pdfmanager->get_page_count($combinedpdf) : 0;

            $feedback->status = 'ready';
            $feedback->numpages = $pagecount;
        } else {
            $feedback->status = 'error';
        }

        $feedback->timemodified = time();
        $DB->update_record('assignfeedback_annotatepdf', $feedback);

        return $result;
    }

    /**
     * Get the submission for a user.
     *
     * @param int $userid The user ID.
     * @return stdClass|null The submission or null.
     */
    private function get_submission(int $userid): ?stdClass {
        $submission = $this->assignment->get_user_submission($userid, false);
        return $submission ?: null;
    }

    /**
     * Get submission files for a submission.
     *
     * @param stdClass $submission The submission record.
     * @return array Array of stored_file objects.
     */
    private function get_submission_files(stdClass $submission): array {
        $context = $this->assignment->get_context();
        $fs = get_file_storage();

        $files = $fs->get_area_files(
            $context->id,
            'assignsubmission_file',
            'submission_files',
            $submission->id,
            'id',
            false
        );

        return array_values($files);
    }

    /**
     * Return a list of the fileareas that the plugin uses.
     *
     * @return array List of file areas.
     */
    public function get_file_areas(): array {
        return [
            pdf_manager::FILEAREA_COMBINED => get_string('combinedpdf', 'assignfeedback_annotatepdf'),
            pdf_manager::FILEAREA_ANNOTATED => get_string('annotatedpdf', 'assignfeedback_annotatepdf'),
        ];
    }

    /**
     * Return true if there are no annotations.
     *
     * @param stdClass $grade The grade record.
     * @return bool True if empty.
     */
    public function is_empty(stdClass $grade): bool {
        $feedback = $this->get_feedback_record($grade->id);
        return !$feedback || $feedback->numannotations == 0;
    }

    /**
     * The assignment has been deleted - cleanup.
     *
     * @return bool True on success.
     */
    public function delete_feedback(stdClass $grade): bool {
        global $DB;

        $feedback = $this->get_feedback_record($grade->id);
        if ($feedback) {
            // Delete annotations.
            $DB->delete_records('assignfeedback_annotpdf_annot', ['feedback' => $feedback->id]);

            // Delete feedback record.
            $DB->delete_records('assignfeedback_annotatepdf', ['id' => $feedback->id]);
        }

        // Delete files.
        $this->get_pdf_manager()->delete_files_for_grade($grade->id);

        return true;
    }
}
