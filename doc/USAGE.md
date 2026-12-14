# Using exp_attribute_validation

## First: what the kernel already checks

Use the class editor for these; they need no rule:

| Need | Built in |
|---|---|
| A field must be filled in | "Required" on the class attribute |
| Text line not longer than N characters | Text line (`ezstring`): "Max string length" |
| Whole number or decimal between bounds | Integer / Float: "Min value", "Max value" |
| A valid email address | the Email datatype (`ezemail`) |
| A valid ISBN | the ISBN datatype (`ezisbn`) |
| A real date | Date / Date and time datatypes |
| Several values from a fixed list | the Selection datatype (`ezselection`) |

The rules of this extension are for everything else, and they run after those checks: a field the datatype already
refused gets no second message (`[GeneralSettings] SkipFieldsWithErrors`).

## How a rule is written

```ini
[RuleSettings]
RuleList[]=<name>

[Rule_<name>]
ContentClass=<class identifier>   # several: article,blog_post  every class: *
Attribute=<attribute identifier>
Type=<type>
Languages[]                       # optional, e.g. Languages[]=ger-DE: only when that translation is edited
Message=                          # optional, your own text
TranslatedMessage[ger-DE]=        # optional, your own text for one interface language
```

Rules are checked in `RuleList` order. By default a field shows the message of its first failing rule
(`[GeneralSettings] MessagesPerField=first`); `all` joins every failing rule's message.

An empty field passes every type except `required_if`. Make the field required in the class when it must always be
filled in.

### Messages

| Placeholder | Value |
|---|---|
| `%attribute` | the field's name |
| `%value` | the value as plain text (for value rules: the offending item) |
| `%min`, `%max`, `%count` | the bounds and the measured count (length, words, range, date) |
| `%other` | the other field's name (date comparison, required_if) |
| `%values` | the allowed values |

The built-in messages are translated in the context `extension/exp_attribute_validation`. A `Message=` text is
translated in the context `extension/exp_attribute_validation/custom`, so a site can translate it in its own
`translation.ts`; `TranslatedMessage[<locale>]` is the quick alternative for a single interface language.

## The rule types

### pattern

```ini
[Rule_product_sku]
ContentClass=product
Attribute=sku
Type=pattern
Pattern=/^[A-Z]{3}-[0-9]{5}$/
Message=An SKU is three capital letters, a dash and five digits.
```

`MustMatch=disabled` turns it round: the text must not match (`Pattern=/lorem ipsum/i`). Patterns are PCRE with
delimiters; add the `u` modifier for Unicode classes such as `\p{L}`. The rule sees the plain text of the field
(markup of rich text removed).

### length and words

```ini
[Rule_article_intro_length]
ContentClass=article
Attribute=intro
Type=length
Min=80
Max=400

[Rule_article_intro_words]
ContentClass=article
Attribute=intro
Type=words
Max=60
```

Characters are counted as characters, not bytes. Rich text (`ezxmltext`) counts its text only. A word is a run of
letters and digits, with apostrophes and hyphens inside it ("well-known" is one word).

### range

```ini
[Rule_product_discount]
ContentClass=product
Attribute=discount
Type=range
Min=0
Max=70
Integer=enabled
```

For a number kept in a text field, or bounds that differ per language or class while the datatype has only one
pair. A comma is read as a decimal point.

### allowed_values and forbidden_values

```ini
[Rule_event_audience]
ContentClass=event
Attribute=audience
Type=allowed_values
Values[]
Values[]=public
Values[]=members
Values[]=staff

[Rule_any_title_placeholders]
ContentClass=*
Attribute=title
Type=forbidden_values
Match=contains
Values[]
Values[]=lorem ipsum
Values[]=todo
```

Comparisons ignore case unless `CaseSensitive=enabled`. For a selection field, every selected option name is
checked. `Match=contains` finds a word or phrase on word boundaries ("todo" does not match "todos").

### unique

```ini
[Rule_event_code_unique]
ContentClass=event
Attribute=code
Type=unique
Scope=class
```

| Scope | Compares with |
|---|---|
| `class` | every published object of the class |
| `subtree` | the published objects below `SubtreeNodeID=<node id>` |
| `siblings` | the published objects under the same parent as the one being edited |

The object being edited never counts against itself. `AllLanguages=enabled` compares across translations,
`CaseSensitive=enabled` makes "ab-1" and "AB-1" different. Datatypes with a sort key (text line, email, integer)
are looked up through the indexed sort key column; others are compared row by row up to
`[UniqueSettings] ScanLimit` rows.

### date

```ini
[Rule_event_start_window]
ContentClass=event
Attribute=start_date
Type=date
Min=today
Max=+18 months

[Rule_event_end_after_start]
ContentClass=event
Attribute=end_date
Type=date
OtherAttribute=start_date
Comparison=after_or_equal
```

`Min` and `Max` take any `strtotime()` expression and are evaluated when the form is checked, so `today` moves with
the calendar. Date fields are compared by day (`Max=today` accepts today); date and time fields by the second.
`Comparison` is `after`, `after_or_equal` (default), `before` or `before_or_equal`. An empty other field passes.

### required_if

```ini
[Rule_event_registration_url]
ContentClass=event
Attribute=registration_url
Type=required_if
OtherAttribute=has_registration
When=equals
Value=1
```

`When` is `filled`, `empty`, `equals` or `not_equals`. A checkbox is `1` when ticked; a selection compares its option
names. Like the kernel's own "Required", it is not checked when the editor stores a draft.

### format

```ini
[Rule_org_website]
ContentClass=organisation
Attribute=website
Type=format
Format=url
Schemes[]
Schemes[]=https

[Rule_org_phone]
ContentClass=organisation
Attribute=phone
Type=format
Format=phone
```

`url` needs a scheme from `Schemes[]` (default http and https) and, for web schemes, a host with a dot.
`email` uses PHP's own address check. `phone` accepts an optional `+`, digits with spaces, dots, dashes, slashes
or parentheses between them, 7 to 15 digits in all; `PhonePattern=` replaces that with your own pattern.

## A rule type of your own

Implement `expAttributeValidationRuleInterface`: one method that gets the field (`$context`) and the rule's
settings, and returns `null` or an `expAttributeValidationViolation`.

```php
class expAttributeValidationExampleRuleIban implements expAttributeValidationRuleInterface
{
    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->isEmpty() )
            return null;
        $iban = strtoupper( str_replace( ' ', '', $context->text() ) );
        $moved = substr( $iban, 4 ) . substr( $iban, 0, 4 );
        $digits = '';
        foreach ( str_split( $moved ) as $char )
            $digits .= ctype_alpha( $char ) ? (string)( ord( $char ) - 55 ) : $char;
        $rest = 0;
        foreach ( str_split( $digits, 7 ) as $part )
            $rest = (int)( $rest . $part ) % 97;
        return ( preg_match( '/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/', $iban ) && $rest === 1 )
            ? null
            : new expAttributeValidationViolation( 'Enter a valid IBAN.' );
    }
}
```

Register it and use it:

```ini
[RuleTypes]
Class[iban]=expAttributeValidationExampleRuleIban

[Rule_member_iban]
ContentClass=member
Attribute=iban
Type=iban
```

The context gives the field (`value`, `text()`, `isEmpty()`, `identifier`, `name`, `dataType`, `language`,
`objectID`) and the other fields of the same form (`fieldValue( 'identifier' )`, `fieldName()`, `hasField()`), so
rules that compare fields need no extra plumbing. One instance is made per type and reused: keep no state.

Both examples ship, working and tested, in `doc/examples/`: `expattributevalidationexampleruleiban.php` (the IBAN
check above) and `expattributevalidationexamplerulenoshouting.php` (type `no_shouting`, used by the demo class).
For your own types, copy one into your extension's `classes/` under your own class name.

## Fields of other datatypes

The handler runs before the kernel copies the form into the draft, so it reads the submitted values itself. The
built-in reader knows text line, text block, rich text, email, URL, integer, float, keywords, checkbox, date, date
and time, and selection. Any other datatype is read from the stored draft through its `toString()`: the rule then
sees the value as it was before this submit. For a datatype of your own, implement
`expAttributeValidationValueReaderInterface` and register it:

```ini
[ValueSettings]
ReaderClass[mydatatype]=myDatatypeValueReader
```

## Checking content that already exists

Rules apply when an object is edited. To find published content that breaks a rule (for instance after adding one,
or after an import):

```bash
php extension/exp_attribute_validation/bin/php/expattributevalidationcheck.php
php extension/exp_attribute_validation/bin/php/expattributevalidationcheck.php --class=event --language=eng-GB --limit=500
```

It reads only and exits with code 1 when a field fails, so an import job can stop on it.

## The demo class

The shipped settings carry rules for a class with the identifier `exp_validation_demo` ("Validation demo"): title,
code, summary, audience, website, contact_email, phone, price (text lines), summary (text block), start_date and
end_date (dates), has_registration (checkbox), registration_url (text line). Create such a class on a test site to
see every rule type at work; on a site without it, the demo rules match nothing.

## Compared with a validating datatype

Another way to validate is a datatype that carries its own check, for example a "regular expression text line"
datatype whose class settings hold the pattern. That works well for a new field, but:

- the field must be of that datatype, so an existing field has to be converted, data included;
- each datatype covers one kind of check (a pattern), not word counts, uniqueness or a comparison with another field;
- the check lives in the class definition, so it moves with packages but cannot differ per siteaccess or language.

This extension leaves the datatype alone and adds the rule beside it, in settings: no data migration, any datatype
with a readable value, several rules per field, rules that look at other fields, and settings that can differ per
siteaccess. When a field truly needs a different storage or editing interface, a datatype is still the right tool;
when it only needs a stricter check, a rule is enough.

## Pitfalls

- Clear the INI cache after changing rules (`php bin/php/ezcache.php --clear-tag=ini`).
- A rule names an attribute identifier, not its name; a typo is reported in the debug log ("Rules name the
  attribute ... which the class does not have") and the rule is skipped.
- A broken `Pattern` is reported and skipped, never applied as "everything fails".
- In the INI file, a line starting with `#` is a comment, so write a pattern that starts with `#` with other
  delimiters (`/.../`).
- Rules run only in the content edit form. Content created by scripts, imports or the REST API is not checked; use
  the audit script for that.
- The unique rule compares with published objects only, not with other editors' unpublished drafts.
