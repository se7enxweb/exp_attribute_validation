<?php
/**
 * File containing the expAttributeValidationDbUniqueLookup class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * The unique rule's database lookup. It looks at the published version of every other object with
 * the same class attribute and narrows the candidates through the sort key the datatype keeps
 * (ezcontentobject_attribute.sort_key_string or sort_key_int, both indexed), then compares the
 * text itself in PHP. A datatype without a sort key (eztext, for one) is compared row by row, up
 * to attributevalidation.ini [UniqueSettings] ScanLimit rows.
 *
 * Plain SQL that runs on every database the kernel supports (MySQL/MariaDB, PostgreSQL, SQLite,
 * Oracle): no LOWER() on large text columns, every value escaped or cast.
 */
class expAttributeValidationDbUniqueLookup implements expAttributeValidationUniqueLookupInterface
{
    public function countDuplicates( expAttributeValidationContext $context, $value, array $options )
    {
        $attribute = $context->attribute;
        if ( !$attribute )
            return 0;
        $db = eZDB::instance();
        $classAttributeID = (int)$attribute->attribute( 'contentclassattribute_id' );
        $objectID = (int)$context->objectID;
        $caseSensitive = !empty( $options['case_sensitive'] );

        $joins = 'INNER JOIN ezcontentobject o ON o.id = a.contentobject_id AND o.current_version = a.version';
        $where = array( 'o.status = 1', 'a.contentclassattribute_id = ' . $classAttributeID, 'a.contentobject_id <> ' . $objectID );
        if ( empty( $options['all_languages'] ) )
            $where[] = "a.language_code = '" . $db->escapeString( $context->language ) . "'";

        if ( $options['scope'] === 'subtree' )
        {
            $joins .= ' INNER JOIN ezcontentobject_tree t ON t.contentobject_id = o.id';
            $where[] = "t.path_string LIKE '%/" . (int)$options['subtree_node_id'] . "/%'";
        }
        elseif ( $options['scope'] === 'siblings' )
        {
            $parents = array();
            foreach ( $options['parent_node_ids'] as $parentNodeID )
            {
                if ( (int)$parentNodeID > 0 )
                    $parents[] = (int)$parentNodeID;
            }
            if ( !$parents )
                return 0;
            $joins .= ' INNER JOIN ezcontentobject_tree t ON t.contentobject_id = o.id';
            $where[] = 't.parent_node_id IN (' . implode( ', ', array_unique( $parents ) ) . ')';
        }

        $dataType = $attribute->dataType();
        $sortKeyType = $dataType ? $dataType->sortKeyType() : false;
        $limit = (int)expAttributeValidation::setting( 'UniqueSettings', 'ScanLimit', 5000 );
        if ( $sortKeyType === 'string' || $sortKeyType === 'int' )
        {
            // the datatype makes the key, from a copy that carries the new value
            $probe = clone $attribute;
            if ( $sortKeyType === 'int' )
            {
                if ( !is_numeric( $value ) )
                    return 0;
                $probe->setAttribute( 'data_int', (int)$value );
                $where[] = 'a.sort_key_int = ' . (int)$dataType->sortKey( $probe );
            }
            else
            {
                $probe->setAttribute( 'data_text', $value );
                $key = (string)$dataType->sortKey( $probe );
                $where[] = "a.sort_key_string = '" . $db->escapeString( function_exists( 'mb_substr' ) ? mb_substr( $key, 0, 255, 'UTF-8' ) : substr( $key, 0, 255 ) ) . "'";
            }
        }

        $sql = 'SELECT DISTINCT a.contentobject_id, a.data_text, a.data_int FROM ezcontentobject_attribute a ' . $joins
             . ' WHERE ' . implode( ' AND ', $where );
        $rows = $db->arrayQuery( $sql, array( 'limit' => $limit > 0 ? $limit : 5000 ) );
        if ( !is_array( $rows ) )
            return 0;

        $wanted = expAttributeValidationText::key( $value, $caseSensitive );
        $found = array();
        foreach ( $rows as $row )
        {
            if ( $sortKeyType === 'int' )
                $stored = (string)$row['data_int'];
            else
                $stored = expAttributeValidationText::plain( $row['data_text'] );
            if ( expAttributeValidationText::key( $stored, $caseSensitive ) === $wanted )
                $found[(int)$row['contentobject_id']] = true;
        }
        return count( $found );
    }
}
