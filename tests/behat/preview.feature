@qtype @qtype_confidence @accessibility
Feature: Preview a confidence question
  As a teacher
  In order to check my confidence questions will work for students
  I need to preview them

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
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype      | name           | template  |
      | Test questions   | confidence | confidence-001 | text      |
      | Test questions   | confidence | confidence-002 | numerical |

  @javascript @_switch_window
  Scenario: A sure and right answer shows the risk and earns full marks
    When I am on the "confidence-001" "core_question > preview" page logged in as teacher
    And I set the following fields to these values:
      | behaviour | immediatefeedback |
    And I press "Save preview options and start again"
    Then I should see "Choose how sure you are to see what you can gain or lose."
    # The question number in the labels is for screen readers only.
    And ".qconf-confidence legend .visually-hidden, .qconf-confidence legend .sr-only" "css_element" should exist
    And I set the field with xpath "//input[contains(@id, '1_answer')]" to "photosynthesis"
    And I click on "Low (guessing)" "text"
    And I should see "If right: +0.5 marks"
    # Number keys pick a level once the levels have the focus.
    And I type "3"
    And I should see "If right: +1 marks"
    And the page should meet accessibility standards
    And I press "Check"
    And I should see "Well done."
    And I should see "Mastery (high confidence, right)"
    And I should see "Confidence: High (certain)"
    And I should see "Net multiplier: +1"
    And I should see "Your calibration: Mastery (high confidence, right)"
    And I should see "The right answer is: photosynthesis"
    And the page should meet accessibility standards

  @javascript @_switch_window
  Scenario: A sure but wrong answer is flagged as a blind spot
    When I am on the "confidence-001" "core_question > preview" page logged in as teacher
    And I set the following fields to these values:
      | behaviour | immediatefeedback |
    And I press "Save preview options and start again"
    And I set the field with xpath "//input[contains(@id, '1_answer')]" to "respiration"
    And I click on "High (certain)" "text"
    And I press "Check"
    Then I should see "No."
    And I should see "Blind spot (high confidence, wrong)"
    And I should see "You were sure, but the answer was wrong."
    And "[data-qconf-result='blindspot']" "css_element" should exist

  @javascript @_switch_window
  Scenario: The percentage slider updates the risk pill
    When I am on the "confidence-002" "core_question > preview" page logged in as teacher
    And I set the following fields to these values:
      | behaviour | immediatefeedback |
    And I press "Save preview options and start again"
    And I set the field with xpath "//input[contains(@id, '1_answer')]" to "9.81 m/s^2"
    And I set the field "How sure are you, in percent?" to "90"
    Then I should see "If right: +0.99 marks"
    And I press "Check"
    And I should see "Mastery (high confidence, right)"
    And I should see "Confidence: 90%"

  @javascript @_switch_window
  Scenario: The coaching tip can be turned off
    Given the following config values are set as admin:
      | showcoaching | 0 | qtype_confidence |
    When I am on the "confidence-001" "core_question > preview" page logged in as teacher
    And I set the following fields to these values:
      | behaviour | immediatefeedback |
    And I press "Save preview options and start again"
    And I set the field with xpath "//input[contains(@id, '1_answer')]" to "photosynthesis"
    And I click on "Medium (fairly sure)" "text"
    And I press "Check"
    Then I should see "Mastery (high confidence, right)"
    And I should not see "Your calibration"
