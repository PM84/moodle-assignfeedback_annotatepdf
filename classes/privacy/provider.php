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
 * Privacy provider for assignfeedback_annotatepdf.
 *
 * MBS-7291: Implements privacy API for GDPR compliance.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2025 ISB Bayern
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace assignfeedback_annotatepdf\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\writer;
use mod_assign\privacy\assign_plugin_request_data;
use mod_assign\privacy\useridlist;

/**
 * Privacy provider implementation for assignfeedback_annotatepdf.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \mod_assign\privacy\assignfeedback_provider,
    \mod_assign\privacy\assignfeedback_user_provider {

    /**
     * No need to fill in this method as all information can be acquired from the assign_grades table.
     *
     * @param int $userid The user ID.
     * @param contextlist $contextlist The context list.
     */
    public static function get_context_for_userid_within_feedback(int $userid, contextlist $contextlist): void {
        // This uses the assign_grade table.
    }

    /**
     * This also does not need to be filled in as this is already collected in the mod assign provider.
     *
     * @param useridlist $useridlist A list of user IDs.
     */
    public static function get_student_user_ids(useridlist $useridlist): void {
        // Not required.
    }

    /**
     * Return meta data about this plugin.
     *
     * @param collection $collection A collection of metadata.
     * @return collection The updated collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'assignfeedback_annotatepdf',
            [
                'assignment' => 'privacy:metadata:assignfeedback_annotatepdf:assignment',
                'grade' => 'privacy:metadata:assignfeedback_annotatepdf:grade',
                'numfiles' => 'privacy:metadata:assignfeedback_annotatepdf:numfiles',
                'numpages' => 'privacy:metadata:assignfeedback_annotatepdf:numpages',
                'numannotations' => 'privacy:metadata:assignfeedback_annotatepdf:numannotations',
                'status' => 'privacy:metadata:assignfeedback_annotatepdf:status',
                'timecreated' => 'privacy:metadata:timecreated',
                'timemodified' => 'privacy:metadata:timemodified',
            ],
            'privacy:metadata:assignfeedback_annotatepdf'
        );

        $collection->add_database_table(
            'assignfeedback_annotpdf_annot',
            [
                'userid' => 'privacy:metadata:userid',
                'pageno' => 'privacy:metadata:assignfeedback_annotpdf_annot:pageno',
                'type' => 'privacy:metadata:assignfeedback_annotpdf_annot:type',
                'annotationjson' => 'privacy:metadata:annotationjson',
                'color' => 'privacy:metadata:assignfeedback_annotpdf_annot:color',
                'timecreated' => 'privacy:metadata:timecreated',
                'timemodified' => 'privacy:metadata:timemodified',
            ],
            'privacy:metadata:assignfeedback_annotpdf_annot'
        );

        $collection->add_database_table(
            'assignfeedback_annotpdf_cmnt',
            [
                'userid' => 'privacy:metadata:userid',
                'commenttext' => 'privacy:metadata:assignfeedback_annotpdf_cmnt:commenttext',
                'sortorder' => 'privacy:metadata:assignfeedback_annotpdf_cmnt:sortorder',
                'usagecount' => 'privacy:metadata:assignfeedback_annotpdf_cmnt:usagecount',
                'timecreated' => 'privacy:metadata:timecreated',
                'timemodified' => 'privacy:metadata:timemodified',
            ],
            'privacy:metadata:assignfeedback_annotpdf_cmnt'
        );

        $collection->add_database_table(
            'assignfeedback_annotpdf_stamp',
            [
                'userid' => 'privacy:metadata:userid',
                'name' => 'privacy:metadata:assignfeedback_annotpdf_stamp:name',
                'type' => 'privacy:metadata:assignfeedback_annotpdf_stamp:type',
                'content' => 'privacy:metadata:assignfeedback_annotpdf_stamp:content',
                'color' => 'privacy:metadata:assignfeedback_annotpdf_stamp:color',
                'sortorder' => 'privacy:metadata:assignfeedback_annotpdf_stamp:sortorder',
                'timecreated' => 'privacy:metadata:timecreated',
                'timemodified' => 'privacy:metadata:timemodified',
            ],
            'privacy:metadata:assignfeedback_annotpdf_stamp'
        );

        return $collection;
    }

    /**
     * Export all user data for the specified plugin request data.
     *
     * @param assign_plugin_request_data $exportdata Data to export.
     */
    public static function export_feedback_user_data(assign_plugin_request_data $exportdata): void {
        $currentpath = $exportdata->get_subcontext();
        $currentpath[] = get_string('pluginname', 'assignfeedback_annotatepdf');

        $assign = $exportdata->get_assign();
        $grade = $exportdata->get_pluginobject();

        // Export main feedback record.
        $feedback = self::get_feedback_record($grade->id);
        if ($feedback) {
            $data = (object)[
                'numfiles' => $feedback->numfiles,
                'numpages' => $feedback->numpages,
                'numannotations' => $feedback->numannotations,
                'status' => $feedback->status,
                'timecreated' => \core_privacy\local\request\transform::datetime($feedback->timecreated),
                'timemodified' => \core_privacy\local\request\transform::datetime($feedback->timemodified),
            ];
            writer::with_context($exportdata->get_context())
                ->export_data($currentpath, $data);

            // Export annotations.
            self::export_annotations($exportdata->get_context(), $currentpath, $feedback->id);
        }

        // Export PDF files.
        writer::with_context($exportdata->get_context())
            ->export_area_files($currentpath, 'assignfeedback_annotatepdf', 'combined_pdf', $grade->id);
        writer::with_context($exportdata->get_context())
            ->export_area_files($currentpath, 'assignfeedback_annotatepdf', 'annotated_pdf', $grade->id);
    }

    /**
     * Delete all user data for the specified context.
     *
     * @param assign_plugin_request_data $requestdata Data to delete.
     */
    public static function delete_feedback_for_context(assign_plugin_request_data $requestdata): void {
        global $DB;

        $assign = $requestdata->get_assign();

        // Get all feedback records for this assignment.
        $feedbacks = $DB->get_records('assignfeedback_annotatepdf', ['assignment' => $assign->get_instance()->id]);

        foreach ($feedbacks as $feedback) {
            // Delete annotations.
            $DB->delete_records('assignfeedback_annotpdf_annot', ['feedback' => $feedback->id]);
        }

        // Delete feedback records.
        $DB->delete_records('assignfeedback_annotatepdf', ['assignment' => $assign->get_instance()->id]);

        // Delete files.
        $fs = get_file_storage();
        $fs->delete_area_files($requestdata->get_context()->id, 'assignfeedback_annotatepdf');
    }

    /**
     * Delete all user data for the specified grade.
     *
     * @param assign_plugin_request_data $requestdata Data to delete.
     */
    public static function delete_feedback_for_grade(assign_plugin_request_data $requestdata): void {
        global $DB;

        $grade = $requestdata->get_pluginobject();

        // Get feedback record.
        $feedback = self::get_feedback_record($grade->id);
        if ($feedback) {
            // Delete annotations.
            $DB->delete_records('assignfeedback_annotpdf_annot', ['feedback' => $feedback->id]);

            // Delete feedback record.
            $DB->delete_records('assignfeedback_annotatepdf', ['id' => $feedback->id]);
        }

        // Delete files.
        $fs = get_file_storage();
        $fs->delete_area_files(
            $requestdata->get_context()->id,
            'assignfeedback_annotatepdf',
            'combined_pdf',
            $grade->id
        );
        $fs->delete_area_files(
            $requestdata->get_context()->id,
            'assignfeedback_annotatepdf',
            'annotated_pdf',
            $grade->id
        );
    }

    /**
     * Delete all user data for the specified grades.
     *
     * @param assign_plugin_request_data $requestdata Data to delete.
     */
    public static function delete_feedback_for_grades(assign_plugin_request_data $requestdata): void {
        global $DB;

        $gradeids = $requestdata->get_gradeids();
        if (empty($gradeids)) {
            return;
        }

        list($insql, $inparams) = $DB->get_in_or_equal($gradeids, SQL_PARAMS_NAMED);

        // Get feedback records.
        $feedbacks = $DB->get_records_select('assignfeedback_annotatepdf', "grade $insql", $inparams);

        foreach ($feedbacks as $feedback) {
            // Delete annotations.
            $DB->delete_records('assignfeedback_annotpdf_annot', ['feedback' => $feedback->id]);
        }

        // Delete feedback records.
        $DB->delete_records_select('assignfeedback_annotatepdf', "grade $insql", $inparams);

        // Delete files.
        $fs = get_file_storage();
        foreach ($gradeids as $gradeid) {
            $fs->delete_area_files(
                $requestdata->get_context()->id,
                'assignfeedback_annotatepdf',
                'combined_pdf',
                $gradeid
            );
            $fs->delete_area_files(
                $requestdata->get_context()->id,
                'assignfeedback_annotatepdf',
                'annotated_pdf',
                $gradeid
            );
        }
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist to add users to.
     */
    public static function get_userids_from_context(userlist $userlist): void {
        $context = $userlist->get_context();

        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        // Get users who created annotations.
        $sql = "SELECT DISTINCT a.userid
                  FROM {assignfeedback_annotpdf_annot} a
                  JOIN {assignfeedback_annotatepdf} f ON f.id = a.feedback
                  JOIN {assign} asn ON asn.id = f.assignment
                  JOIN {course_modules} cm ON cm.instance = asn.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
                 WHERE cm.id = :cmid";

        $userlist->add_from_sql('userid', $sql, ['cmid' => $context->instanceid]);
    }

    /**
     * Delete all user data for the specified users in the context.
     *
     * @param approved_userlist $userlist The approved userlist to delete data for.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        $userids = $userlist->get_userids();

        if (empty($userids) || $context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        list($usersql, $userparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);

        // Delete annotations created by these users.
        $sql = "DELETE FROM {assignfeedback_annotpdf_annot}
                 WHERE userid $usersql";
        $DB->execute($sql, $userparams);

        // Delete quick comments created by these users.
        $sql = "DELETE FROM {assignfeedback_annotpdf_cmnt}
                 WHERE userid $usersql";
        $DB->execute($sql, $userparams);

        // Delete stamps created by these users.
        $sql = "DELETE FROM {assignfeedback_annotpdf_stamp}
                 WHERE userid $usersql";
        $DB->execute($sql, $userparams);
    }

    /**
     * Get the feedback record for a grade.
     *
     * @param int $gradeid Grade ID.
     * @return object|false The feedback record or false.
     */
    private static function get_feedback_record(int $gradeid) {
        global $DB;
        return $DB->get_record('assignfeedback_annotatepdf', ['grade' => $gradeid]);
    }

    /**
     * Export annotations for a feedback.
     *
     * @param \context $context The context.
     * @param array $subcontext The subcontext path.
     * @param int $feedbackid The feedback ID.
     */
    private static function export_annotations(\context $context, array $subcontext, int $feedbackid): void {
        global $DB;

        $annotations = $DB->get_records('assignfeedback_annotpdf_annot', ['feedback' => $feedbackid]);

        if (empty($annotations)) {
            return;
        }

        $annotationdata = [];
        foreach ($annotations as $annotation) {
            $annotationdata[] = (object)[
                'page' => $annotation->pageno,
                'type' => $annotation->type,
                'color' => $annotation->color,
                'timecreated' => \core_privacy\local\request\transform::datetime($annotation->timecreated),
                'timemodified' => \core_privacy\local\request\transform::datetime($annotation->timemodified),
            ];
        }

        $subcontext[] = get_string('annotations', 'assignfeedback_annotatepdf');
        writer::with_context($context)
            ->export_data($subcontext, (object)['annotations' => $annotationdata]);
    }
}
