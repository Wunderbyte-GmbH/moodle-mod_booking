@mod @mod_booking @booking_filter_region
Feature: The filter area of the booking option list is a named region
  In order to find the filters with a screen reader
  As a user
  I need a named filter region that is allowed inside the main content (MUSI-965, PDF 67)

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | student1 | Student   | 1        | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And I clean booking cache
    And the following "activities" exist:
      | activity | course | name       | intro                  | bookingmanager | eventtype |
      | booking  | C1     | My booking | My booking description | teacher1       | Webinar   |
    And the following "mod_booking > options" exist:
      | booking    | text          | course | description | optiondateid_0 | daystonotify_0 | coursestarttime_0 | courseendtime_0 |
      | My booking | Test option 1 | C1     | Option      | 0              | 0              | ## tomorrow ##    | ## +2 days ##   |

  @javascript
  Scenario: The filters of the booking option list are a named region, not an aside landmark
    When I am on the "My booking" Activity page logged in as student1
    Then I should see "Test option 1"
    And "aside.wunderbyte_table_components[role='region'][aria-label='Filters']" "css_element" should exist
    # An aside without a role is a complementary landmark, which must not be inside the main landmark.
    And "//*[@role='main']//aside[not(@role)]" "xpath_element" should not exist
