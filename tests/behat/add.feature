@qtype @qtype_confidence @accessibility
Feature: Test creating a confidence question
  As a teacher
  In order to reward students who know what they know
  I need to be able to create a confidence question

  Background:
    Given the following "users" exist:
      | username |
      | teacher  |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |

  @javascript
  Scenario: Create a confidence question with a text answer
    When I am on the "Course 1" "core_question > course question bank" page logged in as teacher
    And I add a "Confidence" question filling the form with:
      | Question name    | confidence-001                                  |
      | Question text    | Which process turns light into chemical energy? |
      | General feedback | Read chapter 3.                                 |
      | id_answer_0      | photosynthesis                                  |
      | id_fraction_0    | 100%                                            |
      | id_feedback_0    | Well done.                                      |
      | id_answer_1      | photo*                                          |
      | id_fraction_1    | 50%                                             |
      | id_feedback_1    | Almost.                                         |
      | Payoff preset    | Safety critical (severe penalty)                |
      | Negative marks   | Allowed                                         |
    Then I should see "confidence-001"
    # The next new question starts from the settings used last.
    And I press "Create a new question ..."
    And I set the field "Confidence" to "1"
    And I click on "Add" "button" in the "Choose a question type to add" "dialogue"
    And the following fields match these values:
      | Payoff preset  | Safety critical (severe penalty) |
      | Negative marks | Allowed                          |

  @javascript
  Scenario: The payoff preview follows the settings and can start custom multipliers
    When I am on the "Course 1" "core_question > course question bank" page logged in as teacher
    And I press "Create a new question ..."
    And I set the field "Confidence" to "1"
    And I click on "Add" "button" in the "Choose a question type to add" "dialogue"
    And I set the following fields to these values:
      | Payoff preset  | Classic (certainty-based) |
      | Negative marks | Never below zero          |
    Then I should see "Payoff preview"
    And the "[data-qconf-simulator]" "css_element" should meet accessibility standards
    And I should see "+0.5" in the "Low (guessing)" "table_row"
    And I should see "+1" in the "High (certain)" "table_row"
    And I should not see "0.75" in the "High (certain)" "table_row"
    And I set the field "Negative marks" to "Allowed"
    And I should see "0.75" in the "High (certain)" "table_row"
    And I set the field "Payoff preset" to "Gentle (no penalty)"
    And I should see "+0.7" in the "Low (guessing)" "table_row"
    And I should see "+0.9" in the "Medium (fairly sure)" "table_row"
    And I press "Edit these values"
    And the following fields match these values:
      | Payoff preset   | Custom |
      | payoffright[0]  | 0.7    |
      | payoffright[2]  | 1      |
      | payoffwrong[2]  | 0      |
    And I set the field "payoffwrong[2]" to "-0.5"
    And I should see "0.5" in the "High (certain)" "table_row"
