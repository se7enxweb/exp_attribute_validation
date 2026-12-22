<?php
/**
 * File containing the expAttributeValidation class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * The rule engine: reads the rules of attributevalidation.ini, picks those for the class, field and
 * language being edited, runs them and turns what fails into translated messages.
 *
 * The edit handler (content/exp_attribute_validationhandler.php) calls validateEditInput() from the
 * kernel's content edit validation; the audit script calls validateStoredObject(). Both end in
 * check(), which needs neither a database nor a request, so the tests call it directly.
 */
class expAttributeValidation
{
    /** The translation context of the built-in messages */
    const I18N_CONTEXT = 'extension/exp_attribute_validation';

    /** The translation context of the Message= texts of the rules */
    const I18N_CUSTOM_CONTEXT = 'extension/exp_attribute_validation/custom';

    /** @var array|null group => name => value; set by tests instead of attributevalidation.ini */
    public static $settings = null;

    /** @var array|null the parsed rules of this request */
    protected static $rules = null;

    /** @var expAttributeValidationRuleInterface[] type => instance */
    protected static $instances = array();

    /**
     * @var string|null the request and siteaccess $rules and $instances were read for, see refresh(). A persistent
     * PHP worker (Velocity) serves many requests, for different siteaccesses, in one process: without it the first
     * rule set read would stay for the worker's whole life.
     */
    protected static $stateKey = null;

    /** @var array the rule types that come with the extension */
    protected static $builtInTypes = array(
        'pattern' => 'expAttributeValidationRulePattern',
        'length' => 'expAttributeValidationRuleLength',
        'words' => 'expAttributeValidationRuleWords',
        'range' => 'expAttributeValidationRuleRange',
        'allowed_values' => 'expAttributeValidationRuleAllowedValues',
        'forbidden_values' => 'expAttributeValidationRuleForbiddenValues',
        'unique' => 'expAttributeValidationRuleUnique',
        'date' => 'expAttributeValidationRuleDate',
        'required_if' => 'expAttributeValidationRuleRequiredIf',
        'format' => 'expAttributeValidationRuleFormat',
    );

    /**
     * Forgets the rules, rule instances and readers read so far (tests, long-running workers after a settings change).
     */
    public static function reset()
    {
        self::$rules = null;
        self::$instances = array();
        self::$stateKey = null;
        if ( class_exists( 'expAttributeValidationValueReader' ) )
            expAttributeValidationValueReader::reset();
    }

    /**
     * The request and siteaccess the read rules belong to: the request's start time (set per request by the kernel
     * and by Velocity, the way the kernel keys its own per-request caches) and the siteaccess name.
     *
     * @return string
     */
    public static function stateKey()
    {
        $request = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (string)$_SERVER['REQUEST_TIME_FLOAT'] : '';
        $siteAccess = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? (string)$GLOBALS['eZCurrentAccess']['name'] : '';
        return $request . '|' . $siteAccess;
    }

    /**
     * Forgets what was read for another request or siteaccess, so INI changes and per-siteaccess rules apply in a
     * long-running worker. Called before every read of the kept state.
     */
    public static function refresh()
    {
        $key = self::stateKey();
        if ( self::$stateKey === $key )
            return;
        self::reset();
        self::$stateKey = $key;
    }

    /**
     * @param string $group
     * @param string $name
     * @param mixed $default
     * @return mixed a setting of attributevalidation.ini
     */
    public static function setting( $group, $name, $default = null )
    {
        if ( self::$settings !== null )
            return isset( self::$settings[$group][$name] ) ? self::$settings[$group][$name] : $default;
        $ini = eZINI::instance( 'attributevalidation.ini' );
        return $ini->hasVariable( $group, $name ) ? $ini->variable( $group, $name ) : $default;
    }

    /**
     * @param string $group
     * @return array|null every setting of a group, null when there is no such group
     */
    protected static function group( $group )
    {
        if ( self::$settings !== null )
            return isset( self::$settings[$group] ) ? self::$settings[$group] : null;
        $ini = eZINI::instance( 'attributevalidation.ini' );
        return $ini->hasGroup( $group ) ? $ini->group( $group ) : null;
    }

    /**
     * @param string $message a configuration mistake (never something an editor typed)
     */
    public static function writeError( $message )
    {
        if ( class_exists( 'eZDebug', false ) )
            eZDebug::writeError( $message, __CLASS__ );
    }

    /**
     * @return bool [GeneralSettings] Enabled
     */
    public static function isEnabled()
    {
        return strtolower( (string)self::setting( 'GeneralSettings', 'Enabled', 'enabled' ) ) !== 'disabled';
    }

    /**
     * Every rule of [RuleSettings] RuleList[], as its INI group plus 'Name' (the group name without "Rule_").
     * A rule without ContentClass, Attribute or Type is reported and left out.
     *
     * @return array[]
     */
    public static function rules()
    {
        self::refresh();
        if ( self::$rules !== null )
            return self::$rules;
        self::$rules = array();
        $list = self::setting( 'RuleSettings', 'RuleList', array() );
        if ( !is_array( $list ) )
            return self::$rules;
        foreach ( array_unique( $list ) as $name )
        {
            $name = trim( (string)$name );
            if ( $name === '' )
                continue;
            $group = self::group( 'Rule_' . $name );
            if ( !is_array( $group ) )
            {
                self::writeError( 'RuleList[] names "' . $name . '", but there is no group [Rule_' . $name . '] in attributevalidation.ini' );
                continue;
            }
            foreach ( array( 'ContentClass', 'Attribute', 'Type' ) as $required )
            {
                if ( !isset( $group[$required] ) || is_array( $group[$required] ) || trim( $group[$required] ) === '' )
                {
                    self::writeError( 'The rule [Rule_' . $name . '] has no ' . $required . '= and is skipped' );
                    continue 2;
                }
            }
            $group['Name'] = $name;
            self::$rules[] = $group;
        }
        return self::$rules;
    }

    /**
     * @param string $classIdentifier
     * @param string $language the content language being edited
     * @return array[] attribute identifier => the rules for it, in RuleList order
     */
    public static function rulesFor( $classIdentifier, $language )
    {
        $byAttribute = array();
        foreach ( self::rules() as $rule )
        {
            $classes = expAttributeValidationText::listSetting( $rule, 'ContentClass' );
            if ( !in_array( '*', $classes, true ) && !in_array( $classIdentifier, $classes, true ) )
                continue;
            $languages = expAttributeValidationText::listSetting( $rule, 'Languages' );
            if ( $languages && !in_array( $language, $languages, true ) )
                continue;
            $byAttribute[trim( $rule['Attribute'] )][] = $rule;
        }
        return $byAttribute;
    }

    /**
     * @param string $type
     * @return expAttributeValidationRuleInterface|null
     */
    public static function ruleType( $type )
    {
        $type = strtolower( trim( (string)$type ) );
        self::refresh();
        if ( array_key_exists( $type, self::$instances ) )
            return self::$instances[$type];
        $classes = self::setting( 'RuleTypes', 'Class', array() );
        $className = is_array( $classes ) && isset( $classes[$type] ) && $classes[$type] !== ''
            ? $classes[$type]
            : ( isset( self::$builtInTypes[$type] ) ? self::$builtInTypes[$type] : null );
        $instance = null;
        if ( $className === null )
            self::writeError( 'Unknown rule Type "' . $type . '"; register it in attributevalidation.ini [RuleTypes] Class[' . $type . ']=<class>' );
        elseif ( !class_exists( $className ) || !in_array( 'expAttributeValidationRuleInterface', class_implements( $className ), true ) )
            self::writeError( 'The rule type "' . $type . '" names ' . $className . ', which is not a class that implements expAttributeValidationRuleInterface' );
        else
            $instance = new $className();
        self::$instances[$type] = $instance;
        return $instance;
    }

    /**
     * Runs the rules over the fields of one form.
     *
     * @param array $rulesByAttribute identifier => rules (rulesFor())
     * @param array $fields identifier => array( 'identifier', 'name', 'datatype', 'value', 'attribute' (optional),
     *        'skip' (optional: true when the kernel already refused the field, or it is not translatable) )
     * @param array $meta class_identifier, language, object_id, parent_node_ids, skip_required, object, version
     * @return array identifier => array( 'message' => translated text, 'rule' => rule name, 'violation' => expAttributeValidationViolation )
     */
    public static function check( array $rulesByAttribute, array $fields, array $meta )
    {
        $failures = array();
        $reportAll = strtolower( (string)self::setting( 'GeneralSettings', 'MessagesPerField', 'first' ) ) === 'all';
        foreach ( $rulesByAttribute as $identifier => $rules )
        {
            if ( !isset( $fields[$identifier] ) )
            {
                self::writeError( 'Rules name the attribute "' . $identifier . '", which the class "' . ( isset( $meta['class_identifier'] ) ? $meta['class_identifier'] : '' ) . '" does not have' );
                continue;
            }
            if ( !empty( $fields[$identifier]['skip'] ) )
                continue;
            $context = new expAttributeValidationContext( $fields[$identifier], $fields );
            $context->classIdentifier = isset( $meta['class_identifier'] ) ? (string)$meta['class_identifier'] : '';
            $context->language = isset( $meta['language'] ) ? (string)$meta['language'] : '';
            $context->objectID = isset( $meta['object_id'] ) ? (int)$meta['object_id'] : 0;
            $context->parentNodeIDs = isset( $meta['parent_node_ids'] ) ? (array)$meta['parent_node_ids'] : array();
            $context->skipRequired = !empty( $meta['skip_required'] );
            $context->object = isset( $meta['object'] ) ? $meta['object'] : null;
            $context->version = isset( $meta['version'] ) ? $meta['version'] : null;

            $messages = array();
            foreach ( $rules as $rule )
            {
                $type = self::ruleType( $rule['Type'] );
                if ( !$type )
                    continue;
                $violation = $type->validate( $context, $rule );
                if ( !$violation instanceof expAttributeValidationViolation )
                    continue;
                $messages[] = array( 'message' => self::message( $rule, $violation, $context ), 'rule' => $rule['Name'], 'violation' => $violation );
                if ( !$reportAll )
                    break;
            }
            if ( $messages )
            {
                $failure = $messages[0];
                if ( count( $messages ) > 1 )
                {
                    $texts = array();
                    foreach ( $messages as $item )
                        $texts[] = $item['message'];
                    $failure['message'] = implode( ' ', $texts );
                }
                $failures[$identifier] = $failure;
            }
        }
        return $failures;
    }

    /**
     * The text an editor sees: the rule's TranslatedMessage[<UI locale>], else its Message= (translatable in
     * the context extension/exp_attribute_validation/custom), else the rule type's own message in the
     * context extension/exp_attribute_validation. Placeholders: %attribute, %value and the rule's own
     * (%min, %max, %count, %other, %values).
     *
     * @param array $rule
     * @param expAttributeValidationViolation $violation
     * @param expAttributeValidationContext $context
     * @return string
     */
    public static function message( array $rule, expAttributeValidationViolation $violation, expAttributeValidationContext $context )
    {
        $arguments = array_merge(
            array( '%attribute' => $context->name, '%value' => $context->text() ),
            $violation->arguments
        );
        foreach ( $arguments as $key => $value )
            $arguments[$key] = is_scalar( $value ) ? (string)$value : '';

        $locale = self::uiLocale();
        if ( $locale !== '' && isset( $rule['TranslatedMessage'] ) && is_array( $rule['TranslatedMessage'] )
             && isset( $rule['TranslatedMessage'][$locale] ) && trim( $rule['TranslatedMessage'][$locale] ) !== '' )
            return strtr( $rule['TranslatedMessage'][$locale], $arguments );
        if ( isset( $rule['Message'] ) && !is_array( $rule['Message'] ) && trim( $rule['Message'] ) !== '' )
            return self::translate( self::I18N_CUSTOM_CONTEXT, trim( $rule['Message'] ), $arguments );
        return self::translate( self::I18N_CONTEXT, $violation->source, $arguments );
    }

    /**
     * @return string the locale of the user interface, e.g. ger-DE ('' without the kernel)
     */
    protected static function uiLocale()
    {
        if ( !class_exists( 'eZLocale', false ) )
            return '';
        return (string)eZLocale::instance()->localeFullCode();
    }

    /**
     * @param string $context
     * @param string $source
     * @param array $arguments
     * @return string
     */
    protected static function translate( $context, $source, array $arguments )
    {
        if ( class_exists( 'ezpI18n' ) )
            return ezpI18n::tr( $context, $source, null, $arguments );
        return strtr( $source, $arguments );
    }

    /**
     * The fields of an edit form, read from the request (or from the draft for a field the form does
     * not carry).
     *
     * @param eZContentObjectAttribute[] $contentObjectAttributes
     * @param eZHTTPTool|null $http null: read the stored values only
     * @param string $base the attribute base of the form
     * @param string $initialLanguage the object's initial language (untranslatable fields are skipped elsewhere)
     * @return array identifier => field (see check())
     */
    public static function fields( $contentObjectAttributes, $http, $base, $initialLanguage = '' )
    {
        $fields = array();
        foreach ( $contentObjectAttributes as $attribute )
        {
            $classAttribute = $attribute->contentClassAttribute();
            if ( !$classAttribute )
                continue;
            $identifier = $classAttribute->attribute( 'identifier' );
            $dataType = $attribute->attribute( 'data_type_string' );
            $reader = expAttributeValidationValueReader::forDataType( $dataType );
            $value = $http ? $reader->readPosted( $http, $base, $attribute ) : null;
            if ( $value === null )
                $value = $reader->readStored( $attribute );
            $skip = $attribute->hasValidationError()
                && strtolower( (string)self::setting( 'GeneralSettings', 'SkipFieldsWithErrors', 'enabled' ) ) !== 'disabled';
            if ( $initialLanguage !== '' && $attribute->attribute( 'language_code' ) !== $initialLanguage
                 && !$classAttribute->attribute( 'can_translate' ) )
                $skip = true;
            $fields[$identifier] = array(
                'identifier' => $identifier,
                'name' => $classAttribute->attribute( 'name' ),
                'datatype' => $dataType,
                'value' => $value,
                'attribute' => $attribute,
                'skip' => $skip,
            );
        }
        return $fields;
    }

    /**
     * Validation of the content edit form; called by the edit handler from the kernel's
     * eZContentObjectEditHandler::validateInputHandlers().
     *
     * Each failing field gets the kernel's own error state (setValidationError()), so the edit form
     * shows the message next to the field exactly like a datatype's error, and the summary at the top
     * of the form lists it under the custom validation rules.
     *
     * @param eZHTTPTool $http
     * @param eZContentClass $class
     * @param eZContentObject $object
     * @param eZContentObjectVersion $version
     * @param eZContentObjectAttribute[] $contentObjectAttributes
     * @param string $editLanguage
     * @param array $validationParameters the kernel's (skip-isRequired is true for "Store draft")
     * @return array array( 'is_valid' => bool, 'warnings' => array( array( 'text' => ... ) ) )
     */
    public static function validateEditInput( $http, $class, $object, $version, $contentObjectAttributes, $editLanguage, $validationParameters )
    {
        $result = array( 'is_valid' => true, 'warnings' => array() );
        if ( !self::isEnabled() || !$class || !$object )
            return $result;
        $language = $editLanguage ? (string)$editLanguage : (string)$object->attribute( 'initial_language_code' );
        $rules = self::rulesFor( $class->attribute( 'identifier' ), $language );
        if ( !$rules )
            return $result;

        $parentNodeIDs = array();
        if ( $version )
        {
            foreach ( $version->nodeAssignments() as $assignment )
                $parentNodeIDs[] = (int)$assignment->attribute( 'parent_node' );
        }
        $base = (string)self::setting( 'GeneralSettings', 'AttributeBase', 'ContentObjectAttribute' );
        $fields = self::fields( $contentObjectAttributes, $http, $base, (string)$object->attribute( 'initial_language_code' ) );
        $failures = self::check( $rules, $fields, array(
            'class_identifier' => $class->attribute( 'identifier' ),
            'language' => $language,
            'object_id' => (int)$object->attribute( 'id' ),
            'parent_node_ids' => $parentNodeIDs,
            'skip_required' => !empty( $validationParameters['skip-isRequired'] ),
            'object' => $object,
            'version' => $version,
        ) );

        foreach ( $failures as $identifier => $failure )
        {
            $attribute = $fields[$identifier]['attribute'];
            $attribute->setValidationError( $failure['message'] );
            $attribute->setHasValidationError();
            $result['is_valid'] = false;
            $result['warnings'][] = array( 'text' => $fields[$identifier]['name'] . ': ' . $failure['message'] );
        }
        return $result;
    }

    /**
     * Checks the stored (published) values of an object, for the audit script.
     *
     * @param eZContentObject $object
     * @param string|false $language false: every translation
     * @return array[] array( 'language', 'identifier', 'name', 'rule', 'message' )
     */
    public static function validateStoredObject( $object, $language = false )
    {
        $report = array();
        $classIdentifier = $object->attribute( 'class_identifier' );
        $parentNodeIDs = array();
        foreach ( $object->assignedNodes( false ) as $node )
            $parentNodeIDs[] = (int)$node['parent_node_id'];
        $languages = $language ? array( $language ) : $object->availableLanguages();
        foreach ( $languages as $languageCode )
        {
            $rules = self::rulesFor( $classIdentifier, $languageCode );
            if ( !$rules )
                continue;
            $attributes = $object->contentObjectAttributes( true, false, $languageCode );
            if ( !$attributes )
                continue;
            $fields = self::fields( $attributes, null, '', (string)$object->attribute( 'initial_language_code' ) );
            $failures = self::check( $rules, $fields, array(
                'class_identifier' => $classIdentifier,
                'language' => $languageCode,
                'object_id' => (int)$object->attribute( 'id' ),
                'parent_node_ids' => $parentNodeIDs,
                'skip_required' => false,
                'object' => $object,
                'version' => $object->currentVersion(),
            ) );
            foreach ( $failures as $identifier => $failure )
            {
                $report[] = array( 'language' => $languageCode, 'identifier' => $identifier, 'name' => $fields[$identifier]['name'],
                                   'rule' => $failure['rule'], 'message' => $failure['message'] );
            }
        }
        return $report;
    }

    /**
     * @return string[] the class identifiers rules name ('*' included when a rule is for every class)
     */
    public static function ruleClasses()
    {
        $classes = array();
        foreach ( self::rules() as $rule )
        {
            foreach ( expAttributeValidationText::listSetting( $rule, 'ContentClass' ) as $identifier )
                $classes[$identifier] = true;
        }
        return array_keys( $classes );
    }
}
