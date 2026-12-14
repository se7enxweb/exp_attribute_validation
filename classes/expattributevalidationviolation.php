<?php
/**
 * File containing the expAttributeValidationViolation class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * What a rule answers when a value fails: the English source of the message and its arguments.
 * The message is translated later (context extension/exp_attribute_validation), or replaced by the
 * rule's own Message= setting, so rules never translate anything themselves.
 */
class expAttributeValidationViolation
{
    /** @var string the English message, with %placeholders */
    public $source;

    /** @var array placeholder => value, e.g. array( '%min' => 10 ) */
    public $arguments;

    /**
     * @param string $source
     * @param array $arguments
     */
    public function __construct( $source, array $arguments = array() )
    {
        $this->source = (string)$source;
        $this->arguments = $arguments;
    }
}
