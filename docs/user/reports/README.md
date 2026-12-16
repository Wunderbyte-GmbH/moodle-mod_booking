[Back to documentation index](../README.md)

# Bookings Tracker (report2.php)

The **Bookings Tracker** is the central place to view and manage bookings — across the whole site, per course, per booking instance, per booking option, and per single session date. It is the modern replacement for the legacy report page (`report.php`).

Since version 9.7.0 the Bookings Tracker is a **regular feature**: it no longer needs to be enabled through an experimental config setting. The legacy `report.php` still works but shows a deprecation warning that links to the corresponding Bookings Tracker page. New workflows should use the Bookings Tracker.

---

## Opening the Bookings Tracker

| Scope | URL | Required capability |
|-------|-----|---------------------|
| **System** (all bookings on the site) | `/mod/booking/report2.php` | `mod/booking:managebookedusers` (system context) |
| **Course** (all bookings in one course) | `/mod/booking/report2.php?courseid=<courseid>` | `mod/booking:managebookedusers` (course context) |
| **Instance** (one booking activity) | `/mod/booking/report2.php?cmid=<cmid>` | `mod/booking:managebookedusers` (module context) |
| **Option** (one booking option) | `/mod/booking/report2.php?optionid=<optionid>` | `mod/booking:viewreports`, `mod/booking:readresponses` or `mod/booking:updatebooking` |
| **Session date** (one option date) | `/mod/booking/report2.php?optiondateid=<optiondateid>` | as option scope |

Old links keep working: `report2.php?id=<cmid>` is accepted as an alias for `cmid`, so a legacy `report.php?id=X&optionid=Y` link can simply be rewritten to `report2.php?id=X&optionid=Y`.

A Bootstrap-style navigation header links the scopes, so you can drill down from system to course to instance to option.

## The two view types

Each scope offers two views (`viewtype` parameter):

- **Options view** (`viewtype=options`, default): one row per booking option with its occupancy figures.
- **Answers view** (`viewtype=answers`, "View all bookings separately"): one row per booking (answer). In the **system and course scopes**, this view additionally shows the **booking instance** of each booking as a sortable column, with a filter, and the instance name is included in the fulltext search.

## Start and end of the booking option

The scopes that list several booking options (system, course and booking instance) show two columns for every row, in both view types:

| Column | Meaning |
|---|---|
| **Start time of the course** | Start of the first date of the booking option. |
| **End time of the course** | End of the last date of the booking option. |

In the options view they stand right after the booking option (and its instance), in the answers view with the other dates at the end of the table (see below). Both are shown with date and time (see [Date format](#date-format)), can be sorted and are empty for booking options without dates (e.g. self-paced courses). They are part of the download of these tables; the download of "View all bookings separately" of a booking instance keeps the columns chosen in the instance settings ("Customize columns and fields"), where start and end can be selected as well. The scope of a single booking option does not show them: its dates are listed in the info box above the table.

## Link to the user profile

Wherever a table of the Bookings Tracker shows the **first name** and the **last name** of a user, both are links to the Moodle profile of this user, like the name on the legacy `report.php`. The profile opens in a new tab, so the table keeps its page, its filters and the checked rows. Downloads contain the plain names.

## Link to the cashier's desk (shopping cart)

When the plugin **Shopping cart** (`local_shopping_cart`) is installed, the tables of the Bookings Tracker that list users have a column with a shopping cart icon right after the **last name**. A click on the icon of a row opens the cashier's desk (`/local/shopping_cart/cashier.php`) with this user already selected, so a cashier can sell to or pay for the user right away. The cashier's desk opens in a new tab, so the table keeps its page, its filters and the checked rows.

- The column is only shown to users who are allowed to open the cashier's desk (capability `local/shopping_cart:cashier` in the system context).
- It follows the last name: tables without a last name column (the options view, or an instance whose configured columns contain neither "Full name" nor the last name) do not have it.
- The column cannot be sorted and is not part of the download.

## Times of a booking

The answers view ("View all bookings separately") of the system, course and instance scope shows three times for every booking. All three can be sorted.

All date columns stand together at the end of the table, in this order: **Start time of the course**, **End time of the course**, **Booking date**, **Time created**, **Time modified**. The date filters and the download have the same order.

| Column | Meaning |
|---|---|
| **Booking date** | When the user got the status "booked". For a direct booking it equals the time created. For a user who moved up from the waiting list or was confirmed later, it is the moment of moving up or of the confirmation. Empty as long as the user has never been booked (e.g. in the waiting list table). A cancelled booking keeps its booking date. |
| **Time created** | When the booking answer was created, i.e. the first contact of the user with the booking option. This can be before the booking: when the user was put on the waiting list, reserved a place in the shopping cart or asked to be notified. |
| **Time modified** | The last change of the booking answer: booking, moving up from the waiting list, cancellation, change of the completion status. |

All times are shown in the timezone of the user.

## Date format

All date columns of the Bookings Tracker use the same compact format: day, abbreviated name of the month, year and the time in 24 hours, in the language and the timezone of the user. The month is written as a name on purpose: a numeric date like "01/12/2026" is the 1st of December for some readers and the 12th of January for others.

| Language | Date and time | Date only |
|---|---|---|
| English | 1 Dec 2026, 05:00 | 1 Dec 2026 |
| German | 1. Dez. 2026, 05:00 | 1. Dez. 2026 |

- **Date and time**: time created, booking date, time modified, start and end of the booking option, completion date, start and end of a booked slot, the entries of the booking history and the issue and expiry dates of certificates.
- **Date only**: date fields of the user profile that are shown as columns (e.g. a date of birth), as they stand for a day and not for a moment.

The format comes from the language pack of Moodle: the string `strftimedatemonthabbr` of `langconfig` for the date and `strftimetime24` for the time. To change it for a site, customise these strings under *Site administration > Language > Language customisation*.

**Downloads** do not depend on the language: every time column has the fixed format `2026-12-03 14:30`, which sorts correctly as text and is understood by spreadsheet programs.

## Date filters

Every date column of the Bookings Tracker has a **date filter** in the filter area above its table. Tick "Apply filter", choose start and end (date and time): the table then only shows the rows whose time lies within this period, both ends included.

| Tables | Date filters |
|---|---|
| Options view of the system, a course or a booking instance | Start time of the course, End time of the course |
| Answers view ("View all bookings separately") of the system, a course or a booking instance | Start time of the course, End time of the course, Booking date, Time created, Time modified |
| Tables of a single booking option | One filter for each date column chosen in the instance settings ("Customize columns and fields": time created, booking date, completion date, start and end). In addition "Time modified" in the table of deleted bookings and "Booking date" in the table of previously booked users. |
| Table of a single session date | None, as it shows no date column. |
| Booking history | Time created |

- The filters stand in the order of the columns and can be combined, e.g. bookings created in October for booking options that start in November.
- A row without a value in the filtered column (no booking date on the waiting list, a booking option without dates) is not part of any period.
- The filters also apply to the download, so they are the way to cut a very big table down to a size that can be downloaded.
- Start and end of a booked slot and date fields of the user profile are shown as columns, but cannot be filtered.

## Downloading a table

The table of booked users can be downloaded (CSV, Excel and other formats) with the download button of the table, by users with the capability `mod/booking:downloadresponses`. The search and the filters of the table also apply to the download.

A download reads all rows of the table at once, while the page only reads the rows it shows. On very big tables (for example the answers view of a booking instance with tens of thousands of bookings) the download can therefore fail although the page works. In that case no file is delivered. You are taken back to the table, and a notice asks you to **narrow the table down with the search or the filters** (see the date filters above) and to start the download again.

The notice is shown in two cases:

- PHP ran out of memory or time while the download was prepared.
- The database could not read the rows of the table, and the table (with the current search and filters) has **at least 5000 rows**. The notice then names the number of rows.

All other errors show the regular error page, because the amount of data is not a plausible cause: a failed query of a table with fewer than 5000 rows or of a table whose rows cannot even be counted, or an error in one of the columns. The technical cause is always written to the PHP error log of the server.

This requires a version of local_wunderbyte_table that delivers the file only once all rows are ready and reports a failed query of the table as such. With older versions a failed download delivers an empty or invalid file instead.

## What you can do in the option scope

The option scope of the Bookings Tracker has reached feature parity with the legacy `report.php` (same columns) and adds modern replacements for its actions:

- **Manage booked users**: see booked users, waiting list, reservations; confirm users on a waiting list that requires confirmation; presence status and completion handling (including a completion button).
- **Sign-in sheet**: configure and download the sign-in sheet directly from the tracker via a dynamic form modal. The download uses the identical endpoint as the legacy inline form on `report.php`, so the generated sheets are the same. Sign-in sheets got additional info texts, and the dates placeholder works in Word downloads. With "Add extra columns for dates" the sheet gets one column per session to sign in; every column is labelled with the date and the start time of its session (e.g. "Jan. 12th, 9:00 am"), also when the booking option has only one session.
  The sign-in sheet mode "Classic sign-in sheet" (plugin setting "Sign-in sheet mode") is **deprecated** and will be removed in a future version. Only the mode "HTML template" stays, and new installations start with it. As long as a site uses the classic mode, users who can change the plugin settings (`moodle/site:config`) see a warning with a link to the setting: in the section "Sign-in sheet" of the plugin settings, in the dialog "Configure sign-in sheet" of the tracker, in the download form on `report.php` and on the page of every booking instance. Teachers and other users do not see it. The warning disappears when an admin ticks the checkbox "I understand that the classic sign-in sheet mode will be removed in a future release of Booking and that I need to set up an HTML template and switch to HTML mode until then." below the setting "Sign-in sheet mode" (the checkbox is only offered in classic mode), or when the site is switched to "HTML template". The confirmation only hides the warning, the classic mode is removed all the same. When switching, check a sign-in sheet: without a template of your own ("HTML template for generating signature sheets" is empty) the built-in default template is used.
- **Delete the booking option**: available as a modern confirmation modal (webservice-based) instead of the legacy inline action.
- **E-mail buttons**: contact booked users directly from the tracker. Users with `mod/booking:communicate` find up to three buttons above the tables. All of them open the same form in a modal (recipients, sender, subject, message, attachment), and the message is sent by Moodle:
  - **Send e-mail to all booked users**: the message goes to all booked users of the option. The form lists the recipients ("Show recipients") but single users cannot be removed, so "all" always means all. Users who are booked between opening the form and sending receive the message too. Shown when the option has at least one booked user. It replaces the button of the same name on the legacy `report.php`, which opened the e-mail program of the user with all addresses (setting `teachersallowmailtobookedusers`). The tracker button does not depend on this setting and does not expose e-mail addresses.
  - **Send message to teacher(s)**: the teachers of the option are preselected, single teachers can be removed before sending. Shown when the option has teachers.
  - **Send message to responsible contact(s)**: the responsible contacts of the option are preselected, single contacts can be removed before sending. Shown when the option has responsible contacts.

  To write to a few booked users only, tick them in the table of booked users and use the action button "Send custom email".
- **Transfer users**: tick users in the table of booked users and use the action button "Transfer users" to move them into another booking option. The target is chosen in a search field; a filter above it restricts the search to one booking instance (preset: the instance of the current option) or to all instances, and the checkbox "Only future booking options" leaves out options that have already ended. Cancelled booking options and invisible booking options are never offered as a target and are refused if they are submitted anyway. Booking options that are only visible with a direct link can be chosen. Before the transfer, warnings are shown when the target has a different type or price or when form data of a user would be lost. Requires `mod/booking:subscribeusers`.
- **CSV export**: the export of booked users now includes the `timebooked` column (date/time the booking was made).
- **Enrol link tracking**: for options that distribute enrol links (`{enrollink}` in rule mails), the tracker and `report.php` show all users who consumed an enrol link, including a column with the **booker who sent the link** to them — so you can tell which enrolled user belongs to which booker.
- **Edit form values (custom form)**: correct the values a participant entered in the custom booking form, one answer at a time (booked users and waiting list tables). PRO feature, gated by `mod/booking:changecustomformofotherusers` (default: manager only); every change is logged to the booking history. See [Custom Form](../booking_conditions/custom_form.md#editing-submitted-values-bookings-tracker) for details and the list of element types that stay read-only.

Users with `mod/booking:updatebooking` see an info hint in the option scope that the **visible columns are configured in the booking instance settings** (Bookings Tracker section of the instance form).

## Booking other users (subscribeusers.php)

When booking other users into an option, the user selector now labels users who already hold a booking with "(is already booked)" or "(booked N times)". If the option allows booking the same user multiple times, already-booked users can be selected and booked again; otherwise they are excluded as before. Teachers/trainers of the option are treated like regular users here and can be booked (again) too.

## Restricted visibility (supervisors)

Booking extensions can restrict **whose** bookings a user is allowed to see (see the [answers restriction API](../booking_extensions/developer-api.md#8-restricting-visible-booking-answers-answersrestriction)). A typical use case is a supervisor who may only see the bookings of their own team members.

When such a restriction applies to the current user, it is enforced consistently in:

- all Bookings Tracker scopes (system, course, instance, option — both view types),
- the legacy report page (`report.php`),
- the "book other users" page (`subscribeusers.php`),
- the booking history, and
- the list of sent messages.

Unrestricted users (e.g. admins, regular managers) see all bookings as usual.

## Sent messages and booking history

The sections "Sent messages" and "Booking history" of the Bookings tracker have capabilities of their own: `mod/booking:viewsentmessages` and `mod/booking:viewbookinghistory`. A user who may open the tracker sees a section only with its capability, in the context of the view (site, course or booking instance). Teachers of a booking option open their own option in the tracker without a capability, but they need these capabilities for the two sections like everyone else (since version 10.2.2). See [Capabilities](../capabilities/README.md).

---

## See also

- [Capabilities](../capabilities/README.md) — who may see and manage what
- [Booking extensions](../booking_extensions/README.md) — extension-provided restrictions and features
- [Sub-bookings](../subbookings/README.md), [Booking conditions](../booking_conditions/README.md)
