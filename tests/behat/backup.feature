@qtype @qtype_mediatag
Feature: Back up and restore a quiz with media annotation questions
  In order to reuse a course
  As a teacher
  I need media annotation questions to survive backup and restore

  Background:
    Given the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "activities" exist:
      | activity | name   | course |
      | quiz     | Quiz 1 | C1     |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | Quiz 1    | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype    | name      | template |
      | Test questions   | mediatag | Interview | range    |
    And quiz "Quiz 1" contains the following questions:
      | question  | page |
      | Interview | 1    |
    And the following config values are set as admin:
      | enableasyncbackup | 0 |

  @javascript
  Scenario: Restore the course and preview the restored question
    Given I log in as "admin"
    When I backup "Course 1" course using this options:
      | Confirmation | Filename | test_backup.mbz |
    And I restore "test_backup.mbz" backup into a new course using this options:
      | Schema | Course name       | Course 2 |
      | Schema | Course short name | C2       |
    And I am on the "Course 2" course page
    And I follow "Quiz 1"
    And I navigate to "Questions" in current page administration
    Then I should see "Interview"
    And I click on "Preview question" "link" in the "Interview" "list_item"
    And I switch to "questionpreview" window
    And I should see "Range and tag: mark the events."
    And "Set start" "button" should exist
