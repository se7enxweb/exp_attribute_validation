<?php
/**
 * File containing the expAttributeValidationContext class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_attribute_validation
 */

/**
 * Everything a rule may look at while it checks one field: the field's value and identity, the
 * other fields of the same form (for rules that compare fields), and the object being edited.
 *
 * Built by expAttributeValidation from the edit form (or from a stored version for the audit
 * script); tests build it from plain arrays.
 */
class expAttributeValidationContext
{
    /** @var mixed the normalized value of the field (see expAttributeValidationValueReaderInterface) */
    public $value;

    /** @var string the attribute identifier, e.g. title */
    public $identifier;

    /** @var string the field's name as the editor sees it */
    public $name;

    /** @var string the datatype string, e.g. ezstring */
    public $dataType;

    /** @var string the class identifier, e.g. article */
    public $classIdentifier;

    /** @var string the content language being edited, e.g. eng-GB */
    public $language;

    /** @var int the object's id (0 when unknown) */
    public $objectID = 0;

    /** @var int[] the nodes the object is placed under (its parents), for the unique rule's siblings scope */
    public $parentNodeIDs = array();

    /** @var bool true for "Store draft": rules that demand a value stay quiet, as the kernel's own is_required */
    public $skipRequired = false;

    /** @var eZContentObjectAttribute|null */
    public $attribute;

    /** @var eZContentObject|null */
    public $object;

    /** @var eZContentObjectVersion|null */
    public $version;

    /** @var array identifier => array( 'value' => ..., 'name' => ..., 'datatype' => ... ) for every field of the form */
    protected $fields = array();

    /**
     * @param array $field array( 'identifier', 'name', 'datatype', 'value', 'attribute' (optional) )
     * @param array $fields every field of the form, keyed by identifier (same shape)
     */
    public function __construct( array $field, array $fields = array() )
    {
        $this->identifier = (string)$field['identifier'];
        $this->name = isset( $field['name'] ) ? (string)$field['name'] : $this->identifier;
        $this->dataType = isset( $field['datatype'] ) ? (string)$field['datatype'] : '';
        $this->value = isset( $field['value'] ) ? $field['value'] : null;
        $this->attribute = isset( $field['attribute'] ) ? $field['attribute'] : null;
        $this->fields = $fields;
    }

    /**
     * @param string $identifier
     * @return bool whether the form has a field with this identifier
     */
    public function hasField( $identifier )
    {
        return isset( $this->fields[$identifier] );
    }

    /**
     * @param string $identifier
     * @return mixed the normalized value of another field of the form, null when there is no such field
     */
    public function fieldValue( $identifier )
    {
        return isset( $this->fields[$identifier]['value'] ) ? $this->fields[$identifier]['value'] : null;
    }

    /**
     * @param string $identifier
     * @return string the name of another field, as the editor sees it (the identifier when unknown)
     */
    public function fieldName( $identifier )
    {
        return isset( $this->fields[$identifier]['name'] ) ? (string)$this->fields[$identifier]['name'] : (string)$identifier;
    }

    /**
     * @param string $identifier
     * @return string the datatype string of another field ('' when unknown)
     */
    public function fieldDataType( $identifier )
    {
        return isset( $this->fields[$identifier]['datatype'] ) ? (string)$this->fields[$identifier]['datatype'] : '';
    }

    /**
     * @return bool whether the field being checked is empty
     */
    public function isEmpty()
    {
        return expAttributeValidationText::isEmpty( $this->value );
    }

    /**
     * @return string the field's value as plain text (markup removed, white space collapsed)
     */
    public function text()
    {
        return expAttributeValidationText::plain( $this->value );
    }
}
