@mod @mod_booking @booking_manage_waiting_list
Feature: In a course add a booking option and manage its waiting list
  As an administrator or a teacher
  I need to manage waiting list and booked students of booking option

  Background:
    Given the following "custom profile fields" exist:
      | datatype | shortname     | name         |
      | text     | userpricecat  | userpricecat |
    And I clean booking cache
    And the following "mod_booking > pricecategories" exist:
      | ordernum | identifier | name  | defaultvalue | disabled | pricecatsortorder |
      | 1        | default    | Price | 55           | 0        | 1                 |
      | 2        | discount1  | Disc1 | 44           | 0        | 2                 |
    And the following "users" exist:
      | username | firstname | lastname | email                | idnumber | profile_field_userpricecat |
      | teacher1 | Teacher   | 1        | teacher1@example.com | T1       |                            |
      | admin1   | Admin     | 1        | admin1@example.com   | A1       |                            |
      | student1 | Student   | 1        | student1@example.com | S1       |                            |
      | student2 | Student   | 2        | student2@example.com | S2       |                            |
      | student3 | Student   | 3        | student3@example.com | S3       | discount1                  |
      | student4 | Student   | 4        | student4@example.com | S4       |                            |
      | student5 | Student   | 5        | student5@example.com | S5       |                            |
    And the following "courses" exist:
      | fullname | shortname | category | enablecompletion |
      | Course 1 | C1        | 0        | 1                |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | teacher1 | C1     | manager        |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
      | student4 | C1     | student        |
      | student5 | C1     | student        |
    And the following "core_payment > payment accounts" exist:
      | name           |
      | Account1       |
    And the following "local_shopping_cart > payment gateways" exist:
      | account  | gateway | enabled | config                                                                                |
      | Account1 | paypal  | 1       | {"brandname":"Test paypal","clientid":"Test","secret":"Test","environment":"sandbox"} |
    And the following "local_shopping_cart > plugin setup" exist:
      | account  | cancelationfee |
      | Account1 | 0              |
    And the following "local_shopping_cart > user credits" exist:
      | user     | credit | currency |
      | student2 | 150    | EUR      |
      | student3 | 200    | EUR      |
    ## The waiting list assertions below rely on the email column, so it has to be part
    ## of responsesfields (the tracker tables take their columns from that setting).
    And the following "activities" exist:
      | activity | course | name       | intro                  | bookingmanager | eventtype | cancancelbook | cancelrelativedate | responsesfields                                                                                          |
      | booking  | C1     | My booking | My booking description | teacher1       | Webinar   | 1             | 2                  | completed,status,rating,numrec,fullname,email,timecreated,institution,waitinglist,city,department,notes |
    And I change viewport size to "1366x10000"

  @javascript
  Scenario: Booking option: reorder waiting list and waitinglistshowplaceonwaitinglist setings
    Given the following "mod_booking > options" exist:
      | booking    | text                 | course | description  | importing | teachersforoption | maxanswers | maxoverbooking | datesmarker | optiondateid_0 | daystonotify_0 | coursestarttime_0 | courseendtime_0 | waitforconfirmation | confirmationtrainerenabled |
      | My booking | Option: waiting list | C1     | Waiting list | 1         | teacher1          | 5          | 5              | 1           | 0              | 0              | ## tomorrow ##    | ## +2 days ##   | 1                   | 1                          |
    And the following config values are set as admin:
      | config                            | value | plugin  |
      | waitinglistshowplaceonwaitinglist |       | booking |
    And I am on the "My booking" Activity page logged in as teacher1
    And I click on "Settings" "icon" in the ".allbookingoptionstable_r1" "css_element"
    And I click on "Book other users" "link" in the ".allbookingoptionstable_r1" "css_element"
    And I click on "Student 1 (student1@example.com)" "text"
    And I click on "Student 2 (student2@example.com)" "text"
    And I click on "Student 3 (student3@example.com)" "text"
    When I click on "Add" "button"
    ## Book 2 students
    And I click on "[data-bs-target='#accordion-item-waitinglist']" "css_element"
    And I click on ".confirmbooking-username-student1 i" "css_element"
    And I click on "Book" "button" in the ".modal-footer" "css_element"
    And I click on "[data-bs-target='#accordion-item-waitinglist']" "css_element"
    And I click on ".confirmbooking-username-student2 i" "css_element"
    And I click on "Book" "button" in the ".modal-footer" "css_element"
    Then I should see "Student 1 (student1@example.com)" in the ".userselector #removeselect" "css_element"
    And I should see "Student 2 (student2@example.com)" in the ".userselector #removeselect" "css_element"
    ## Add 2 more students
    And I click on "Student 4 (student4@example.com)" "text"
    And I click on "Student 5 (student5@example.com)" "text"
    When I click on "Add" "button"
    ## Verify location
    And I click on "[data-bs-target='#accordion-item-waitinglist']" "css_element"
    And I should see "student3@example.com" in the "//tr[contains(@id, 'waitinglist') and contains(@id, '_r1')]" "xpath_element"
    And I should see "student4@example.com" in the "//tr[contains(@id, 'waitinglist') and contains(@id, '_r2')]" "xpath_element"
    ## Resort rows
    And "//tr[contains(@id, '_r2')]//span[@data-drag-type='move']" "xpath_element" should not exist
    And the following config values are set as admin:
      | config                            | value | plugin  |
      | waitinglistshowplaceonwaitinglist | 1     | booking |
    ## Force cache clean-up because of change settings "on the fly"
    And I clean booking cache
    And I reload the page
    And I click on "[data-bs-target='#accordion-item-waitinglist']" "css_element"
    And I drag "tr[id^='waitinglist'][id$='r2'] span[data-drag-type='move']" "css_element" and I drop it in "tr[id^='waitinglist'][id$='r1'] span[data-drag-type='move']" "css_element"
    And I should see "student4@example.com" in the "tr[id^='waitinglist'][id$='r1'] td.columnclass.email" "css_element"

  @javascript @accessibility
  Scenario: Booking option: waiting list with prices when waitinglistshowplaceonwaitinglist is not set
    Given the following config values are set as admin:
      | config                            | value        | plugin  |
      | pricecategoryfield                | userpricecat | booking |
      | waitinglistshowplaceonwaitinglist |              | booking |
    And the following "mod_booking > options" exist:
      | booking    | text                    | course | description  | importing | teachersforoption | useprice | maxanswers | maxoverbooking | datesmarker | optiondateid_0 | daystonotify_0 | coursestarttime_0 | courseendtime_0 | waitforconfirmation | confirmationtrainerenabled |
      | My booking | Waiting_list_with_price | C1     | Waiting list | 1         | teacher1          | 1        | 2          | 3              | 1           | 0              | 0              | ## tomorrow ##    | ## +2 days ##   | 1                   | 1                          |
    And the following "mod_booking > answers" exist:
      | booking    | option                  | user     |
      | My booking | Waiting_list_with_price | student1 |
      | My booking | Waiting_list_with_price | student2 |
    And I am on the "My booking" Activity page logged in as student3
    And I should see "44.00 EUR" in the ".allbookingoptionstable_r1" "css_element"
    ## Validate accessibility of booking options table before booking
    And the page should meet accessibility standards
    And I click on "Book it - on waitinglist" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I click on "Click again to confirm booking on waitinglist" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "Wait for confirmation" in the ".allbookingoptionstable_r1" "css_element"
    ## Validate accessibility of booking options table before booking
    And the page should meet accessibility standards
    And I am on the "My booking" Activity page logged in as student4
    And I should see "55.00 EUR" in the ".allbookingoptionstable_r1" "css_element"
    And I click on "Book it - on waitinglist" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I click on "Click again to confirm booking on waitinglist" "text" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "Wait for confirmation" in the ".allbookingoptionstable_r1" "css_element"
    When I am on the "My booking" Activity page logged in as teacher1
    And I click on "Settings" "icon" in the ".allbookingoptionstable_r1" "css_element"
    And I click on "Book other users" "link" in the ".allbookingoptionstable_r1" "css_element"
    ## Confirm all 4 students' bookings
    And I click on "[data-bs-target='#accordion-item-waitinglist']" "css_element"
    ## All listed below delays are critical for the test to pass at GitHub!
    ## Order of confirmation 1->4 is important - so "confirmbooking" element is always "1"!
    And I wait until the page is ready
    And I click on the element with the number "1" with the dynamic identifier "waitinglist" and action "confirmbooking"
    And I wait until the page is ready
    And I click on "Book" "button" in the ".modal-footer" "css_element"
    And I wait until the page is ready
    And I click on "[data-bs-target='#accordion-item-waitinglist']" "css_element"
    And I wait until the page is ready
    And I click on the element with the number "1" with the dynamic identifier "waitinglist" and action "confirmbooking"
    And I wait until the page is ready
    And I click on "Book" "button" in the ".modal-footer" "css_element"
    And I wait until the page is ready
    And I click on "[data-bs-target='#accordion-item-waitinglist']" "css_element"
    And I wait until the page is ready
    And I click on the element with the number "1" with the dynamic identifier "waitinglist" and action "confirmbooking"
    And I wait until the page is ready
    And I click on "Book" "button" in the ".modal-footer" "css_element"
    And I wait until the page is ready
    And I click on "[data-bs-target='#accordion-item-waitinglist']" "css_element"
    And I wait until the page is ready
    And I click on the element with the number "1" with the dynamic identifier "waitinglist" and action "confirmbooking"
    And I wait until the page is ready
    ## All listed above delays are critical for the test to pass at GitHub!
    And I click on "Book" "button" in the ".modal-footer" "css_element"
    And I log out
    ## Add booking options to cart for students 1 and 2
    And I am on the "My booking" Activity page logged in as student1
    And I click on "Add to cart" "text" in the ".allbookingoptionstable_r1 .booknow" "css_element"
    ## Validate accessibility of booking options table before booking (disabled due to violations in Moodle 4.5 core)
    ## And the page should meet accessibility standards
    And I am on the "My booking" Activity page logged in as student2
    And I click on "Add to cart" "text" in the ".allbookingoptionstable_r1 .booknow" "css_element"
    And I log out
    ## Admin confirms purchase of booking option by students 1 and 2
    And I log in as "admin"
    And I visit "/local/shopping_cart/cashier.php"
    And I set the field "Select a user..." to "student1"
    And I click on "Continue" "button"
    And I should see "Waiting_list_with_price" in the "#shopping_cart-cashiers-cart" "css_element"
    And I click on "Proceed to checkout" "text" in the ".card-body" "css_element"
    And I click on "Confirm cash payment" "text" in the ".card-body" "css_element"
    And I click on "Next customer" "text"
    And I set the field "Select a user..." to "student2"
    And I click on "Continue" "button"
    And I should see "Waiting_list_with_price" in the "#shopping_cart-cashiers-cart" "css_element"
    And I click on "Proceed to checkout" "text" in the ".card-body" "css_element"
    And I click on "Confirm cash payment" "text" in the ".card-body" "css_element"
    And I log out
    ## Validate waiting list for student 3
    And I am on the "My booking" Activity page logged in as student3
    And I should see "You are on the waiting list" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "(Waiting list: 2/3)" in the ".allbookingoptionstable_r1" "css_element"
    ## Validate accessibility of booking options table before booking
    And the page should meet accessibility standards
    And I log out
    ## Cancel booking for student 2
    Then I am on the "My booking" Activity page logged in as teacher1
    And I click on "Settings" "icon" in the ".allbookingoptionstable_r1" "css_element"
    And I click on "Book other users" "link" in the ".allbookingoptionstable_r1" "css_element"
    And I click on "Student 2 (student2@example.com)" "text"
    And I click on "Remove" "button"
    ## Cancel waiting list for student 4
    And I click on "[data-bs-target='#accordion-item-waitinglist']" "css_element"
    And I should see "student3@example.com" in the "tr[id^='waitinglist'][id$='r1'] td.columnclass.email" "css_element"
    And I should see "student4@example.com" in the "tr[id^='waitinglist'][id$='r2'] td.columnclass.email" "css_element"
    And I click on "tr[id^='waitinglist'][id$='r2'] [data-methodname='unconfirmbooking']" "css_element"
    And I click on "Delete" "button" in the ".modal-footer" "css_element"
    And I log out
    ## Validate availability and buy option as student 3
    And I am on the "My booking" Activity page logged in as student3
    And I click on "Add to cart" "text" in the ".allbookingoptionstable_r1 .booknow" "css_element"
    ## Validate accessibility of booking options table before booking (disabled due to violations in Moodle 4.5 core)
    ##And the page should meet accessibility standards
    And I visit "/local/shopping_cart/checkout.php"
    And I should see "Waiting_list_with_price" in the ".shopping-cart-checkout-items-container" "css_element"
    ## Validate accessibility of booking options table before booking
    ##And the page should meet accessibility standards
    And I should see "44.00 EUR" in the ".shopping-cart-checkout-items-container" "css_element"
    And I should see "44.00 EUR" in the ".sc_price_label .sc_initialtotal" "css_element"
    And I should see "Use credit: 200.00 EUR" in the ".sc_price_label .sc_credit" "css_element"
    And I should see "44.00 EUR" in the ".sc_price_label .sc_deductible" "css_element"
    And I should see "156.00 EUR" in the ".sc_price_label .sc_remainingcredit" "css_element"
    And I should see "0 EUR" in the ".sc_totalprice" "css_element"
    And I press "Checkout"
    ## Validate accessibility of booking options table before booking
    And the page should meet accessibility standards
    And I press "Confirm"
    And I should see "Payment successful!"
    ## Validate accessibility of booking options table before booking
    And the page should meet accessibility standards
    And I log out
    ## Validate that student 4 still on waiting list with only cancellation possible
    And I am on the "My booking" Activity page logged in as student4
    And I should see "Wait for confirmation" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "Undo my booking" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "(Waiting list: 1/3)" in the ".allbookingoptionstable_r1" "css_element"

  @javascript @accessibility
  Scenario: Booking option: reconfiguration of waiting list
    Given the following "mod_booking > options" exist:
      | booking    | text                 | course | description  | importing | teachersforoption | maxanswers | maxoverbooking | datesmarker | optiondateid_0 | daystonotify_0 | coursestarttime_0 | courseendtime_0 |
      | My booking | Option: waiting list | C1     | Waiting list | 1         | teacher1          | 2          | 2              | 1           | 0              | 0              | ## tomorrow ##    | ## +2 days ##   |
    And the following "mod_booking > answers" exist:
      | booking    | option               | user     |
      | My booking | Option: waiting list | student1 |
      | My booking | Option: waiting list | student2 |
      | My booking | Option: waiting list | student3 |
      | My booking | Option: waiting list | student4 |
    And I am on the "My booking" Activity page logged in as teacher1
    And I click on "Settings" "icon" in the ".allbookingoptionstable_r1" "css_element"
    And I click on "Book other users" "link" in the ".allbookingoptionstable_r1" "css_element"
    ## 2 students are on waitinglist
    And I click on "[data-bs-target='#accordion-item-waitinglist']" "css_element"
    And I should see "student3@example.com" in the "#accordion-item-waitinglist" "css_element"
    And I should see "student4@example.com" in the "#accordion-item-waitinglist" "css_element"
    ## Adjust option settings
    And I am on the "My booking" Activity page
    And I click on "Edit booking option" "icon" in the ".allbookingoptionstable_r1" "css_element"
    And I set the field "Max. number of participants" to "4"
    And I click on "Save" "button"
    And I should see "4" in the ".allbookingoptionstable_r1 .col-ap-availableplaces" "css_element"
    And I should see "Waiting list: 0/2" in the ".allbookingoptionstable_r1 .col-ap-waitingplacesavailable" "css_element"
    And I log out
    ## Validate that student5 could book on waiting list
    And I am on the "My booking" Activity page logged in as student5
    And I should see "Book it - on waitinglist" in the ".allbookingoptionstable_r1" "css_element"
    And I log out
    ## Unlimited waitinglist with free place available now
    ## Check for https://github.com/Wunderbyte-GmbH/moodle-mod_booking/commit/ce9b9fc96bb094a4ff248437bd3914da31499e1e
    And I am on the "My booking" Activity page logged in as teacher1
    And I click on "Edit booking option" "icon" in the ".allbookingoptionstable_r1" "css_element"
    And I set the field "Max. number of participants" to "5"
    And I set the field "Max. number of places on waiting list" to "-1"
    And I click on "Save" "button"
    And I should see "5" in the ".allbookingoptionstable_r1 .col-ap-availableplaces" "css_element"
    And I should see "(Waiting list: 0/Unlimited)" in the ".allbookingoptionstable_r1" "css_element"
    ## Validate that student5 could book now
    And I am on the "My booking" Activity page logged in as student5
    And I should see "Book now" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "(Waiting list: 0/Unlimited)" in the ".allbookingoptionstable_r1" "css_element"
    And I log out

  @javascript
  Scenario: Booking option: reconfiguration of forced waiting list
    Given the following "mod_booking > options" exist:
      | booking    | text                | course | description  | importing | teachersforoption | maxanswers | maxoverbooking | datesmarker | optiondateid_0 | daystonotify_0 | coursestarttime_0 | courseendtime_0 | waitforconfirmation |
      | My booking | Forced waiting list | C1     | Waiting list | 1         | teacher1          | 2          | 4              | 1           | 0              | 0              | ## tomorrow ##    | ## +2 days ##   | 1                   |
    And the following "mod_booking > answers" exist:
      | booking    | option              | user     |
      | My booking | Forced waiting list | student1 |
      | My booking | Forced waiting list | student2 |
      | My booking | Forced waiting list | student3 |
      | My booking | Forced waiting list | student4 |
    And I am on the "My booking" Activity page logged in as teacher1
    And I click on "Settings" "icon" in the ".allbookingoptionstable_r1" "css_element"
    And I click on "Book other users" "link" in the ".allbookingoptionstable_r1" "css_element"
    ## 2 students are on waitinglist
    And I click on "[data-bs-target='#accordion-item-waitinglist']" "css_element"
    And I should see "student1@example.com" in the "#accordion-item-waitinglist" "css_element"
    And I should see "student4@example.com" in the "#accordion-item-waitinglist" "css_element"
    ## Adjust option settings
    And I am on the "My booking" Activity page
    And I should see "Waiting list: 4/4" in the ".allbookingoptionstable_r1 .col-ap-waitingplacesavailable" "css_element"
    And I click on "Edit booking option" "icon" in the ".allbookingoptionstable_r1" "css_element"
    And I set the field "Max. number of participants" to "4"
    And I click on "Save" "button"
    And I should see "0" in the ".allbookingoptionstable_r1 .col-ap-availableplaces" "css_element"
    And I should see "Waiting list: 4/4" in the ".allbookingoptionstable_r1 .col-ap-waitingplacesavailable" "css_element"

  @javascript
  Scenario: Booking option: waiting list after full pass-through only visible when booking is opened for notified users
    Given the following "mod_booking > options" exist:
      | booking    | text                | course | description  | importing | teachersforoption | maxanswers | maxoverbooking | datesmarker | optiondateid_0 | daystonotify_0 | coursestarttime_0 | courseendtime_0 |
      | My booking | Option: recycling   | C1     | Waiting list | 1         | teacher1          | 2          | 2              | 1           | 0              | 0              | ## tomorrow ##    | ## +2 days ##   |
    And I am on the "My booking" Activity page logged in as admin
    And I click on "Edit booking option" "icon" in the ".allbookingoptionstable_r1" "css_element"
    And I expand all fieldsets
    ## No confirmation at all: notified users cannot be opened, so the setting has no effect.
    When I set the field "Book after confirmation" to "No restriction"
    Then "Waiting list after full pass-through" "field" should not be visible
    ## Confirmation required, but notifications do not open the booking.
    And I set the field "Book after confirmation" to "Confirmation only for waitinglist"
    And I set the field "Open booking for notified user?" to "Notifications have no effects on confirmations"
    And "Waiting list after full pass-through" "field" should not be visible
    ## Waiting list progression is active (values 1 and 2 behave the same).
    And I set the field "Open booking for notified user?" to "Yes, for all notified users"
    And "Waiting list after full pass-through" "field" should be visible
    And I set the field "Open booking for notified user?" to "Yes, confirmation only for one user at a time"
    And "Waiting list after full pass-through" "field" should be visible

  @javascript @accessibility @booking_report2_tracker
  Scenario: Booking option: validate waiting list labels
    Given the following config values are set as admin:
      | config                            | value | plugin  |
      | bookingplacesinfotexts            | 2     | booking |
      | waitinglistinfotexts              | 2     | booking |
      | waitinglistshowplaceonwaitinglist |       | booking |
    And the following "mod_booking > options" exist:
      | booking    | text                   | course | description  | importing | teachersforoption | maxanswers | maxoverbooking | datesmarker | optiondateid_0 | daystonotify_0 | coursestarttime_0 | courseendtime_0 |
      | My booking | Unlimited WL, full     | C1     | Waiting list | 1         | teacher1          | 2          | -1             | 1           | 0              | 0              | ## tomorrow ##    | ## +2 days ##   |
      | My booking | Unlimited WL, not full | C1     | Waiting list | 1         | teacher1          | 2          | -1             | 1           | 0              | 0              | ## tomorrow ##    | ## +2 days ##   |
      | My booking | Limited WL, full       | C1     | Waiting list | 1         | teacher1          | 2          | 4              | 1           | 0              | 0              | ## tomorrow ##    | ## +2 days ##   |
      | My booking | Limited WL, not full   | C1     | Waiting list | 1         | teacher1          | 2          | 4              | 1           | 0              | 0              | ## tomorrow ##    | ## +2 days ##   |
    And the following "mod_booking > answers" exist:
      | booking    | option                 | user     |
      | My booking | Unlimited WL, full     | student1 |
      | My booking | Unlimited WL, full     | student2 |
      | My booking | Unlimited WL, full     | student3 |
      | My booking | Unlimited WL, not full | student1 |
      | My booking | Limited WL, full       | student1 |
      | My booking | Limited WL, full       | student2 |
      | My booking | Limited WL, full       | student3 |
      | My booking | Limited WL, not full   | student1 |
    And I am on the "My booking" Activity page logged in as student4
    And I should see "Limited WL, full" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "Fully booked" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "(3 places left on the waiting list)" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "Book it - on waitinglist" in the ".allbookingoptionstable_r1" "css_element"
    And I should see "Limited WL, not full" in the ".allbookingoptionstable_r2" "css_element"
    And I should see "1 place left" in the ".allbookingoptionstable_r2" "css_element"
    And I should see "(4 places left on the waiting list)" in the ".allbookingoptionstable_r2" "css_element"
    And I should see "Book now" in the ".allbookingoptionstable_r2" "css_element"
    And I should see "Unlimited WL, full" in the ".allbookingoptionstable_r3" "css_element"
    And I should see "Fully booked" in the ".allbookingoptionstable_r3" "css_element"
    And I should see "(Unlimited places left on the waiting list)" in the ".allbookingoptionstable_r3" "css_element"
    And I should see "Book it - on waitinglist" in the ".allbookingoptionstable_r3" "css_element"
    And I should see "Unlimited WL, not full" in the ".allbookingoptionstable_r4" "css_element"
    And I should see "1 place left" in the ".allbookingoptionstable_r4" "css_element"
    And I should see "(Unlimited places left on the waiting list)" in the ".allbookingoptionstable_r4" "css_element"
    And I should see "Book now" in the ".allbookingoptionstable_r4" "css_element"
    And I log out
    ## ==================================================
    ## Validate report2_tracker page for waiting list bookings
    And I log in as "admin"
    And I visit "/mod/booking/report2.php"
    And I should see "Bookings" in the "#accordion-heading-bookedusers" "css_element"
    And I should see "4 of 4 records found" in the ".wunderbyteTableClass.booked_system_0" "css_element"
    ## Rows are matched by content because rows created within the same second
    ## have no deterministic order across the supported databases.
    And I should see "1/2" in the "//tr[starts-with(@id, 'booked_system_0_r') and contains(., 'Limited WL, not full') and not(contains(., 'Unlimited'))]" "xpath_element"
    And I should see "2/2" in the "//tr[starts-with(@id, 'booked_system_0_r') and contains(., 'Limited WL, full') and not(contains(., 'Unlimited'))]" "xpath_element"
    And I should see "1/2" in the "//tr[starts-with(@id, 'booked_system_0_r') and contains(., 'Unlimited WL, not full')]" "xpath_element"
    And I should see "2/2" in the "//tr[starts-with(@id, 'booked_system_0_r') and contains(., 'Unlimited WL, full')]" "xpath_element"
    ## Validate bookings on waitinglist
    And I click on "Waiting list" "text" in the "#accordion-heading-waitinglist" "css_element"
    And I should see "2 of 2 records found" in the ".wunderbyteTableClass.waitinglist_system_0" "css_element"
    And I should see "1/4" in the "//tr[starts-with(@id, 'waitinglist_system_0_r') and contains(., 'Limited WL, full') and not(contains(., 'Unlimited'))]" "xpath_element"
    And I should see "1/Unlimited" in the "//tr[starts-with(@id, 'waitinglist_system_0_r') and contains(., 'Unlimited WL, full')]" "xpath_element"
    ## Validate booking history for all booking options.
    ## Each history row is identified by its option and user, the expected status is asserted within that row.
    And I click on "Booking history" "text" in the "#accordion-heading-bookinghistory" "css_element"
    And I should see "0 - Booked" in the "//tr[starts-with(@id, 'bookinghistorytable_system_0_r') and contains(., 'Unlimited WL, full') and contains(., 'student1@example.com')]" "xpath_element"
    And I should see "0 - Booked" in the "//tr[starts-with(@id, 'bookinghistorytable_system_0_r') and contains(., 'Unlimited WL, full') and contains(., 'student2@example.com')]" "xpath_element"
    And I should see "1 - Waiting list" in the "//tr[starts-with(@id, 'bookinghistorytable_system_0_r') and contains(., 'Unlimited WL, full') and contains(., 'student3@example.com')]" "xpath_element"
    And I should see "0 - Booked" in the "//tr[starts-with(@id, 'bookinghistorytable_system_0_r') and contains(., 'Unlimited WL, not full') and contains(., 'student1@example.com')]" "xpath_element"
    And I should see "0 - Booked" in the "//tr[starts-with(@id, 'bookinghistorytable_system_0_r') and contains(., 'Limited WL, full') and not(contains(., 'Unlimited')) and contains(., 'student1@example.com')]" "xpath_element"
    And I should see "0 - Booked" in the "//tr[starts-with(@id, 'bookinghistorytable_system_0_r') and contains(., 'Limited WL, full') and not(contains(., 'Unlimited')) and contains(., 'student2@example.com')]" "xpath_element"
    And I should see "1 - Waiting list" in the "//tr[starts-with(@id, 'bookinghistorytable_system_0_r') and contains(., 'Limited WL, full') and not(contains(., 'Unlimited')) and contains(., 'student3@example.com')]" "xpath_element"
    And I should see "0 - Booked" in the "//tr[starts-with(@id, 'bookinghistorytable_system_0_r') and contains(., 'Limited WL, not full') and not(contains(., 'Unlimited')) and contains(., 'student1@example.com')]" "xpath_element"
    # Validate accessibility of report2_tracker page
    And the page should meet accessibility standards

  @javascript
  Scenario: Booking option: add, edit and remove a note of a booked user on the old report page
    Given the following config values are set as admin:
      | config                 | value | plugin  |
      | bookingstrackerdefault | 0     | booking |
    And the following "mod_booking > options" exist:
      | booking    | text         | course | description | importing | teachersforoption | maxanswers | datesmarker | optiondateid_0 | daystonotify_0 | coursestarttime_0 | courseendtime_0 |
      | My booking | Option notes | C1     | Notes       | 1         | teacher1          | 5          | 1           | 0              | 0              | ## tomorrow ##    | ## +2 days ##   |
    And the following "mod_booking > answers" exist:
      | booking    | option       | user     |
      | My booking | Option notes | student1 |
    And I am logged in as "teacher1"
    When I visit the booking page "/mod/booking/report.php?id={cmid}&optionid={optionid}" for option "Option notes" in booking "My booking"
    ## A user without a note: the cell offers to add one.
    And I click on "Add note" "text" in the "[data-note='bookinganswer_note']" "css_element"
    And I set the field with xpath "//span[@data-note='bookinganswer_note']//textarea" to "First note"
    And I click on "Save" "button" in the "[data-note='bookinganswer_note']" "css_element"
    Then I should see "First note" in the ".bookingnote" "css_element"
    ## Editing starts with the existing note instead of an empty field.
    And I click on "First note" "text" in the "[data-note='bookinganswer_note']" "css_element"
    And the field with xpath "//span[@data-note='bookinganswer_note']//textarea" matches value "First note"
    And I set the field with xpath "//span[@data-note='bookinganswer_note']//textarea" to "First note, extended"
    And I click on "Cancel" "button" in the "[data-note='bookinganswer_note']" "css_element"
    And I should see "First note" in the ".bookingnote" "css_element"
    And I should not see "extended" in the "[data-note='bookinganswer_note']" "css_element"
    And I click on "First note" "text" in the "[data-note='bookinganswer_note']" "css_element"
    And I set the field with xpath "//span[@data-note='bookinganswer_note']//textarea" to "First note, extended"
    And I click on "Save" "button" in the "[data-note='bookinganswer_note']" "css_element"
    And I should see "First note, extended" in the ".bookingnote" "css_element"
    ## The note is stored and can be removed again; the cell stays editable without a reload.
    And I reload the page
    And I should see "First note, extended" in the ".bookingnote" "css_element"
    And I click on "First note, extended" "text" in the "[data-note='bookinganswer_note']" "css_element"
    And I set the field with xpath "//span[@data-note='bookinganswer_note']//textarea" to ""
    And I click on "Save" "button" in the "[data-note='bookinganswer_note']" "css_element"
    And I should see "Add note" in the "[data-note='bookinganswer_note']" "css_element"
    And I click on "Add note" "text" in the "[data-note='bookinganswer_note']" "css_element"
    And "//span[@data-note='bookinganswer_note']//textarea" "xpath_element" should exist
