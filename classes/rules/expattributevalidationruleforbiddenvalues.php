<?php
/**
 * File containing the expAttributeValidationRuleForbiddenValues class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Type=forbidden_values: refuses listed values.
 *
 *   Values[]=test
 *   Values[]=untitled
 *   Match=exact        exact: the whole value; contains: the text contains the word or phrase
 *   CaseSensitive=disabled
 */
class expAttributeValidationRuleForbiddenValues implements expAttributeValidationRuleInterface
{
    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->isEmpty() )
            return null;
        $forbidden = expAttributeValidationText::listSetting( $settings, 'Values' );
        if ( !$forbidden )
            return null;
        $caseSensitive = expAttributeValidationText::flag( $settings, 'CaseSensitive' );
        $contains = isset( $settings['Match'] ) && strtolower( trim( $settings['Match'] ) ) === 'contains';
        $values = is_array( $context->value ) ? $context->value : array( $context->text() );
        foreach ( $values as $value )
        {
            $key = expAttributeValidationText::key( expAttributeValidationText::plain( $value ), $caseSensitive );
            foreach ( $forbidden as $item )
            {
                $itemKey = expAttributeValidationText::key( $item, $caseSensitive );
                if ( $itemKey === '' )
                    continue;
                if ( !$contains && $key === $itemKey )
                    return new expAttributeValidationViolation( 'The value "%value" is not allowed here.', array( '%value' => $item ) );
                if ( $contains && preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $itemKey, '/' ) . '(?![\p{L}\p{N}])/u' . ( $caseSensitive ? '' : 'i' ), $key ) )
                    return new expAttributeValidationViolation( 'The text contains "%value", which is not allowed here.', array( '%value' => $item ) );
            }
        }
        return null;
    }
}
