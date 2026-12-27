@qtype @qtype_mediatag
Feature: Answer a media annotation question with the player
  In order to show what I heard
  As a student
  I need to mark events on the timeline, tag them and see the review

  Background:
    Given the following "users" exist:
      | username |
      | teacher  |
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
    And the following "questions" exist:
      | questioncategory | qtype    | name      | template | maxplays | noseekahead | lockspeed |
      | Test questions   | mediatag | Interview | range    | 0        | 0           | 0         |
      | Test questions   | mediatag | Whistles  | point    | 0        | 0           | 0         |

  @javascript
  Scenario: Mark two ranges, tag them and get full marks
    Given I am on the "Interview" "core_question > preview" page logged in as "teacher"
    And I should see "Range and tag: mark the events."
    And I wait until "Forward 1 second" "button" exists
    When I press "Set start"
    And I press "Forward 1 second"
    And I press "Forward 1 second"
    And I press "Set end"
    And I press "Hesitation"
    And I set the field with xpath "//input[@aria-label='End of marker 1']" to "00:19.5"
    And I set the field with xpath "//input[@aria-label='Start of marker 1']" to "00:14.5"
    And I press "Set start"
    And I press "Forward 1 second"
    And I press "Set end"
    And I press "Stress & tone"
    # Markers are numbered by start time, so the new marker at 00:02.0 is marker 1 until it moves.
    And I set the field with xpath "//input[@aria-label='End of marker 1']" to "00:32.5"
    And I set the field with xpath "//input[@aria-label='Start of marker 1']" to "00:30.0"
    And I press "Submit and finish"
    Then I should see "Well heard."
    And I should see "Mark 2.00 out of 2.00"
    And I should see "Pause before the answer"

  @javascript
  Scenario: The end of a marker has to come after its start
    Given I am on the "Interview" "core_question > preview" page logged in as "teacher"
    And I wait until "Forward 1 second" "button" exists
    And I press "Forward 1 second"
    And I press "Forward 1 second"
    When I press "Set start"
    And I press "Set end"
    Then I should see "The end must come after the start."
    And "//input[@aria-label='End of marker 1']" "xpath_element" should not exist
    And I press "Back 1 second"
    And I press "Set end"
    And I should see "The end must come after the start."
    And "//input[@aria-label='End of marker 1']" "xpath_element" should not exist
    And I press "Forward 1 second"
    And I press "Forward 1 second"
    And I press "Set end"
    And the field with xpath "//input[@aria-label='Start of marker 1']" matches value "00:02.0"
    And the field with xpath "//input[@aria-label='End of marker 1']" matches value "00:03.0"

  @javascript
  Scenario: Drop a pin near the event
    Given I am on the "Whistles" "core_question > preview" page logged in as "teacher"
    And I wait until "Forward 1 second" "button" exists
    When I press "Forward 1 second"
    And I press "Drop a pin here"
    And I press "Hesitation"
    And I set the field with xpath "//input[@aria-label='Time of marker 1']" to "00:05.5"
    And I press "Submit and finish"
    Then I should see "Mark 2.00 out of 2.00"
