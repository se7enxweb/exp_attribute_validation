<?php
/**
 * File containing the expAttributeValidationExampleRuleIban class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * An example of a rule type of your own: an international bank account number (IBAN) with a correct
 * check sum (ISO 13616, mod 97). Spaces are allowed, letters may be lower case.
 *
 *   [RuleTypes]
 *   Class[iban]=expAttributeValidationExampleRuleIban
 *
 *   [Rule_member_iban]
 *   ContentClass=member
 *   Attribute=iban
 *   Type=iban
 */
class expAttributeValidationExampleRuleIban implements expAttributeValidationRuleInterface
{
    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->isEmpty() )
            return null;
        $iban = strtoupper( str_replace( ' ', '', $context->text() ) );
        $moved = substr( $iban, 4 ) . substr( $iban, 0, 4 );
        $digits = '';
        foreach ( str_split( $moved ) as $char )
            $digits .= ctype_alpha( $char ) ? (string)( ord( $char ) - 55 ) : $char;
        $rest = 0;
        foreach ( str_split( $digits, 7 ) as $part )
            $rest = (int)( $rest . $part ) % 97;
        return ( preg_match( '/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/', $iban ) && $rest === 1 )
            ? null
            : new expAttributeValidationViolation( 'Enter a valid IBAN.' );
    }
}
