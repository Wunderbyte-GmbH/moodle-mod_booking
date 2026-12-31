@mod @mod_booking @booking_pricecategories_capability
Feature: Managers without site administration rights can manage price categories.
  The price categories page and form are bound to mod/booking:managepricecategories,
  not to moodle/site:config (users without the capability: see tests/capabilities/pricecategories_capability_test.php).

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Manager   | 1        | manager1@example.com |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |
    And the following "mod_booking > pricecategories" exist:
      | ordernum | identifier | name  | defaultvalue | disabled | pricecatsortorder |
      | 1        | default    | Price | 50           | 0        | 1                 |
    And I clean booking cache

  @javascript
  Scenario: Booking price categories: a site manager edits and adds price categories
    Given I log in as "manager1"
    When I visit "/mod/booking/pricecategories.php"
    And I set the field "pricecategoryname[0]" to "Normal price"
    And I press "Add price category"
    And I set the field "pricecategoryidentifier[1]" to "member"
    And I set the field "pricecategoryname[1]" to "Member"
    And I set the field "defaultvalue[1]" to "30"
    And I set the field "pricecatsortorder[1]" to "2"
    And I press "Save changes"
    And I reload the page
    Then the field "pricecategoryname[0]" matches value "Normal price"
    And the field "pricecategoryidentifier[1]" matches value "member"
    And the field "pricecategoryname[1]" matches value "Member"
    And the field "defaultvalue[1]" matches value "30"
