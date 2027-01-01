@qtype @qtype_mediatag
Feature: Work through a quiz with media annotation questions
  In order to hand in what I heard without losing work
  As a student
  I need my markers to stay when I change the page, and the solution to stay hidden until it is released

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | ada      | Ada       | Okafor   |
    And the following "courses" exist:
      | fullname    | shortname |
      | Phonetics 1 | PHON1     |
    And the following "course enrolments" exist:
      | user | course | role    |
      | ada  | PHON1  | student |
    And the following "activities" exist:
      | activity | name     | course | questionsperpage | rightanswerclosed | rightanswerimmediately | rightansweropen | specificfeedbackimmediately | specificfeedbackopen |
      | quiz     | Hearing  | PHON1  | 0                | 0                 | 0                      | 0               | 0                           | 0                    |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | Hearing   | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype     | name      | template | maxplays | noseekahead | lockspeed |
      | Test questions   | mediatag  | Whistles  | point    | 0        | 0           | 0         |
      | Test questions   | mediatag  | Interview | range    | 0        | 0           | 0         |
      | Test questions   | truefalse | Rest      |          |          |             |           |
    And quiz "Hearing" contains the following questions:
      | question  | page |
      | Whistles  | 1    |
      | Interview | 1    |
      | Rest      | 2    |

  @javascript
  Scenario: Two questions on one page, a change of the page, a deleted marker and a review without the solution
    Given I am on the "Hearing" "quiz activity" page logged in as "ada"
    And I press "Attempt quiz"
    And I wait until "Drop a pin here" "button" exists
    When I press "Drop a pin here"
    And I set the field with xpath "//input[@aria-label='Time of marker 1']" to "5,4"
    And I press "Set start"
    And I click on "//div[contains(@class, 'qmtag')][.//button[contains(., 'Set start')]]//button[@aria-label='Forward 1 second']" "xpath_element"
    And I press "Set end"
    # The keys of one question leave the other alone.
    And the field with xpath "//input[@aria-label='Time of marker 1']" matches value "00:05.4"
    And the field with xpath "//input[@aria-label='End of marker 1']" matches value "00:01.0"
    And I press "Next page"
    And I press "Previous page"
    Then the field with xpath "//input[@aria-label='Time of marker 1']" matches value "00:05.4"
    And the field with xpath "//input[@aria-label='End of marker 1']" matches value "00:01.0"
    And I press "Delete marker 1"
    And "//input[@aria-label='Time of marker 1']" "xpath_element" should not exist
    And I press "Next page"
    And I press "Previous page"
    And "//input[@aria-label='Time of marker 1']" "xpath_element" should not exist
    And I press "Next page"
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should see "Your markers"
    And I should not see "Answer key"
    And I should not see "Pause before the answer"
    And I should not see "Whistle" in the ".que.mediatag .formulation .qmtag" "css_element"
