<?php
/**
 * File containing the expAttributeValidationValueReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * The built-in value reader. It knows the form fields of the kernel datatypes that hold a value a
 * rule can check (text, rich text, email, URL, numbers, keywords, checkbox, date, date and time,
 * selection). Any other datatype is read from the stored attribute through its toString(), which
 * is what the kernel exports and imports, unless attributevalidation.ini [ValueSettings]
 * ReaderClass[<datatype>] names a reader of its own.
 */
class expAttributeValidationValueReader implements expAttributeValidationValueReaderInterface
{
    /** @var array datatype => array( kind, post name part ); kind: text, html, bool, date, datetime, selection */
    protected static $fields = array(
        'ezstring' => array( 'text', '_ezstring_data_text_' ),
        'eztext' => array( 'text', '_data_text_' ),
        'ezemail' => array( 'text', '_data_text_' ),
        'ezxmltext' => array( 'html', '_data_text_' ),
        'ezurl' => array( 'text', '_ezurl_url_' ),
        'ezinteger' => array( 'text', '_data_integer_' ),
        'ezfloat' => array( 'text', '_data_float_' ),
        'ezkeyword' => array( 'text', '_ezkeyword_data_text_' ),
        'ezboolean' => array( 'bool', '_data_boolean_' ),
        'ezdate' => array( 'date', '_date_' ),
        'ezdatetime' => array( 'datetime', '_datetime_' ),
        'ezselection' => array( 'selection', '_ezselect_selected_array_' ),
    );

    /** @var expAttributeValidationValueReaderInterface[] datatype => reader */
    protected static $readers = array();

    /**
     * Forgets the readers made so far (expAttributeValidation::reset(), a new request or siteaccess).
     */
    public static function reset()
    {
        self::$readers = array();
    }

    /**
     * The reader for a datatype: the class named in [ValueSettings] ReaderClass[<datatype>], or this one.
     *
     * @param string $dataType
     * @return expAttributeValidationValueReaderInterface
     */
    public static function forDataType( $dataType )
    {
        expAttributeValidation::refresh();
        if ( isset( self::$readers[$dataType] ) )
            return self::$readers[$dataType];
        $reader = null;
        $classes = expAttributeValidation::setting( 'ValueSettings', 'ReaderClass', array() );
        if ( is_array( $classes ) && isset( $classes[$dataType] ) && $classes[$dataType] !== '' )
        {
            $className = $classes[$dataType];
            if ( class_exists( $className ) && in_array( 'expAttributeValidationValueReaderInterface', class_implements( $className ), true ) )
                $reader = new $className();
            else
                expAttributeValidation::writeError( 'ReaderClass[' . $dataType . ']=' . $className . ' is not a class that implements expAttributeValidationValueReaderInterface' );
        }
        if ( !$reader )
            $reader = new self();
        self::$readers[$dataType] = $reader;
        return $reader;
    }

    /**
     * @param string $dataType
     * @return bool whether the built-in reader knows the form field of this datatype
     */
    public static function knows( $dataType )
    {
        return isset( self::$fields[$dataType] );
    }

    public function readPosted( $http, $base, $attribute )
    {
        $dataType = $attribute->attribute( 'data_type_string' );
        if ( !isset( self::$fields[$dataType] ) || !self::inForm( $http, $base, $attribute ) )
            return null;
        list( $kind, $part ) = self::$fields[$dataType];
        $id = $attribute->attribute( 'id' );
        switch ( $kind )
        {
            case 'text':
            case 'html':
                $name = $base . $part . $id;
                if ( !$http->hasPostVariable( $name ) )
                    return null;
                $value = $http->postVariable( $name );
                return is_scalar( $value ) ? (string)$value : '';

            case 'bool':
                // a checkbox that is not ticked is not posted at all
                return $http->hasPostVariable( $base . $part . $id ) ? '1' : '';

            case 'date':
            case 'datetime':
                $prefix = $base . $part;
                $parts = array();
                $names = $kind === 'date' ? array( 'year', 'month', 'day' ) : array( 'year', 'month', 'day', 'hour', 'minute', 'second' );
                foreach ( $names as $unit )
                {
                    $name = $prefix . $unit . '_' . $id;
                    $value = $http->hasPostVariable( $name ) ? $http->postVariable( $name ) : '';
                    $parts[$unit] = is_scalar( $value ) ? trim( (string)$value ) : '';
                }
                if ( $parts['year'] === '' && $parts['month'] === '' && $parts['day'] === '' )
                    return '';
                foreach ( array( 'year', 'month', 'day' ) as $unit )
                {
                    if ( !preg_match( '/^[0-9]{1,5}$/', $parts[$unit] ) )
                        return null; // the datatype reports an invalid date itself
                }
                if ( !checkdate( (int)$parts['month'], (int)$parts['day'], (int)$parts['year'] ) )
                    return null;
                $hour = $kind === 'datetime' ? (int)$parts['hour'] : 0;
                $minute = $kind === 'datetime' ? (int)$parts['minute'] : 0;
                $second = $kind === 'datetime' ? (int)$parts['second'] : 0;
                return mktime( $hour, $minute, $second, (int)$parts['month'], (int)$parts['day'], (int)$parts['year'] );

            case 'selection':
                $name = $base . $part . $id;
                $selected = $http->hasPostVariable( $name ) ? $http->postVariable( $name ) : array();
                return self::optionNames( $attribute, is_array( $selected ) ? $selected : array( $selected ) );
        }
        return null;
    }

    public function readStored( $attribute )
    {
        $dataType = $attribute->attribute( 'data_type_string' );
        switch ( $dataType )
        {
            case 'ezdate':
                $stamp = (int)$attribute->attribute( 'data_int' );
                if ( $stamp === 0 )
                    return '';
                return class_exists( 'eZTimestamp' ) ? eZTimestamp::getLocalTimestampFromUtcTimestamp( $stamp ) : $stamp;
            case 'ezdatetime':
                $stamp = (int)$attribute->attribute( 'data_int' );
                return $stamp === 0 ? '' : $stamp;
            case 'ezboolean':
                return (int)$attribute->attribute( 'data_int' ) ? '1' : '';
            case 'ezselection':
                $ids = $attribute->attribute( 'data_text' ) === '' ? array() : explode( '-', (string)$attribute->attribute( 'data_text' ) );
                return self::optionNames( $attribute, $ids );
            case 'ezinteger':
                return $attribute->attribute( 'has_content' ) ? (string)$attribute->attribute( 'data_int' ) : '';
            case 'ezfloat':
                return $attribute->attribute( 'has_content' ) ? (string)$attribute->attribute( 'data_float' ) : '';
            case 'ezxmltext':
                // the stored XML; the rules read its text (expAttributeValidationText::plain())
                return (string)$attribute->attribute( 'data_text' );
        }
        $text = $attribute->toString();
        return is_scalar( $text ) ? (string)$text : '';
    }

    /**
     * @return bool whether the edit form carries this attribute (ContentObjectAttribute_id[])
     */
    protected static function inForm( $http, $base, $attribute )
    {
        if ( !$http->hasPostVariable( $base . '_id' ) )
            return false;
        $ids = $http->postVariable( $base . '_id' );
        return is_array( $ids ) && in_array( (string)$attribute->attribute( 'id' ), array_map( 'strval', $ids ), true );
    }

    /**
     * @param eZContentObjectAttribute $attribute an ezselection attribute
     * @param array $ids option ids
     * @return string[] the names of the options, in the class's order
     */
    protected static function optionNames( $attribute, array $ids )
    {
        $classAttribute = $attribute->contentClassAttribute();
        $content = $classAttribute ? $classAttribute->content() : array();
        $wanted = array_flip( array_map( 'strval', $ids ) );
        $names = array();
        if ( isset( $content['options'] ) && is_array( $content['options'] ) )
        {
            foreach ( $content['options'] as $option )
            {
                if ( isset( $wanted[(string)$option['id']] ) )
                    $names[] = (string)$option['name'];
            }
        }
        return $names;
    }
}
