[Back to the developer guides](README.md)

# Booking Extensions — Full Developer API

This is the complete developer reference for building `bookingextension_*` subplugins. For a shorter overview, see [Booking extensions developer API](../user/booking_extensions/developer-api.md).

---

## Quick setup path

1. Open this page and start with the matching section for your use case.
2. Follow the linked detailed pages from the table of contents for configuration details.
3. Apply the configuration in Booking and save your changes.
4. Test with one realistic scenario before rollout.

---

## Table of Contents

1. [Plugin structure](#1-plugin-structure)
2. [Interface reference: `bookingextension_interface`](#2-interface-reference-bookingextension_interface)
3. [Interface reference: `confirmbooking_interface`](#3-interface-reference-confirmbooking_interface)
4. [Adding option fields](#4-adding-option-fields)
5. [Adding placeholders](#5-adding-placeholders)
6. [Adding custom events for booking rules](#6-adding-custom-events-for-booking-rules)
7. [Admin settings integration](#7-admin-settings-integration)
8. [Option view integration](#8-option-view-integration)
9. [Uninstall cleanup](#9-uninstall-cleanup)
10. [Adding booking form elements](#10-adding-booking-form-elements)
11. [Workflow classes](#11-workflow-classes)
12. [Adding rule types and rule conditions](#12-adding-rule-types-and-rule-conditions)

---

## 1. Plugin structure

```
mod/booking/bookingextension/<pluginname>/
├── version.php
├── lang/
│   └── en/
│       └── bookingextension_<pluginname>.php
└── classes/
    ├── <pluginname>.php              # Main class implementing bookingextension_interface
    ├── event/                        # Optional: custom Moodle events
    ├── placeholders/                 # Optional: custom placeholder classes
    ├── option/fields/                # Optional: custom option form fields
    ├── rules/rules/                  # Optional: rule types for booking rules
    ├── rules/conditions/             # Optional: conditions for booking rules
    └── local/
        ├── customformelements/       # Optional: elements of the booking form
        ├── confirmbooking.php        # Optional: who confirms bookings
        ├── bookforothers.php         # Optional: who may book for others
        ├── bookingrestriction.php    # Optional: stop users from booking
        └── answersrestriction.php    # Optional: whose bookings are visible
```

Everything is found by its name and namespace, nothing has to be registered.

### The switch "enabled"

Booking asks the workflow classes (section 11) and the form elements (section 10) only while the extension is switched on. The setting is `bookingextension_<name> | <name>enabled`, where underscores are removed from the second name: `bookingextension_confirmation_trainer | confirmationtrainerenabled`. An extension with such classes has to offer this setting in `load_settings()`; without it, the classes are not asked.

One exception: the lists of bookings to confirm ask `confirmbooking` of every installed extension, also of one that is switched off. Check the setting in `return_where_sql()` and `has_capability_to_confirm_booking()` if that matters for your workflow.

---

## 2. Interface reference: `bookingextension_interface`

Full interface: `mod_booking\plugininfo\bookingextension_interface`

| Method | Return type | Purpose |
|--------|-------------|---------|
| `get_plugin_name()` | `string` | Name of the extension |
| `contains_option_fields()` | `bool` | Whether the extension adds fields to the option form |
| `get_option_fields_info_array()` | `array` | Description of these fields, see [section 4](#4-adding-option-fields) |
| `load_settings($adminroot, $parentnodename, $hassiteconfig)` | `void` | Adds settings pages to the Moodle admin tree |
| `load_data_for_settings_singleton(int $optionid)` | `object` | Data injected into the singleton service for this option |
| `set_template_data_for_optionview(object $settings)` | `array[]` | Key/value/label/description arrays for the option view page |
| `add_options_to_col_actions(object $settings, mixed $context)` | `string` | HTML for extra action buttons in the options list |
| `get_allowedruleeventkeys()` | `array` | Short names of events of this extension that booking rules may react to |
| `get_booking_history_description(\stdClass $values, array $info)` | `string` | Text of an entry of this extension in the booking history. `$info` is the decoded JSON of the entry; Booking asks the extension named in `$info['component']`. Return an empty string for the standard text. |

---

## 3. Interface reference: `confirmbooking_interface`

Full interface: `mod_booking\local\interfaces\bookingextension\confirmbooking_interface`

Implement this interface in the class `\bookingextension_<name>\local\confirmbooking` if your extension decides who confirms bookings. It is a class of its own, not the main class of the extension.

| Method | Return type | Purpose |
|--------|-------------|---------|
| `get_name()` | `string` | Human-readable workflow name |
| `get_description()` | `string` | Description of what this workflow does |
| `get_required_confirmation_count(int $optionid)` | `int` | Static. Number of confirmations required (e.g., 1 or 2). With several extensions, the highest number counts. |

Booking also calls two methods that are not part of the interface. The class needs both:

| Method | Return type | Purpose |
|--------|-------------|---------|
| `has_capability_to_confirm_booking(int $optionid, int $approverid, int $userid)` | `array` | Static. `[bool $allowed, string $message, bool $reload]`. The user may confirm as soon as one extension allows it. Return an empty message when your workflow is not responsible for the option, so that it does not replace the message of the responsible one. |
| `return_where_sql(array &$params)` | `string` | Condition for the list of bookings to confirm: which of them belong to this workflow. The table `{booking_options}` has the alias `bo`. Start the parameter names with a prefix of your own. |

---

## 4. Adding option fields

To add fields to the booking option form, put one class per field into `classes/option/fields/`, namespace `bookingextension_<name>\option\fields`. Booking finds the classes by this namespace. The static property `$id` of the class must be unique among all fields of Booking and its extensions.

`contains_option_fields()` and `get_option_fields_info_array()` describe the fields, they do not register them:

```php
public function get_option_fields_info_array(): array {
    return [
        'myfield' => [
            'name'  => 'myfield',
            'class' => 'bookingextension_myplugin\\option\\fields\\myfield',
            'id'    => MOD_BOOKING_OPTION_FIELD_MYFIELD, // The same value as $id of the class.
        ],
    ];
}
```

A class in the namespace is therefore offered even if `contains_option_fields()` returns `false`. If the field depends on a setting, check it in the methods of the field class.

The field class should follow the same pattern as classes in `mod_booking/classes/option/fields/`.

---

## 5. Adding placeholders

Place placeholder classes in `classes/placeholders/`:

```
bookingextension_<pluginname>/classes/placeholders/<tokenname>.php
```

Namespace: `bookingextension_<pluginname>\placeholders\`

The class must have a static `return_value()` method following the same signature as `mod_booking\placeholders\placeholder_base`. See [Placeholders API](PLACEHOLDERS_API.md) for the full signature.

---

## 6. Adding custom events for booking rules

1. Create event classes under `classes/event/` following Moodle's standard event structure.
2. Return the short names of the events, without the namespace, from `get_allowedruleeventkeys()`:

```php
public static function get_allowedruleeventkeys(): array {
    return [
        'my_event', // The class \bookingextension_myplugin\event\my_event.
    ];
}
```

These events will appear as available triggers in the booking rules editor under `rule_react_on_event`.

---

## 7. Admin settings integration

```php
public function load_settings(\part_of_admin_tree $adminroot, $parentnodename, $hassiteconfig): void {
    global $CFG;

    if (!$hassiteconfig) {
        return;
    }

    // Add a settings page
    $settings = new \admin_settingpage(
        'bookingextension_myplugin_settings',
        get_string('pluginname', 'bookingextension_myplugin')
    );

    $settings->add(new \admin_setting_configtext(
        'bookingextension_myplugin/mysetting',
        get_string('mysetting', 'bookingextension_myplugin'),
        get_string('mysetting_desc', 'bookingextension_myplugin'),
        ''
    ));

    $adminroot->add($parentnodename, $settings);
}
```

**Naming of the pages.** Every page an extension adds to the administration tree starts with "Booking extension: " (German "Booking-Erweiterung: "), every page of mod_booking itself with "Booking: ". The names are listed on the overview of all plugin settings (*Site administration → Plugins*, `admin/search.php`) among the pages of all other plugins, where a name without the prefix cannot be told to belong to Booking. For the settings page the `pluginname` string of the extension already carries the prefix ("Booking extension: My plugin"). An additional page gets a string of its own with the prefix, while the heading on the page keeps its short title. The unit test `mod_booking\settings_loading_test` fails for a visible page without the prefix; hidden pages are not listed and are not checked.

---

## 8. Option view integration

To render custom content on the booking option detail page, implement `set_template_data_for_optionview()`:

```php
public static function set_template_data_for_optionview(object $settings): array {
    return [
        [
            'key'         => 'my_extension_badge',
            'value'       => 'PRO',
            'label'       => get_string('mybadgelabel', 'bookingextension_myplugin'),
            'description' => get_string('mybadgedescription', 'bookingextension_myplugin'),
        ],
    ];
}
```

---

## 9. Uninstall cleanup

Override `uninstall_cleanup()` in your main class (which extends `mod_booking\plugininfo\bookingextension`) to remove any plugin-specific data:

```php
public function uninstall_cleanup() {
    global $DB, $CFG;
    // Remove plugin-specific DB tables, config, etc.
    $DB->delete_records('config_plugins', ['plugin' => 'bookingextension_myplugin']);
    parent::uninstall_cleanup();
}
```

---

## 10. Adding booking form elements

An extension can bring its own element types for the booking form (availability condition `customform`). A type is offered in the option form while the extension is installed and enabled.

Put one class per type into the namespace `bookingextension_<name>\local\customformelements` and implement `mod_booking\local\interfaces\bookingextension\customformelement_interface`:

| Method | Return type | Purpose |
|--------|-------------|---------|
| `get_type()` | `string` | Key of the type: lower case letters and digits, starting with a letter. Stored as `formtype` of the element and part of the answer key `customform_<type>_<elementid>`. Must not be the key of a built-in type or of another extension. |
| `get_name()` | `string` | Name shown in the type select of the option form |
| `add_to_form($mform, $identifier, $formelement, $settings, $userid)` | `void` | Adds the element to the booking form. The value has to be submitted under `$identifier`. |
| `validate($identifier, $formelement, $data, $settings, $userid)` | `string` | Server side check of the submitted value: the error message for the user, or an empty string |

`$formelement` is the element as configured on the option, with `label`, `value` (the free configuration text of the element) and `notempty`.

The submitted value is stored in the booking answer like every other form value. If the extension is disabled or uninstalled, the booking form skips its elements and does not validate them; the elements stay on the option and work again once the extension is back.

A list value (e.g. of a multiple select) is stored comma separated.

### Elements that define the number of places

A type can stand for several places of one booking, like the built-in element "Enrol multiple users". Implement `mod_booking\local\interfaces\bookingextension\customformelement_places_interface` (it extends `customformelement_interface`):

| Method | Return type | Purpose |
|--------|-------------|---------|
| `get_places($value, $formelement)` | `int` | Static. The number of places the submitted value stands for, 0 when it stands for none. `$formelement` is empty when only the stored answer is known. |

The booking answer holds these places, the price is multiplied by them, they are checked against the free places of the option and of the selected slots, and an enrol link bundle with these places is created. Only one element of a booking form should define places; the first one found counts. The number follows the value and cannot be changed in the cart.

### Elements that name the users of the booking

If the submitted value names the users the places are for (e.g. the children of a parent), implement `mod_booking\local\interfaces\bookingextension\customformelement_users_interface` (it extends `customformelement_places_interface`):

| Method | Return type | Purpose |
|--------|-------------|---------|
| `get_users($value, $formelement)` | `int[]` | Static. The ids of the users the submitted value names. The buyer may be one of them. |

Right after the booking of the buyer, each of these users gets a booking of their own (on a slot booking option with the slots and teachers of the buyer) and is enrolled in the course, without an enrol link to pass on. All of them are booked or none; if one booking fails, the places stay with the buyer and the enrol link is offered as usual. The buyer takes a place only as one of the users. `validate()` of the element has to make sure that the buyer may book for these users.

On a slot booking option, such a bundle is managed by its buyer: cancelling, releasing a slot and moving the slots apply to all users of the bundle (all or none, a move that costs more is refused), and the users themselves can neither cancel nor change their slots.

---

## 11. Workflow classes

These classes decide who may do what. Booking looks for them under fixed names in the namespace `bookingextension_<name>\local` and asks them only while the extension is [enabled](#the-switch-enabled). The interfaces are in `mod_booking\local\interfaces\bookingextension`.

| Class | Interface | Question |
|-------|-----------|----------|
| `confirmbooking` | `confirmbooking_interface` | Who may confirm a booking, and how many confirmations are needed? See [section 3](#3-interface-reference-confirmbooking_interface). |
| `bookforothers` | `bookforothers_interface` | May this user book for that user? |
| `bookingrestriction` | `bookingrestriction_interface` | Is there a reason why this user may not book the option? |
| `answersrestriction` | `answersrestriction_interface` | Whose bookings may the current user see? |

### `bookforothers`

| Method | Return type | Purpose |
|--------|-------------|---------|
| `has_capability_to_book_for_others(int $optionid, int $agentid, int $userid)` | `array` | Static. `[bool $allowed, string $message, bool $reload]` |
| `get_my_team_user_ids(int $agentid)` | `int[]` | Static. The users this user may book for, used to filter the list of users. Return an empty array if there is no fixed team. |

Booking for oneself and users with `mod/booking:bookforothers` are always allowed, the extension is not asked. It can only allow more: one extension that allows it is enough.

### `bookingrestriction`

| Method | Return type | Purpose |
|--------|-------------|---------|
| `get_booking_restriction(int $optionid, int $userid)` | `?string` | Static. The reason shown to the user, or `null` if your extension does not stop the booking |

The reason of the first extension that says no is shown. Results are remembered within the request. A plugin that is not a booking extension uses the hook [`option_purchasable`](HOOKS_API.md#option_purchasable) for the same purpose.

### `answersrestriction`

| Method | Return type | Purpose |
|--------|-------------|---------|
| `restrict_to_user_ids(scope_base $scopeclass, int $scopeid)` | `?array` | Static. Ids of the users whose bookings stay visible, an empty array for nobody, `null` for no restriction |

Several restrictions are combined, each one can only narrow the result. Details and the pages concerned: [Restricting visible booking answers](../user/booking_extensions/developer-api.md#8-restricting-visible-booking-answers-answersrestriction).

---

## 12. Adding rule types and rule conditions

An extension can bring its own parts for [booking rules](BOOKING_RULES_API.md):

| Part | Namespace | Interface |
|------|-----------|-----------|
| Rule type | `bookingextension_<name>\rules\rules` | `mod_booking\booking_rules\booking_rule` |
| Condition | `bookingextension_<name>\rules\conditions` | `mod_booking\booking_rules\booking_rule_condition` |

Actions cannot come from an extension at the moment.

---

## See also

- [Hooks](HOOKS_API.md) — for plugins that are not booking extensions
- [Booking extensions overview](../user/booking_extensions/README.md)
- [Booking extensions quick-start](../user/booking_extensions/developer-api.md)
- [Placeholders API](PLACEHOLDERS_API.md)
