[Back to the developer guides](README.md)

# Hooks — Developer API

mod_booking asks other plugins at certain points with [Moodle hooks](https://moodledev.io/docs/apis/core/hooks). Any plugin type can answer them, it does not have to be a booking extension. Without a plugin that answers, Booking behaves as if the hook did not exist.

| Hook (`mod_booking\hook\…`) | Question or purpose |
|------|---------|
| [`restrict_options`](#restrict_options) | Which booking options may be shown to this user? |
| [`option_purchasable`](#option_purchasable) | May this option be booked or bought now? |
| [`booking_policy`](#booking_policy) | Which terms does the user have to accept before booking? |
| [`booking_policy_accepted`](#booking_policy) | Tells which terms were accepted with a booking |
| [`accepted_terms`](#accepted_terms) | Which terms did the user accept with the booking? For messages |
| [`option_form`](#option_form) | Adapts the form of a booking option |
| [`option_saved`](#option_saved) | Tells that an option was saved, in the form or in any other way |
| [`assistant_option_fields`](#assistant_option_fields) | Which custom fields should the AI assistant fill for a new option? |
| [`option_cancel_refund`](#option_cancel_refund) | Does a plugin refund the buyers itself when the option is cancelled? |
| [`booking_review`](#slot-booking-summaries) | Rows for *Review booking* of a slot booking |
| [`booking_change_review`](#slot-booking-summaries) | Rows for *Review change* of a slot booking |
| [`booking_extension_review`](#slot-booking-summaries) | Rows for *Extend booking* of a slot booking |

**For administrators:** *Site administration → Development → Hooks overview* (`/admin/hooks.php`) lists every hook with the plugins that answer it. Look there first when booking options are missing or cannot be booked and Booking itself gives no reason.

---

## Answering a hook

Register the callback in `db/hooks.php` of your plugin:

```php
defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \mod_booking\hook\restrict_options::class,
        'callback' => [\local_myplugin\hook_callbacks::class, 'restrict_options'],
    ],
];
```

Then increase the version of your plugin or purge the caches, so that Moodle finds the callback.

---

## `restrict_options`

Restricts which booking options are shown, e.g. only those of published providers. The answer is a condition for the SQL of the list. A list therefore needs no extra query per option.

| Member | Meaning |
|--------|---------|
| `userid` | User who looks at the options, `0` for a visitor who is not logged in. In lists, a guest login comes with the id of the guest user; `isguestuser($hook->userid)` recognises it. |
| `add_condition(string $sql, array $params = [])` | Shows only the options that meet the condition. Conditions of several plugins are combined with AND, so a plugin can only narrow the result. |

```php
public static function restrict_options(\mod_booking\hook\restrict_options $hook): void {
    if ($hook->userid && has_capability('local/myplugin:viewall', \context_system::instance(), $hook->userid)) {
        return; // Nothing is restricted for this user.
    }
    $hook->add_condition(
        "bookingid NOT IN (SELECT b.id
                             FROM {booking} b
                             JOIN {local_myplugin_closed} c ON c.courseid = b.course
                            WHERE c.closed = :mypluginclosed)",
        ['mypluginclosed' => 1]
    );
}
```

### Rules for the condition

- Write the columns of `{booking_options}` **without a table alias** (`id`, `bookingid`, `text`…). Inside of a subquery, use aliases of your own.
- Columns of custom fields are not available. Use a subquery on `{customfield_data}`.
- Start the parameter names with the name of your plugin. A name that is used twice throws a `coding_exception`.
- The condition must work on all databases Moodle supports.
- The hook is asked for every list. Keep the callback cheap and remember results within the request.
- Lists are cached by their SQL. When data changes that your condition reads, purge them:

```php
\cache_helper::purge_by_event('setbackoptionstable');
```

- Return the same SQL for as many users as possible. Users with the same condition share a cached list, users with different conditions never do.

### Where it applies

| Place | Behaviour |
|-------|-----------|
| Lists of booking options built with `booking::get_options_filter_sql()`: booking activity, shortcodes (also those of other plugins), lists in the Moodle app, web service `mod_booking_bookings` | The option is missing |
| Page of the option (`optionview.php`) | "This booking option is not available", status 404, without the title |
| Page of the option in the Moodle app | Error with the same text |
| Shortcode `[bookingoptionview]` | The text instead of the button. Further options of a merged calendar are left out. |
| Web services `mod_booking_get_booking_option_description`, `mod_booking_load_pre_booking_page` (steps of a booking) and `mod_booking_get_slots` | Error |
| Global search (options and sub-bookings) | The option is not found |

### Where it does not apply

- **Own bookings.** Users always see the options they have booked, are on the waiting list for or have reserved.
- **Booking.** The hook hides, it is no lock: services that book or put into the cart (`mod_booking_bookit`, `mod_booking_allow_add_item_to_cart`) do not ask it. Answer `option_purchasable` too when the option must not be booked.
- **Management:** bookings tracker, reports, the search for options in forms.
- **Calendar events** that were already created for an option.

To ask for one option in your own code, use `\mod_booking\booking_option::is_shown_to_user($optionid, $userid)`, or `require_shown($optionid)`, which throws an exception for the current user.

---

## `option_purchasable`

Blocks booking, e.g. while the seller may not sell. The option stays visible and shows the reason in place of the booking button.

| Member | Meaning |
|--------|---------|
| `optionid`, `context`, `userid` | Option, its module context and the user who wants to book |
| `set_not_purchasable(string $reason = '')` | Blocks booking. Without a reason, "Currently not bookable" is shown. With several plugins, the first reason counts. |

```php
public static function option_purchasable(\mod_booking\hook\option_purchasable $hook): void {
    if (\local_myplugin\seller::is_blocked($hook->context)) {
        $hook->set_not_purchasable(get_string('sellerblocked', 'local_myplugin'));
    }
}
```

- The hook is asked per option and user, also for every option of a list. Remember results within the request.
- Users with `mod/booking:overrideboconditions` in the system context are not blocked.
- It also applies to options without a price. When only sales must stop, check the price in the callback.

---

## `booking_policy`

Adds terms to the step *Booking policy*, e.g. the terms and conditions of a seller. The user has to accept them in addition to the booking policy of the booking instance.

| Member | Meaning |
|--------|---------|
| `optionid`, `context`, `userid` | Option, its module context and the user who wants to book |
| `bookeddirectly` | `true` when the user books without the shopping cart, i.e. the option has no price for them. Otherwise the checkout can show the terms. |
| `set_policy(string $reference, string $title, string $label, \Closure $content)` | The terms: a reference that names them and their version, the heading of the closed text, the text of the checkbox, and a function that returns the terms as safe HTML. With several plugins, the first terms count. |

After the booking, `booking_policy_accepted` hands the `reference` back with `optionid`, `answerid` (id in `booking_answers`), `userid` and `timeaccepted`.

```php
public static function booking_policy(\mod_booking\hook\booking_policy $hook): void {
    if ($hook->bookeddirectly && $terms = \local_myplugin\terms::for_context($hook->context)) {
        $hook->set_policy('local_myplugin:' . $terms->version, $terms->title, $terms->label, fn() => $terms->html());
    }
}

public static function booking_policy_accepted(\mod_booking\hook\booking_policy_accepted $hook): void {
    if (str_starts_with($hook->reference, 'local_myplugin:')) {
        \local_myplugin\terms::store_acceptance($hook->reference, $hook->answerid, $hook->userid, $hook->timeaccepted);
    }
}
```

- The hook is asked per option and user, also for every option of a list. Remember results within the request; the text is only built when it is shown.
- When the reference changes, the user has to accept again before booking.
- Joining the waiting list counts as a booking: `booking_policy_accepted` comes then, not again when the user moves up.
- Nobody is asked when somebody books for another user. Users with `mod/booking:overrideboconditions` in the system context are not blocked.
- `booking_policy_accepted` goes to every plugin. Check that the reference is yours.

---

## `accepted_terms`

Asked when a message contains the placeholder `{acceptedterms}`. The plugin that keeps the acceptance (see [`booking_policy`](#booking_policy)) gives the link.

| Member | Meaning |
|--------|---------|
| `optionid`, `userid` | Option and the user who receives the message |
| `set_terms(string $title, \moodle_url $url)` | Text of the link and the page with exactly the accepted version. It should be readable without login and stay available. With several plugins, the first terms count. |

Without an answer the placeholder is empty, and a section `{#acceptedterms}…{/acceptedterms}` is left out.

---

## `option_form`

Sent when the form of a booking option is complete and holds its values, both when it is shown and when it is submitted. Use it for custom fields your plugin owns.

| Member | Meaning |
|--------|---------|
| `mform` | The form (`MoodleQuickForm`) |
| `cmid`, `optionid` | Booking instance and option; `optionid` is 0 for a new option |

```php
public static function option_form(\mod_booking\hook\option_form $hook): void {
    $mform = $hook->mform;
    if (!$mform->elementExists('customfield_level')) {
        return; // Hidden by the form configuration.
    }
    if (!$mform->isSubmitted() && !$mform->getElementValue('customfield_level')) {
        $mform->getElement('customfield_level')->setValue('beginner');
    }
    $mform->addFormRule(static fn(array $data) => empty($data['customfield_level'])
        ? ['customfield_level' => get_string('required')] : true);
}
```

It is only sent for the form. Options are also created by import, web service, duplication and the AI assistant; use [`option_saved`](#option_saved) for these.

---

## `option_saved`

Sent at the end of every save of a booking option, whether it comes from the form, an import, a web service, a duplication or the AI assistant, and also if nothing changed. Use it to complete custom fields your plugin owns.

| Member | Meaning |
|--------|---------|
| `optionid` | The option, with all its data stored |
| `isnew` | Whether the option was created just now |

If you change the option, call `\mod_booking\booking_option::purge_cache_for_option($optionid)` afterwards. Do not call `booking_option::update()`, it would send the hook again. For a log of changes use the event `bookingoption_updated`; it is not sent for new options.

---

## `assistant_option_fields`

Asked when the AI assistant gets the description of its skills for booking options. `add_field(string $shortname, string $instruction)` names a custom field the assistant should fill for a new option, with one short English sentence on what belongs there. Keep it short, because it is part of every request.

---

## `option_cancel_refund`

Asked in the actions of a booking option that has a price, when the shopping cart is installed. Normally the shopping cart cancels such an option and pays the money back; this needs the cashier capability. A plugin that refunds the buyers itself says so:

| Member | Meaning |
|--------|---------|
| `optionid`, `context` | Option and its module context |
| `set_handled()` | The plugin refunds the buyers |

The option is then cancelled with the dialog of Booking. **Booking does not refund anybody in that case.** The plugin has to observe the event `\mod_booking\event\bookingoption_cancelled` and pay the money back.

---

## Slot booking summaries

Three hooks add rows to the summaries a user sees before confirming. Booking shows start, end, duration, location and its own price; a plugin adds what only it knows, e.g. a price from its own tariff.

| Hook | When | Data |
|------|------|------|
| `booking_review` | Step *Review booking* before a slot booking is confirmed | `optionid`, `userid`, `ranges` (selected time ranges, each `['start' => int, 'end' => int]`), `get_duration()`, `get_start()` |
| `booking_change_review` | Step *Review change* when a user-defined slot is moved, shortened or extended | `optionid`, `userid`, `oldstart`, `oldend`, `newstart`, `newend`, `now` |
| `booking_extension_review` | Dialog *Extend booking*, asked once for every possible new end | `optionid`, `userid`, `start`, `oldend`, `newend` |

All three have the same method:

```php
$hook->add_row(string $label, string $value, bool $total = false, bool $warning = false);
```

`$total` emphasises the row (e.g. the amount to pay), `$warning` shows the value as a warning (e.g. a cancellation fee). The value is plain text and is escaped by the template. The rows only inform, they do not change the price.

---

## Testing

`redirectHook()` answers a hook in a PHPUnit test without a plugin:

```php
$this->redirectHook(\mod_booking\hook\restrict_options::class, function ($hook): void {
    $hook->add_condition('bookingid <> :testbookingid', ['testbookingid' => 42]);
});
```

---

## See also

- [Which interface do I need?](README.md)
- [Booking extensions](BOOKING_EXTENSIONS_API.md)
- [Integrations: events, web services, other plugins](INTEGRATIONS.md)
