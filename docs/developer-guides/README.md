[Back to parent section](../README.md)

# Developer guides — How other plugins work with Booking

This page is the starting point for plugins that extend mod_booking or react to it. It names the right interface for each need and links the detailed guide.

---

## Which interface do I need?

| My plugin wants to… | Use | Guide |
|---------------------|-----|-------|
| Hide booking options from users by a rule, in all lists | Hook `restrict_options` | [Hooks](HOOKS_API.md#restrict_options) |
| Block booking or buying an option and say why | Hook `option_purchasable`, or `bookingrestriction` in a booking extension | [Hooks](HOOKS_API.md#option_purchasable), [Booking extensions](BOOKING_EXTENSIONS_API.md#11-workflow-classes) |
| Let users accept terms before booking and keep the acceptance | Hooks `booking_policy`, `booking_policy_accepted` | [Hooks](HOOKS_API.md#booking_policy) |
| Link the accepted terms in the confirmation email | Hook `accepted_terms`, placeholder `{acceptedterms}` | [Hooks](HOOKS_API.md#accepted_terms) |
| Refund the buyers itself when an option is cancelled | Hook `option_cancel_refund` | [Hooks](HOOKS_API.md#option_cancel_refund) |
| Add rows (price, terms, fees) to the summaries of a slot booking | Hooks `booking_review`, `booking_change_review`, `booking_extension_review` | [Hooks](HOOKS_API.md#slot-booking-summaries) |
| Do something after a booking, a cancellation or a change | Moodle events | [Integrations](INTEGRATIONS.md#events) |
| Read or book from outside of Moodle | Web services | [Integrations](INTEGRATIONS.md#web-services) |
| Show a list of booking options on a page of its own | Shortcodes, rendered as trusted | [Shortcodes](SHORTCODES_API.md) |
| Add fields to the option form, placeholders, rules or rule conditions, elements of the booking form | Booking extension (subplugin) | [Booking extensions](BOOKING_EXTENSIONS_API.md) |
| Decide who confirms bookings, who may book for others, whose bookings are visible | Booking extension (subplugin) | [Booking extensions](BOOKING_EXTENSIONS_API.md#11-workflow-classes) |
| Work together with the shopping cart, entities or certificates | Callbacks of these plugins | [Integrations](INTEGRATIONS.md#plugins-booking-works-with) |

**Filter or hook?** Both narrow a list of booking options, but they answer different questions:

- *What belongs on this page?* Use a custom field as an argument of the shortcode, e.g. `[allbookingoptions organisation="library"]`. It is set by the person who writes the page and applies to this one list.
- *May this user see the option at all?* Use the hook `restrict_options`. The rule is set by a plugin and applies everywhere the hook is asked. Do not use it to sort or group options by content.

---

## Extending parts of mod_booking itself

These guides describe classes that are found in a directory of mod_booking. Whether a booking extension can bring them too is stated here.

| Guide | From a booking extension? |
|-------|---------------------------|
| [Placeholders](PLACEHOLDERS_API.md) | yes |
| [Booking rules](BOOKING_RULES_API.md) | rule types and conditions: yes; actions: no |
| [Availability conditions](AVAILABILITY_CONDITIONS_API.md) | no, use the hook `option_purchasable` or `bookingrestriction` |
| [Campaigns](CAMPAIGNS_API.md) | no |
| [Sub-bookings](SUBBOOKINGS_API.md) | no |
| [Check answers](CHECKANSWERS_API.md) | no |

"No" means that the class has to be added to mod_booking, e.g. with a pull request.
