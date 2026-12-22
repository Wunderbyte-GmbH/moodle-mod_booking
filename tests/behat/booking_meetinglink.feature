@mod @mod_booking @booking_meetinglink
Feature: Link to the online meeting of a date for users who are not enrolled in the course of the booking instance
  As a participant who booked through a shortcode on another page
  I need the link of my mail or calendar to tell me why it does not lead to the meeting
  So that I am not told that a course I never entered is unavailable

  ## The link in mails, iCal files and calendar events points to link.php. It redirects to the meeting
  ## from 15 minutes before the start until the end of the date. In every other case it explains why.
  ## The explanation used to ask for access to the course of the booking instance, so users who are
  ## not enrolled there saw the core message "This course is currently unavailable to students".

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | student1 | Student   | 1        | student1@example.com |
      | student2 | Student   | 2        | student2@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    ## The students are NOT enrolled in the course.
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | course | name          | intro         | bookingmanager | eventtype |
      | booking  | C1     | Online events | Online events | teacher1       | Webinar   |
    And the following "mod_booking > options" exist:
      | booking       | text           | course | description | maxanswers | optiondateid_0 | daystonotify_0 | coursestarttime_0 | courseendtime_0 |
      | Online events | Past webinar   | C1     | Past        | 5          | 0              | 0              | ## -2 days ##     | ## yesterday ## |
      | Online events | Future webinar | C1     | Future      | 5          | 0              | 0              | ## +2 days ##     | ## +3 days ##   |
    And the following "mod_booking > answers" exist:
      | booking       | option         | user     |
      | Online events | Past webinar   | student1 |
      | Online events | Future webinar | student1 |
    And I clean booking cache

  Scenario: Meeting link: a booked user who is not enrolled is told that the date has ended
    Given I log in as "student1"
    When I visit the booking page "/mod/booking/link.php?id={cmid}&action=join&optionid={optionid}&sessionid={optiondateid}" for option "Past webinar" in booking "Online events"
    Then I should see "Your event has ended."
    And I should not see "This course is currently unavailable to students"
    ## The button leads to the page of the option, which needs no access to the course either.
    And I press "Continue"
    And the url should match "/mod/booking/optionview\.php"
    And I should see "Past webinar"
    And I should not see "This course is currently unavailable to students"

  Scenario: Meeting link: a booked user who is not enrolled is told that the date has not started yet
    Given I log in as "student1"
    When I visit the booking page "/mod/booking/link.php?id={cmid}&action=join&optionid={optionid}&sessionid={optiondateid}" for option "Future webinar" in booking "Online events"
    Then I should see "Your event starts in"
    And I should see "from 15 minutes before the start"
    And I should not see "minutes minutes"
    And I should not see "This course is currently unavailable to students"

  ## Old links have no id of a date: the dates of the option count, and the page shows no error.
  Scenario: Meeting link: a user who is not booked is told so
    Given I log in as "student2"
    When I visit the booking page "/mod/booking/link.php?id={cmid}&action=join&optionid={optionid}" for option "Past webinar" in booking "Online events"
    Then I should see "You are not booked for this date."
    And I should not see "Your event has ended."
    And I should not see "This course is currently unavailable to students"
