@mod @mod_booking @booking_slotbooking
Feature: Slot booking option of type "userdefined" lets a student pick a free start/duration, enforces capacity and overlap, and supports paid checkout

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
      | teacher1 | C1     | manager        |
      | student1 | C1     | student        |
    And I clean booking cache
    And I change viewport size to "1366x6000"

  @javascript
  Scenario: Userdefined slotbooking: a student freely picks a start time within opening hours and books it
    # slot_custom_min_duration == slot_custom_max_duration leaves exactly one duration option, so the
    # duration <select> never needs touching - only the free-form start time does. Values are in
    # seconds (mform "duration" element). Restricting valid_from/until to "tomorrow" only means the
    # custom-day calendar always auto-opens directly on that day's editor, no day click needed.
    Given the following "activities" exist:
      | activity | course | name                | intro                   | bookingmanager | eventtype | Default view for booking options |
      | booking  | C1     | BookingUserdefBasic | Userdefined basic test  | teacher1       | Webinar   | All bookings                     |
    And the following "mod_booking > options" exist:
      | booking             | text                    | course | description | optiontype | slot_enabled | slot_type   | slot_opening_time | slot_closing_time | slot_valid_from | slot_valid_until | slot_day_1 | slot_day_2 | slot_day_3 | slot_day_4 | slot_day_5 | slot_day_6 | slot_day_7 | slot_custom_min_duration | slot_custom_max_duration | slot_custom_start_interval_minutes | slot_max_participants_per_slot | slot_max_slots_per_user |
      | BookingUserdefBasic | Userdefined basic option | C1    | Basic test  | 2          | 1            | userdefined | 09:00              | 17:00              | ## tomorrow ##   | ## tomorrow ##    | 1          | 1          | 1          | 1          | 1          | 1          | 1          | 2700                     | 2700                      | 15                                  | 5                               | 1                        |
    Given I am on the "BookingUserdefBasic" Activity page logged in as student1
    When I click on "Book now" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I wait until the page is ready
    And I set the slot start time field to "10:30"
    And I click on "Book" "link" in the ".modal.show .prepage-booking-footer" "css_element"
    Then I should see "Thank you! You have successfully booked" in the ".modal-dialog.modal-xl .condition-confirmation" "css_element"

  @javascript
  Scenario: Userdefined slotbooking: no start is preselected and Continue without a start asks for one
    Given the following "activities" exist:
      | activity | course | name                 | intro                     | bookingmanager | eventtype | Default view for booking options |
      | booking  | C1     | BookingUserdefNoPick | Userdefined no preselect  | teacher1       | Webinar   | All bookings                     |
    And the following "mod_booking > options" exist:
      | booking              | text                       | course | description    | optiontype | slot_enabled | slot_type   | slot_opening_time | slot_closing_time | slot_valid_from | slot_valid_until | slot_day_1 | slot_day_2 | slot_day_3 | slot_day_4 | slot_day_5 | slot_day_6 | slot_day_7 | slot_custom_min_duration | slot_custom_max_duration | slot_custom_start_interval_minutes | slot_max_participants_per_slot | slot_max_slots_per_user |
      | BookingUserdefNoPick | Userdefined no preselect   | C1     | No preselect   | 2          | 1            | userdefined | 09:00              | 17:00              | ## tomorrow ##   | ## tomorrow ##    | 1          | 1          | 1          | 1          | 1          | 1          | 1          | 3600                     | 3600                      | 30                                  | 1                               | 1                        |
    And I am on the "BookingUserdefNoPick" Activity page logged in as student1
    When I click on "Book now" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I wait until the page is ready
    Then ".booking-slot-selection" "css_element" should not be visible
    And I should see "Click or tap the timeline, or choose a start time." in the "[data-region='slot-custom-editor']" "css_element"
    # The booking bar (#1747) only books once a start is chosen.
    And I should see "Choose day, start and duration" in the ".booking-slot-bookbar" "css_element"
    When I set the slot start time field to "11:00"
    Then ".booking-slot-selection" "css_element" should be visible
    And I should not see "Click or tap the timeline, or choose a start time." in the "[data-region='slot-custom-editor']" "css_element"
    And I click on "Book" "link" in the ".modal.show .prepage-booking-footer" "css_element"
    And I should see "Thank you! You have successfully booked" in the ".modal-dialog.modal-xl .condition-confirmation" "css_element"

  @javascript
  Scenario: Userdefined slotbooking: a start time overlapping the student's own booking is rejected, and the view stays in place
    Given the following "activities" exist:
      | activity | course | name                  | intro                     | bookingmanager | eventtype | Default view for booking options |
      | booking  | C1     | BookingUserdefOverlap | Userdefined overlap test  | teacher1       | Webinar   | All bookings                     |
    And the following "mod_booking > options" exist:
      | booking               | text                      | course | description   | optiontype | slot_enabled | slot_type   | slot_opening_time | slot_closing_time | slot_valid_from | slot_valid_until | slot_day_1 | slot_day_2 | slot_day_3 | slot_day_4 | slot_day_5 | slot_day_6 | slot_day_7 | slot_custom_min_duration | slot_custom_max_duration | slot_custom_start_interval_minutes | slot_max_participants_per_slot | slot_max_slots_per_user |
      | BookingUserdefOverlap | Userdefined overlap option | C1    | Overlap test  | 2          | 1            | userdefined | 09:00              | 17:00              | ## tomorrow ##   | ## tomorrow ##    | 1          | 1          | 1          | 1          | 1          | 1          | 1          | 2700                     | 2700                      | 15                                  | 5                               | 2                        |
    Given I am on the "BookingUserdefOverlap" Activity page logged in as student1
    ## First booking: 09:00 - 09:45.
    When I click on "Book now" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I wait until the page is ready
    And I set the slot start time field to "09:00"
    And I click on "Book" "link" in the ".modal.show .prepage-booking-footer" "css_element"
    Then I should see "Thank you! You have successfully booked" in the ".modal-dialog.modal-xl .condition-confirmation" "css_element"
    And I follow "Close"
    ## Second attempt: 09:15 - 10:00 overlaps the 09:00 - 09:45 booking just made - must be rejected,
    ## and (regression guard) the calendar must stay on this same day/option instead of resetting.
    ## The booking bar already knows the user's own booking (max duration 45 min, so it cannot be
    ## extended either): it reports the overlap and keeps the "Book" button disabled.
    When I click on "Book now" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I wait until the page is ready
    And I set the slot start time field to "09:15"
    Then I should see "This overlaps your own booking." in the ".modal.show" "css_element"
    And the "aria-disabled" attribute of ".modal.show .prepage-booking-footer .continue-button" "css_element" should contain "true"
    And the slot start time field should be "09:15"

  @javascript
  Scenario: Userdefined slotbooking: max_slots_per_user rejects a second, different slot with a clear message
    Given the following "activities" exist:
      | activity | course | name              | intro                | bookingmanager | eventtype | Default view for booking options |
      | booking  | C1     | BookingUserdefMax | Userdefined max test  | teacher1       | Webinar   | All bookings                     |
    And the following "mod_booking > options" exist:
      | booking           | text                  | course | description | optiontype | slot_enabled | slot_type   | slot_opening_time | slot_closing_time | slot_valid_from | slot_valid_until | slot_day_1 | slot_day_2 | slot_day_3 | slot_day_4 | slot_day_5 | slot_day_6 | slot_day_7 | slot_custom_min_duration | slot_custom_max_duration | slot_custom_start_interval_minutes | slot_max_participants_per_slot | slot_max_slots_per_user |
      | BookingUserdefMax | Userdefined max option | C1     | Max test    | 2          | 1            | userdefined | 09:00              | 17:00              | ## tomorrow ##   | ## tomorrow ##    | 1          | 1          | 1          | 1          | 1          | 1          | 1          | 2700                     | 2700                      | 15                                  | 5                               | 1                        |
    Given I am on the "BookingUserdefMax" Activity page logged in as student1
    ## First (and, per max_slots_per_user=1, only allowed) booking: 09:00 - 09:45.
    When I click on "Book now" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I wait until the page is ready
    And I set the slot start time field to "09:00"
    And I click on "Book" "link" in the ".modal.show .prepage-booking-footer" "css_element"
    Then I should see "Thank you! You have successfully booked" in the ".modal-dialog.modal-xl .condition-confirmation" "css_element"
    And I follow "Close"
    ## With max_slots_per_user (1) used up, a second slot is not merely rejected on submit - the row
    ## no longer offers booking at all and locks to the booked state with the course "Start" link,
    ## exactly like every other slot type does (see booking_slotbooking.feature). The server-side
    ## rejection message itself stays covered by slotbooking_form::validation() in
    ## tests/form/condition/slotbooking_form_test.php.
    Then I should see "Start" in the ".allbookingoptionstable_r1" "css_element"
    And I should not see "Book now" in the ".allbookingoptionstable_r1" "css_element"

  @javascript
  Scenario: Userdefined slotbooking: a paid option leads to the shopping cart instead of an immediate confirmation
    Given the following "mod_booking > pricecategories" exist:
      | ordernum | identifier | name  | defaultvalue | disabled | pricecatsortorder |
      | 1        | default    | Price | 70           | 0        | 1                  |
    And the following "core_payment > payment accounts" exist:
      | name     |
      | Account1 |
    And the following "local_shopping_cart > payment gateways" exist:
      | account  | gateway | enabled | config                                                                                |
      | Account1 | paypal  | 1       | {"brandname":"Test paypal","clientid":"Test","secret":"Test","environment":"sandbox"} |
    And the following "local_shopping_cart > plugin setup" exist:
      | account  | cancelationfee |
      | Account1 | 0              |
    And the following "activities" exist:
      | activity | course | name                | intro                  | bookingmanager | eventtype | Default view for booking options |
      | booking  | C1     | BookingUserdefPrice | Userdefined price test | teacher1       | Webinar   | All bookings                     |
    And the following "mod_booking > options" exist:
      | booking             | text                     | course | description | optiontype | useprice | slot_enabled | slot_type   | slot_opening_time | slot_closing_time | slot_valid_from | slot_valid_until | slot_day_1 | slot_day_2 | slot_day_3 | slot_day_4 | slot_day_5 | slot_day_6 | slot_day_7 | slot_custom_min_duration | slot_custom_max_duration | slot_custom_start_interval_minutes | slot_max_participants_per_slot | slot_max_slots_per_user |
      | BookingUserdefPrice | Userdefined priced option | C1    | Price test  | 2          | 1        | 1            | userdefined | 09:00              | 17:00              | ## tomorrow ##   | ## tomorrow ##    | 1          | 1          | 1          | 1          | 1          | 1          | 1          | 2700                     | 2700                      | 15                                  | 5                               | 1                        |
    Given I am on the "BookingUserdefPrice" Activity page logged in as student1
    When I click on "Add to cart" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I wait until the page is ready
    And I set the slot start time field to "10:00"
    And I click on "Book" "link" in the ".modal.show .prepage-booking-footer" "css_element"
    Then I should see "Thank you! You have successfully put Userdefined priced option into the shopping cart." in the ".modal-dialog.modal-xl .modalMainContent" "css_element"
    When I click on "Proceed to checkout" "text" in the ".modal-dialog.modal-xl .modalFooter" "css_element"
    And I wait to be redirected
    Then I should see "Userdefined priced option" in the ".shopping-cart-checkout-items-container" "css_element"
    And I should see "70.00 EUR" in the ".shopping-cart-checkout-items-container" "css_element"
