<?php
/**
 * File containing the expAttributeValidationValueReaderInterface interface.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Reads the value of one field of a given datatype. The edit handler runs before the kernel copies
 * the posted form into the draft, so the value comes from the form; register a reader for a datatype
 * of your own in attributevalidation.ini [ValueSettings] ReaderClass[<datatype string>]=<class name>.
 *
 * Values are normalized: text as a string, dates as a Unix timestamp (int), selections as a list of
 * option names, a checkbox as '1' or ''. An empty field is '' or null.
 */
interface expAttributeValidationValueReaderInterface
{
    /**
     * The value in the submitted form.
     *
     * @param eZHTTPTool $http
     * @param string $base the attribute base of the form, normally ContentObjectAttribute
     * @param eZContentObjectAttribute $attribute
     * @return mixed the value, or null when the form does not carry this field
     */
    public function readPosted( $http, $base, $attribute );

    /**
     * The value stored in the attribute (a draft or a published version).
     *
     * @param eZContentObjectAttribute $attribute
     * @return mixed
     */
    public function readStored( $attribute );
}
