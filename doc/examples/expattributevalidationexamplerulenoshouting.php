<?php
/**
 * File containing the expAttributeValidationExampleRuleNoShouting class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * An example of a rule type of your own: it refuses a text written mostly in capital letters.
 *
 * Register it in attributevalidation.ini:
 *
 *   [RuleTypes]
 *   Class[no_shouting]=expAttributeValidationExampleRuleNoShouting
 *
 * and use it in a rule:
 *
 *   [Rule_article_title_calm]
 *   ContentClass=article
 *   Attribute=title
 *   Type=no_shouting
 *   MaxCapitalShare=60      percent of the letters that may be capitals
 *   MinLetters=6            shorter texts (acronyms) always pass
 *
 * Copy it into your own extension's classes/ (with your own class name) and regenerate the autoloads.
 */
class expAttributeValidationExampleRuleNoShouting implements expAttributeValidationRuleInterface
{
    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->isEmpty() )
            return null;
        $letters = preg_replace( '/[^\p{L}]/u', '', $context->text() );
        $total = expAttributeValidationText::length( $letters );
        $minLetters = expAttributeValidationText::number( $settings, 'MinLetters' );
        if ( $total < ( $minLetters === null ? 6 : $minLetters ) )
            return null;
        $capitals = expAttributeValidationText::length( preg_replace( '/[^\p{Lu}]/u', '', $letters ) );
        $maxShare = expAttributeValidationText::number( $settings, 'MaxCapitalShare' );
        if ( $maxShare === null )
            $maxShare = 60;
        if ( $capitals * 100 <= $maxShare * $total )
            return null;
        // the English source; translations go in the context extension/exp_attribute_validation
        return new expAttributeValidationViolation( 'Please do not write the text in capital letters.' );
    }
}
