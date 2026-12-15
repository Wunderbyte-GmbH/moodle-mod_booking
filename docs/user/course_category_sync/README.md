[Back to parent section](../README.md)

# Course category sync

The course category sync links a booking instance to a Moodle course category. From then on, every course
that is created in this category automatically gets a booking option in the booking instance, named after the
course. Optionally, the created booking option is connected to the course, the users enrolled in the course are
booked into it, and their bookings are completed when they complete the course.

Typical use: a department creates its courses in its own course category, as it always did, and wants every
course to appear in one booking catalogue without creating the booking options by hand. Enrolments that happen
outside of Booking (manual enrolment, self enrolment, cohort sync) then show up as bookings, so the Bookings
tracker, certificates and booking rules work for them too.

> The sync works in one direction: from the course and its enrolments to the booking option. It never creates
> courses and never enrols users on its own. Enrolling booked users is still done by the connected course of the
> booking option, see [Linked Moodle course](../booking-option/06-moodle-course.md).

This feature requires **Booking PRO**.

---

## Table of contents

1. [Quick setup path](#1-quick-setup-path)
2. [Settings of the booking instance](#2-settings-of-the-booking-instance)
3. [How a booking option is created](#3-how-a-booking-option-is-created)
4. [Courses that already exist: "Sync now"](#4-courses-that-already-exist-sync-now)
5. [Enrolment sync](#5-enrolment-sync)
6. [Completion sync](#6-completion-sync)
7. [Automatically created booking options](#7-automatically-created-booking-options)
8. [Background tasks](#8-background-tasks)
9. [Troubleshooting](#9-troubleshooting)

---

## 1. Quick setup path

1. Create a course category for the courses you want in the catalogue (or use an existing one). It must not be
   the category of the course the booking instance is in (see [section 2](#2-settings-of-the-booking-instance)).
2. Optional: create a booking option template with the settings every created booking option should have
   (price, availability, texts, ...). See [Booking option form](../booking-option/README.md).
3. Open the settings of the booking instance (*Edit settings* of the Booking activity), section
   **Course category sync**.
4. Choose the category under **Course category: create a booking option for every new course**, choose the
   template, and tick the three checkboxes you need. Save.
5. If the category already contains courses, click **Sync the linked course category now** (in the settings
   below the checkboxes, or in the navigation of the booking instance) and confirm. The booking options for the
   existing courses are created with the next cron run.
6. From now on, every new course in the category gets its booking option a few minutes after it was created.

---

## 2. Settings of the booking instance

All settings are in the section **Course category sync** of the booking instance settings. They are only shown
with Booking PRO.

| Setting | Meaning |
|---------|---------|
| **Course category: create a booking option for every new course** | The linked category. *Do not create booking options automatically* turns the feature off. Only courses created **directly** in this category count, courses in subcategories are ignored. |
| **Template for automatically created booking options** | The booking option template the created booking options are made from. Without a template the booking option only gets its name and the default values of the option form. The name is always the full name of the course and is not taken from the template. |
| **Connect the new course to the created booking option** (default: on) | The created booking option gets the course as its connected course, so users who book the option are enrolled in the course by Booking. Off: the booking option is created without a connected course. |
| **Book the users enrolled in the course into the created booking option** (default: off) | Turns on the [enrolment sync](#5-enrolment-sync): users enrolled in the course by any method are booked into the booking option and removed again when they lose their enrolment. |
| **Complete the booking when the course is completed** (default: off) | Turns on the [completion sync](#6-completion-sync): a user who completes the course gets the booking completed with the completion date of the course. |
| **Sync the linked course category now** | Link to the page that creates the booking options for the courses already in the category, see [section 4](#4-courses-that-already-exist-sync-now). Only shown when a category is saved. |

The last four settings are hidden while no category is linked.

**Why the own category cannot be linked.** The category of the course the booking instance is in is not offered
in the list. A booking option of this instance can create its own connected course ("Create new course" in the
option form), and that course is created in this category. If the category were linked, the new course would
trigger another booking option, which could create another course, and so on. The same rule applies to every
instance: the category that contains its own course is never acted on.

---

## 3. How a booking option is created

1. A course is created directly in the linked category: by hand, by the upload course tool, by a restore or a
   course copy into a **new** course, or by any other plugin. A restore into an existing course does not count.
2. Booking notices the new course after the course has been saved completely and queues one background task per
   booking instance that links the category. Sites without a linked category pay nothing for this check.
3. The task runs with the next cron run (usually within a minute) and creates the booking option:
   - the name is the full name of the course,
   - all other fields come from the template, if one is chosen,
   - the course is set as connected course when **Connect the new course** is on,
   - the booking option remembers which course it was created for (see [section 7](#7-automatically-created-booking-options)).
4. With the enrolment sync on, the users already enrolled in the course (e.g. a course restored or copied with
   its users) are booked right away.

The task reads the settings when it runs, not when it was queued: if the category was unlinked in the meantime,
nothing is created. A course never gets a second booking option in the same instance, also when Moodle delivers
the event twice or when the course is one Booking itself created as the connected course of another booking
option of this instance.

A course copy that Booking itself started (duplicating the connected course of a booking option) does not
create a new booking option: the copy belongs to the option that started it.

---

## 4. Courses that already exist: "Sync now"

Linking a category only covers courses created **after** the link was saved. For the courses that are already
in the category, use **Sync the linked course category now**:

- Where: in the instance settings below the checkboxes of the section, and as an entry in the navigation of the
  booking instance (both only when a category is saved).
- Who: users who may edit the booking instance (capability `mod/booking:updatebooking`).
- The page shows how many courses the category contains and how many of them have no booking option in this
  instance yet, and whether the users enrolled in the courses are booked (that depends on the saved enrolment
  sync setting). Save your changes to the settings first: the page uses the saved settings.
- **Sync now** queues a background task. It creates the missing booking options exactly as if the courses had
  just been created, gives the enrolment sync rule to the booking options that were created automatically before
  the enrolment sync was switched on, books the enrolled users (enrolment sync on) and completes the bookings of
  users who completed their course already (completion sync on). A course that cannot be handled does not stop
  the others.
- A second click while the task is still waiting does not queue a second task.

Courses that already have a booking option in this instance (connected to them or created for them) are skipped.

---

## 5. Enrolment sync

With **Book the users enrolled in the course into the created booking option**, the enrolments of the course
and the bookings of its booking option are kept in line:

| Situation | Result |
|-----------|--------|
| A user is enrolled in the course, by any method (manual, self enrolment, cohort sync, meta link, database, ...) | The user is booked into the booking option created for the course. |
| The user has no enrolment left in the course | The booking is removed again, without a cancellation mail. |
| The enrolment is suspended | The booking stays. |
| The user cancels the booking | The user is not booked again until a new enrolment is created. |
| The user booked the option themselves (not by the sync) | The booking is never removed by the sync. |
| The user is a course editor (may edit the course) or a teacher of the booking option | Not booked. |

Details of the synced bookings:

- They ignore the limits, availability conditions and prices of the booking option, and the waiting list: the
  course decides who takes part, the booking option follows.
- No booking confirmation mail is sent. [Booking rules](../booking_rules/README.md) on the booking events are
  executed, so a rule can still inform the user if wanted.
- They are made by a background task shortly after the enrolment, one task per course, so a cohort sync of
  thousands of users costs one task.
- For a **self-learning course** (a booking option with a duration), the access of a synced user ends after the
  duration, counted from the booking: the end date is set on the enrolment the user already has. This is only
  possible for enrolment methods that can be edited (manual, self enrolment). Users enrolled by cohort sync, a
  meta link or another synchronised method keep the access that method grants.
- The enrolment sync also works for booking options **without** a connected course: the course is remembered by
  the sync itself.
- Switching the setting on later also books the users already enrolled in the courses of booking options that
  were created automatically before. Switching it off keeps the bookings the sync made, it only stops syncing.

A scheduled task re-syncs every synced course once a night (see [section 8](#8-background-tasks)). It catches
changes that fire no per-user event, e.g. an enrolment method that was enabled or disabled, or an enrolment
start date that was reached.

---

## 6. Completion sync

With **Complete the booking when the course is completed**, a user who completes a course of the linked
category gets the booking in the booking option of that course marked as completed, with the completion date of
the course (not the date the sync ran). This applies to

- the booking option created for the course, connected to it or not, and
- every other booking option of this booking instance that is connected to the course.

A booking that is completed already is not changed. Users who completed the course before they were booked get
their booking completed by the enrolment sync and by **Sync now**.

The site setting *Bookingoption completed when course is completed* (`automaticbookingoptioncompletion`) does
something similar for all connected courses. The completion sync of the category runs first and keeps the
completion date of the course, where the site setting would use the current date.

---

## 7. Automatically created booking options

A booking option created by the sync is an ordinary booking option with one difference: it remembers the course
it was created for. This has two consequences.

**The connected course is locked.** In the option form, *Connected Moodle course* only offers the course the
option was created for, or no course. The form shows the message *This booking option was created
automatically for the course "..."*. Any other course is refused when saving. Otherwise the enrolment sync
could enrol users into one course because they are enrolled in another, and keep them booked and enrolled for
good. To use another course, duplicate the booking option: the copy is a normal booking option.

**The link is not copied.** The link to the source course stays with the created booking option only. It is
not copied into templates made from the option, into duplicates, into recurring or split options, and it is not
restored from a backup. Such copies are normal booking options without enrolment sync.

Deleting the booking option deletes its enrolment sync, the users keep their course enrolments.

---

## 8. Background tasks

All work of the sync runs in the background through cron, so pages stay fast. Make sure cron runs regularly.

| Task | Type | Purpose |
|------|------|---------|
| Booking: Create a booking option for a new course in a linked course category (adhoc task) | adhoc | Creates the booking option for one new course in one booking instance. |
| Booking: Sync the courses of a linked course category with a booking instance (adhoc task) | adhoc | Queued by **Sync now**, handles the courses already in the category. |
| Booking: Sync course enrolments to the automatically created booking option (adhoc task) | adhoc | Books and removes the users of one course after enrolment changes. |
| Booking: Apply the course enrolment sync setting of a booking instance (adhoc task) | adhoc | Queued when the enrolment sync setting of an instance is switched on or off. |
| Booking: Re-sync course enrolments to automatically created booking options | scheduled, every night at 2:xx | Re-syncs every synced course, catches changes without a per-user event. |

The adhoc tasks run as admin, so the created booking options get the full option form, whoever created the
course. Pending and failed adhoc tasks are listed under *Site administration > Server > Tasks > Ad hoc tasks*.

---

## 9. Troubleshooting

| Symptom | Check |
|---------|-------|
| The section **Course category sync** is missing in the instance settings | Booking PRO is required. |
| The category is not in the list | It is the category of the course the booking instance is in, see [section 2](#2-settings-of-the-booking-instance). Move the booking instance to a course in another category, or use another category for the courses. |
| A new course got no booking option | Was the course created **directly** in the linked category (not in a subcategory)? Has cron run since? Check the adhoc tasks. A course that already had a booking option in this instance (e.g. as connected course) gets no second one. |
| Courses that existed before the link got no booking option | They are only handled by **Sync the linked course category now**. |
| Enrolled users are not booked | Is **Book the users enrolled in the course** on, and saved? The user must have an active enrolment and may not be a course editor or a teacher of the booking option. Has cron run? A user who cancelled the booking is only booked again after a new enrolment. |
| A booking vanished | The user lost the last enrolment in the course. Bookings the users made themselves are never removed by the sync. |
| The connected course cannot be changed | The option was created by the sync and is locked to its course, see [section 7](#7-automatically-created-booking-options). Duplicate the option to use another course. |
| The booking is not completed | Is **Complete the booking when the course is completed** on? Course completion must be enabled and reached in the course. A booking that is completed already is not changed. |

---

## Related pages

- [Linked Moodle course](../booking-option/06-moodle-course.md): how a connected course enrols booked users
- [Booking option form](../booking-option/README.md): templates and every field of a booking option
- [Booking rules](../booking_rules/README.md): mails and reminders on booking events
- [Scheduled tasks](../scheduled_tasks/README.md)
- [Bookings Tracker](../reports/README.md): the synced bookings in the reports
