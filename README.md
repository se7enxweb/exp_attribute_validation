# Exponential Attribute Validation

Extra validation rules for the fields of the content classes you already have, written in an INI file instead of a
new datatype. A rule names a class, a field and a type; the editor sees its message next to the field, exactly where
the kernel's own errors appear, and the draft is not published until the value passes.

```ini
[Rule_event_code_format]
ContentClass=event
Attribute=code
Type=pattern
Pattern=/^[A-Z]{2}-[0-9]{4}$/
Message=Use two capital letters, a dash and four digits, for example EV-2026.
```

## What it solves

The kernel checks what each datatype knows: a required field, the maximum length of a text line, the bounds of an
integer, the shape of an email or ISBN field. Everything else, such as "an event code looks like EV-2026", "a
summary has 20 to 60 words", "the end date is not before the start date" or "the registration address is needed when
registration is ticked", used to mean a custom datatype per rule, and a data migration to switch an existing field
to it. This extension keeps your fields and datatypes as they are and adds the rules on top.

## Rule types

| Type | Checks | Main settings |
|---|---|---|
| `pattern` | a regular expression (or its absence) | `Pattern`, `MustMatch` |
| `length` | characters of the text (rich text: its text only) | `Min`, `Max` |
| `words` | words of the text | `Min`, `Max` |
| `range` | a number between bounds | `Min`, `Max`, `Integer` |
| `allowed_values` | one of a list (every option of a selection) | `Values[]`, `CaseSensitive` |
| `forbidden_values` | none of a list, whole value or word/phrase | `Values[]`, `Match`, `CaseSensitive` |
| `unique` | no other published object holds the value | `Scope` (class, subtree, siblings), `SubtreeNodeID` |
| `date` | a date window and/or a comparison with another date field | `Min`, `Max`, `OtherAttribute`, `Comparison` |
| `required_if` | filled in when another field is filled, empty or has a value | `OtherAttribute`, `When`, `Value` |
| `format` | a web address, email address or phone number | `Format`, `Schemes[]`, `PhonePattern` |
| your own | any PHP class implementing `expAttributeValidationRuleInterface` | yours |

Every rule can be limited to content languages (`Languages[]`) and can carry its own message (`Message=`, translated
through the extension's translation context, or `TranslatedMessage[<locale>]=`).

## Install

```bash
composer require se7enxweb/exp_attribute_validation
```

Activate it in `settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_attribute_validation
```

Then regenerate the autoloads and clear the caches:

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-tag=ini --clear-id=translation
```

On Exponential 6 the whole deploy is one command: `php console exp:velocity deploy`.

## Configure

Write your rules in `settings/override/attributevalidation.ini.append.php` (or a siteaccess, or your site
extension). The shipped `settings/attributevalidation.ini.append.php` documents every setting and holds a commented
set for the demo class `exp_validation_demo` (it matches nothing on a site without that class). See [doc/USAGE.md](doc/USAGE.md) for every rule type with
examples, and [doc/INSTALL.md](doc/INSTALL.md) for the steps in detail.

Check content that was stored before a rule existed:

```bash
php extension/exp_attribute_validation/bin/php/expattributevalidationcheck.php --class=event
```

## How it hooks in

The extension registers a content edit handler (`content.ini [EditSettings] ExtensionDirectories[]`). The kernel
calls its `validateInput()` on every content edit submit, after the datatypes have checked their own fields. The
handler reads the submitted values, runs the rules and marks each failing field with the kernel's own validation
error, so the admin designs show the message at the field and every design lists it in the form's error summary.
No template override is needed.

## Compatibility

| | |
|---|---|
| Exponential | 6.x |
| PHP | 7.4 - 8.6 |
| Databases | every database the kernel supports (the unique rule uses plain, escaped SQL) |

**Older installs:** the content edit handler interface it uses is the same in the 4.x and 5.x legacy kernels, so
the extension also runs there; translations and the error display follow the design you use.

## Tests

```bash
php tests/run.php        # every rule type, rule selection, messages, value reading, the edit handler
php tests/fallback.php   # the handler in a process whose autoload map does not know the extension yet
```

## License

GNU General Public License v2.0 or (at your option) any later version, see [LICENSE](LICENSE).
Copyright (C) 1998 - 2026 Exponential Foundation and 7x.
