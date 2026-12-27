@qtype @qtype_mediatag
Feature: Manage tag presets for media annotation questions
  In order to give teachers the same tags across their questions
  As an administrator
  I need to add, edit and delete tag presets

  Scenario: Add, edit and delete a site tag preset
    Given I log in as "admin"
    And I visit "/question/type/mediatag/presets.php"
    And I should see "There are no tag presets here yet."
    When I press "Add tag preset"
    And I set the following fields to these values:
      | Preset name | Phonetics & more |
      | taglabel[0] | Stress           |
      | taglabel[1] | Pause            |
      | tagicon[1]  | Star             |
    And I press "Save changes"
    Then I should see "Tag preset \"Phonetics & more\" saved."
    And I should see "Stress" in the "Phonetics & more" "table_row"
    And I should see "Pause" in the "Phonetics & more" "table_row"
    And I click on "Edit" "link" in the "Phonetics & more" "table_row"
    And the field "taglabel[0]" matches value "Stress"
    And the field "tagicon[1]" matches value "Star"
    And I set the field "Preset name" to "Phonetics"
    And I press "Save changes"
    And I should see "Tag preset \"Phonetics\" saved."
    And I click on "Delete" "link" in the "Phonetics" "table_row"
    And I press "Continue"
    And I should see "Tag preset \"Phonetics\" deleted."
    And I should see "There are no tag presets here yet."

  Scenario: A preset needs a name and at least one tag
    Given I log in as "admin"
    And I visit "/question/type/mediatag/presets.php"
    When I press "Add tag preset"
    And I press "Save changes"
    Then I should see "Required"
    And I should not see "saved."
