<?php
/**
 * exp_attribute_validation tests that need no kernel and no database: every rule type, the rule
 * selection by class and language, messages (built-in, Message=, TranslatedMessage[]), a rule type of
 * your own, the value reader on a posted form, and the edit handler's result shape.
 *
 * Run: php tests/run.php (exit code 1 on a failure).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );
date_default_timezone_set( 'UTC' );

// Minimal stand-ins for the kernel classes the code under test touches
class eZDebug
{
    public static $errors = array();
    public static function writeError( $m, $l = '' ) { self::$errors[] = $m; }
}
class eZLocale
{
    public static $code = 'eng-GB';
    public static function instance() { return new self(); }
    public function localeFullCode() { return self::$code; }
    public function formatShortDate( $t ) { return date( 'd/m/Y', $t ); }
    public function formatShortDateTime( $t ) { return date( 'd/m/Y H:i', $t ); }
}
class eZHTTPTool
{
    public $post = array();
    public function hasPostVariable( $n ) { return array_key_exists( $n, $this->post ); }
    public function postVariable( $n ) { return isset( $this->post[$n] ) ? $this->post[$n] : null; }
}
class eZContentObjectEditHandler {}
class testClassAttribute
{
    public $data;
    public function __construct( array $data ) { $this->data = $data; }
    public function attribute( $n ) { return $this->data[$n]; }
    public function content() { return isset( $this->data['content'] ) ? $this->data['content'] : array(); }
}
class testAttribute
{
    public $data;
    public $classAttribute;
    public $error = null;
    public $hasError = false;
    public function __construct( array $data, testClassAttribute $classAttribute ) { $this->data = $data; $this->classAttribute = $classAttribute; }
    public function attribute( $n ) { return isset( $this->data[$n] ) ? $this->data[$n] : null; }
    public function contentClassAttribute() { return $this->classAttribute; }
    public function toString() { return isset( $this->data['data_text'] ) ? $this->data['data_text'] : ''; }
    public function hasValidationError() { return $this->hasError; }
    public function setValidationError( $text ) { $this->error = $text; $this->hasError = true; }
    public function setHasValidationError( $v = true ) { $this->hasError = $v; }
}
class testObject
{
    public function attribute( $n ) { return $n === 'id' ? 42 : 'eng-GB'; }
}
class testClass
{
    public function attribute( $n ) { return 'event'; }
}
class testVersion
{
    public function nodeAssignments() { return array(); }
}
$root = dirname( __DIR__ );
foreach ( array_merge( glob( $root . '/classes/*interface.php' ), glob( $root . '/classes/*.php' ), glob( $root . '/classes/rules/*.php' ),
                       glob( $root . '/doc/examples/*.php' ), array( $root . '/content/exp_attribute_validationhandler.php' ) ) as $file )
    require_once $file;

class testUniqueLookup implements expAttributeValidationUniqueLookupInterface
{
    public $taken = array();
    public $lastOptions = null;
    public function countDuplicates( expAttributeValidationContext $context, $value, array $options )
    {
        $this->lastOptions = $options;
        $key = expAttributeValidationText::key( $value, !empty( $options['case_sensitive'] ) );
        $count = 0;
        foreach ( $this->taken as $taken )
        {
            if ( expAttributeValidationText::key( $taken, !empty( $options['case_sensitive'] ) ) === $key )
                $count++;
        }
        return $count;
    }
}

$fail = 0;
$n = 0;
function check( $name, $ok )
{
    global $fail, $n;
    $n++;
    if ( !$ok )
    {
        $fail++;
        echo "FAIL: $name\n";
    }
}

/**
 * Runs one rule over one value; returns the message or null.
 */
function run( $type, array $settings, $value, $datatype = 'ezstring', array $others = array(), array $meta = array() )
{
    $fields = array( 'f' => array( 'identifier' => 'f', 'name' => 'Field', 'datatype' => $datatype, 'value' => $value ) );
    foreach ( $others as $identifier => $other )
        $fields[$identifier] = array_merge( array( 'identifier' => $identifier, 'name' => ucfirst( $identifier ), 'datatype' => 'ezstring' ), $other );
    $rule = array_merge( array( 'Name' => 't', 'ContentClass' => 'x', 'Attribute' => 'f', 'Type' => $type ), $settings );
    $result = expAttributeValidation::check( array( 'f' => array( $rule ) ), $fields, array_merge( array( 'class_identifier' => 'x', 'language' => 'eng-GB' ), $meta ) );
    return isset( $result['f'] ) ? $result['f']['message'] : null;
}

expAttributeValidation::$settings = array();

// --- text helpers
check( 'plain strips rich text', expAttributeValidationText::plain( '<p>One&nbsp;two</p><p>three</p>' ) === 'One two three' );
check( 'plain joins lists', expAttributeValidationText::plain( array( 'a', '', 'b' ) ) === 'a, b' );
check( 'empty: spaces', expAttributeValidationText::isEmpty( "  \n" ) );
check( 'empty: empty list', expAttributeValidationText::isEmpty( array( '' ) ) );
check( 'not empty: 0', !expAttributeValidationText::isEmpty( '0' ) );
check( 'length counts characters, not bytes', expAttributeValidationText::length( 'Grüße' ) === 5 );
check( 'word count with apostrophes and hyphens', expAttributeValidationText::wordCount( "It's a well-known fact, 2026." ) === 5 );
check( 'list setting from commas', expAttributeValidationText::listSetting( array( 'L' => 'a, b,,c' ), 'L' ) === array( 'a', 'b', 'c' ) );

// --- pattern
$p = array( 'Pattern' => '/^[A-Z]{2}-[0-9]{4}$/' );
check( 'pattern passes', run( 'pattern', $p, 'EV-2026' ) === null );
check( 'pattern fails', run( 'pattern', $p, 'ev-26' ) === 'The value does not have the expected format.' );
check( 'pattern: empty passes', run( 'pattern', $p, '' ) === null );
check( 'pattern MustMatch=disabled refuses a match', run( 'pattern', array( 'Pattern' => '/lorem/i', 'MustMatch' => 'disabled' ), 'Lorem text' ) !== null );
check( 'pattern MustMatch=disabled passes', run( 'pattern', array( 'Pattern' => '/lorem/i', 'MustMatch' => 'disabled' ), 'Real text' ) === null );
eZDebug::$errors = array();
check( 'broken pattern passes and is reported', run( 'pattern', array( 'Pattern' => '/[/' ), 'x' ) === null && count( eZDebug::$errors ) === 1 );

// --- length
check( 'length too short', run( 'length', array( 'Min' => 5 ), 'abc' ) === 'Enter at least 5 characters (now 3).' );
check( 'length too long', run( 'length', array( 'Max' => 3 ), 'abcd' ) === 'Enter at most 3 characters (now 4).' );
check( 'length ok, multibyte', run( 'length', array( 'Min' => 5, 'Max' => 5 ), 'Grüße' ) === null );
check( 'length of rich text counts text only', run( 'length', array( 'Max' => 5 ), '<p><strong>Hello</strong></p>', 'ezxmltext' ) === null );

// --- words
check( 'words too few', run( 'words', array( 'Min' => 3 ), 'two words' ) === 'Enter at least 3 words (now 2).' );
check( 'words too many', run( 'words', array( 'Max' => 2 ), 'one two three' ) === 'Enter at most 2 words (now 3).' );
check( 'words ok', run( 'words', array( 'Min' => 2, 'Max' => 3 ), 'one two three' ) === null );

// --- range
check( 'range: not a number', run( 'range', array( 'Min' => 0 ), 'abc' ) === 'Enter a number.' );
check( 'range: below', run( 'range', array( 'Min' => 1 ), '0' ) === 'Enter a number of at least 1.' );
check( 'range: above', run( 'range', array( 'Max' => 9.5 ), '9,75' ) === 'Enter a number of at most 9.5.' );
check( 'range: integer only', run( 'range', array( 'Integer' => 'enabled' ), '2.5' ) === 'Enter a whole number.' );
check( 'range: ok', run( 'range', array( 'Min' => 0, 'Max' => 999 ), '12.50' ) === null );

// --- allowed / forbidden values
$a = array( 'Values' => array( 'public', 'members' ) );
check( 'allowed: ok, any case', run( 'allowed_values', $a, 'Public' ) === null );
check( 'allowed: refused', run( 'allowed_values', $a, 'everyone' ) === 'Choose one of these values: public, members.' );
check( 'allowed: case sensitive', run( 'allowed_values', $a + array( 'CaseSensitive' => 'enabled' ), 'Public' ) !== null );
check( 'allowed: every selected option', run( 'allowed_values', $a, array( 'public', 'staff' ), 'ezselection' ) !== null );
$f = array( 'Values' => array( 'lorem ipsum', 'todo' ), 'Match' => 'contains' );
check( 'forbidden contains', run( 'forbidden_values', $f, 'A Lorem Ipsum title' ) === 'The text contains "lorem ipsum", which is not allowed here.' );
check( 'forbidden contains: whole words only', run( 'forbidden_values', $f, 'Todos los dias' ) === null );
check( 'forbidden exact', run( 'forbidden_values', array( 'Values' => array( 'untitled' ) ), 'Untitled' ) === 'The value "untitled" is not allowed here.' );
check( 'forbidden exact: part passes', run( 'forbidden_values', array( 'Values' => array( 'untitled' ) ), 'Untitled draft' ) === null );

// --- format
$url = array( 'Format' => 'url' );
check( 'url ok', run( 'format', $url, 'https://example.com/path?x=1' ) === null );
check( 'url without scheme', run( 'format', $url, 'example.com' ) !== null );
check( 'url javascript refused', run( 'format', $url, 'javascript:alert(1)' ) !== null );
check( 'url https only', run( 'format', $url + array( 'Schemes' => array( 'https' ) ), 'http://example.com/' ) !== null );
check( 'url without dot in host refused', run( 'format', $url, 'http://intranet/' ) !== null );
check( 'email ok', run( 'format', array( 'Format' => 'email' ), 'editor@example.com' ) === null );
check( 'email refused', run( 'format', array( 'Format' => 'email' ), 'editor@' ) === 'Enter a valid email address.' );
check( 'phone ok', run( 'format', array( 'Format' => 'phone' ), '+1 (555) 010-0199' ) === null );
check( 'phone too short', run( 'format', array( 'Format' => 'phone' ), '12 34' ) !== null );
check( 'phone letters refused', run( 'format', array( 'Format' => 'phone' ), '555-CALL-NOW' ) !== null );
check( 'phone own pattern', run( 'format', array( 'Format' => 'phone', 'PhonePattern' => '/^0[0-9]{9}$/' ), '0301234567' ) === null );

// --- unique
$lookup = new testUniqueLookup();
$lookup->taken = array( 'EV-2026' );
expAttributeValidationRuleUnique::setLookup( $lookup );
check( 'unique: taken', run( 'unique', array( 'Scope' => 'class' ), 'ev-2026' ) === 'This value is already in use. Enter a different one.' );
check( 'unique: case sensitive passes', run( 'unique', array( 'CaseSensitive' => 'enabled' ), 'ev-2026' ) === null );
check( 'unique: free', run( 'unique', array(), 'EV-2027' ) === null );
check( 'unique: subtree options', run( 'unique', array( 'Scope' => 'subtree', 'SubtreeNodeID' => 59975 ), 'EV-2026' ) !== null
       && $lookup->lastOptions['subtree_node_id'] === 59975 && $lookup->lastOptions['scope'] === 'subtree' );
check( 'unique: siblings message', run( 'unique', array( 'Scope' => 'siblings' ), 'EV-2026', 'ezstring', array(), array( 'parent_node_ids' => array( 2 ) ) )
       === 'Another item in the same place already uses this value. Enter a different one.' );
check( 'unique: siblings without a placement passes', run( 'unique', array( 'Scope' => 'siblings' ), 'EV-2026' ) === null );
expAttributeValidationRuleUnique::setLookup( null );

// --- date
expAttributeValidationRuleDate::$now = mktime( 12, 0, 0, 6, 15, 2026 );
$d = function ( $y, $m, $day ) { return mktime( 0, 0, 0, $m, $day, $y ); };
check( 'date: before Min', run( 'date', array( 'Min' => '2026-01-01' ), $d( 2025, 12, 31 ), 'ezdate' ) === 'Enter a date on or after 01/01/2026.' );
check( 'date: Max=today accepts today', run( 'date', array( 'Max' => 'today' ), $d( 2026, 6, 15 ), 'ezdate' ) === null );
check( 'date: Max=+1 year refuses later', run( 'date', array( 'Max' => '+1 year' ), $d( 2027, 6, 16 ), 'ezdate' ) === 'Enter a date on or before 15/06/2027.' );
$start = array( 'start' => array( 'value' => $d( 2026, 7, 1 ), 'datatype' => 'ezdate' ) );
check( 'date: end before start', run( 'date', array( 'OtherAttribute' => 'start' ), $d( 2026, 6, 30 ), 'ezdate', $start ) === 'Enter a date on or after Start.' );
check( 'date: same day ok for after_or_equal', run( 'date', array( 'OtherAttribute' => 'start' ), $d( 2026, 7, 1 ), 'ezdate', $start ) === null );
check( 'date: same day refused for after', run( 'date', array( 'OtherAttribute' => 'start', 'Comparison' => 'after' ), $d( 2026, 7, 1 ), 'ezdate', $start ) === 'Enter a date after Start.' );
check( 'date: before', run( 'date', array( 'OtherAttribute' => 'start', 'Comparison' => 'before' ), $d( 2026, 7, 2 ), 'ezdate', $start ) === 'Enter a date before Start.' );
check( 'date: empty other passes', run( 'date', array( 'OtherAttribute' => 'start' ), $d( 2020, 1, 1 ), 'ezdate', array( 'start' => array( 'value' => '' ) ) ) === null );
check( 'date: empty passes', run( 'date', array( 'Min' => 'today' ), '', 'ezdate' ) === null );

// --- required_if
$box = array( 'has_registration' => array( 'value' => '1', 'datatype' => 'ezboolean', 'name' => 'Registration' ) );
$r = array( 'OtherAttribute' => 'has_registration', 'When' => 'equals', 'Value' => '1' );
check( 'required_if: ticked and empty', run( 'required_if', $r, '', 'ezstring', $box ) === 'This field is required when Registration is "1".' );
check( 'required_if: ticked and filled', run( 'required_if', $r, 'https://x.example/', 'ezstring', $box ) === null );
check( 'required_if: not ticked', run( 'required_if', $r, '', 'ezstring', array( 'has_registration' => array( 'value' => '' ) ) ) === null );
check( 'required_if: not on Store draft', run( 'required_if', $r, '', 'ezstring', $box, array( 'skip_required' => true ) ) === null );
check( 'required_if: filled', run( 'required_if', array( 'OtherAttribute' => 'other' ), '', 'ezstring', array( 'other' => array( 'value' => 'x' ) ) ) === 'This field is required when Other is filled in.' );
check( 'required_if: empty', run( 'required_if', array( 'OtherAttribute' => 'other', 'When' => 'empty' ), '', 'ezstring', array( 'other' => array( 'value' => '' ) ) ) === 'This field is required when Other is empty.' );
check( 'required_if: selection equals option', run( 'required_if', array( 'OtherAttribute' => 'kind', 'When' => 'equals', 'Value' => 'Online' ), '', 'ezstring', array( 'kind' => array( 'value' => array( 'Online' ) ) ) ) !== null );

// --- messages
check( 'Message= replaces the built-in text', run( 'length', array( 'Min' => 5, 'Message' => '%attribute needs %min characters.' ), 'abc' ) === 'Field needs 5 characters.' );
eZLocale::$code = 'ger-DE';
check( 'TranslatedMessage[] for the interface language', run( 'length', array( 'Min' => 5, 'Message' => 'x', 'TranslatedMessage' => array( 'ger-DE' => 'Mindestens %min Zeichen.' ) ), 'abc' ) === 'Mindestens 5 Zeichen.' );
eZLocale::$code = 'eng-GB';
check( 'TranslatedMessage[] of another language is ignored', run( 'length', array( 'Min' => 5, 'Message' => 'Short.', 'TranslatedMessage' => array( 'ger-DE' => 'Kurz.' ) ), 'abc' ) === 'Short.' );

// --- rule selection, order, several rules
expAttributeValidation::$settings = array(
    'RuleSettings' => array( 'RuleList' => array( 'a', 'b', 'c', 'missing', 'broken' ) ),
    'Rule_a' => array( 'ContentClass' => 'event', 'Attribute' => 'title', 'Type' => 'length', 'Min' => '5' ),
    'Rule_b' => array( 'ContentClass' => 'event, article', 'Attribute' => 'title', 'Type' => 'words', 'Min' => '3' ),
    'Rule_c' => array( 'ContentClass' => '*', 'Attribute' => 'title', 'Type' => 'pattern', 'Pattern' => '/^[A-Z]/', 'Languages' => array( 'ger-DE' ) ),
    'Rule_broken' => array( 'ContentClass' => 'event', 'Type' => 'length' ),
);
expAttributeValidation::reset();
eZDebug::$errors = array();
$rules = expAttributeValidation::rulesFor( 'event', 'eng-GB' );
check( 'rulesFor: class and comma list', isset( $rules['title'] ) && count( $rules['title'] ) === 2 );
check( 'rulesFor: missing and broken groups reported', count( eZDebug::$errors ) === 2 );
check( 'rulesFor: language filter', count( expAttributeValidation::rulesFor( 'event', 'ger-DE' )['title'] ) === 3 );
check( 'rulesFor: other class only gets *', count( expAttributeValidation::rulesFor( 'folder', 'ger-DE' )['title'] ) === 1 );
check( 'rulesFor: class without rules', expAttributeValidation::rulesFor( 'folder', 'eng-GB' ) === array() );
$fields = array( 'title' => array( 'identifier' => 'title', 'name' => 'Title', 'datatype' => 'ezstring', 'value' => 'ab' ) );
$result = expAttributeValidation::check( $rules, $fields, array() );
check( 'first failing rule only', $result['title']['rule'] === 'a' && strpos( $result['title']['message'], 'characters' ) !== false );
expAttributeValidation::$settings['GeneralSettings'] = array( 'MessagesPerField' => 'all' );
$result = expAttributeValidation::check( $rules, $fields, array() );
check( 'MessagesPerField=all joins messages', strpos( $result['title']['message'], 'characters' ) !== false && strpos( $result['title']['message'], 'words' ) !== false );
$fields['title']['skip'] = true;
check( 'a field the datatype refused is skipped', expAttributeValidation::check( $rules, $fields, array() ) === array() );

// --- a rule type of your own
expAttributeValidation::$settings = array( 'RuleTypes' => array( 'Class' => array( 'no_shouting' => 'expAttributeValidationExampleRuleNoShouting', 'bogus' => 'stdClass' ) ) );
expAttributeValidation::reset();
check( 'own type: shouting refused', run( 'no_shouting', array(), 'THIS IS VERY LOUD' ) === 'Please do not write the text in capital letters.' );
check( 'own type: normal text passes', run( 'no_shouting', array(), 'A calm Title with NASA' ) === null );
expAttributeValidation::$settings['RuleTypes']['Class']['iban'] = 'expAttributeValidationExampleRuleIban';
expAttributeValidation::reset();
check( 'own type: valid IBAN', run( 'iban', array(), 'DE89 3704 0044 0532 0130 00' ) === null );
check( 'own type: IBAN with a wrong check sum', run( 'iban', array(), 'DE89 3704 0044 0532 0130 01' ) === 'Enter a valid IBAN.' );
check( 'own type: short acronym passes', run( 'no_shouting', array(), 'NASA' ) === null );
eZDebug::$errors = array();
check( 'a class without the interface is refused', run( 'bogus', array(), 'x' ) === null && count( eZDebug::$errors ) === 1 );
check( 'unknown type is reported', run( 'nope', array(), 'x' ) === null && count( eZDebug::$errors ) === 2 );

// --- value reader on a posted form, and the edit handler end to end
expAttributeValidation::$settings = array(
    'RuleSettings' => array( 'RuleList' => array( 'code', 'end', 'url' ) ),
    'Rule_code' => array( 'ContentClass' => 'event', 'Attribute' => 'code', 'Type' => 'pattern', 'Pattern' => '/^[A-Z]{2}-[0-9]{4}$/' ),
    'Rule_end' => array( 'ContentClass' => 'event', 'Attribute' => 'end_date', 'Type' => 'date', 'OtherAttribute' => 'start_date' ),
    'Rule_url' => array( 'ContentClass' => 'event', 'Attribute' => 'link', 'Type' => 'required_if', 'OtherAttribute' => 'kind', 'When' => 'equals', 'Value' => 'Online' ),
);
expAttributeValidation::reset();
$make = function ( $id, $identifier, $datatype, $name, array $extra = array() ) {
    $ca = new testClassAttribute( array_merge( array( 'identifier' => $identifier, 'name' => $name, 'can_translate' => 1 ), $extra ) );
    return new testAttribute( array( 'id' => $id, 'data_type_string' => $datatype, 'language_code' => 'eng-GB', 'data_text' => 'stored' ), $ca );
};
$attributes = array(
    $make( 1, 'code', 'ezstring', 'Code' ),
    $make( 2, 'start_date', 'ezdate', 'Start' ),
    $make( 3, 'end_date', 'ezdate', 'End' ),
    $make( 4, 'kind', 'ezselection', 'Kind', array( 'content' => array( 'options' => array( array( 'id' => 0, 'name' => 'On site' ), array( 'id' => 1, 'name' => 'Online' ) ) ) ) ),
    $make( 5, 'link', 'ezstring', 'Link' ),
);
$http = new eZHTTPTool();
$http->post = array(
    'ContentObjectAttribute_id' => array( '1', '2', '3', '4', '5' ),
    'ContentObjectAttribute_ezstring_data_text_1' => 'bad code',
    'ContentObjectAttribute_date_year_2' => '2026', 'ContentObjectAttribute_date_month_2' => '7', 'ContentObjectAttribute_date_day_2' => '10',
    'ContentObjectAttribute_date_year_3' => '2026', 'ContentObjectAttribute_date_month_3' => '7', 'ContentObjectAttribute_date_day_3' => '9',
    'ContentObjectAttribute_ezselect_selected_array_4' => array( '1' ),
    'ContentObjectAttribute_ezstring_data_text_5' => '',
);
$fields = expAttributeValidation::fields( $attributes, $http, 'ContentObjectAttribute' );
check( 'reader: posted text', $fields['code']['value'] === 'bad code' );
check( 'reader: posted date as a timestamp', $fields['start_date']['value'] === mktime( 0, 0, 0, 7, 10, 2026 ) );
check( 'reader: selection as option names', $fields['kind']['value'] === array( 'Online' ) );
$unposted = new eZHTTPTool();
$unposted->post = array( 'ContentObjectAttribute_id' => array( '2' ) );
$fields = expAttributeValidation::fields( array( $attributes[0] ), $unposted, 'ContentObjectAttribute' );
check( 'reader: a field outside the form is read from the draft', $fields['code']['value'] === 'stored' );

$handler = new exp_attribute_validationHandler();
$module = null; $class = new testClass(); $version = new testVersion();
$outcome = $handler->validateInput( $http, $module, $class, new testObject(), $version, $attributes, 1, 'eng-GB', false, array( 'skip-isRequired' => false ) );
check( 'handler: refuses the form', $outcome['is_valid'] === false && count( $outcome['warnings'] ) === 3 );
check( 'handler: message next to the field', $attributes[0]->hasError && $attributes[0]->error === 'The value does not have the expected format.' );
check( 'handler: summary names the field', $outcome['warnings'][0]['text'] === 'Code: The value does not have the expected format.' );
check( 'handler: compares two dates of the form', $attributes[2]->error === 'Enter a date on or after Start.' );
check( 'handler: required_if on the selection', $attributes[4]->error === 'This field is required when Kind is "Online".' );
foreach ( $attributes as $attribute ) { $attribute->hasError = false; $attribute->error = null; }
$outcome = $handler->validateInput( $http, $module, $class, new testObject(), $version, $attributes, 1, 'eng-GB', false, array( 'skip-isRequired' => true ) );
check( 'handler: Store draft skips required_if only', count( $outcome['warnings'] ) === 2 && !$attributes[4]->hasError );
expAttributeValidation::$settings['GeneralSettings'] = array( 'Enabled' => 'disabled' );
$outcome = $handler->validateInput( $http, $module, $class, new testObject(), $version, $attributes, 1, 'eng-GB', false, array() );
check( 'handler: Enabled=disabled does nothing', $outcome['is_valid'] === true );

// --- a persistent worker: the rules read for one request or siteaccess are not kept for the next
$_SERVER['REQUEST_TIME_FLOAT'] = 2000.5;
$GLOBALS['eZCurrentAccess']['name'] = 'site';
expAttributeValidation::$settings = array(
    'RuleSettings' => array( 'RuleList' => array( 'a' ) ),
    'Rule_a' => array( 'ContentClass' => 'event', 'Attribute' => 'title', 'Type' => 'length', 'Min' => '5' ),
);
expAttributeValidation::reset();
check( 'worker: first request reads its rules', count( expAttributeValidation::rules() ) === 1 );
expAttributeValidation::$settings['RuleSettings']['RuleList'][] = 'b';
expAttributeValidation::$settings['Rule_b'] = array( 'ContentClass' => 'event', 'Attribute' => 'title', 'Type' => 'words', 'Min' => '3' );
check( 'worker: rules kept within one request', count( expAttributeValidation::rules() ) === 1 );
$_SERVER['REQUEST_TIME_FLOAT'] = 2001.5;
check( 'worker: the next request reads the changed settings', count( expAttributeValidation::rules() ) === 2 );
expAttributeValidation::$settings['RuleSettings']['RuleList'] = array( 'a' );
$GLOBALS['eZCurrentAccess']['name'] = 'other';
check( 'worker: another siteaccess reads its own rules', count( expAttributeValidation::rules() ) === 1 );
$first = expAttributeValidation::ruleType( 'length' );
expAttributeValidation::$settings['RuleTypes'] = array( 'Class' => array( 'length' => 'expAttributeValidationExampleRuleNoShouting' ) );
check( 'worker: rule type kept within one request', $first instanceof expAttributeValidationRuleLength && expAttributeValidation::ruleType( 'length' ) === $first );
$_SERVER['REQUEST_TIME_FLOAT'] = 2002.5;
check( 'worker: rule type of the next request follows the settings', expAttributeValidation::ruleType( 'length' ) instanceof expAttributeValidationExampleRuleNoShouting );

echo ( $fail ? "FAIL" : "PASS" ) . ": $n checks, $fail failed\n";
exit( $fail ? 1 : 0 );
