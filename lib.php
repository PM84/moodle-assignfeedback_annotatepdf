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
 * Library functions for assignfeedback_annotatepdf.
 *
 * MBS-7291: Standard Moodle hooks for the assignment feedback plugin.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Serve the files from the assignfeedback_annotatepdf file areas.
 *
 * @param stdClass $course The course object.
 * @param stdClass $cm The course module object.
 * @param context $context The context.
 * @param string $filearea The name of the file area.
 * @param array $args Extra arguments (itemid, path, filename).
 * @param bool $forcedownload Whether to force download.
 * @param array $options Additional options affecting the file serving.
 * @return bool False if the file not found, does not return if found.
 */
function assignfeedback_annotatepdf_pluginfile(
    $course,
    $cm,
    $context,
    $filearea,
    $args,
    $forcedownload,
    array $options = []
) {
    global $USER, $DB;

    // Check context is module context.
    if ($context->contextlevel != CONTEXT_MODULE) {
        return false;
    }

    require_login($course, false, $cm);

    // Get the grade ID (item ID) from args.
    $gradeid = (int) array_shift($args);

    // Check the filearea is valid.
    $validareas = [
        \assignfeedback_annotatepdf\pdf_manager::FILEAREA_COMBINED,
        \assignfeedback_annotatepdf\pdf_manager::FILEAREA_ANNOTATED,
    ];

    if (!in_array($filearea, $validareas)) {
        return false;
    }

    // Get the grade record.
    $grade = $DB->get_record('assign_grades', ['id' => $gradeid], '*', MUST_EXIST);

    // Get the assignment.
    $assign = $DB->get_record('assign', ['id' => $grade->assignment], '*', MUST_EXIST);

    // Check if this is the student's own grade or if user can grade.
    if ($grade->userid != $USER->id) {
        require_capability('mod/assign:grade', $context);
    }

    // Build the file path.
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    // Get the file.
    $fs = get_file_storage();
    $file = $fs->get_file(
        $context->id,
        'assignfeedback_annotatepdf',
        $filearea,
        $gradeid,
        $filepath,
        $filename
    );

    if (!$file || $file->is_directory()) {
        return false;
    }

    // Send the file.
    send_stored_file($file, 0, 0, $forcedownload, $options);
}

/**
 * Callback to return the expected file areas used by this plugin.
 *
 * @param stdClass $course The course object.
 * @param stdClass $cm The course module object.
 * @param stdClass $context The context object.
 * @return array The file areas array.
 */
function assignfeedback_annotatepdf_get_file_areas($course, $cm, $context) {
    return [
        \assignfeedback_annotatepdf\pdf_manager::FILEAREA_COMBINED => get_string('combinedpdf', 'assignfeedback_annotatepdf'),
        \assignfeedback_annotatepdf\pdf_manager::FILEAREA_ANNOTATED => get_string('annotatedpdf', 'assignfeedback_annotatepdf'),
    ];
}
