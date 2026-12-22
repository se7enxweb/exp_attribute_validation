# Changelog

## 1.0.1

Updated: the rules, rule types and value readers are read once per request and siteaccess, so a persistent PHP
worker (Velocity) applies attributevalidation.ini changes and per-siteaccess rules.

## 1.0.0

Added: validation rules for the fields of existing content classes, configured in attributevalidation.ini per
class, field and (optionally) content language, checked by a content edit handler on every content edit submit.
Added: the rule types pattern, length, words, range, allowed_values, forbidden_values, unique (class, subtree or
siblings), date (window and comparison with another date field), required_if and format (URL, email, phone).
Added: rule types of your own through expAttributeValidationRuleInterface ([RuleTypes] Class[]), with an example
type (no_shouting) in doc/examples.
Added: value readers for the kernel datatypes that hold a checkable value, and readers of your own through
expAttributeValidationValueReaderInterface ([ValueSettings] ReaderClass[]).
Added: messages next to the field and in the error summary, the kernel's way; built-in messages translated in
seven languages; Message= and TranslatedMessage[] per rule.
Added: bin/php/expattributevalidationcheck.php, a read-only audit of published content against the rules.
Added: kernel-free tests (tests/run.php, tests/fallback.php).
