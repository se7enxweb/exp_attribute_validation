<?php
/**
 * File containing the expAttributeValidationRuleDate class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Type=date: a date or date and time field, between bounds and/or relative to another date field.
 *
 *   Min=today               any strtotime() expression: 2026-01-01, today, -1 year, first day of next month
 *   Max=+2 years
 *   OtherAttribute=start    compare with another date field of the same form
 *   Comparison=after        after, after_or_equal, before, before_or_equal (default after_or_equal)
 *
 * Bounds are read when the form is checked, so "today" moves with the calendar. An empty field, or an
 * empty other field, passes.
 */
class expAttributeValidationRuleDate implements expAttributeValidationRuleInterface
{
    /** @var int|null fixed "now" for tests */
    public static $now = null;

    public function validate( expAttributeValidationContext $context, array $settings )
    {
        $value = self::timestamp( $context->value );
        if ( $value === null )
            return null;
        $now = self::$now === null ? time() : self::$now;
        $withTime = $context->dataType === 'ezdatetime';

        foreach ( array( 'Min', 'Max' ) as $bound )
        {
            if ( !isset( $settings[$bound] ) || is_array( $settings[$bound] ) || trim( $settings[$bound] ) === '' )
                continue;
            $limit = strtotime( trim( $settings[$bound] ), $now );
            if ( $limit === false )
            {
                expAttributeValidation::writeError( 'The ' . $bound . ' of a date rule for "' . $context->identifier . '" is not a date: ' . $settings[$bound] );
                continue;
            }
            // a date field holds midnight: compare whole days, so Max=today accepts today
            $compareValue = $withTime ? $value : self::day( $value );
            $compareLimit = $withTime ? $limit : self::day( $limit );
            if ( $bound === 'Min' && $compareValue < $compareLimit )
                return new expAttributeValidationViolation( 'Enter a date on or after %min.', array( '%min' => self::format( $limit, $withTime ) ) );
            if ( $bound === 'Max' && $compareValue > $compareLimit )
                return new expAttributeValidationViolation( 'Enter a date on or before %max.', array( '%max' => self::format( $limit, $withTime ) ) );
        }

        if ( isset( $settings['OtherAttribute'] ) && trim( $settings['OtherAttribute'] ) !== '' )
        {
            $other = trim( $settings['OtherAttribute'] );
            if ( !$context->hasField( $other ) )
            {
                expAttributeValidation::writeError( 'A date rule for "' . $context->identifier . '" compares with "' . $other . '", which the class does not have' );
                return null;
            }
            $otherValue = self::timestamp( $context->fieldValue( $other ) );
            if ( $otherValue === null )
                return null;
            $comparison = isset( $settings['Comparison'] ) ? strtolower( trim( $settings['Comparison'] ) ) : 'after_or_equal';
            $arguments = array( '%other' => $context->fieldName( $other ) );
            switch ( $comparison )
            {
                case 'after':
                    return $value > $otherValue ? null : new expAttributeValidationViolation( 'Enter a date after %other.', $arguments );
                case 'after_or_equal':
                    return $value >= $otherValue ? null : new expAttributeValidationViolation( 'Enter a date on or after %other.', $arguments );
                case 'before':
                    return $value < $otherValue ? null : new expAttributeValidationViolation( 'Enter a date before %other.', $arguments );
                case 'before_or_equal':
                    return $value <= $otherValue ? null : new expAttributeValidationViolation( 'Enter a date on or before %other.', $arguments );
            }
            expAttributeValidation::writeError( 'Unknown Comparison "' . $comparison . '" in a date rule for "' . $context->identifier . '"' );
        }
        return null;
    }

    /**
     * @param mixed $value a timestamp, a date string or empty
     * @return int|null
     */
    public static function timestamp( $value )
    {
        if ( $value === null || $value === '' || $value === false || is_array( $value ) )
            return null;
        if ( is_int( $value ) || ( is_string( $value ) && preg_match( '/^-?[0-9]+$/', $value ) ) )
            return (int)$value === 0 ? null : (int)$value;
        $stamp = strtotime( (string)$value );
        return $stamp === false ? null : $stamp;
    }

    /**
     * @param int $timestamp
     * @return int midnight of that day (local time)
     */
    protected static function day( $timestamp )
    {
        return mktime( 0, 0, 0, (int)date( 'n', $timestamp ), (int)date( 'j', $timestamp ), (int)date( 'Y', $timestamp ) );
    }

    /**
     * @param int $timestamp
     * @param bool $withTime
     * @return string the date in the editor's locale when the kernel is there
     */
    protected static function format( $timestamp, $withTime )
    {
        if ( class_exists( 'eZLocale', false ) )
        {
            $locale = eZLocale::instance();
            return $withTime ? $locale->formatShortDateTime( $timestamp ) : $locale->formatShortDate( $timestamp );
        }
        return date( $withTime ? 'Y-m-d H:i' : 'Y-m-d', $timestamp );
    }
}
