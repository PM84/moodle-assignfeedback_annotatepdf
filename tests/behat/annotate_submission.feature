@mod @mod_assign @assignfeedback_annotatepdf @mbstest
Feature: Annotate PDF feedback for assignments
  As a teacher
  I need to annotate student submissions on PDF
  So that I can provide visual feedback on their work

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activity" exists:
      | activity                            | assign                   |
      | course                              | C1                       |
      | name                                | Test Assignment          |
      | submissiondrafts                    | 0                        |
      | assignsubmission_file_enabled       | 1                        |
      | assignfeedback_annotatepdf_enabled  | 1                        |
    And the following "mod_assign > submissions" exist:
      | assign          | user     | submission                                     |
      | Test Assignment | student1 | public/mod/assign/feedback/annotatepdf/tests/fixtures/submission.pdf |

  @javascript
  Scenario: Teacher can see the annotation panel when grading
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    When I click on "Grade" "link" in the "Student One" "table_row"
    Then I should see "Annotation Panel"
    And "[data-region='annotatepdf-grading']" "css_element" should exist
    And I should see "Tools"

  @javascript
  Scenario: Teacher can select annotation tools
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    When I click on "[data-tool='pen']" "css_element"
    Then the "class" attribute of "[data-tool='pen']" "css_element" should contain "active"
    When I click on "[data-tool='highlighter']" "css_element"
    Then the "class" attribute of "[data-tool='highlighter']" "css_element" should contain "active"
    And the "class" attribute of "[data-tool='pen']" "css_element" should not contain "active"

  @javascript
  Scenario: Teacher can navigate PDF pages
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    Then I should see "1" in the "[data-region='current-page']" "css_element"
    When I click on "[data-action='next-page']" "css_element"
    Then I should see "2" in the "[data-region='current-page']" "css_element"
    When I click on "[data-action='prev-page']" "css_element"
    Then I should see "1" in the "[data-region='current-page']" "css_element"

  @javascript
  Scenario: Teacher can add a quick comment
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    When I click on "[data-action='add-quick-comment']" "css_element"
    And I set the field "text" to "Great work!"
    And I click on "Save" "button" in the ".modal" "css_element"
    Then I should see "Great work!" in the "[data-region='quick-comments-list']" "css_element"

  @javascript
  Scenario: Teacher can use a quick comment
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    And I click on "[data-action='add-quick-comment']" "css_element"
    And I set the field "text" to "Needs improvement"
    And I click on "Save" "button" in the ".modal" "css_element"
    When I click on "[data-action='insert-comment']" "css_element" in the "[data-region='quick-comments-list']" "css_element"
    Then the annotation canvas should contain text "Needs improvement"

  @javascript
  Scenario: Teacher can save annotations
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    And I click on "[data-tool='pen']" "css_element"
    # Simulate drawing on canvas
    And I draw on the annotation canvas at coordinates 100,100 to 200,200
    When I click on "[data-action='save-annotations']" "css_element"
    Then I should see "Saved"

  @javascript
  Scenario: Teacher can see annotation count in summary
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    And I click on "[data-tool='text']" "css_element"
    And I click on the annotation canvas at coordinates 150,150
    And I type "Comment here" in the text annotation
    And I click on "[data-action='save-annotations']" "css_element"
    And I press "Save changes"
    When I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    Then I should see "1 annotation(s)" in the "Student One" "table_row"

  @javascript
  Scenario: Student can view annotated feedback
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    And I click on "[data-tool='highlighter']" "css_element"
    And I draw on the annotation canvas at coordinates 50,50 to 250,70
    And I click on "[data-action='save-annotations']" "css_element"
    And I set the field "Grade out of 100" to "85"
    And I press "Save changes"
    And I log out
    When I log in as "student1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    Then I should see "Annotate PDF"
    And "[data-region='annotatepdf-student-view']" "css_element" should exist
    And I should see "1 annotation(s)"

  @javascript
  Scenario: Student can download annotated PDF
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    And I click on "[data-tool='pen']" "css_element"
    And I draw on the annotation canvas at coordinates 100,100 to 150,150
    And I click on "[data-action='save-annotations']" "css_element"
    And I set the field "Grade out of 100" to "90"
    And I press "Save changes"
    And I log out
    And I log in as "student1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    When I click on "Download annotated PDF" "link"
    Then the download should contain a PDF file

  @javascript
  Scenario: Annotations auto-save periodically
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    And I click on "[data-tool='pen']" "css_element"
    When I draw on the annotation canvas at coordinates 50,50 to 100,100
    And I wait "35" seconds
    Then I should see "Saved" in the "[data-region='autosave-status']" "css_element"

  @javascript
  Scenario: Teacher can select different colors for annotations
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    When I click on "[data-color='#FF0000']" "css_element"
    Then the "class" attribute of "[data-color='#FF0000']" "css_element" should contain "active"
    And the current annotation color should be "#FF0000"

  @javascript
  Scenario: Teacher can use stamps
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    And I click on "[data-tool='stamp']" "css_element"
    When I click on "[data-stamp='checkmark']" "css_element"
    And I click on the annotation canvas at coordinates 200,200
    Then the annotation canvas should contain a stamp at 200,200

  @javascript
  Scenario: Keyboard shortcuts work for annotation
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    And I click on "[data-tool='pen']" "css_element"
    And I draw on the annotation canvas at coordinates 100,100 to 150,150
    When I press "ctrl+z"
    Then the last annotation should be undone
    When I press "ctrl+y"
    Then the annotation should be redone

  @javascript
  Scenario: Teacher can delete a quick comment
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    And I click on "Grade" "link" in the "Student One" "table_row"
    And I click on "[data-action='add-quick-comment']" "css_element"
    And I set the field "text" to "Delete me"
    And I click on "Save" "button" in the ".modal" "css_element"
    And I should see "Delete me" in the "[data-region='quick-comments-list']" "css_element"
    When I click on "[data-action='delete-comment']" "css_element" in the ".quick-comment-item" "css_element"
    And I click on "Delete" "button" in the ".modal" "css_element"
    Then I should not see "Delete me" in the "[data-region='quick-comments-list']" "css_element"

  @javascript
  Scenario: PDF conversion status is shown
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I follow "Test Assignment"
    And I follow "View all submissions"
    When I click on "Grade" "link" in the "Student One" "table_row"
    Then I should not see "PDF conversion is pending"
    And the PDF viewer should be loaded
