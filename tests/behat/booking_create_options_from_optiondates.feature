@mod @mod_booking @booking_create_options_from_optiondates
Feature: Split a booking option into one booking option per date
  As an admin
  I want to create a booking option for each date of a booking option
  So that every date can be booked on its own

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                | idnumber |
      | student1 | Student   | 1        | student1@example.com | S1       |
    And the following "courses" exist:
      | fullname | shortname | category | enablecompletion |
      | Course 1 | C1        | 0        | 1                |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
    And I clean booking cache
    And the following "activities" exist:
      | activity | course | name       | intro                  | bookingmanager | eventtype |
      | booking  | C1     | My booking | My booking description | admin          | Webinar   |
    And the following "mod_booking > options" exist:
      | booking    | text         | course | description | importing | optiondateid_1 | daystonotify_1 | coursestarttime_1         | courseendtime_1                   | optiondateid_2 | daystonotify_2 | coursestarttime_2         | courseendtime_2                   | optiondateid_3 | daystonotify_3 | coursestarttime_3         | courseendtime_3                   |
      | My booking | Split option | C1     | Three dates | 1         | 0              | 0              | ## 2050-05-21 10:00:00 ## | ## 2050-05-21 11:00:00 ##         | 0              | 0              | ## 2050-05-22 10:00:00 ## | ## 2050-05-22 11:00:00 ##         | 0              | 0              | ## 2050-05-23 10:00:00 ## | ## 2050-05-23 11:00:00 ##         |
      | My booking | Another one  | C1     | One date    | 1         | 0              | 0              | ## 2050-06-21 10:00:00 ## | ## 2050-06-21 11:00:00 ##         |                |                |                           |                                   |                |                |                           |                                   |
    And the following "mod_booking > answers" exist:
      | booking    | option       | user     |
      | My booking | Split option | student1 |
    And I change viewport size to "1366x10000"

  @javascript
  Scenario: Booking option: ask first, then split the option into one option per date
    Given I am on the "My booking" Activity page logged in as admin
    ## The list is sorted by name: "Another one" comes first.
    And I should see "Another one" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "Split option" in the ".allbookingoptionstable_r2" "css_element"
    And ".allbookingoptionstable_r3" "css_element" should not exist
    ## An option with one date has no entry.
    When I click on "Settings" "icon" in the ".allbookingoptionstable_r1" "css_element"
    Then I should not see "For each option date create a new option" in the ".allbookingoptionstable_r1" "css_element"
    And I press the escape key
    ## Cancel changes nothing.
    And I click on "Settings" "icon" in the ".allbookingoptionstable_r2" "css_element"
    And I click on "For each option date create a new option" "link" in the ".allbookingoptionstable_r2" "css_element"
    And I should see "keeps its first date" in the ".modal-body" "css_element"
    And I should see "already has bookings (1," in the ".modal-body .alert-warning" "css_element"
    And I press "Cancel"
    And I should see "Split option" in the ".allbookingoptionstable_r2" "css_element"
    And ".allbookingoptionstable_r3" "css_element" should not exist
    ## Continue splits the option.
    And I click on "Settings" "icon" in the ".allbookingoptionstable_r2" "css_element"
    And I click on "For each option date create a new option" "link" in the ".allbookingoptionstable_r2" "css_element"
    And I press "Continue"
    And I should see "The booking option was split into 3 booking options."
    And I should see "Another one" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "Split option" in the ".allbookingoptionstable_r2" "css_element"
    And I should see "Split option" in the ".allbookingoptionstable_r3" "css_element"
    And I should see "Split option" in the ".allbookingoptionstable_r4" "css_element"
    And ".allbookingoptionstable_r5" "css_element" should not exist
