<?php
/**
 * File containing the expAttributeValidationRulePattern class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Type=pattern: the plain text of the field must match a regular expression.
 *
 *   Pattern=/^[A-Z]{2}-[0-9]{4}$/   a PCRE with delimiters (add the u modifier for UTF-8 classes)
 *   MustMatch=enabled               disabled: the text must NOT match (e.g. to refuse "lorem ipsum")
 *
 * An empty field passes; make the field required in the class for that.
 */
class expAttributeValidationRulePattern implements expAttributeValidationRuleInterface
{
    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->isEmpty() || !isset( $settings['Pattern'] ) || $settings['Pattern'] === '' )
            return null;
        $matched = @preg_match( $settings['Pattern'], $context->text() );
        if ( $matched === false )
        {
            expAttributeValidation::writeError( 'The Pattern of a rule for "' . $context->identifier . '" is not a valid regular expression: ' . $settings['Pattern'] );
            return null;
        }
        if ( expAttributeValidationText::flag( $settings, 'MustMatch', true ) )
        {
            if ( $matched === 1 )
                return null;
            return new expAttributeValidationViolation( 'The value does not have the expected format.' );
        }
        if ( $matched === 0 )
            return null;
        return new expAttributeValidationViolation( 'The value contains text that is not allowed here.' );
    }
}
