#!/usr/bin/env php
<?php
/**
 * Checks published content against the rules of attributevalidation.ini, for content that was stored
 * before a rule existed (or imported past the edit form). Read-only: it reports, it changes nothing.
 *
 *   php extension/exp_attribute_validation/bin/php/expattributevalidationcheck.php [--class=article] [--language=eng-GB] [--limit=500]
 *
 * Prints one line per failing field (object id, language, attribute, rule, message) and a summary; the
 * exit code is 1 when anything failed, so it can gate an import.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

require_once 'autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array( 'description' => "Checks published content against the attribute validation rules (read-only).",
                                     'use-session' => false,
                                     'use-modules' => false,
                                     'use-extensions' => true ) );
$script->startup();
$options = $script->getOptions( '[class:][language:][limit:]', '',
                                array( 'class' => 'Only this class identifier (default: every class a rule names)',
                                       'language' => 'Only this content language (default: every translation)',
                                       'limit' => 'Check at most this many objects per class (default: all)' ) );
$script->initialize();

$classIdentifiers = $options['class'] ? array( $options['class'] ) : expAttributeValidation::ruleClasses();
if ( in_array( '*', $classIdentifiers, true ) )
{
    $classIdentifiers = array();
    foreach ( eZContentClass::fetchAllClasses() as $class )
        $classIdentifiers[] = $class->attribute( 'identifier' );
}
$limit = $options['limit'] ? max( 1, (int)$options['limit'] ) : 0;
$language = $options['language'] ? $options['language'] : false;

$checked = 0;
$failed = 0;
foreach ( $classIdentifiers as $classIdentifier )
{
    $class = eZContentClass::fetchByIdentifier( $classIdentifier );
    if ( !$class )
    {
        $cli->warning( "No class '$classIdentifier'" );
        continue;
    }
    $offset = 0;
    $batch = 100;
    $done = 0;
    while ( true )
    {
        $objects = eZContentObject::fetchSameClassList( $class->attribute( 'id' ), true, $offset, $batch );
        if ( !$objects )
            break;
        foreach ( $objects as $object )
        {
            if ( (int)$object->attribute( 'status' ) !== eZContentObject::STATUS_PUBLISHED )
                continue;
            $checked++;
            foreach ( expAttributeValidation::validateStoredObject( $object, $language ) as $failure )
            {
                $failed++;
                $cli->output( sprintf( 'FAIL object %d [%s] %s (%s): %s',
                    $object->attribute( 'id' ), $failure['language'], $failure['identifier'], $failure['rule'], $failure['message'] ) );
            }
            $done++;
            if ( $limit && $done >= $limit )
                break 2;
        }
        $offset += $batch;
        eZContentObject::clearCache();
    }
}

$cli->output( sprintf( '%s: %d objects checked, %d field(s) fail a rule', $failed ? 'FAIL' : 'PASS', $checked, $failed ) );
$script->shutdown( $failed ? 1 : 0 );
