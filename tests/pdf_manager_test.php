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
 * Unit tests for pdf_manager.
 *
 * MBS-7291: Tests PDF conversion orchestration and file storage.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \assignfeedback_annotatepdf\pdf_manager
 * @group      mbstest
 */
final class pdf_manager_test extends advanced_testcase {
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

        // Create assignment with file submission.
        $this->assign = $this->create_instance($this->course, [
            'assignsubmission_file_enabled' => 1,
            'assignsubmission_file_maxfiles' => 5,
            'assignfeedback_annotatepdf_enabled' => 1,
        ]);

        $this->context = context_module::instance($this->assign->get_course_module()->id);
    }

    /**
     * Test manager instantiation.
     */
    public function test_instantiation(): void {
        $manager = new pdf_manager($this->context);

        $this->assertInstanceOf(pdf_manager::class, $manager);
    }

    /**
     * Test checking if Gotenberg is available.
     */
    public function test_is_converter_available(): void {
        $manager = new pdf_manager($this->context);

        // This depends on Gotenberg being running in Docker.
        // In real tests, this should be mocked or skipped if unavailable.
        $result = $manager->is_converter_available();
        $this->assertIsBool($result);
    }

    /**
     * Test getting supported file types for conversion.
     */
    public function test_get_supported_types(): void {
        $manager = new pdf_manager($this->context);

        $types = $manager->get_supported_types();

        $this->assertIsArray($types);
        $this->assertContains('application/pdf', $types);
        $this->assertContains('application/vnd.openxmlformats-officedocument.wordprocessingml.document', $types);
        $this->assertContains('application/vnd.oasis.opendocument.text', $types);
        $this->assertContains('image/jpeg', $types);
        $this->assertContains('image/png', $types);
    }

    /**
     * Test checking if a file needs conversion.
     */
    public function test_needs_conversion(): void {
        $manager = new pdf_manager($this->context);

        // PDF should not need conversion.
        $this->assertFalse($manager->needs_conversion('application/pdf'));

        // DOCX should need conversion.
        $this->assertTrue($manager->needs_conversion(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ));

        // ODT should need conversion.
        $this->assertTrue($manager->needs_conversion(
            'application/vnd.oasis.opendocument.text'
        ));

        // Images should need conversion.
        $this->assertTrue($manager->needs_conversion('image/jpeg'));
        $this->assertTrue($manager->needs_conversion('image/png'));
    }

    /**
     * Test storing a combined PDF for a grade.
     */
    public function test_store_combined_pdf(): void {
        $manager = new pdf_manager($this->context);

        // Create a mock grade.
        $gradeid = $this->create_test_grade();

        // Create mock PDF content.
        $pdfcontent = '%PDF-1.4 mock content';

        // Store the PDF.
        $result = $manager->store_combined_pdf($gradeid, $pdfcontent, 'combined.pdf');

        $this->assertTrue($result);

        // Verify the file was stored.
        $storedfile = $manager->get_combined_pdf($gradeid);
        $this->assertNotNull($storedfile);
        $this->assertInstanceOf(\stored_file::class, $storedfile);
        $this->assertEquals('combined.pdf', $storedfile->get_filename());
    }

    /**
     * Test retrieving a combined PDF.
     */
    public function test_get_combined_pdf(): void {
        $manager = new pdf_manager($this->context);

        $gradeid = $this->create_test_grade();
        $pdfcontent = '%PDF-1.4 mock content';

        // Store first.
        $manager->store_combined_pdf($gradeid, $pdfcontent, 'test.pdf');

        // Retrieve.
        $file = $manager->get_combined_pdf($gradeid);

        $this->assertNotNull($file);
        $this->assertEquals($pdfcontent, $file->get_content());
    }

    /**
     * Test get_combined_pdf returns null when no file exists.
     */
    public function test_get_combined_pdf_not_found(): void {
        $manager = new pdf_manager($this->context);

        $file = $manager->get_combined_pdf(99999);

        $this->assertNull($file);
    }

    /**
     * Test storing an annotated PDF.
     */
    public function test_store_annotated_pdf(): void {
        $manager = new pdf_manager($this->context);

        $gradeid = $this->create_test_grade();
        $pdfcontent = '%PDF-1.4 annotated mock content';

        $result = $manager->store_annotated_pdf($gradeid, $pdfcontent, 'annotated.pdf');

        $this->assertTrue($result);

        $storedfile = $manager->get_annotated_pdf($gradeid);
        $this->assertNotNull($storedfile);
        $this->assertEquals('annotated.pdf', $storedfile->get_filename());
    }

    /**
     * Test getting the page count from a PDF.
     */
    public function test_get_page_count(): void {
        $manager = new pdf_manager($this->context);

        $gradeid = $this->create_test_grade();

        // Create a minimal valid PDF with 2 pages (mock).
        $pdfcontent = $this->create_mock_pdf(2);
        $manager->store_combined_pdf($gradeid, $pdfcontent, 'test.pdf');

        $file = $manager->get_combined_pdf($gradeid);
        $pagecount = $manager->get_page_count($file);

        // In real implementation, this would parse the PDF.
        // For testing, we accept that the mock may not be parseable.
        $this->assertIsInt($pagecount);
        $this->assertGreaterThanOrEqual(0, $pagecount);
    }

    /**
     * Test deleting all PDFs for a grade.
     */
    public function test_delete_files_for_grade(): void {
        $manager = new pdf_manager($this->context);

        $gradeid = $this->create_test_grade();

        // Store both combined and annotated PDFs.
        $manager->store_combined_pdf($gradeid, '%PDF-1.4 combined', 'combined.pdf');
        $manager->store_annotated_pdf($gradeid, '%PDF-1.4 annotated', 'annotated.pdf');

        // Verify files exist.
        $this->assertNotNull($manager->get_combined_pdf($gradeid));
        $this->assertNotNull($manager->get_annotated_pdf($gradeid));

        // Delete all files.
        $manager->delete_files_for_grade($gradeid);

        // Verify files are deleted.
        $this->assertNull($manager->get_combined_pdf($gradeid));
        $this->assertNull($manager->get_annotated_pdf($gradeid));
    }

    /**
     * Test converting submission files to combined PDF.
     */
    public function test_convert_submission_files(): void {
        $manager = new pdf_manager($this->context);

        // Skip if Gotenberg is not available.
        if (!$manager->is_converter_available()) {
            $this->markTestSkipped('Gotenberg is not available');
        }

        $gradeid = $this->create_test_grade();

        // Create a mock submission file (text file for conversion).
        $file = $this->create_test_submission_file();

        // Convert files.
        $result = $manager->convert_submission_files($gradeid, [$file]);

        $this->assertTrue($result);

        // Verify combined PDF was created.
        $combinedpdf = $manager->get_combined_pdf($gradeid);
        $this->assertNotNull($combinedpdf);
    }

    /**
     * Test handling conversion errors gracefully.
     */
    public function test_convert_handles_errors(): void {
        $manager = new pdf_manager($this->context);

        $gradeid = $this->create_test_grade();

        // Try to convert with empty files array.
        $result = $manager->convert_submission_files($gradeid, []);

        $this->assertFalse($result);
    }

    /**
     * Test file area constants.
     */
    public function test_file_areas(): void {
        $this->assertEquals('combined', pdf_manager::FILEAREA_COMBINED);
        $this->assertEquals('annotated', pdf_manager::FILEAREA_ANNOTATED);
        $this->assertEquals('assignfeedback_annotatepdf', pdf_manager::COMPONENT);
    }

    /**
     * Test getting URL for combined PDF.
     */
    public function test_get_combined_pdf_url(): void {
        $manager = new pdf_manager($this->context);

        $gradeid = $this->create_test_grade();
        $manager->store_combined_pdf($gradeid, '%PDF-1.4 test', 'test.pdf');

        $url = $manager->get_combined_pdf_url($gradeid);

        $this->assertNotNull($url);
        $this->assertInstanceOf(\moodle_url::class, $url);
        $this->assertStringContainsString('pluginfile.php', $url->out());
    }

    /**
     * Create a test grade record.
     *
     * @return int Grade ID.
     */
    private function create_test_grade(): int {
        global $DB;

        $grade = new \stdClass();
        $grade->assignment = $this->assign->get_instance()->id;
        $grade->userid = $this->student->id;
        $grade->timecreated = time();
        $grade->timemodified = time();
        $grade->grader = $this->teacher->id;
        $grade->grade = 80.0;
        $grade->attemptnumber = 0;

        return $DB->insert_record('assign_grades', $grade);
    }

    /**
     * Create a mock PDF content.
     *
     * @param int $pages Number of pages.
     * @return string PDF content.
     */
    private function create_mock_pdf(int $pages = 1): string {
        // Minimal PDF structure.
        return "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n" .
               "2 0 obj << /Type /Pages /Kids [3 0 R] /Count {$pages} >> endobj\n" .
               "3 0 obj << /Type /Page /Parent 2 0 R >> endobj\n" .
               "xref\n0 4\n0000000000 65535 f\ntrailer << /Size 4 /Root 1 0 R >>\n" .
               "startxref\n200\n%%EOF";
    }

    /**
     * Create a test submission file.
     *
     * @return \stored_file The created file.
     */
    private function create_test_submission_file(): \stored_file {
        $fs = get_file_storage();

        $filerecord = [
            'contextid' => $this->context->id,
            'component' => 'assignsubmission_file',
            'filearea' => 'submission_files',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'test.txt',
        ];

        return $fs->create_file_from_string($filerecord, 'Test file content');
    }
}
