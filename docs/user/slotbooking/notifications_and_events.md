[Back to slot booking](README.md)

# Notifications and events

---

## Notifications come from booking rules

Slot booking sends no mail on its own. Every mail (booking confirmations, reminders, cancellation notices and the mails about a moved slot) is configured with [booking rules](../booking_rules/README.md).

Until version 10.2.1 a moved slot sent a fixed mail to the participant, the examiners and the teachers, which could be turned off with the site setting "Send a mail when a slot is moved". Since version 10.2.2 this mail and the setting no longer exist. **Without a rule on the event "Booking slot moved", moving a slot sends no mail.** Two rule templates bring the mails back, with a text you can change:

| Rule template | Recipient |
|---------------|-----------|
| **Template - Slot moved - Mail to the participant** | the participant whose slot was moved |
| **Template - Slot moved - Mail to teachers** | the teachers of the booking option |

Create a booking rule, choose the template, adapt subject and text and save it. The mails then follow the message preferences of the recipients like every other rule mail.

-----------|-----------------|----------------|
| A participant moves their own slot | the participant | *"Your appointment has been moved"* — *"You have moved your appointment. New time: …"* |
| | the examiners of that slot | *"A participant has rebooked an appointment"* — *"Participant … has rebooked from … to …"* |
| Staff move a participant's slot | the participant and the examiners | *"Your booking slot has been moved"* — *"Your booking slot has been moved. New time: … Reason: …"* |

Everything else — booking confirmations, reminders, cancellation notices — is configured as usual with [booking rules](../booking_rules/README.md).

---

## Events

Slot booking fires three events that booking rules can react on:

| Event | Fired when |
|-------|-----------|
| **Booking slot booked** | A slot booking is created |
| **Booking slot moved** | At least one slot of a booking is moved to a new time |
| **Booking slot cancelled** | Slots are released, or the whole booking is cancelled |

An update that both removes and adds slots fires **both** the moved and the cancelled event.

---

## Placeholders for slot information

Inside a rule mail, these placeholders insert the slots carried by the triggering event:

| Placeholder | Contains |
|-------------|----------|
| `{slotsbooked}` | The booked slots of a *Booking slot booked* event. Outside of this event (e.g. in the regular booking confirmation) it shows the slots of the booking that triggered the mail, or all slots the participant currently holds for the option. |
| `{slotscancelled}` | The cancelled slots of a *Booking slot cancelled* event |
| `{slotsmovedfrom}` | The original slots of a *Booking slot moved* event |
| `{slotsmovedto}` | The new slots of a *Booking slot moved* event |
| `{slotmovereason}` | The reason given for the move in a *Booking slot moved* event. Empty if no reason was given. |
| `{bookedslotsfromevent}` | The slots of whichever of the three events triggered the rule |

Several slots are listed one after another, separated by semicolons, and formatted like option dates (e.g. *"Wed, 24 June 2026, 10:00 AM - 11:00 AM"*). If the event carries no slots, the placeholder resolves to nothing — except `{slotsbooked}`, which then falls back to the booked slots of the booking (see table).

All other [placeholders](../placeholders/README.md) — participant name, option title, links and so on — work as usual.

---

## Recipes

**Confirm a booked slot**

- Rule: *React on event*
- Event: **Booking slot booked**
- Body: `Hello {firstname}, your appointment is confirmed: {slotsbooked}`

**Show the slots in the booking confirmation**

The regular booking confirmation (rule on *Booking option booked* or the confirmation mail template) can use `{slotsbooked}` as well. It lists the slots of the new booking:

- Body: `Hello {firstname}, you booked {title}. Your slots: {slotsbooked}`

**Inform about a move**

- Event: **Booking slot moved**
- Body: `Your appointment was moved from {slotsmovedfrom} to {slotsmovedto}. {slotmovereason}`

> No mail is sent for a move without such a rule. The two rule templates "Slot moved" (see above) are a ready-made start.

**Confirm a cancellation**

- Event: **Booking slot cancelled**
- Body: `The following appointment was cancelled: {slotscancelled}`

**Remind participants the day before**

Use a normal time-based booking rule on the option. Use `{slotsbooked}` to list the participant's own slots — the usual date placeholders (`{dates}`, `{startdate}` …) only show the dates of the option, not the booked slots.

---

## Logs

All three events are written to the Moodle log with the acting user, the affected booking, the number of slots and — for moves — the old and new times plus the reason. The log entry links to the responses page of the option.
