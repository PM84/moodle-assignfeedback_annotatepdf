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
 * Download annotated PDF.
 *
 * MBS-7291: Secure endpoint for downloading annotated PDF feedback.
 *
 * Security per Spec 5.9.2:
 * - Requires login
 * - Validates sesskey
 * - Checks capability (students can view their own, teachers can view all)
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');

$feedbackid = required_param('feedbackid', PARAM_INT);
$regenerate = optional_param('regenerate', 0, PARAM_BOOL);

// Get feedback record.
$feedback = $DB->get_record('assignfeedback_annotatepdf', ['id' => $feedbackid], '*', MUST_EXIST);

// Get assignment.
$cm = get_coursemodule_from_instance('assign', $feedback->assignment);
if (!$cm) {
    throw new moodle_exception('invalidcoursemodule');
}

$context = context_module::instance($cm->id);
$course = get_course($cm->course);

// Require login and validate sesskey.
require_login($course, false, $cm);
require_sesskey();

// Get assign instance.
$assign = new assign($context, $cm, $course);

// Get grade record.
$grade = $DB->get_record('assign_grades', ['id' => $feedback->grade], '*', MUST_EXIST);

// Check capability - students can view their own feedback, teachers can view all.
$canview = false;
if ($grade->userid == $USER->id) {
    $canview = has_capability('assignfeedback/annotatepdf:view', $context);
} else {
    $canview = has_capability('assignfeedback/annotatepdf:grade', $context);
}

if (!$canview) {
    throw new moodle_exception('nopermission');
}

// Get or generate annotated PDF.
$pdfmanager = new \assignfeedback_annotatepdf\pdf_manager($context);
$annotatedpdf = $pdfmanager->get_annotated_pdf($grade->id);

if (!$annotatedpdf || $regenerate) {
    // Generate annotated PDF.
    $exporter = new \assignfeedback_annotatepdf\pdf_exporter($context, $feedbackid);
    $annotatedpdf = $exporter->export();
}

if (!$annotatedpdf) {
    throw new moodle_exception('nofiletodownload', 'assignfeedback_annotatepdf');
}

// Log the download.
$event = \assignfeedback_annotatepdf\event\annotated_pdf_downloaded::create([
    'context' => $context,
    'objectid' => $feedbackid,
    'relateduserid' => $grade->userid,
]);
$event->trigger();

// Send file to browser.
send_stored_file($annotatedpdf, 0, 0, true);
