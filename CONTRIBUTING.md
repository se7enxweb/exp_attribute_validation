# Contributing to exp_attribute_validation

Thank you for helping.

## Before you start

- For a bug, open an issue with the version, the PHP version, the rule (the INI group) and the value that was
  accepted or refused wrongly.
- For a new rule type, open an issue first: type names and their settings are public interface.
- Security problems: never in an issue, see [SECURITY.md](SECURITY.md).

## Working on the code

```bash
git clone https://github.com/se7enxweb/exp_attribute_validation.git
cd exp_attribute_validation
php tests/run.php
php tests/fallback.php
for f in $(find . -name '*.php'); do php -l "$f"; done
```

## Rules of the code

- PHP 7.4 syntax as the floor (no `match`, no constructor promotion, no union types, no nullsafe operator), and no
  function deprecated in the newest PHP.
- Class names start with `expAttributeValidation`, file names are the lower-case class name.
- A rule type never translates: it returns an `expAttributeValidationViolation` with an English source and
  `%placeholders`; add the source to every `translations/*/translation.ts`.
- A new rule type needs: the class in `classes/rules/`, its name in `expAttributeValidation::$builtInTypes`, its
  settings documented in `settings/attributevalidation.ini.append.php` and `doc/USAGE.md`, and tests in
  `tests/run.php` for passing, failing and empty values.
- An empty field passes every rule except `required_if`; keep it that way, "required" belongs to the class.

## Commits and pull requests

- Small, focused commits. Messages start with `Added:`, `Updated:`, `Removed:` or `Renamed:` and say what changed
  and why.
- Every pull request runs `php tests/run.php` green on PHP 7.4 and the newest PHP.
