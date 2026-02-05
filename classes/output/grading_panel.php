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
 * Grading panel widget for the annotation viewer.
 *
 * MBS-7291: Renders the PDF annotation interface for grading.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grading_panel implements renderable, templatable {

    /** @var \assign The assignment instance. */
    private \assign $assignment;

    /** @var stdClass The grade record. */
    private stdClass $grade;

    /** @var stdClass The feedback record. */
    private stdClass $feedback;

    /** @var int The user ID being graded. */
    private int $userid;

    /**
     * Constructor.
     *
     * @param \assign $assignment The assignment instance.
     * @param stdClass $grade The grade record.
     * @param stdClass $feedback The feedback record.
     * @param int $userid The user ID being graded.
     */
    public function __construct(\assign $assignment, stdClass $grade, stdClass $feedback, int $userid) {
        $this->assignment = $assignment;
        $this->grade = $grade;
        $this->feedback = $feedback;
        $this->userid = $userid;
    }

    /**
     * Export data for template.
     *
     * @param renderer_base $output The renderer.
     * @return array Template context data.
     */
    public function export_for_template(renderer_base $output): array {
        global $USER;

        $context = $this->assignment->get_context();
        $pdfmanager = new \assignfeedback_annotatepdf\pdf_manager($context);

        // Get PDF URL.
        $pdfurl = $pdfmanager->get_combined_pdf_url($this->grade->id);

        // Get quick comments.
        $quickcommentmanager = new \assignfeedback_annotatepdf\quick_comment_manager($USER->id, $context->id);
        $quickcomments = $quickcommentmanager->get_all();

        // Get stamps.
        $stampmanager = new \assignfeedback_annotatepdf\stamp_manager($context->id);
        $stamps = $stampmanager->get_all();

        // Generate unique instance ID.
        $instanceid = 'annotatepdf_' . $this->feedback->id . '_' . uniqid();

        // Build viewer configuration for JavaScript.
        $config = [
            'instanceId' => $instanceid,
            'feedbackId' => $this->feedback->id,
            'gradeId' => $this->grade->id,
            'assignmentId' => $this->assignment->get_instance()->id,
            'contextId' => $context->id,
            'pdfUrl' => $pdfurl ? $pdfurl->out(false) : '',
            'numPages' => $this->feedback->numpages,
            'readonly' => false,
            'tools' => $this->get_tool_config(),
            'colors' => $this->get_color_config(),
            'stamps' => $stamps,
            'sesskey' => sesskey(),
        ];

        return [
            'containerid' => 'annotatepdf-container-' . $instanceid,
            'instanceid' => $instanceid,
            'configjson' => json_encode($config),
            'readonly' => false,
            'showtoolbar' => true,
            'showthumbnails' => $this->feedback->numpages > 1,
            'showquickcomments' => true,
            'tools' => $this->get_tools_for_template(),
            'colors' => $this->get_colors_for_template(),
            'quickcomments' => array_values($quickcomments),
            'hasquickcomments' => !empty($quickcomments),
            'stamps' => $stamps,
            'hasstamps' => !empty($stamps),
            'numpages' => $this->feedback->numpages,
            'pdfurl' => $pdfurl ? $pdfurl->out(false) : '',
            'haspdf' => $pdfurl !== null,
            'status' => $this->feedback->status,
            'isready' => $this->feedback->status === 'ready',
            'ispending' => $this->feedback->status === 'pending',
            'isconverting' => $this->feedback->status === 'converting',
            'iserror' => $this->feedback->status === 'error',
            'downloadurl' => (new \moodle_url('/mod/assign/feedback/annotatepdf/download.php', [
                'feedbackid' => $this->feedback->id,
                'sesskey' => sesskey(),
            ]))->out(false),
        ];
    }

    /**
     * Get tool configuration for JavaScript.
     *
     * @return array Tool configurations.
     */
    private function get_tool_config(): array {
        return [
            ['name' => 'pen', 'icon' => 'i/edit', 'cursor' => 'crosshair'],
            ['name' => 'highlighter', 'icon' => 'i/marker', 'cursor' => 'text'],
            ['name' => 'eraser', 'icon' => 'e/undo', 'cursor' => 'pointer'],
            ['name' => 'text', 'icon' => 'i/withsubcat', 'cursor' => 'text'],
            ['name' => 'stamp', 'icon' => 'i/badge', 'cursor' => 'copy'],
            ['name' => 'arrow', 'icon' => 'i/up', 'cursor' => 'crosshair'],
        ];
    }

    /**
     * Get available colors for annotations.
     *
     * @return array Array of hex color values.
     */
    private function get_color_config(): array {
        return [
            '#FF0000', // Red.
            '#FF6600', // Orange.
            '#FFFF00', // Yellow.
            '#00FF00', // Green.
            '#00FFFF', // Cyan.
            '#0000FF', // Blue.
            '#9900FF', // Purple.
            '#000000', // Black.
            '#FFFFFF', // White.
        ];
    }

    /**
     * Get tools for template rendering.
     *
     * @return array Tool data for template.
     */
    private function get_tools_for_template(): array {
        return [
            ['name' => 'pen', 'icon' => 'i/edit', 'label' => get_string('tool:pen', 'assignfeedback_annotatepdf'), 'first' => true],
            ['name' => 'highlighter', 'icon' => 'i/marker', 'label' => get_string('tool:highlighter', 'assignfeedback_annotatepdf')],
            ['name' => 'eraser', 'icon' => 'e/undo', 'label' => get_string('tool:eraser', 'assignfeedback_annotatepdf')],
            ['name' => 'text', 'icon' => 'i/withsubcat', 'label' => get_string('tool:text', 'assignfeedback_annotatepdf')],
            ['name' => 'stamp', 'icon' => 'i/badge', 'label' => get_string('tool:stamp', 'assignfeedback_annotatepdf')],
            ['name' => 'arrow', 'icon' => 'i/up', 'label' => get_string('tool:arrow', 'assignfeedback_annotatepdf')],
        ];
    }

    /**
     * Get colors for template rendering.
     *
     * @return array Color data for template.
     */
    private function get_colors_for_template(): array {
        $colors = $this->get_color_config();
        $result = [];

        foreach ($colors as $index => $color) {
            $result[] = [
                'color' => $color,
                'first' => $index === 0,
            ];
        }

        return $result;
    }
}
