<?php
/**
 * The edit handler in a process whose autoload map does not know the extension yet (a persistent PHP
 * worker started before the install): it must load the classes itself instead of failing the edit.
 *
 * Run: php tests/fallback.php (exit code 1 on a failure).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

class eZContentObjectEditHandler {}
class testClass { public function attribute( $n ) { return 'no_rules_here'; } }
class testObject { public function attribute( $n ) { return $n === 'id' ? 1 : 'eng-GB'; } }

require dirname( __DIR__ ) . '/content/exp_attribute_validationhandler.php';

$ok = !class_exists( 'expAttributeValidation', false );
$handler = new exp_attribute_validationHandler();
$module = null; $class = new testClass(); $version = null;
$result = null;
try
{
    // the first call loads the classes; the settings are then given as a test would
    exp_attribute_validationHandler::loadClasses();
    expAttributeValidation::$settings = array();
    $result = $handler->validateInput( null, $module, $class, new testObject(), $version, array(), 1, 'eng-GB', false, array() );
}
catch ( Throwable $e )
{
    echo 'FAIL: ' . $e->getMessage() . "\n";
    exit( 1 );
}
$ok = $ok && class_exists( 'expAttributeValidationRuleUnique', false ) && class_exists( 'expAttributeValidationExampleRuleNoShouting', false )
      && is_array( $result ) && $result['is_valid'] === true;
echo ( $ok ? 'PASS' : 'FAIL' ) . ": the handler loads its classes without the autoload map\n";
exit( $ok ? 0 : 1 );
