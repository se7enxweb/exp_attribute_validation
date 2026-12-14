<?php
/**
 * File containing the content edit handler of exp_attribute_validation.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Registered through content.ini [EditSettings] ExtensionDirectories[]=exp_attribute_validation. The kernel
 * finds this file by that name (content/<extension>handler.php) and the class as <extension>Handler, which
 * is why the name does not follow the exp* class names of the rest of the extension.
 *
 * The kernel calls validateInput() on every content/edit submit, after each datatype has checked its own
 * field and before the input is stored; a result with is_valid false keeps the draft from being published,
 * just as a datatype error does. All the work is in expAttributeValidation.
 */
class exp_attribute_validationHandler extends eZContentObjectEditHandler
{
    function validateInput( $http, &$module, &$class, $object, &$version, $contentObjectAttributes, $editVersion, $editLanguage, $fromLanguage, $validationParameters )
    {
        self::loadClasses();
        return expAttributeValidation::validateEditInput( $http, $class, $object, $version, $contentObjectAttributes, $editLanguage, $validationParameters );
    }

    /**
     * The kernel includes this file by its path, but the classes it uses come through the autoload map. A
     * process that read the map before the extension was installed (a persistent PHP worker, or a site whose
     * autoloads were not regenerated yet) would stop every content edit with "class not found"; in that case
     * the extension's classes are loaded from their files here.
     */
    public static function loadClasses()
    {
        if ( class_exists( 'expAttributeValidation' ) )
            return;
        $root = dirname( __DIR__ );
        $files = array_merge(
            glob( $root . '/classes/*interface.php' ) ?: array(),
            glob( $root . '/classes/*.php' ) ?: array(),
            glob( $root . '/classes/rules/*.php' ) ?: array(),
            glob( $root . '/doc/examples/*.php' ) ?: array()
        );
        foreach ( $files as $file )
            require_once $file;
    }
}
