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

namespace assignfeedback_annotatepdf;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');

use advanced_testcase;
use context_module;
use mod_assign_test_generator;

/**
 * Unit tests for annotation_manager.
 *
 * MBS-7291: Tests annotation CRUD operations and JSON handling.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \assignfeedback_annotatepdf\annotation_manager
 * @group      mbstest
 */
final class annotation_manager_test extends advanced_testcase {
    use mod_assign_test_generator;

    /** @var \stdClass Course object. */
    private $course;

    /** @var \stdClass Assignment activity. */
    private $assign;

    /** @var \stdClass Student user. */
    private $student;

    /** @var \stdClass Teacher user. */
    private $teacher;

    /** @var context_module Module context. */
    private $context;

    /** @var int Test feedback ID. */
    private $feedbackid;

    /**
     * Set up test fixtures.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        // Create course and users.
        $this->course = $this->getDataGenerator()->create_course();
        $this->student = $this->getDataGenerator()->create_user();
        $this->teacher = $this->getDataGenerator()->create_user();

        // Enroll users.
        $this->getDataGenerator()->enrol_user($this->student->id, $this->course->id, 'student');
        $this->getDataGenerator()->enrol_user($this->teacher->id, $this->course->id, 'editingteacher');

        // Create assignment.
        $this->assign = $this->create_instance($this->course, [
            'assignfeedback_annotatepdf_enabled' => 1,
        ]);

        $this->context = context_module::instance($this->assign->get_course_module()->id);

        // Create a feedback record.
        $this->feedbackid = $this->create_test_feedback();

        // Set teacher as current user.
        $this->setUser($this->teacher);
    }

    /**
     * Test manager instantiation.
     */
    public function test_instantiation(): void {
        $manager = new annotation_manager();

        $this->assertInstanceOf(annotation_manager::class, $manager);
    }

    /**
     * Test creating a path annotation.
     */
    public function test_create_path_annotation(): void {
        $manager = new annotation_manager();

        $annotationdata = [
            'type' => 'path',
            'points' => [[10, 20], [30, 40], [50, 60]],
            'color' => '#FF0000',
            'strokeWidth' => 2,
        ];

        $id = $manager->create_annotation(
            $this->feedbackid,
            1, // Page number.
            'path',
            $annotationdata,
            '#FF0000',
            $this->teacher->id
        );

        $this->assertIsInt($id);
        $this->assertGreaterThan(0, $id);

        // Verify the annotation was stored.
        $annotation = $manager->get_annotation($id);
        $this->assertNotNull($annotation);
        $this->assertEquals('path', $annotation->type);
        $this->assertEquals(1, $annotation->pageno);
        $this->assertEquals('#FF0000', $annotation->color);
    }

    /**
     * Test creating a text annotation.
     */
    public function test_create_text_annotation(): void {
        $manager = new annotation_manager();

        $annotationdata = [
            'type' => 'text',
            'x' => 100,
            'y' => 200,
            'text' => 'Test comment',
            'fontSize' => 14,
        ];

        $id = $manager->create_annotation(
            $this->feedbackid,
            2,
            'text',
            $annotationdata,
            '#000000',
            $this->teacher->id
        );

        $annotation = $manager->get_annotation($id);
        $this->assertEquals('text', $annotation->type);

        $data = json_decode($annotation->annotationjson, true);
        $this->assertEquals('Test comment', $data['text']);
    }

    /**
     * Test creating a stamp annotation.
     */
    public function test_create_stamp_annotation(): void {
        $manager = new annotation_manager();

        $annotationdata = [
            'type' => 'stamp',
            'x' => 150,
            'y' => 250,
            'stampType' => 'checkmark',
            'scale' => 1.5,
        ];

        $id = $manager->create_annotation(
            $this->feedbackid,
            1,
            'stamp',
            $annotationdata,
            '#00FF00',
            $this->teacher->id
        );

        $annotation = $manager->get_annotation($id);
        $this->assertEquals('stamp', $annotation->type);

        $data = json_decode($annotation->annotationjson, true);
        $this->assertEquals('checkmark', $data['stampType']);
    }

    /**
     * Test updating an annotation.
     */
    public function test_update_annotation(): void {
        $manager = new annotation_manager();

        // Create initial annotation.
        $id = $manager->create_annotation(
            $this->feedbackid,
            1,
            'text',
            ['text' => 'Original'],
            '#000000',
            $this->teacher->id
        );

        // Update the annotation.
        $result = $manager->update_annotation($id, [
            'text' => 'Updated text',
            'fontSize' => 16,
        ]);

        $this->assertTrue($result);

        // Verify update.
        $annotation = $manager->get_annotation($id);
        $data = json_decode($annotation->annotationjson, true);
        $this->assertEquals('Updated text', $data['text']);
        $this->assertEquals(16, $data['fontSize']);
    }

    /**
     * Test updating annotation color.
     */
    public function test_update_annotation_color(): void {
        $manager = new annotation_manager();

        $id = $manager->create_annotation(
            $this->feedbackid,
            1,
            'path',
            ['points' => [[0, 0]]],
            '#FF0000',
            $this->teacher->id
        );

        $result = $manager->update_annotation_color($id, '#0000FF');

        $this->assertTrue($result);

        $annotation = $manager->get_annotation($id);
        $this->assertEquals('#0000FF', $annotation->color);
    }

    /**
     * Test deleting an annotation.
     */
    public function test_delete_annotation(): void {
        $manager = new annotation_manager();

        $id = $manager->create_annotation(
            $this->feedbackid,
            1,
            'path',
            ['points' => [[0, 0]]],
            '#FF0000',
            $this->teacher->id
        );

        // Verify exists.
        $this->assertNotNull($manager->get_annotation($id));

        // Delete.
        $result = $manager->delete_annotation($id);
        $this->assertTrue($result);

        // Verify deleted.
        $this->assertNull($manager->get_annotation($id));
    }

    /**
     * Test getting annotations for a page.
     */
    public function test_get_annotations_for_page(): void {
        $manager = new annotation_manager();

        // Create annotations on different pages.
        $manager->create_annotation($this->feedbackid, 1, 'path', ['p' => 1], '#FF0000', $this->teacher->id);
        $manager->create_annotation($this->feedbackid, 1, 'text', ['p' => 2], '#00FF00', $this->teacher->id);
        $manager->create_annotation($this->feedbackid, 2, 'stamp', ['p' => 3], '#0000FF', $this->teacher->id);

        // Get page 1 annotations.
        $page1 = $manager->get_annotations_for_page($this->feedbackid, 1);
        $this->assertCount(2, $page1);

        // Get page 2 annotations.
        $page2 = $manager->get_annotations_for_page($this->feedbackid, 2);
        $this->assertCount(1, $page2);

        // Get page 3 (empty).
        $page3 = $manager->get_annotations_for_page($this->feedbackid, 3);
        $this->assertCount(0, $page3);
    }

    /**
     * Test getting all annotations for a feedback.
     */
    public function test_get_all_annotations(): void {
        $manager = new annotation_manager();

        $manager->create_annotation($this->feedbackid, 1, 'path', ['a' => 1], '#FF0000', $this->teacher->id);
        $manager->create_annotation($this->feedbackid, 2, 'text', ['a' => 2], '#00FF00', $this->teacher->id);
        $manager->create_annotation($this->feedbackid, 3, 'stamp', ['a' => 3], '#0000FF', $this->teacher->id);

        $all = $manager->get_all_annotations($this->feedbackid);

        $this->assertCount(3, $all);
    }

    /**
     * Test counting annotations.
     */
    public function test_count_annotations(): void {
        $manager = new annotation_manager();

        // Initially zero.
        $this->assertEquals(0, $manager->count_annotations($this->feedbackid));

        // Add some.
        $manager->create_annotation($this->feedbackid, 1, 'path', [], '#FF0000', $this->teacher->id);
        $manager->create_annotation($this->feedbackid, 1, 'text', [], '#00FF00', $this->teacher->id);

        $this->assertEquals(2, $manager->count_annotations($this->feedbackid));
    }

    /**
     * Test deleting all annotations for a feedback.
     */
    public function test_delete_all_annotations(): void {
        $manager = new annotation_manager();

        $manager->create_annotation($this->feedbackid, 1, 'path', [], '#FF0000', $this->teacher->id);
        $manager->create_annotation($this->feedbackid, 2, 'text', [], '#00FF00', $this->teacher->id);

        $this->assertEquals(2, $manager->count_annotations($this->feedbackid));

        $manager->delete_all_annotations($this->feedbackid);

        $this->assertEquals(0, $manager->count_annotations($this->feedbackid));
    }

    /**
     * Test exporting annotations as JSON.
     */
    public function test_export_as_json(): void {
        $manager = new annotation_manager();

        $manager->create_annotation($this->feedbackid, 1, 'path', ['x' => 10], '#FF0000', $this->teacher->id);
        $manager->create_annotation($this->feedbackid, 1, 'text', ['x' => 20], '#00FF00', $this->teacher->id);
        $manager->create_annotation($this->feedbackid, 2, 'stamp', ['x' => 30], '#0000FF', $this->teacher->id);

        $json = $manager->export_as_json($this->feedbackid);

        $this->assertIsString($json);

        $data = json_decode($json, true);
        $this->assertIsArray($data);
        $this->assertArrayHasKey('pages', $data);
        $this->assertArrayHasKey('1', $data['pages']);
        $this->assertArrayHasKey('2', $data['pages']);
        $this->assertCount(2, $data['pages']['1']);
        $this->assertCount(1, $data['pages']['2']);
    }

    /**
     * Test importing annotations from JSON.
     */
    public function test_import_from_json(): void {
        $manager = new annotation_manager();

        $json = json_encode([
            'pages' => [
                '1' => [
                    ['type' => 'path', 'data' => ['x' => 10], 'color' => '#FF0000'],
                    ['type' => 'text', 'data' => ['x' => 20], 'color' => '#00FF00'],
                ],
                '2' => [
                    ['type' => 'stamp', 'data' => ['x' => 30], 'color' => '#0000FF'],
                ],
            ],
        ]);

        $result = $manager->import_from_json($this->feedbackid, $json, $this->teacher->id);

        $this->assertTrue($result);
        $this->assertEquals(3, $manager->count_annotations($this->feedbackid));
    }

    /**
     * Test import replaces existing annotations.
     */
    public function test_import_replaces_existing(): void {
        $manager = new annotation_manager();

        // Create existing annotation.
        $manager->create_annotation($this->feedbackid, 1, 'path', [], '#AAAAAA', $this->teacher->id);
        $this->assertEquals(1, $manager->count_annotations($this->feedbackid));

        // Import new annotations (should replace).
        $json = json_encode([
            'pages' => [
                '1' => [
                    ['type' => 'text', 'data' => ['x' => 10], 'color' => '#FF0000'],
                ],
            ],
        ]);

        $manager->import_from_json($this->feedbackid, $json, $this->teacher->id);

        // Should have replaced the old annotation.
        $annotations = $manager->get_all_annotations($this->feedbackid);
        $this->assertCount(1, $annotations);
        $this->assertEquals('text', reset($annotations)->type);
    }

    /**
     * Test handling invalid JSON gracefully.
     */
    public function test_import_invalid_json(): void {
        $manager = new annotation_manager();

        $result = $manager->import_from_json($this->feedbackid, 'invalid json {{{', $this->teacher->id);

        $this->assertFalse($result);
    }

    /**
     * Test getting annotation by nonexistent ID.
     */
    public function test_get_nonexistent_annotation(): void {
        $manager = new annotation_manager();

        $annotation = $manager->get_annotation(99999);

        $this->assertNull($annotation);
    }

    /**
     * Test updating nonexistent annotation.
     */
    public function test_update_nonexistent_annotation(): void {
        $manager = new annotation_manager();

        $result = $manager->update_annotation(99999, ['test' => 'data']);

        $this->assertFalse($result);
    }

    /**
     * Test deleting nonexistent annotation.
     */
    public function test_delete_nonexistent_annotation(): void {
        $manager = new annotation_manager();

        $result = $manager->delete_annotation(99999);

        $this->assertFalse($result);
    }

    /**
     * Test annotation types constant.
     */
    public function test_annotation_types(): void {
        $types = annotation_manager::ANNOTATION_TYPES;

        $this->assertContains('path', $types);
        $this->assertContains('text', $types);
        $this->assertContains('highlight', $types);
        $this->assertContains('stamp', $types);
        $this->assertContains('arrow', $types);
        $this->assertContains('rectangle', $types);
        $this->assertContains('oval', $types);
    }

    /**
     * Test creating annotation with invalid type.
     */
    public function test_create_invalid_type(): void {
        $manager = new annotation_manager();

        $this->expectException(\coding_exception::class);

        $manager->create_annotation(
            $this->feedbackid,
            1,
            'invalid_type',
            [],
            '#FF0000',
            $this->teacher->id
        );
    }

    /**
     * Create a test feedback record.
     *
     * @return int Feedback ID.
     */
    private function create_test_feedback(): int {
        global $DB;

        // First create a grade.
        $grade = new \stdClass();
        $grade->assignment = $this->assign->get_instance()->id;
        $grade->userid = $this->student->id;
        $grade->timecreated = time();
        $grade->timemodified = time();
        $grade->grader = $this->teacher->id;
        $grade->grade = 80.0;
        $grade->attemptnumber = 0;
        $gradeid = $DB->insert_record('assign_grades', $grade);

        // Now create feedback record.
        $feedback = new \stdClass();
        $feedback->assignment = $this->assign->get_instance()->id;
        $feedback->grade = $gradeid;
        $feedback->numfiles = 1;
        $feedback->numpages = 5;
        $feedback->numannotations = 0;
        $feedback->status = 'ready';
        $feedback->timecreated = time();
        $feedback->timemodified = time();

        return $DB->insert_record('assignfeedback_annotatepdf', $feedback);
    }
}
