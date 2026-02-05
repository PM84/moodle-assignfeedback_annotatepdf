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
 * Language strings for assignfeedback_annotatepdf.
 *
 * MBS-7291: Assignment feedback plugin for PDF annotation.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Plugin name and description.
$string['pluginname'] = 'Annotate PDF';
$string['annotatepdf'] = 'Annotate PDF';
$string['pluginname_help'] = 'Annotate student submissions directly on PDF documents with drawing tools, text, stamps, and more.';

// Settings.
$string['enabled'] = 'Annotate PDF';
$string['enabled_help'] = 'If enabled, teachers can annotate PDF submissions with drawing tools, text annotations, stamps, and other feedback markers.';
$string['default'] = 'Enabled by default';
$string['default_help'] = 'If enabled, this feedback method will be enabled by default for all new assignments.';

// Capabilities.
$string['annotatepdf:grade'] = 'Annotate PDF submissions';
$string['annotatepdf:view'] = 'View annotated PDF feedback';
$string['annotatepdf:managestamps'] = 'Manage custom stamps';
$string['annotatepdf:managecomments'] = 'Manage quick comments';

// Status messages.
$string['nosubmission'] = 'No submission to annotate.';
$string['nofiles'] = 'No files to annotate.';
$string['conversionpending'] = 'PDF conversion is pending. Please wait...';
$string['conversionerror'] = 'An error occurred during PDF conversion.';
$string['conversioncomplete'] = 'PDF conversion complete.';
$string['annotationsaved'] = 'Annotations saved successfully.';
$string['annotationerror'] = 'An error occurred while saving annotations.';
$string['loadingannotations'] = 'Loading annotations...';

// UI Elements.
$string['launchviewer'] = 'Launch PDF Annotator';
$string['closeandsave'] = 'Close and save';
$string['discard'] = 'Discard changes';
$string['unsavedchanges'] = 'You have unsaved changes. Do you want to save before closing?';
$string['noannotations'] = 'No annotations yet.';

// PDF handling.
$string['generatingpdf'] = 'Generating PDF...';
$string['combinedpdf'] = 'Combined submission PDF';
$string['annotatedpdf'] = 'Annotated feedback PDF';
$string['sourcefiles'] = 'Source files';
$string['downloadannotated'] = 'Download annotated PDF';

// Annotations.
$string['annotation'] = 'Annotation';
$string['annotations'] = 'Annotations';
$string['annotationcount'] = '{$a} annotation(s)';
$string['page'] = 'Page';
$string['pagenum'] = 'Page {$a}';

// Comments.
$string['quickcomment'] = 'Quick comment';
$string['quickcomments'] = 'Quick comments';
$string['addquickcomment'] = 'Add quick comment';
$string['editquickcomment'] = 'Edit quick comment';
$string['deletequickcomment'] = 'Delete quick comment';
$string['nocomments'] = 'No quick comments available.';
$string['commenttext'] = 'Comment text';

// Stamps.
$string['stamp'] = 'Stamp';
$string['stamps'] = 'Stamps';
$string['addstamp'] = 'Add stamp';
$string['deletestamp'] = 'Delete stamp';
$string['managestamps'] = 'Manage stamps';
$string['nostamps'] = 'No stamps available.';
$string['defaultstamps'] = 'Default stamps';
$string['customstamps'] = 'Custom stamps';

// Default stamp labels.
$string['stamp:checkmark'] = 'Checkmark';
$string['stamp:cross'] = 'Cross';
$string['stamp:questionmark'] = 'Question mark';
$string['stamp:exclamation'] = 'Exclamation';
$string['stamp:star'] = 'Star';
$string['stamp:heart'] = 'Heart';

// Errors.
$string['error:nofile'] = 'No file available for annotation.';
$string['error:conversionfailed'] = 'PDF conversion failed: {$a}';
$string['error:invalidannotation'] = 'Invalid annotation data.';
$string['error:savefailed'] = 'Failed to save annotations.';
$string['error:loadfailed'] = 'Failed to load annotations.';
$string['error:gotenbergunavailable'] = 'PDF conversion service is unavailable.';
$string['error:permissiondenied'] = 'You do not have permission to perform this action.';

// Privacy.
$string['privacy:metadata'] = 'The Annotate PDF feedback plugin stores annotation and feedback data.';
$string['privacy:metadata:assignfeedback_annotatepdf'] = 'Stores feedback annotation records for assignments.';
$string['privacy:metadata:assignfeedback_annotatepdf:assignment'] = 'The assignment ID.';
$string['privacy:metadata:assignfeedback_annotatepdf:grade'] = 'The grade ID.';
$string['privacy:metadata:assignfeedback_annotatepdf:numfiles'] = 'Number of source files combined.';
$string['privacy:metadata:assignfeedback_annotatepdf:numpages'] = 'Number of pages in the combined PDF.';
$string['privacy:metadata:assignfeedback_annotatepdf:numannotations'] = 'Total number of annotations.';
$string['privacy:metadata:assignfeedback_annotatepdf:status'] = 'Status of the PDF conversion.';
$string['privacy:metadata:assignfeedback_annotpdf_annot'] = 'Stores individual annotation data for feedback.';
$string['privacy:metadata:assignfeedback_annotpdf_annot:pageno'] = 'The page number of the annotation.';
$string['privacy:metadata:assignfeedback_annotpdf_annot:type'] = 'The type of annotation.';
$string['privacy:metadata:assignfeedback_annotpdf_annot:color'] = 'The color of the annotation.';
$string['privacy:metadata:assignfeedback_annotpdf_cmnt'] = 'Stores quick comments for feedback.';
$string['privacy:metadata:assignfeedback_annotpdf_cmnt:commenttext'] = 'The text of the quick comment.';
$string['privacy:metadata:assignfeedback_annotpdf_cmnt:sortorder'] = 'The display order of the comment.';
$string['privacy:metadata:assignfeedback_annotpdf_cmnt:usagecount'] = 'How many times the comment has been used.';
$string['privacy:metadata:assignfeedback_annotpdf_stamp'] = 'Stores custom stamps for feedback.';
$string['privacy:metadata:assignfeedback_annotpdf_stamp:name'] = 'The name of the stamp.';
$string['privacy:metadata:assignfeedback_annotpdf_stamp:type'] = 'The type of stamp (symbol or image).';
$string['privacy:metadata:assignfeedback_annotpdf_stamp:content'] = 'The content of the stamp.';
$string['privacy:metadata:assignfeedback_annotpdf_stamp:color'] = 'The color of the stamp.';
$string['privacy:metadata:assignfeedback_annotpdf_stamp:sortorder'] = 'The display order of the stamp.';
$string['privacy:metadata:userid'] = 'The ID of the user who created the annotation.';
$string['privacy:metadata:annotationjson'] = 'JSON data representing the annotation.';
$string['privacy:metadata:timecreated'] = 'The time when the data was created.';
$string['privacy:metadata:timemodified'] = 'The time when the data was last modified.';

// Events.
$string['event:annotationcreated'] = 'Annotation created';
$string['event:annotationupdated'] = 'Annotation updated';
$string['event:annotationdeleted'] = 'Annotation deleted';
$string['event:feedbackviewed'] = 'Annotated feedback viewed';

// Admin settings.
$string['setting:autoconvert'] = 'Auto-convert submissions';
$string['setting:autoconvert_desc'] = 'Automatically convert submitted files to PDF when grading begins.';
$string['setting:maxfilesize'] = 'Maximum file size for conversion';
$string['setting:maxfilesize_desc'] = 'Maximum file size in MB that can be converted to PDF.';
$string['setting:defaultstamps'] = 'Enable default stamps';
$string['setting:defaultstamps_desc'] = 'Enable the default set of stamps (checkmark, cross, etc.) for all assignments.';

// Tasks.
$string['task:cleanuptempfiles'] = 'Clean up temporary PDF files';
$string['task:convertsubmission'] = 'Convert submission files to PDF';

// Tool labels.
$string['tool:pen'] = 'Pen';
$string['tool:highlighter'] = 'Highlighter';
$string['tool:text'] = 'Text';
$string['tool:arrow'] = 'Arrow';
$string['tool:rectangle'] = 'Rectangle';
$string['tool:oval'] = 'Oval';
$string['tool:eraser'] = 'Eraser';
$string['tool:stamp'] = 'Stamp';
$string['tools'] = 'Tools';
$string['selecttool'] = 'Select tool';
$string['currenttool'] = 'Current tool: {$a}';

// Color labels.
$string['color'] = 'Color';
$string['selectcolor'] = 'Select color';
$string['currentcolor'] = 'Current color';
$string['color:red'] = 'Red';
$string['color:blue'] = 'Blue';
$string['color:green'] = 'Green';
$string['color:yellow'] = 'Yellow';
$string['color:orange'] = 'Orange';
$string['color:purple'] = 'Purple';
$string['color:black'] = 'Black';
$string['color:white'] = 'White';

// Grading panel.
$string['gradingpanel'] = 'Annotation Panel';
$string['autosave'] = 'Auto-save';
$string['autosaveenabled'] = 'Auto-save enabled';
$string['autosaving'] = 'Saving...';
$string['autosavesuccess'] = 'Saved';
$string['saveannotations'] = 'Save annotations';
$string['clearannotations'] = 'Clear all annotations';
$string['confirmclearannotations'] = 'Are you sure you want to clear all annotations on this page?';
$string['undo'] = 'Undo';
$string['redo'] = 'Redo';
$string['zoomin'] = 'Zoom in';
$string['zoomout'] = 'Zoom out';
$string['fitwidth'] = 'Fit width';
$string['fitheight'] = 'Fit height';
$string['rotate'] = 'Rotate';

// Quick comments panel.
$string['quickcommentspanel'] = 'Quick Comments';
$string['searchcomments'] = 'Search comments...';
$string['usagecount'] = 'Used {$a} times';
$string['dragtoinsert'] = 'Drag to insert';

// Student view.
$string['viewfeedback'] = 'View feedback';
$string['downloadfeedback'] = 'Download feedback PDF';

// Keyboard shortcuts.
$string['keyboardshortcuts'] = 'Keyboard shortcuts';
$string['shortcut:save'] = 'Ctrl+S: Save annotations';
$string['shortcut:undo'] = 'Ctrl+Z: Undo';
$string['shortcut:redo'] = 'Ctrl+Y: Redo';
$string['shortcut:prevpage'] = 'Left arrow: Previous page';
$string['shortcut:nextpage'] = 'Right arrow: Next page';
