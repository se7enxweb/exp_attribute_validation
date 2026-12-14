<?php
/**
 * File containing the expAttributeValidationRuleRequiredIf class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Type=required_if: the field must be filled in when another field of the form is in a given state.
 *
 *   OtherAttribute=has_event
 *   When=filled          filled, empty, equals, not_equals
 *   Value=yes            equals / not_equals: the value to compare with (a checkbox is 1 when ticked;
 *                        a selection compares its option names)
 *
 * Like the kernel's own "required", it is not checked on "Store draft".
 */
class expAttributeValidationRuleRequiredIf implements expAttributeValidationRuleInterface
{
    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->skipRequired || !$context->isEmpty() )
            return null;
        $other = isset( $settings['OtherAttribute'] ) ? trim( $settings['OtherAttribute'] ) : '';
        if ( $other === '' || !$context->hasField( $other ) )
        {
            expAttributeValidation::writeError( 'A required_if rule for "' . $context->identifier . '" names no OtherAttribute the class has: "' . $other . '"' );
            return null;
        }
        $otherValue = $context->fieldValue( $other );
        $when = isset( $settings['When'] ) ? strtolower( trim( $settings['When'] ) ) : 'filled';
        $expected = isset( $settings['Value'] ) && !is_array( $settings['Value'] ) ? trim( $settings['Value'] ) : '';
        $arguments = array( '%other' => $context->fieldName( $other ), '%value' => $expected );
        switch ( $when )
        {
            case 'filled':
                if ( !expAttributeValidationText::isEmpty( $otherValue ) )
                    return new expAttributeValidationViolation( 'This field is required when %other is filled in.', $arguments );
                return null;
            case 'empty':
                if ( expAttributeValidationText::isEmpty( $otherValue ) )
                    return new expAttributeValidationViolation( 'This field is required when %other is empty.', $arguments );
                return null;
            case 'equals':
                if ( self::equals( $otherValue, $expected ) )
                    return new expAttributeValidationViolation( 'This field is required when %other is "%value".', $arguments );
                return null;
            case 'not_equals':
                if ( !self::equals( $otherValue, $expected ) )
                    return new expAttributeValidationViolation( 'This field is required unless %other is "%value".', $arguments );
                return null;
        }
        expAttributeValidation::writeError( 'Unknown When "' . $when . '" in a required_if rule for "' . $context->identifier . '"' );
        return null;
    }

    /**
     * @param mixed $value a field value (a list for a selection)
     * @param string $expected
     * @return bool case-insensitive comparison of the plain text, or membership for a list
     */
    protected static function equals( $value, $expected )
    {
        $expectedKey = expAttributeValidationText::key( $expected );
        $values = is_array( $value ) ? $value : array( $value );
        foreach ( $values as $item )
        {
            if ( expAttributeValidationText::key( expAttributeValidationText::plain( $item ) ) === $expectedKey )
                return true;
        }
        return false;
    }
}
