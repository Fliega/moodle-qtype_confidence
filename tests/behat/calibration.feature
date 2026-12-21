@qtype @qtype_confidence @mod_quiz @accessibility
Feature: Review confidence answers and the calibration of a quiz
  As a teacher
  In order to find misconceptions that students do not notice
  I need to see how well confidence matched correctness

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Teacher   | One      |
      | student1 | Student   | One      |
      | student2 | Student   | Two      |
      | student3 | Student   | Three    |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype      | name           | template |
      | Test questions   | confidence | confidence-001 | text     |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And quiz "Quiz 1" contains the following questions:
      | question       | page |
      | confidence-001 | 1    |
    And user "student1" has attempted "Quiz 1" with responses:
      | slot | response                        |
      | 1    | photosynthesis [High (certain)] |
    And user "student2" has attempted "Quiz 1" with responses:
      | slot | response                     |
      | 1    | respiration [High (certain)] |
    And user "student3" has attempted "Quiz 1" with responses:
      | slot | response                        |
      | 1    | photosynthesis [Low (guessing)] |

  @javascript
  Scenario: Students see their calibration and a coaching tip in the review
    When I am on the "Quiz 1 > student2 > Attempt 1" "mod_quiz > Attempt review" page logged in as "student2"
    Then I should see "Blind spot (high confidence, wrong)"
    And I should see "Confidence: High (certain)"
    And I should see "Your calibration: Blind spot (high confidence, wrong)"
    And I should see "You were sure, but the answer was wrong."
    And the page should meet accessibility standards

  @javascript
  Scenario: Teachers open the calibration page from the course navigation
    When I am on the "Course 1" course page logged in as teacher1
    And I navigate to "Confidence calibration" in current page administration
    Then "Confidence calibration" "heading" should exist
    And I should see "Calibration groups"
    And I should see "Next recommended action"
    And I should see "33%" in the "[data-qconf-group='mastery']" "css_element"
    And I should see "33%" in the "[data-qconf-group='blindspot']" "css_element"
    And I should see "33%" in the "[data-qconf-group='hesitant']" "css_element"
    And I should see "0%" in the "[data-qconf-group='aware']" "css_element"
    And I should see "confidence-001" in the "qconf-report-table" "table"
    And the page should meet accessibility standards
    And I press "Refresh"
    And I should see "Updated"

  Scenario: Students do not get the calibration page
    When I am on the "Course 1" course page logged in as student1
    Then I should not see "Confidence calibration"
