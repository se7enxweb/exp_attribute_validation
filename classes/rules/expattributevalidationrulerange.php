<?php
/**
 * File containing the expAttributeValidationRuleRange class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Type=range: a number between bounds (also for a text field that holds a number).
 *
 *   Min=0
 *   Max=100
 *   Integer=enabled     whole numbers only
 */
class expAttributeValidationRuleRange implements expAttributeValidationRuleInterface
{
    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->isEmpty() )
            return null;
        $raw = str_replace( array( ' ', ',' ), array( '', '.' ), $context->text() );
        if ( !is_numeric( $raw ) )
            return new expAttributeValidationViolation( 'Enter a number.' );
        if ( expAttributeValidationText::flag( $settings, 'Integer' ) && !preg_match( '/^[-+]?[0-9]+$/', $raw ) )
            return new expAttributeValidationViolation( 'Enter a whole number.' );
        $number = (float)$raw;
        $min = expAttributeValidationText::number( $settings, 'Min' );
        $max = expAttributeValidationText::number( $settings, 'Max' );
        if ( $min !== null && $number < $min )
            return new expAttributeValidationViolation( 'Enter a number of at least %min.',
                array( '%min' => expAttributeValidationText::formatNumber( $min ) ) );
        if ( $max !== null && $number > $max )
            return new expAttributeValidationViolation( 'Enter a number of at most %max.',
                array( '%max' => expAttributeValidationText::formatNumber( $max ) ) );
        return null;
    }
}
