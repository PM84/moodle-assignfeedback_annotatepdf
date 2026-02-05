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
 * Renderer for assignfeedback_annotatepdf.
 *
 * MBS-7291: Renderer for grading panel and student view output classes.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2025 ISB Bayern
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use assignfeedback_annotatepdf\output\grading_panel;
use assignfeedback_annotatepdf\output\student_view;

/**
 * Renderer class for assignfeedback_annotatepdf.
 */
class assignfeedback_annotatepdf_renderer extends plugin_renderer_base {
    /**
     * Render the grading panel.
     *
     * @param grading_panel $gradingpanel The grading panel output.
     * @return string HTML output.
     */
    protected function render_grading_panel(grading_panel $gradingpanel): string {
        $data = $gradingpanel->export_for_template($this);
        return $this->render_from_template('assignfeedback_annotatepdf/grading_panel', $data);
    }

    /**
     * Render the student view.
     *
     * @param student_view $studentview The student view output.
     * @return string HTML output.
     */
    protected function render_student_view(student_view $studentview): string {
        $data = $studentview->export_for_template($this);
        return $this->render_from_template('assignfeedback_annotatepdf/student_feedback', $data);
    }
}
