# mod_booking — Documentation

Welcome to the documentation for the **mod_booking** Moodle plugin by [Wunderbyte GmbH](https://www.wunderbyte.at).

This `docs/` directory is the central reference for administrators, teachers, and developers who work with mod_booking.

---

## Quick-start guide

| I want to… | Go to… |
|------------|--------|
| Understand how booking messages work | [Booking messages](user/00_booking_messages/README.md) |
| View and manage all bookings (site, course, instance, option) | [Bookings Tracker](user/reports/README.md) |
| Create a new booking option | [Create a booking option (first steps)](#create-a-booking-option-first-steps) |
| Send any kind of messages and reminders in relation to booking events or course start etc. | [Booking rules](user/booking_rules/README.md) |
| Restrict who can book an option | [Booking conditions](user/booking_conditions/README.md) |
| Adapt booking forms depending on capabilities of users | [Booking option form](user/booking-option/README.md) |
| Customise notification emails with dynamic text | [Placeholders](user/placeholders/README.md) |
| Embed a booking list on a Moodle page | [Shortcodes](user/shortcodes/README.md) |
| Set up user roles and permissions | [Capabilities](user/capabilities/README.md) |
| Import booking options in bulk | [CSV Import User Guide](user/CSV_IMPORT_USER_GUIDE.md) |
| Run a time-limited booking campaign (discount / block) | [Campaigns](user/campaigns/README.md) |
| Let participants choose add-ons or time slots | [Sub-bookings](user/subbookings/README.md) |
| Offer individually bookable time slots (appointments, exams) | [Slot booking](user/slotbooking/README.md) |
| Issue entry tickets with a QR code and check people in at the door | [Entry tickets](user/ticketing/README.md) |
| Issue certificates when one or several booking options are completed (AND / OR rules) | [Certificates and certificate conditions](user/certificates/README.md) |
| Create a booking option for every course of a course category and keep its bookings in line with the course enrolments | [Course category sync](user/course_category_sync/README.md) |
| Trigger actions automatically when someone books - NOT used for notification or messages | [Actions after booking](user/actions_after_booking/README.md) |
| Understand scheduled background tasks | [Scheduled tasks](user/scheduled_tasks/README.md) |
| Automatically remove bookings when a user loses access | [Check answers](developer-guides/CHECKANSWERS_API.md) |
| Render a shortcode in a page of a plugin without the shortcode password, or show the password warning for own shortcodes | [Shortcodes](developer-guides/SHORTCODES_API.md) |
| Allow external links to bypass profile-field restrictions | [Override user field](user/override_user_field/README.md) |
| Connect another plugin with Booking (hooks, events, web services) | [Developer guides](developer-guides/README.md) |
| Find out why booking options are missing from all lists | [Shortcodes, troubleshooting](user/shortcodes/README.md#some-booking-options-are-missing-from-every-list) |
| Build or install a booking extension (subplugin) | [Booking extensions](user/booking_extensions/README.md) |
| Understand and use shortcodes in booking | [`shortcodes/`](user/shortcodes/README.md) |

Important distinction for AI/explain tasks:
- Questions about messages, reminders, notification emails, or message automation belong to [Booking rules](user/booking_rules/README.md).
- [Actions after booking](user/actions_after_booking/README.md) (bo_actions) are not the messaging system; they run immediate post-booking actions like cancel/book/profile/REST.
- Questions about restrictions or limitations (who can book, when bookable, booking window, time limit) belong to [Booking Conditions](user/booking_conditions/README.md) and [Availability](user/booking-option/04-availability.md). These pages take priority over Booking Rules for restriction/limitation queries.
- Questions about entry tickets, QR codes, scanning people in at the door, or ticket validity belong to [Entry tickets](user/ticketing/README.md). Tickets are **not** certificates: certificates document an achievement afterwards, tickets grant entry beforehand.
- Questions about certificates, certificate conditions, combinations of conditions (AND / OR), or why a certificate was or was not issued belong to [Certificates and certificate conditions](user/certificates/README.md).
- Questions about booking options that are created automatically for new courses, about a course category linked to a booking instance, or about bookings that follow the course enrolments belong to [Course category sync](user/course_category_sync/README.md).

## First Admin Workflow (click-by-click)

> When adding a new Booking activity to a course, the activity chooser lists it in the **"Administration"** category.

1. Open your booking activity: [/mod/booking/view.php?id=<cmid>](/mod/booking/view.php?id=<cmid>).
2. Open option management: [/mod/booking/editoptions.php?id=<cmid>](/mod/booking/editoptions.php?id=<cmid>).
3. Open global booking rules: [/mod/booking/edit_rules.php?contextid=1](/mod/booking/edit_rules.php?contextid=1).
4. Open campaign management: [/mod/booking/edit_campaigns.php](/mod/booking/edit_campaigns.php).
5. Use this docs index to jump to the feature-specific step-by-step page.

For the most common starting task, see [Create a booking option (first steps)](#create-a-booking-option-first-steps).

## Create a booking option (first steps)

Use this path when you want to set up a new option quickly:

1. Open your booking activity: [/mod/booking/view.php?id=<cmid>](/mod/booking/view.php?id=<cmid>).
2. Open option management: [/mod/booking/editoptions.php?id=<cmid>](/mod/booking/editoptions.php?id=<cmid>).
3. Click the button to create a new option (for example "Add option" / "Add booking option").
4. In the option form, fill at least:
	- Option title/name
	- Booking start/end or relevant dates
	- Capacity (and waiting list if needed)
	- Visibility/availability settings
5. Save the option.
6. Re-open it from the options list and complete advanced fields if needed (teachers, pricing, linked course, confirmation workflow).

Detailed field-by-field guide:
- [Booking option form](user/booking-option/README.md)

Common next steps:
- Restrict who can book: [Booking conditions](user/booking_conditions/README.md)
- Configure messages/reminders: [Booking rules](user/booking_rules/README.md)

---

## Documentation sections

### User / teacher guides

| Directory | Description |
|-----------|-------------|
| [`booking-option/`](user/booking-option/README.md) | Every field in the booking option form: general settings, dates, teachers, availability, price, linked course, advanced settings, confirmation workflow |
| [`booking_conditions/`](user/booking_conditions/README.md) | Availability conditions that control who can book and when |
| [`booking_rules/`](user/booking_rules/README.md) | Rule-based automation: templates, and examples |
| [`placeholders/`](user/placeholders/README.md) | Complete reference of all `{token}` placeholders available in email templates and confirmation texts |
| [`shortcodes/`](user/shortcodes/README.md) | Moodle shortcodes for embedding booking lists, approval panels, and more on any page |
| [`subbookings/`](user/subbookings/README.md) | Sub-booking types: additional items, additional persons, and time slot selection |
| [`campaigns/`](user/campaigns/README.md) | Time-limited campaigns that modify prices or block booking based on custom field values |
| [`actions_after_booking/`](user/actions_after_booking/README.md) | Immediate actions triggered on booking/cancellation: auto-cancel, book other options, REST scripts, profile field updates |
| [`ticketing/`](user/ticketing/README.md) | Entry tickets: personalised PDF tickets with a QR code, delivery by rule, door scanner, identity confirmation and public verification |
| [`certificates/`](user/certificates/README.md) | Certificates on completion: simple certificate per option, certificate conditions with filters, building blocks and AND/OR combinations, issue rules and certificate data |
| [`course_category_sync/`](user/course_category_sync/README.md) | Course category sync: a booking option for every new course of a linked category, enrolment sync and completion sync, "Sync now" for existing courses |

### Administrator guides

| Directory | Description |
|-----------|-------------|
| [`capabilities/`](user/capabilities/README.md) | All 57+ Moodle capabilities with default role assignments and notes on sensitive permissions |
| [`scheduled_tasks/`](user/scheduled_tasks/README.md) | The 5 scheduled background tasks: purpose, default cron schedule, and tuning guidance |
| [`override_user_field/`](user/override_user_field/README.md) | How to allow external users to bypass profile-field booking restrictions using a special URL |
| [`booking_extensions/`](user/booking_extensions/README.md) | What `bookingextension_*` subplugins are, how to install them, and how to build one |
| [`CSV_IMPORT_USER_GUIDE.md`](user/CSV_IMPORT_USER_GUIDE.md) | Bulk-create or update booking options via a CSV file |

### Developer guides

| Directory | Description |
|-----------|-------------|
| [`developer-guides/`](developer-guides/README.md) | Start here: which interface fits which need |
| [`HOOKS_API.md`](developer-guides/HOOKS_API.md) | Hooks for any plugin: hide options, block booking, refund buyers, add rows to slot bookings |
| [`INTEGRATIONS.md`](developer-guides/INTEGRATIONS.md) | Events, web services and the plugins Booking works with |
| [`BOOKING_EXTENSIONS_API.md`](developer-guides/BOOKING_EXTENSIONS_API.md) | Building a booking extension (subplugin) |

### Examples

| Directory | Description |
|-----------|-------------|
| [`examples/`](user/examples/) | Real-world configuration examples |

---

## Contributing to documentation

- All documentation is written in Markdown.
- Each feature has its own subdirectory under `docs/`.
- Screenshots go in a `pix/` subdirectory inside the relevant feature directory.
- Screenshot filenames referenced in Markdown are placeholders until actual screenshots are added.

---

## Related resources

- [Wunderbyte website](https://www.wunderbyte.at)
- [Plugin page on Moodle.org](https://moodle.org/plugins/mod_booking)
- [GitHub repository](https://github.com/Wunderbyte-GmbH/moodle-mod_booking)
