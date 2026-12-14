# Installing exp_attribute_validation

## 1. Get the code

With Composer (recommended), from the root of the installation:

```bash
composer require se7enxweb/exp_attribute_validation
```

The Exponential legacy installer puts it in `extension/exp_attribute_validation`. Without Composer, clone the
repository there:

```bash
git clone https://github.com/se7enxweb/exp_attribute_validation.git extension/exp_attribute_validation
```

## 2. Activate it

In `settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_attribute_validation
```

Activating it registers, through the extension's own settings:

- the content edit handler: `content.ini [EditSettings] ExtensionDirectories[]=exp_attribute_validation`
- the translations: `site.ini [RegionalSettings] TranslationExtensions[]=exp_attribute_validation`

## 3. Autoloads and caches

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-tag=ini --clear-id=translation
```

Reload PHP-FPM so its workers see the settings. On Exponential 6, `php console exp:velocity deploy` does all of
this. A persistent PHP worker that was started before the install (Velocity, for one) still has the old autoload
map; the edit handler then loads the extension's classes from their files itself, so editing keeps working, but
restart those workers when you can.

## 4. Write the rules

Create `settings/override/attributevalidation.ini.append.php` (or put the file in a siteaccess or in your site
extension's `settings/`). List the rules and describe each one:

```ini
<?php /* #?ini charset="utf-8"?

[RuleSettings]
RuleList[]=article_title_length
RuleList[]=article_summary_words

[Rule_article_title_length]
ContentClass=article
Attribute=title
Type=length
Min=10
Max=90

[Rule_article_summary_words]
ContentClass=article
Attribute=intro
Type=words
Max=60

*/ ?>
```

`RuleList[]` adds to the shipped list (which holds the rules of the demo class only). To start from an empty list,
begin your file's list with a bare `RuleList[]` line.

Clear the INI cache after a change: `php bin/php/ezcache.php --clear-tag=ini`.

## 5. Check

- Open an object of the class in the administration, enter a value that breaks the rule and press "Send for
  publishing": the message appears at the field and in the summary at the top, and nothing is published.
- Check content that already exists: `php extension/exp_attribute_validation/bin/php/expattributevalidationcheck.php`.
- Run the tests of the extension: `php extension/exp_attribute_validation/tests/run.php`.

## Uninstall

Remove the `ActiveExtensions[]` line, clear the INI cache and remove the directory (or `composer remove
se7enxweb/exp_attribute_validation`). Nothing is stored in the database.
