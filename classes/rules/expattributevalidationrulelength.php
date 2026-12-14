<?php
/**
 * File containing the expAttributeValidationRuleLength class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Type=length: the number of characters of the plain text (rich text counts its text only).
 *
 *   Min=10
 *   Max=120
 */
class expAttributeValidationRuleLength implements expAttributeValidationRuleInterface
{
    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->isEmpty() )
            return null;
        $count = expAttributeValidationText::length( $context->text() );
        $min = expAttributeValidationText::number( $settings, 'Min' );
        $max = expAttributeValidationText::number( $settings, 'Max' );
        if ( $min !== null && $count < $min )
            return new expAttributeValidationViolation( 'Enter at least %min characters (now %count).',
                array( '%min' => expAttributeValidationText::formatNumber( $min ), '%count' => $count ) );
        if ( $max !== null && $count > $max )
            return new expAttributeValidationViolation( 'Enter at most %max characters (now %count).',
                array( '%max' => expAttributeValidationText::formatNumber( $max ), '%count' => $count ) );
        return null;
    }
}
