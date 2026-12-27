[Back to parent section](README.md)

# Booking Extensions — Developer API

This page describes how to build a `bookingextension_*` subplugin for mod_booking.

---

## Quick setup path

1. Open your booking activity: [/mod/booking/view.php?id=<cmid>](/mod/booking/view.php?id=<cmid>).
2. Open option administration: [/mod/booking/editoptions.php?id=<cmid>](/mod/booking/editoptions.php?id=<cmid>).
3. Open the feature-specific page from this document and apply the settings.
4. Save and verify with one test booking.

---

## Table of Contents

1. [Plugin type and directory structure](#1-plugin-type-and-directory-structure)
2. [Required files](#2-required-files)
3. [Implementing `bookingextension_interface`](#3-implementing-bookingextension_interface)
4. [Optional: implementing `confirmbooking_interface`](#4-optional-implementing-confirmbooking_interface)
5. [Registering custom events for booking rules](#5-registering-custom-events-for-booking-rules)
6. [Adding option fields](#6-adding-option-fields)
7. [Adding admin settings](#7-adding-admin-settings)
8. [Restricting visible booking answers (`answersrestriction`)](#8-restricting-visible-booking-answers-answersrestriction)

---

## 1. Plugin type and directory structure

Booking extensions are Moodle subplugins of type `bookingextension`. They are installed under:

```
<moodleroot>/mod/booking/bookingextension/<pluginname>/
```

The full Moodle component name is `bookingextension_<pluginname>`.

---

## 2. Required files

At minimum, a booking extension needs these files:

```
bookingextension/<pluginname>/
├── version.php          # Plugin version metadata
├── lang/
│   └── en/
│       └── bookingextension_<pluginname>.php   # Language strings
└── classes/
    └── <pluginname>.php  # Main plugin class implementing bookingextension_interface
```

**`version.php` example:**

```php
defined('MOODLE_INTERNAL') || die();

$plugin->component = 'bookingextension_myplugin';
$plugin->version   = 2026010100;
$plugin->requires  = 2023042400; // Minimum Moodle version
$plugin->release   = '1.0.0';
$plugin->maturity  = MATURITY_STABLE;
```

---

## 3. Implementing `bookingextension_interface`

The main plugin class must implement `mod_booking\plugininfo\bookingextension_interface`.

**Namespace:** `bookingextension_<pluginname>`
**Class file:** `classes/<pluginname>.php`

```php
namespace bookingextension_myplugin;

use mod_booking\plugininfo\bookingextension;
use mod_booking\plugininfo\bookingextension_interface;

class myplugin extends bookingextension implements bookingextension_interface {

    public function get_plugin_name(): string {
        return get_string('pluginname', 'bookingextension_myplugin');
    }

    public function contains_option_fields(): bool {
        return false; // Set to true if you add fields to the booking option form
    }

    public function get_option_fields_info_array(): array {
        return []; // Return field definitions if contains_option_fields() is true
    }

    public function load_settings(\part_of_admin_tree $adminroot, $parentnodename, $hassiteconfig): void {
        // Add your plugin settings to $adminroot here, if needed
    }

    public static function load_data_for_settings_singleton(int $optionid): object {
        return new \stdClass(); // Return an object with any data needed for the option view
    }

    public static function set_template_data_for_optionview(object $settings): array {
        return []; // Return key/value/label/description arrays for display on the option view page
    }

    public static function add_options_to_col_actions(object $settings, mixed $context): string {
        return ''; // Return HTML for extra action buttons in the booking options table
    }

    public static function get_allowedruleeventkeys(): array {
        return []; // Return the short names of events that booking rules may react to
    }

    public static function get_booking_history_description(\stdClass $values, array $info): string {
        return ''; // Return a text for the entries of this extension in the booking history
    }
}
```

### Interface methods summary

| Method | Purpose |
|--------|---------|
| `get_plugin_name()` | Returns the name of the extension |
| `contains_option_fields()` | Returns `true` if the extension adds fields to the booking option form |
| `get_option_fields_info_array()` | Describes the fields the extension adds to the option form (see section 6) |
| `load_settings()` | Adds admin settings pages to the mod_booking settings tree |
| `load_data_for_settings_singleton()` | Returns option-specific data for the singleton service cache |
| `set_template_data_for_optionview()` | Returns data for rendering on the booking option detail page |
| `add_options_to_col_actions()` | Returns HTML for extra action buttons in the options list |
| `get_allowedruleeventkeys()` | Returns the short names of events of this extension that can be used in booking rules |
| `get_booking_history_description()` | Returns the text of an entry of this extension in the booking history, or an empty string for all other entries |

---

## 4. Optional: implementing `confirmbooking_interface`

If your extension provides a custom booking confirmation workflow, ship the class `\bookingextension_<name>\local\confirmbooking`. It is a class of its own, not the main class of the extension.

```php
namespace bookingextension_myplugin\local;

use mod_booking\local\interfaces\bookingextension\confirmbooking_interface;

class confirmbooking implements confirmbooking_interface {

    public function get_name(): string {
        return get_string('pluginname', 'bookingextension_myplugin');
    }

    public function get_description(): string {
        return get_string('plugindescription', 'bookingextension_myplugin');
    }

    public static function get_required_confirmation_count(int $optionid): int {
        return 1; // Number of confirmations required (e.g., 1 or 2)
    }

    // Not part of the interface, but called by Booking, so the class needs both methods.

    public static function has_capability_to_confirm_booking(int $optionid, int $approverid, int $userid): array {
        // [allowed, message, reload]. An empty message: this workflow is not responsible for the option.
        return [false, '', false];
    }

    public function return_where_sql(array &$params): string {
        // Condition for the list of bookings to confirm: which of them belong to this workflow. The table
        // {booking_options} has the alias bo. The names of the parameters must be unique.
        return '';
    }
}
```

As soon as one enabled extension allows it, the user may confirm. If several extensions ask for confirmations, the highest number counts. The other workflow classes (who may book for others, who may book at all) are described in the [full reference](https://github.com/Wunderbyte-GmbH/moodle-mod_booking/blob/main/docs/developer-guides/BOOKING_EXTENSIONS_API.md#11-workflow-classes).

---

## 5. Registering custom events for booking rules

To allow booking rules to react to events fired by your extension:

1. Define your event class under `classes/event/` following Moodle's standard event architecture.
2. Return the short names of the events, without the namespace, from `get_allowedruleeventkeys()`:

```php
public static function get_allowedruleeventkeys(): array {
    return [
        'my_custom_event', // The class \bookingextension_myplugin\event\my_custom_event.
    ];
}
```

These events will appear as available triggers in the booking rules editor under the `rule_react_on_event` rule type.

---

## 6. Adding option fields

To add new fields to the booking option form:

1. Create a field class under `classes/option/fields/`, extending `mod_booking\option\field_base`. Booking finds it by its namespace `bookingextension_<name>\option\fields`; its static property `$id` must be unique among all fields.
2. Set `contains_option_fields()` to return `true`.
3. Describe the field in `get_option_fields_info_array()`: field name => `['name' => …, 'class' => …, 'id' => …]`.

Steps 2 and 3 belong to the interface and document the fields. They do not register them: a class in the namespace is offered in any case. If the field depends on a setting, check it in the methods of the field class.

---

## 7. Adding admin settings

Use `load_settings()` to add settings pages or tabs to the mod_booking settings tree:

```php
public function load_settings(\part_of_admin_tree $adminroot, $parentnodename, $hassiteconfig): void {
    global $CFG;

    if ($hassiteconfig) {
        $settings = new \admin_settingpage(
            'bookingextension_myplugin',
            get_string('pluginname', 'bookingextension_myplugin')
        );
        // Add settings elements here
        $adminroot->add($parentnodename, $settings);
    }
}
```

**Naming of the pages.** Every page an extension adds to the administration tree starts with "Booking extension: " (German "Booking-Erweiterung: "), every page of mod_booking itself with "Booking: ". The names are listed on the overview of all plugin settings (*Site administration → Plugins*, `admin/search.php`) among the pages of all other plugins, where a name without the prefix cannot be told to belong to Booking. For the settings page the `pluginname` string of the extension already carries the prefix ("Booking extension: My plugin"). An additional page gets a string of its own with the prefix, while the heading on the page keeps its short title. The unit test `mod_booking\settings_loading_test` fails for a visible page without the prefix; hidden pages are not listed and are not checked.

---

## 8. Restricting visible booking answers (`answersrestriction`)

An extension can restrict **whose booking answers the current user may see** — the classic use case is a supervisor who should only see the bookings of their own team. To do so, ship a class at:

```
\bookingextension_<name>\local\answersrestriction
```

with a static method:

```php
/**
 * Restrict the answers visible to the CURRENT user in the given scope.
 *
 * @param scope_base $scopeclass the answer scope being rendered (system, course, instance, option, ...)
 * @param int $scopeid the id belonging to the scope (courseid, cmid, optionid, ...)
 * @return int[]|null user ids whose answers stay visible; null if this extension
 *                    does not restrict the current user at all
 */
public static function restrict_to_user_ids(scope_base $scopeclass, int $scopeid): ?array;
```

Contract:

- Return `null` when the extension does not restrict the current user (e.g. admins, unrestricted roles) — all answers of the scope stay visible.
- Return an array of user ids to limit visibility to exactly those users. An **empty array** means the user is restricted but has nobody to see.
- When several enabled extensions restrict the same user, the results are **intersected** — every restriction can only narrow down what is left.
- The class is only consulted while the extension's `<name>enabled` setting is on; the result is request-cached per user, scope and scope id.

The restriction is enforced centrally (via `mod_booking\local\bookingworkflow\answersrestriction`) in the [Bookings Tracker](../reports/README.md) scopes, the legacy `report.php`, `subscribeusers.php` ("book other users"), the booking history and the sent-messages list.

---

## See also

- [Booking extensions overview](README.md)
- [Developer guides — Booking Extensions API](https://github.com/Wunderbyte-GmbH/moodle-mod_booking/blob/main/docs/developer-guides/BOOKING_EXTENSIONS_API.md)
- [Booking rules — Rule types](../booking_rules/rule-types.md) — How custom events integrate with rules
