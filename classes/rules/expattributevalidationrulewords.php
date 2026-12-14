<?php
/**
 * File containing the expAttributeValidationRuleWords class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Type=words: the number of words of the plain text, e.g. for a teaser or a summary.
 *
 *   Min=20
 *   Max=60
 */
class expAttributeValidationRuleWords implements expAttributeValidationRuleInterface
{
    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->isEmpty() )
            return null;
        $count = expAttributeValidationText::wordCount( $context->text() );
        $min = expAttributeValidationText::number( $settings, 'Min' );
        $max = expAttributeValidationText::number( $settings, 'Max' );
        if ( $min !== null && $count < $min )
            return new expAttributeValidationViolation( 'Enter at least %min words (now %count).',
                array( '%min' => expAttributeValidationText::formatNumber( $min ), '%count' => $count ) );
        if ( $max !== null && $count > $max )
            return new expAttributeValidationViolation( 'Enter at most %max words (now %count).',
                array( '%max' => expAttributeValidationText::formatNumber( $max ), '%count' => $count ) );
        return null;
    }
}
