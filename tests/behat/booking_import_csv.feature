@mod @mod_booking @booking_import_csv @_file_upload
Feature: Import booking options from a CSV file
  As a teacher
  I need to preview and import a CSV file with booking options
  So that I can create many booking options at once.

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | teacher1 | C1     | manager        |
    And I clean booking cache
    And the following "activities" exist:
      | activity | course | name       | intro                  | bookingmanager | eventtype | Default view for booking options |
      | booking  | C1     | My booking | My booking description | teacher1       | Webinar   | All bookings                     |
    And I change viewport size to "1366x10000"

  @javascript
  Scenario: Preview a CSV file and import it
    Given I am on the "My booking" Activity page logged in as teacher1
    And I navigate to "Import CSV with booking options" in current page administration
    And I upload "mod/booking/tests/fixtures/options_import_chunks.csv" file to "CSV Importer" filemanager
    ## The button with the label "Save" shows the preview, nothing is saved yet.
    When I press "Save"
    Then I should see "Import preview"
    And I should see "Rows to be imported (2)"
    And I should see "Imported tennis" in the ".csv-import-preview" "css_element"
    And I should see "Rows to be skipped (1)"
    ## The form has a hidden button with the same label, so the visible one is addressed by its container.
    And I click on "Upload" "button" in the "#mbo_csv_preview_actions" "css_element"
    And I should see "Import was successful. 2 record(s) treated."
    And I should see "No data was found in this record"
    And I am on the "My booking" Activity page
    And I should see "Imported yoga"
    And I should see "Imported tennis"

  @javascript
  Scenario: A CSV file with the wrong delimiter is rejected
    Given I am on the "My booking" Activity page logged in as teacher1
    And I navigate to "Import CSV with booking options" in current page administration
    And I upload "mod/booking/tests/fixtures/options_import_chunks.csv" file to "CSV Importer" filemanager
    And I set the field "CSV separator" to ";"
    When I press "Save"
    Then I should see "Import failed"
    And I should not see "Import preview"
