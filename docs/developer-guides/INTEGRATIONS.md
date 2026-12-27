[Back to the developer guides](README.md)

# Integrations — Events, web services and other plugins

---

## Events

Observe the events of Booking in `db/events.php` of your plugin to act after something has happened:

```php
$observers = [
    [
        'eventname' => '\mod_booking\event\bookingoption_booked',
        'callback' => '\local_myplugin\observer::bookingoption_booked',
    ],
];
```

The most useful events (all in the namespace `mod_booking\event`):

| Event | When | `objectid` | `relateduserid` |
|-------|------|------------|-----------------|
| `bookingoption_booked` | A user is booked | option | booked user |
| `bookingoptionwaitinglist_booked` | A user is put on the waiting list | option | the user |
| `bookinganswer_movedupfromwaitinglist` | A user moves up from the waiting list | option | the user |
| `bookinganswer_waitingforconfirmation` | A booking waits for a confirmation | option | the user |
| `bookinganswer_confirmed` | A booking is confirmed (system context) | option | the user |
| `bookinganswer_cancelled` | The booking of a user is cancelled | option | the user |
| `bookingoption_completed` | A user has completed the option | option | the user |
| `bookingoption_updated` | An option is changed, `other['changes']` names the changes | option | user who changed it |
| `bookingoption_cancelled` | The whole option is cancelled, `other['userstotreat']` names the booked users | option | only set if exactly one user is affected |
| `bookingoption_deleted` | An option is deleted | option | – |
| `bookingoption_freetobookagain` | A full option has free places again | option | – |
| `bookinganswer_slotbooked`, `bookinganswer_slotmoved`, `bookinganswer_slotcancelled` | Slots are booked, moved or cancelled; the option is in `other['optionid']` | booking answer | the user |

`userid` is the user who acted, e.g. a teacher who books a participant.

Two things to know:

- `objecttable` of some events says `booking_answers` although `objectid` is the id of the option. Rely on the table above.
- `bookingoption_created` is declared but not triggered at the moment, and a new option does not trigger `bookingoption_updated` either.

The complete list is in `classes/event/`. The same events can start [booking rules](../user/booking_rules/README.md), without any code.

---

## Web services

All functions are declared in `db/services.php` and start with `mod_booking_`. Most of them serve the pages of Booking. Useful for other systems:

| Function | Purpose |
|----------|---------|
| `mod_booking_bookings` | Booking activities of a course with their options. Only activities with the setting *Show in API* are returned. |
| `mod_booking_categories` | Booking categories of a course |
| `mod_booking_addbookingoption` | Creates or updates a booking option, needs `mod/booking:updatebooking`. To create many options at once, see the [CSV import](../user/CSV_IMPORT_USER_GUIDE.md). |
| `mod_booking_get_booking_option_description` | Description of an option |
| `mod_booking_bookit` | Books an option |
| `mod_booking_get_slots`, `mod_booking_save_slot_selection`, `mod_booking_get_booked_slots`, `mod_booking_release_slots` | [Slot booking](../user/slotbooking/reference.md) |

Parameters and return values are shown by Moodle itself: *Site administration → Server → Web services → API documentation*.

---

## Plugins Booking works with

Only Wunderbyte Table is required. Booking checks for all others whether they are installed.

| Plugin | What it adds | Interface |
|--------|--------------|-----------|
| `local_wunderbyte_table` (required) | All tables with search, filters and sorting | Booking uses its classes |
| `local_shopping_cart` | Selling options, sub-bookings and paid slot moves | Booking implements the callbacks of the cart in `classes/shopping_cart/service_provider.php`, with the areas `option`, `subbooking…` and `moveslot` |
| `local_entities` | Locations, and checking them for overlapping dates | Booking implements the callback `return_array_of_entity_dates()` in `classes/entities/service_provider.php` |
| `tool_certificate` | [Certificates](../user/certificates/README.md) and [entry tickets](../user/ticketing/README.md) | Booking uses its templates |
| `filter_shortcodes` | [Shortcodes](../user/shortcodes/README.md) in texts | `db/shortcodes.php` |
| `local_wizard` or the booking extension `agent` | AI assistant | Skills in `classes/local/wizard/`, found through `skill_provider.php`; see the [guide for skills](https://github.com/Wunderbyte-GmbH/moodle-mod_booking/blob/main/bookingextension/agent/docs/skills/README.md) |

---

## See also

- [Which interface do I need?](README.md)
- [Hooks](HOOKS_API.md)
- [Shortcodes in pages of a plugin](SHORTCODES_API.md)
