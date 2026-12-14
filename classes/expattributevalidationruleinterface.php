<?php
/**
 * File containing the expAttributeValidationRuleInterface interface.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * A validation rule type. Register a class that implements it in attributevalidation.ini
 * [RuleTypes] Class[<type>]=<class name>, then use Type=<type> in a rule group.
 *
 * One instance per type is made and reused for every rule of that type, so keep no state
 * between calls: everything a check needs is in $context and $settings.
 */
interface expAttributeValidationRuleInterface
{
    /**
     * Checks one field against one rule.
     *
     * @param expAttributeValidationContext $context the field being checked, its value and the other fields of the form
     * @param array $settings the rule's group from attributevalidation.ini (Type, Attribute, Min, Max ...)
     * @return expAttributeValidationViolation|null null when the value passes
     */
    public function validate( expAttributeValidationContext $context, array $settings );
}
