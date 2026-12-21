@qtype @qtype_mediatag
Feature: Create a media annotation question
  In order to assess listening for events in a recording
  As a teacher
  I need to create media annotation questions

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher  | Terry     | Teacher  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name   | course |
      | quiz     | Quiz 1 | C1     |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | Quiz 1    | Test questions |

  @javascript @_file_upload
  Scenario: Create a range and tag question with a recording
    Given I am on the "Quiz 1" "mod_quiz > question bank" page logged in as "teacher"
    When I add a "Media annotation" question filling the form with:
      | Question name        | Interview                   |
      | Question text        | Mark the hesitations.       |
      | Media length (seconds) | 60                        |
      | taglabel[0]          | Hesitation                  |
      | spanstart[0]         | 00:14.2                     |
      | spanend[0]           | 00:19.8                     |
    Then I should see "Choose an audio or video file."
    And I upload "question/type/mediatag/tests/fixtures/tones.wav" file to "Audio or video file" filemanager
    And I press "id_submitbutton"
    And I should see "Interview"
    And I choose "Edit question" action for "Interview" in the question bank
    And the following fields match these values:
      | Question name | Interview |
      | taglabel[0]   | Hesitation |
      | spanstart[0]  | 00:14.2    |
      | spanend[0]    | 00:19.8    |
    And I should see "tones.wav"

  Scenario: The form explains what is missing
    Given I am on the "Quiz 1" "mod_quiz > question bank" page logged in as "teacher"
    When I add a "Media annotation" question filling the form with:
      | Question name | Empty         |
      | Question text | Nothing here. |
    Then I should see "Choose an audio or video file."
    And I should see "This interaction mode needs at least one tag."
    And I should see "Add at least one target event."
