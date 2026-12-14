<?php
/**
 * File containing the expAttributeValidationUniqueLookupInterface interface.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Finds other published objects that hold the same value in the same field, for the unique rule.
 * The database implementation is expAttributeValidationDbUniqueLookup; tests give their own.
 */
interface expAttributeValidationUniqueLookupInterface
{
    /**
     * @param expAttributeValidationContext $context the field being checked
     * @param string $value the plain value to look for (already trimmed)
     * @param array $options scope (class, subtree, siblings), subtree_node_id, parent_node_ids,
     *        case_sensitive (bool), all_languages (bool)
     * @return int how many other objects hold the value (0 when it is free)
     */
    public function countDuplicates( expAttributeValidationContext $context, $value, array $options );
}
