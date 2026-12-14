<?php
/**
 * File containing the expAttributeValidationRuleAllowedValues class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Type=allowed_values: the value must be one of a list (every selected option, for a selection).
 *
 *   Values[]=draft
 *   Values[]=review
 *   CaseSensitive=disabled
 */
class expAttributeValidationRuleAllowedValues implements expAttributeValidationRuleInterface
{
    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->isEmpty() )
            return null;
        $allowed = expAttributeValidationText::listSetting( $settings, 'Values' );
        if ( !$allowed )
            return null;
        $caseSensitive = expAttributeValidationText::flag( $settings, 'CaseSensitive' );
        $keys = array();
        foreach ( $allowed as $item )
            $keys[expAttributeValidationText::key( $item, $caseSensitive )] = true;
        $values = is_array( $context->value ) ? $context->value : array( $context->text() );
        foreach ( $values as $value )
        {
            $value = expAttributeValidationText::plain( $value );
            if ( $value !== '' && !isset( $keys[expAttributeValidationText::key( $value, $caseSensitive )] ) )
                return new expAttributeValidationViolation( 'Choose one of these values: %values.',
                    array( '%values' => implode( ', ', $allowed ), '%value' => $value ) );
        }
        return null;
    }
}
