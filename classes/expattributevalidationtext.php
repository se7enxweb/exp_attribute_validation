<?php
/**
 * File containing the expAttributeValidationText class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Text helpers shared by the rules: plain text from a field value (rich text included), emptiness,
 * character and word counts that are right for UTF-8, and a comparison key.
 */
class expAttributeValidationText
{
    /**
     * @param mixed $value
     * @return bool true for null, '', white space only and an empty list
     */
    public static function isEmpty( $value )
    {
        if ( $value === null || $value === false )
            return true;
        if ( is_array( $value ) )
        {
            foreach ( $value as $item )
            {
                if ( !self::isEmpty( $item ) )
                    return false;
            }
            return true;
        }
        return self::plain( $value ) === '';
    }

    /**
     * The value as plain text: a list is joined with ", ", markup (rich text, XML) is removed,
     * entities are decoded and white space is collapsed.
     *
     * @param mixed $value
     * @return string
     */
    public static function plain( $value )
    {
        if ( $value === null || $value === false )
            return '';
        if ( is_array( $value ) )
        {
            $parts = array();
            foreach ( $value as $item )
            {
                $item = self::plain( $item );
                if ( $item !== '' )
                    $parts[] = $item;
            }
            return implode( ', ', $parts );
        }
        if ( !is_scalar( $value ) )
            return '';
        $text = (string)$value;
        if ( strpos( $text, '<' ) !== false )
        {
            // block-level ends become spaces, so "<p>one</p><p>two</p>" counts two words
            $text = preg_replace( '#<(?:/p|br\s*/?|/li|/h[1-6]|/div|/td|/th|/paragraph|/header|line\s*/?)\s*>#i', ' ', $text );
            $text = strip_tags( $text );
        }
        $text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $text = preg_replace( '/[\s\x{00A0}]+/u', ' ', $text );
        if ( $text === null )
            $text = preg_replace( '/\s+/', ' ', (string)$value );
        return trim( $text );
    }

    /**
     * @param string $text
     * @return int the number of characters (not bytes)
     */
    public static function length( $text )
    {
        if ( function_exists( 'mb_strlen' ) )
            return mb_strlen( $text, 'UTF-8' );
        $count = preg_match_all( '/./us', $text );
        return $count === false ? strlen( $text ) : $count;
    }

    /**
     * @param string $text
     * @return int the number of words: runs of letters, digits, apostrophes and hyphens
     */
    public static function wordCount( $text )
    {
        if ( $text === '' )
            return 0;
        $count = preg_match_all( "/[\\p{L}\\p{N}][\\p{L}\\p{N}\\p{M}'\\x{2019}\\-]*/u", $text, $matches );
        return $count === false ? count( preg_split( '/\s+/', trim( $text ) ) ) : $count;
    }

    /**
     * @param string $text
     * @param bool $caseSensitive
     * @return string the text as compared by the value rules and the unique rule
     */
    public static function key( $text, $caseSensitive = false )
    {
        $text = trim( (string)$text );
        if ( $caseSensitive )
            return $text;
        return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
    }

    /**
     * Reads an INI switch: enabled, true, yes, 1 (any case) are on.
     *
     * @param array $settings
     * @param string $name
     * @param bool $default
     * @return bool
     */
    public static function flag( array $settings, $name, $default = false )
    {
        if ( !isset( $settings[$name] ) || $settings[$name] === '' || is_array( $settings[$name] ) )
            return $default;
        return in_array( strtolower( trim( $settings[$name] ) ), array( 'enabled', 'true', 'yes', '1', 'on' ), true );
    }

    /**
     * Reads an INI list: an array setting (Name[]=a) or a comma-separated string (Name=a,b).
     *
     * @param array $settings
     * @param string $name
     * @return string[]
     */
    public static function listSetting( array $settings, $name )
    {
        if ( !isset( $settings[$name] ) )
            return array();
        $raw = is_array( $settings[$name] ) ? $settings[$name] : explode( ',', (string)$settings[$name] );
        $list = array();
        foreach ( $raw as $item )
        {
            $item = trim( (string)$item );
            if ( $item !== '' )
                $list[] = $item;
        }
        return $list;
    }

    /**
     * Reads a number from an INI setting ("10", "2.5", "2,5").
     *
     * @param array $settings
     * @param string $name
     * @return float|null null when not set or not a number
     */
    public static function number( array $settings, $name )
    {
        if ( !isset( $settings[$name] ) || is_array( $settings[$name] ) )
            return null;
        $raw = str_replace( ',', '.', trim( (string)$settings[$name] ) );
        if ( $raw === '' || !is_numeric( $raw ) )
            return null;
        return (float)$raw;
    }

    /**
     * Prints a number without a needless ".0".
     *
     * @param float $number
     * @return string
     */
    public static function formatNumber( $number )
    {
        return ( floor( $number ) == $number && abs( $number ) < 1e15 ) ? (string)(int)$number : (string)$number;
    }
}
