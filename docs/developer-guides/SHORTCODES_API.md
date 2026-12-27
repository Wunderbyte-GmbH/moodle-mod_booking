[Back to the developer guides](README.md)

# Shortcodes — Developer API

For the shortcodes themselves and their arguments, see [Shortcodes](../user/shortcodes/README.md).

## The shortcode password

All shortcodes of mod_booking start with `shortcodes_handler::validatecondition()`. It returns an array with three keys:

| Key | Meaning |
|-----|---------|
| `error` | `1` when the shortcode must not be rendered (shortcodes turned off, wrong password, no PRO licence, missing argument). |
| `message` | The text to return instead of the shortcode in that case. |
| `warning` | HTML to put in front of everything the shortcode returns. Empty when there is nothing to warn about. |

```php
$error = shortcodes_handler::validatecondition($shortcode, $args, true, $requiredargs);
if ($error['error'] === 1) {
    return $error['message'];
}
// ...
return $error['warning'] . $out;
```

The warning tells admins (capability `moodle/site:config`) that the shortcode is used without the shortcode password (`booking | shortcodespassword`), which will become mandatory in a future version.

Plugins with shortcodes of their own that do not enforce the password yet only ask for the warning and put it in front of their output:

```php
return shortcodes_handler::missing_password_warning((string)$shortcode, $args) . $out;
```

## Hardcoded shortcodes

A page that renders a shortcode itself needs no password: nobody typed the shortcode into a text, and the admin has no place to add the password to it. Such a page must say so, because the callback of a shortcode cannot tell where its shortcode comes from.

For a shortcode that goes through the filter, replace `format_text()` by `shortcodes_handler::render_trusted()`:

```php
echo shortcodes_handler::render_trusted("[mycourselist sort=1]", FORMAT_HTML);
```

For a direct call of the callback, wrap it into `shortcodes_handler::run_trusted()` and name the shortcode:

```php
echo shortcodes_handler::run_trusted(
    'mycourselist',
    fn() => shortcodes::mycourselist('mycourselist', $arguments, '', (object)[], fn($a) => $a)
);
```

In both cases the shortcode is rendered without the password and without the warning.

How it works and what to keep in mind:

- The mark "trusted" is kept in the memory of the request. An argument like `trusted=1` would not do, anybody could write it into a text.
- The trust is for **one use of one shortcode**. `render_trusted()` trusts the shortcode the text starts with, `run_trusted()` the one it is given. The first check of a shortcode with this name takes the trust. Texts of users that are rendered inside of the shortcode (the description of a booking option in a list) are therefore not trusted, and neither is a second shortcode in the text.
- The name is the one the shortcode is used with (`$shortcode` of the callback). For a shortcode with several names, that is the name in the text.
- Values of users that become arguments of a hardcoded shortcode must be cleaned (`PARAM_INT`, `PARAM_ALPHANUM`). A `]` in such a value closes the shortcode and starts a text of its own. A shortcode in there is not trusted, but it is rendered like in any other text.
- When the trust is not used (shortcodes are turned off, the shortcode does not exist), it ends with the call, also after an exception.
