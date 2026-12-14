<?php
/**
 * File containing the expAttributeValidationRuleUnique class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Type=unique: no other published object of the class may hold the same value in this field.
 *
 *   Scope=class            class: anywhere; subtree: below SubtreeNodeID; siblings: under the same parent
 *   SubtreeNodeID=2        subtree only
 *   CaseSensitive=disabled
 *   AllLanguages=disabled  enabled: compare with every translation, not only the one being edited
 *
 * The object being edited never counts against itself, so saving it again is fine.
 */
class expAttributeValidationRuleUnique implements expAttributeValidationRuleInterface
{
    /** @var expAttributeValidationUniqueLookupInterface|null */
    protected static $lookup;

    /**
     * Replaces the lookup (tests, or a site that keeps its own index).
     *
     * @param expAttributeValidationUniqueLookupInterface|null $lookup null restores the database lookup
     */
    public static function setLookup( $lookup )
    {
        self::$lookup = $lookup;
    }

    /**
     * @return expAttributeValidationUniqueLookupInterface
     */
    public static function lookup()
    {
        if ( !self::$lookup )
            self::$lookup = new expAttributeValidationDbUniqueLookup();
        return self::$lookup;
    }

    public function validate( expAttributeValidationContext $context, array $settings )
    {
        if ( $context->isEmpty() )
            return null;
        $scope = isset( $settings['Scope'] ) ? strtolower( trim( $settings['Scope'] ) ) : 'class';
        if ( !in_array( $scope, array( 'class', 'subtree', 'siblings' ), true ) )
        {
            expAttributeValidation::writeError( 'Unknown Scope "' . $scope . '" in a unique rule for "' . $context->identifier . '" (class, subtree or siblings)' );
            return null;
        }
        $options = array(
            'scope' => $scope,
            'subtree_node_id' => isset( $settings['SubtreeNodeID'] ) ? (int)$settings['SubtreeNodeID'] : 0,
            'parent_node_ids' => $context->parentNodeIDs,
            'case_sensitive' => expAttributeValidationText::flag( $settings, 'CaseSensitive' ),
            'all_languages' => expAttributeValidationText::flag( $settings, 'AllLanguages' ),
        );
        if ( $scope === 'subtree' && $options['subtree_node_id'] <= 0 )
        {
            expAttributeValidation::writeError( 'A unique rule for "' . $context->identifier . '" has Scope=subtree but no SubtreeNodeID' );
            return null;
        }
        if ( $scope === 'siblings' && !$options['parent_node_ids'] )
            return null;
        $count = self::lookup()->countDuplicates( $context, $context->text(), $options );
        if ( $count <= 0 )
            return null;
        if ( $scope === 'siblings' )
            return new expAttributeValidationViolation( 'Another item in the same place already uses this value. Enter a different one.' );
        return new expAttributeValidationViolation( 'This value is already in use. Enter a different one.' );
    }
}
