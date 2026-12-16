@mod @mod_booking @booking_slotbooking
Feature: The dialog that moves a booked slot shows the slot times in the timezone of the user

  Background:
    ## The student lives in another timezone than the site, so the times the student reads differ
    ## from the opening times of the option - and from the timezone of the browser.
    Given the following "users" exist:
      | username | firstname | lastname | email                | idnumber | timezone   |
      | teacher1 | Teacher   | 1        | teacher1@example.com | T1       | 99         |
      | student1 | Student   | 1        | student1@example.com | S1       | Asia/Tokyo |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And I clean booking cache
    And I change viewport size to "1366x6000"

  @javascript
  Scenario: Slotbooking: the move dialog lists the same slot times as the booking dialog
    # Only tomorrow is bookable, so the calendar auto-opens on that day without a day click.
    Given the following "activities" exist:
      | activity | course | name          | intro         | bookingmanager | eventtype | Default view for booking options |
      | booking  | C1     | BookingMoveTz | Move timezone | teacher1       | Webinar   | All bookings                     |
    And the following "mod_booking > options" exist:
      | booking       | text              | course | description   | optiontype | slot_enabled | slot_type | slot_booking_view_mode | slot_duration_minutes | slot_opening_time | slot_closing_time | slot_valid_from | slot_valid_until | slot_day_1 | slot_day_2 | slot_day_3 | slot_day_4 | slot_day_5 | slot_day_6 | slot_day_7 | slot_max_participants_per_slot | slot_max_slots_per_user | slot_allow_self_rebooking |
      | BookingMoveTz | Slots in timezone | C1     | Timezone test | 2          | 1            | fixed     | calendar               | 30                    | 09:00             | 11:00             | ## tomorrow ##  | ## tomorrow ##   | 1          | 1          | 1          | 1          | 1          | 1          | 1          | 2                              | 1                       | 1                         |
    Given I am on the "BookingMoveTz" Activity page logged in as student1
    When I click on "Book now" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I wait until the page is ready
    ## 09:00 in the timezone of the site (Australia/Perth) is 10:00 in Tokyo.
    Then I should see "10:00 - 10:30" in the ".booking-slot-fixed-editor" "css_element"
    And I should see "11:30 - 12:00" in the ".booking-slot-fixed-editor" "css_element"
    When I click on "10:00 - 10:30" "text" in the ".booking-slot-fixed-editor" "css_element"
    And I click on "Book" "link" in the ".modal.show .prepage-booking-footer" "css_element"
    Then I should see "Thank you! You have successfully booked" in the ".modal-dialog.modal-xl .condition-confirmation" "css_element"
    Given I am on the "BookingMoveTz" Activity page
    When I click on "Move" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I wait until the page is ready
    ## Same four slots, same times as in the booking dialog.
    Then I should see "10:00 - 10:30" in the "[data-region='slotupdate-form'] .booking-slot--current" "css_element"
    And I should see "10:30 - 11:00" in the "[data-region='slotupdate-form'] .booking-slot-fixed-editor" "css_element"
    And I should see "11:30 - 12:00" in the "[data-region='slotupdate-form'] .booking-slot-fixed-editor" "css_element"
