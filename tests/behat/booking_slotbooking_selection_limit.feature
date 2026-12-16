@mod @mod_booking @booking_slotbooking
Feature: A click beyond the slot selection limit replaces a single slot and never drops one of several

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                | idnumber |
      | teacher1 | Teacher   | 1        | teacher1@example.com | T1       |
      | student1 | Student   | 1        | student1@example.com | S1       |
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
  Scenario: Slotbooking with several slots: a click beyond the limit keeps the selection and shows a hint
    # Only tomorrow is bookable, so the calendar auto-opens on that day without a day click.
    Given the following "activities" exist:
      | activity | course | name            | intro           | bookingmanager | eventtype | Default view for booking options |
      | booking  | C1     | BookingSlotLim2 | Selection limit | teacher1       | Webinar   | All bookings                     |
    And the following "mod_booking > options" exist:
      | booking         | text               | course | description | optiontype | slot_enabled | slot_type | slot_booking_view_mode | slot_duration_minutes | slot_opening_time | slot_closing_time | slot_valid_from | slot_valid_until | slot_day_1 | slot_day_2 | slot_day_3 | slot_day_4 | slot_day_5 | slot_day_6 | slot_day_7 | slot_max_participants_per_slot | slot_max_slots_per_user |
      | BookingSlotLim2 | Limit of two slots | C1     | Limit test  | 2          | 1            | fixed     | calendar               | 30                    | 09:00             | 11:00             | ## tomorrow ##  | ## tomorrow ##   | 1          | 1          | 1          | 1          | 1          | 1          | 1          | 2                              | 2                       |
    Given I am on the "BookingSlotLim2" Activity page logged in as student1
    When I click on "Book now" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I wait until the page is ready
    And I click on "09:00 - 09:30" "text" in the ".booking-slot-fixed-editor" "css_element"
    And I click on "09:30 - 10:00" "text" in the ".booking-slot-fixed-editor" "css_element"
    Then I should see "2 of 2 selected" in the ".booking-slot-selection-summary" "css_element"
    And "[data-region='slot-selection-limit-hint']" "css_element" should not exist
    ## The third slot is beyond the limit: both chosen slots stay, the hint appears.
    When I click on "10:00 - 10:30" "text" in the ".booking-slot-fixed-editor" "css_element"
    Then "[data-region='slot-selection-limit-hint']" "css_element" should exist
    And I should see "2 of 2 selected" in the ".booking-slot-selection-summary" "css_element"
    And ".booking-slot-selection-summary-row:nth-child(2)" "css_element" should exist
    And ".booking-slot-selection-summary-row:nth-child(3)" "css_element" should not exist
    ## Deselecting a slot makes room, so the hint goes away.
    When I click on "09:30 - 10:00" "text" in the ".booking-slot-fixed-editor" "css_element"
    Then "[data-region='slot-selection-limit-hint']" "css_element" should not exist
    And I should see "1 of 2 selected" in the ".booking-slot-selection-summary" "css_element"

  @javascript
  Scenario: Slotbooking with one slot: moving the booking takes the clicked slot without deselecting first
    Given the following "activities" exist:
      | activity | course | name            | intro           | bookingmanager | eventtype | Default view for booking options |
      | booking  | C1     | BookingSlotLim1 | Selection limit | teacher1       | Webinar   | All bookings                     |
    And the following "mod_booking > options" exist:
      | booking         | text              | course | description | optiontype | slot_enabled | slot_type | slot_booking_view_mode | slot_duration_minutes | slot_opening_time | slot_closing_time | slot_valid_from | slot_valid_until | slot_day_1 | slot_day_2 | slot_day_3 | slot_day_4 | slot_day_5 | slot_day_6 | slot_day_7 | slot_max_participants_per_slot | slot_max_slots_per_user | slot_allow_self_rebooking |
      | BookingSlotLim1 | Limit of one slot | C1     | Limit test  | 2          | 1            | fixed     | calendar               | 30                    | 09:00             | 11:00             | ## tomorrow ##  | ## tomorrow ##   | 1          | 1          | 1          | 1          | 1          | 1          | 1          | 2                              | 1                       | 1                         |
    Given I am on the "BookingSlotLim1" Activity page logged in as student1
    When I click on "Book now" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I wait until the page is ready
    And I click on "09:00 - 09:30" "text" in the ".booking-slot-fixed-editor" "css_element"
    And I click on "Book" "link" in the ".modal.show .prepage-booking-footer" "css_element"
    Then I should see "Thank you! You have successfully booked" in the ".modal-dialog.modal-xl .condition-confirmation" "css_element"
    ## Open the move dialog: the booked slot is preselected and fills the limit of one.
    Given I am on the "BookingSlotLim1" Activity page
    When I click on "Move" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I wait until the page is ready
    ## The slots are addressed by their state, not by their time, so the scenario does not depend
    ## on the timezone the dialog renders in.
    Then "[data-region='slotupdate-form'] .booking-slot--current.booking-slot--selected" "css_element" should exist
    ## Clicking another slot replaces the selection - no hint, no deselecting first.
    When I click on "[data-region='slotupdate-form'] .booking-slot--available" "css_element"
    Then "[data-region='slotupdate-form'] .booking-slot--selected:not(.booking-slot--current)" "css_element" should exist
    And "[data-region='slotupdate-form'] .booking-slot--current.booking-slot--selected" "css_element" should not exist
    And "[data-region='slot-selection-limit-hint']" "css_element" should not exist
    When I click on "Update my booking" "button"
    And I click on "Confirm update" "button"
    And I wait until the page is ready
    Then "[data-action='slotupdate-close']" "css_element" should exist
