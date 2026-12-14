<?php /* #?ini charset="utf-8"?

# exp_attribute_validation: extra validation rules for the fields of existing content classes, without
# writing a datatype. Put your own rules in settings/override/attributevalidation.ini.append.php (or a
# siteaccess, or your site extension's settings), never in this file.

[GeneralSettings]
# disabled: no rule is checked anywhere (the edit handler does nothing)
Enabled=enabled
# The attribute base of the content edit form. Only a custom edit module would change it.
AttributeBase=ContentObjectAttribute
# first: one message per field, the first rule that fails (as the datatypes do)
# all: every failing rule of the field, joined into one message
MessagesPerField=first
# enabled: a field the datatype itself already refused gets no extra message
SkipFieldsWithErrors=enabled

[RuleSettings]
# The rules, in the order they are checked. Each name refers to a group [Rule_<name>] below.
#
#   [Rule_<name>]
#   ContentClass=article           a class identifier, several separated by commas, or * for every class
#   Attribute=title                the attribute identifier
#   Type=length                    pattern, length, words, range, allowed_values, forbidden_values,
#                                  unique, date, required_if, format, or a type of your own ([RuleTypes])
#   Languages[]                    optional: only when editing these content languages (e.g. ger-DE)
#   Message=                       optional: your own message instead of the built-in one; it is translated
#                                  in the context extension/exp_attribute_validation/custom, and may use
#                                  %attribute, %value and the type's placeholders (%min, %max, %count, %other)
#   TranslatedMessage[ger-DE]=     optional: the message for one interface language, without a .ts file
#   ...                            the type's own settings (see the examples and doc/USAGE.md)
#
# Every rule passes an empty field, except required_if: use the class's "Required" for plain required fields.
RuleList[]
# Rules for the demo class "exp_validation_demo" (doc/USAGE.md "The demo class"); on a site without that
# class they never match anything. Remove these lines in your override if you like a clean list.
RuleList[]=demo_title_length
RuleList[]=demo_title_no_placeholder
RuleList[]=demo_title_no_shouting
RuleList[]=demo_code_format
RuleList[]=demo_code_unique
RuleList[]=demo_summary_words
RuleList[]=demo_audience_values
RuleList[]=demo_website_url
RuleList[]=demo_contact_email
RuleList[]=demo_phone
RuleList[]=demo_price_range
RuleList[]=demo_start_date_window
RuleList[]=demo_end_date_after_start
RuleList[]=demo_registration_url_required
RuleList[]=demo_registration_url_format

[Rule_demo_title_length]
ContentClass=exp_validation_demo
Attribute=title
Type=length
Min=5
Max=80

[Rule_demo_title_no_placeholder]
ContentClass=exp_validation_demo
Attribute=title
Type=forbidden_values
Match=contains
Values[]
Values[]=lorem ipsum
Values[]=untitled
Values[]=todo

[Rule_demo_title_no_shouting]
ContentClass=exp_validation_demo
Attribute=title
# a rule type of your own, registered under [RuleTypes] below
Type=no_shouting
MaxCapitalShare=60

[Rule_demo_code_format]
ContentClass=exp_validation_demo
Attribute=code
Type=pattern
Pattern=/^[A-Z]{2}-[0-9]{4}$/
Message=Use two capital letters, a dash and four digits, for example EV-2026.
TranslatedMessage[ger-DE]=Zwei Großbuchstaben, ein Bindestrich und vier Ziffern, zum Beispiel EV-2026.

[Rule_demo_code_unique]
ContentClass=exp_validation_demo
Attribute=code
Type=unique
Scope=class

[Rule_demo_summary_words]
ContentClass=exp_validation_demo
Attribute=summary
Type=words
Min=5
Max=40

[Rule_demo_audience_values]
ContentClass=exp_validation_demo
Attribute=audience
Type=allowed_values
Values[]
Values[]=public
Values[]=members
Values[]=staff

[Rule_demo_website_url]
ContentClass=exp_validation_demo
Attribute=website
Type=format
Format=url
Schemes[]
Schemes[]=https

[Rule_demo_contact_email]
ContentClass=exp_validation_demo
Attribute=contact_email
Type=format
Format=email

[Rule_demo_phone]
ContentClass=exp_validation_demo
Attribute=phone
Type=format
Format=phone

[Rule_demo_price_range]
ContentClass=exp_validation_demo
Attribute=price
Type=range
Min=0
Max=999

[Rule_demo_start_date_window]
ContentClass=exp_validation_demo
Attribute=start_date
Type=date
Min=2020-01-01
Max=+2 years

[Rule_demo_end_date_after_start]
ContentClass=exp_validation_demo
Attribute=end_date
Type=date
OtherAttribute=start_date
Comparison=after_or_equal

[Rule_demo_registration_url_required]
ContentClass=exp_validation_demo
Attribute=registration_url
Type=required_if
OtherAttribute=has_registration
When=equals
Value=1
Message=Enter the registration address, or untick "%other".

[Rule_demo_registration_url_format]
ContentClass=exp_validation_demo
Attribute=registration_url
Type=format
Format=url

[RuleTypes]
# Rule types: Class[<type>]=<class implementing expAttributeValidationRuleInterface>. The built-in types
# need no line here; a line with a built-in name replaces that type.
Class[]
# The example type of doc/examples (refuses text written mostly in capitals)
Class[no_shouting]=expAttributeValidationExampleRuleNoShouting

[ValueSettings]
# Readers for datatypes the built-in reader does not know: ReaderClass[<datatype string>]=<class
# implementing expAttributeValidationValueReaderInterface>. Without one, such a field is read from the
# stored draft through its toString().
ReaderClass[]

[UniqueSettings]
# The most rows the unique rule compares for a datatype without a sort key (eztext, for one)
ScanLimit=5000

*/ ?>
