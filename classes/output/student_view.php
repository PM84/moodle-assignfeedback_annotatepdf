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

namespace assignfeedback_annotatepdf\output;

defined('MOODLE_INTERNAL') || die();

use renderable;
use templatable;
use renderer_base;
use stdClass;

/**
 * Student view widget for viewing annotation feedback.
 *
 * MBS-7291: Renders the read-only PDF annotation view for students.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class student_view implements renderable, templatable {

    /** @var \assign The assignment instance. */
    private \assign $assignment;

    /** @var stdClass The grade record. */
    private stdClass $grade;

    /** @var stdClass The feedback record. */
    private stdClass $feedback;

    /**
     * Constructor.
     *
     * @param \assign $assignment The assignment instance.
     * @param stdClass $grade The grade record.
     * @param stdClass $feedback The feedback record.
     */
    public function __construct(\assign $assignment, stdClass $grade, stdClass $feedback) {
        $this->assignment = $assignment;
        $this->grade = $grade;
        $this->feedback = $feedback;
    }

    /**
     * Export data for template.
     *
     * @param renderer_base $output The renderer.
     * @return array Template context data.
     */
    public function export_for_template(renderer_base $output): array {
        $context = $this->assignment->get_context();
        $pdfmanager = new \assignfeedback_annotatepdf\pdf_manager($context);

        // Get PDF URL.
        $pdfurl = $pdfmanager->get_combined_pdf_url($this->grade->id);
        $annotatedurl = $pdfmanager->get_annotated_pdf_url($this->grade->id);

        // Generate unique instance ID.
        $instanceid = 'annotatepdf_view_' . $this->feedback->id . '_' . uniqid();

        // Build viewer configuration for JavaScript (read-only mode).
        $config = [
            'instanceId' => $instanceid,
            'feedbackId' => $this->feedback->id,
            'gradeId' => $this->grade->id,
            'contextId' => $context->id,
            'pdfUrl' => $pdfurl ? $pdfurl->out(false) : '',
            'numPages' => $this->feedback->numpages,
            'readonly' => true,
        ];

        return [
            'containerid' => 'annotatepdf-view-' . $instanceid,
            'instanceid' => $instanceid,
            'configjson' => json_encode($config),
            'readonly' => true,
            'numpages' => $this->feedback->numpages,
            'numannotations' => $this->feedback->numannotations,
            'pdfurl' => $pdfurl ? $pdfurl->out(false) : '',
            'haspdf' => $pdfurl !== null,
            'hasannotatedpdf' => $annotatedurl !== null,
            'status' => $this->feedback->status,
            'isready' => $this->feedback->status === 'ready',
            'ispending' => $this->feedback->status === 'pending',
            'isconverting' => $this->feedback->status === 'converting',
            'iserror' => $this->feedback->status === 'error',
            'downloadurl' => (new \moodle_url('/mod/assign/feedback/annotatepdf/download.php', [
                'feedbackid' => $this->feedback->id,
                'sesskey' => sesskey(),
            ]))->out(false),
            'timemodified' => userdate($this->feedback->timemodified),
        ];
    }
}
