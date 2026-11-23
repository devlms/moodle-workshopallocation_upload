@mod @mod_workshop @workshopallocation @workshopallocation_upload
Feature: Allocate workshop reviewers from a list
  In order to decide who reviews whom
  As a teacher
  I need to upload or paste a list of reviewer and author pairs

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                | idnumber |
      | student1 | Student   | One      | student1@example.com | S1       |
      | student2 | Student   | Two      | student2@example.com | S2       |
      | student3 | Student   | Three    | student3@example.com | S3       |
      | teacher1 | Teacher   | 1        | teacher1@example.com |          |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name       | course |
      | workshop | Workshop 1 | C1     |
    And the following workshop submissions exist in "Workshop 1":
      | author   | title            |
      | student1 | Essay by one     |
      | student2 | Essay by two     |

  Scenario: Paste pairs copied from a spreadsheet
    Given I am on the "Workshop 1" "workshop activity" page logged in as teacher1
    And I click on "Submissions allocation" "link"
    And I select "Upload allocations" from the "jump" singleselect
    And I set the field "Or paste the list" to multiline:
      """
      reviewer,author
      S2,S1
      S1,S3
      S9,S2
      """
    And I set the field "Users are identified by" to "ID number"
    When I press "Allocate"
    Then I should see "New assessment to be done: Student Two is reviewer of Student One"
    And I should see "Row 3: Student Three has no submission in this workshop."
    And I should see "Row 4: no user found for \"S9\"."
    And I press "Continue"
    And I select "Manual allocation" from the "jump" singleselect
    And I should see "Student Two" in the "Student One" "table_row"

  Scenario: Nothing given
    Given I am on the "Workshop 1" "workshop activity" page logged in as teacher1
    And I click on "Submissions allocation" "link"
    And I select "Upload allocations" from the "jump" singleselect
    When I press "Allocate"
    Then I should see "Upload a file or paste the list."

  @javascript @_file_upload
  Scenario: Upload a CSV file saved by Excel with semicolons
    Given I am on the "Workshop 1" "workshop activity" page logged in as teacher1
    And I click on "Submissions allocation" "link"
    And I select "Upload allocations" from the "jump" singleselect
    And I upload "mod/workshop/allocation/upload/tests/fixtures/pairs.csv" file to "File" filemanager
    When I press "Allocate"
    Then I should see "New assessment to be done: Student Three is reviewer of Student One"
    And I should see "New assessment to be done: Student One is reviewer of Student Two"
    And I should see "Pairs added: 2"
