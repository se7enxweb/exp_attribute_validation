<?php
/**
 * File containing the expAttributeValidationRuleFormat class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Type=format: a well-formed web address, email address or phone number in a plain text field.
 *
 *   Format=url         url, email or phone
 *   Schemes[]=https    url only: the schemes allowed (default http and https)
 *   PhonePattern=      phone only: your own PCRE instead of the built-in international check
 */
class expAttributeValidationRuleFormat implements expAttributeValidationRuleInterface
{
    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->isEmpty() )
            return null;
        $text = $context->text();
        $format = isset( $settings['Format'] ) ? strtolower( trim( $settings['Format'] ) ) : '';
        switch ( $format )
        {
            case 'url':
                return self::isUrl( $text, expAttributeValidationText::listSetting( $settings, 'Schemes' ) ) ? null
                    : new expAttributeValidationViolation( 'Enter a complete web address, such as https://example.com/.' );
            case 'email':
                return self::isEmail( $text ) ? null
                    : new expAttributeValidationViolation( 'Enter a valid email address.' );
            case 'phone':
                $pattern = isset( $settings['PhonePattern'] ) ? trim( $settings['PhonePattern'] ) : '';
                return self::isPhone( $text, $pattern ) ? null
                    : new expAttributeValidationViolation( 'Enter a valid phone number, such as +1 555 010 0199.' );
        }
        expAttributeValidation::writeError( 'Unknown Format "' . $format . '" in a rule for "' . $context->identifier . '" (url, email or phone)' );
        return null;
    }

    /**
     * @param string $text
     * @param string[] $schemes allowed schemes; empty means http and https
     * @return bool
     */
    public static function isUrl( $text, array $schemes = array() )
    {
        if ( !$schemes )
            $schemes = array( 'http', 'https' );
        $schemes = array_map( 'strtolower', $schemes );
        if ( preg_match( '/\s/', $text ) || filter_var( $text, FILTER_VALIDATE_URL ) === false )
            return false;
        $parts = parse_url( $text );
        if ( !is_array( $parts ) || !isset( $parts['scheme'] ) || !in_array( strtolower( $parts['scheme'] ), $schemes, true ) )
            return false;
        if ( in_array( strtolower( $parts['scheme'] ), array( 'http', 'https', 'ftp' ), true ) )
        {
            if ( !isset( $parts['host'] ) )
                return false;
            return strpos( $parts['host'], '.' ) !== false || strtolower( $parts['host'] ) === 'localhost';
        }
        return true;
    }

    /**
     * @param string $text
     * @return bool
     */
    public static function isEmail( $text )
    {
        return filter_var( $text, FILTER_VALIDATE_EMAIL ) !== false;
    }

    /**
     * Without a pattern: an optional leading +, then digits with spaces, dots, dashes, slashes or
     * parentheses between them, 7 to 15 digits in all (the ITU-T E.164 length).
     *
     * @param string $text
     * @param string $pattern
     * @return bool
     */
    public static function isPhone( $text, $pattern = '' )
    {
        if ( $pattern !== '' )
        {
            $matched = @preg_match( $pattern, $text );
            if ( $matched === false )
            {
                expAttributeValidation::writeError( 'PhonePattern is not a valid regular expression: ' . $pattern );
                return true;
            }
            return $matched === 1;
        }
        if ( !preg_match( '#^\+?[0-9][0-9 ().\-/]*[0-9]$#', $text ) )
            return false;
        $digits = strlen( preg_replace( '/[^0-9]/', '', $text ) );
        return $digits >= 7 && $digits <= 15;
    }
}
