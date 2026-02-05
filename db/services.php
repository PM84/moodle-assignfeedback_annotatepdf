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
 * Web service definitions for assignfeedback_annotatepdf.
 *
 * MBS-7291: External API endpoints for annotation AJAX operations.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    // Core annotation operations.
    'assignfeedback_annotatepdf_get_annotations' => [
        'classname' => 'assignfeedback_annotatepdf\external\get_annotations',
        'description' => 'Get all annotations for a feedback record',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'assignfeedback/annotatepdf:view',
    ],
    'assignfeedback_annotatepdf_save_annotations' => [
        'classname' => 'assignfeedback_annotatepdf\external\save_annotations',
        'description' => 'Save annotations for a feedback record',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'assignfeedback/annotatepdf:grade',
    ],

    // Quick comment operations.
    'assignfeedback_annotatepdf_get_quick_comments' => [
        'classname' => 'assignfeedback_annotatepdf\external\get_quick_comments',
        'description' => 'Get quick comments for the current user',
        'type' => 'read',
        'ajax' => true,
    ],
    'assignfeedback_annotatepdf_save_quick_comment' => [
        'classname' => 'assignfeedback_annotatepdf\external\save_quick_comment',
        'description' => 'Save a new quick comment',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'assignfeedback/annotatepdf:managecomments',
    ],
    'assignfeedback_annotatepdf_update_quick_comment' => [
        'classname' => 'assignfeedback_annotatepdf\external\update_quick_comment',
        'description' => 'Update an existing quick comment',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'assignfeedback/annotatepdf:managecomments',
    ],
    'assignfeedback_annotatepdf_delete_quick_comment' => [
        'classname' => 'assignfeedback_annotatepdf\external\delete_quick_comment',
        'description' => 'Delete a quick comment',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'assignfeedback/annotatepdf:managecomments',
    ],
    'assignfeedback_annotatepdf_increment_quick_comment_usage' => [
        'classname' => 'assignfeedback_annotatepdf\external\increment_quick_comment_usage',
        'description' => 'Increment usage count for a quick comment',
        'type' => 'write',
        'ajax' => true,
    ],

    // PDF export operations.
    'assignfeedback_annotatepdf_generate_annotated_pdf' => [
        'classname' => 'assignfeedback_annotatepdf\external\generate_annotated_pdf',
        'description' => 'Generate and return URL to annotated PDF',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'assignfeedback/annotatepdf:grade',
    ],
];
