<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item model
 */
class Enterprise_Rma_Model_Item extends Mage_Core_Model_Abstract
{
    /**
     * Entity code.
     * Can be used as part of method name for entity processing
     */
    public const string ENTITY = 'rma_item';

    /**
     * Image url
     */
    public const string ITEM_IMAGE_URL = 'rma_item';

    /**
     * Rma instance
     */
    protected ?Enterprise_Rma_Model_Rma $_rma = null;

    /**
     * Store firstly set all item attributes
     *
     * @var array<string, Enterprise_Rma_Model_Item_Attribute>|null
     */
    protected ?array $_attributes = null;

    /**
     * Rma item $_FILES collection
     *
     * @var array<int|string, mixed>
     */
    protected array $_filesArray = [];

    /**
     * Rma item errors
     *
     * @var array<int|string, string>
     */
    protected array $_errors = [];

    /**
     * Init resource model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_rma/item');
    }

    /**
     * Get all available item states
     *
     * @return list<array{label: string, value: string}>
     */
    public function getAllStates(): array
    {
        $statusSource = Mage::getModel('enterprise_rma/item_attribute_source_status');
        if (!$statusSource instanceof Enterprise_Rma_Model_Item_Attribute_Source_Status) {
            return [];
        }
        /** @var list<array{label: string, value: string}> $options */
        $options = $statusSource->getAllOptions();
        return $options;
    }

    /**
     * Declare rma instance
     */
    public function setRma(Enterprise_Rma_Model_Rma $rma): static
    {
        $this->_rma = $rma;
        $this->setData('rma_entity_id', $rma->getId());
        return $this;
    }

    /**
     * Retrieve rma instance
     */
    public function getRma(): ?Enterprise_Rma_Model_Rma
    {
        $rmaId = (int) $this->getData('rma_entity_id');
        if ($this->_rma === null && $rmaId) {
            $rma = Mage::getModel('enterprise_rma/rma');
            if ($rma instanceof Enterprise_Rma_Model_Rma) {
                $rma->load($rmaId);
                $this->setRma($rma);
            }
        }
        return $this->_rma;
    }

    /**
     * Get RMA item's status label
     */
    public function getStatusLabel(): string
    {
        $label = $this->getData('status_label');
        if ($label === null) {
            $statusSource = Mage::getModel('enterprise_rma/item_attribute_source_status');
            if ($statusSource instanceof Enterprise_Rma_Model_Item_Attribute_Source_Status) {
                $label = $statusSource->getItemLabel((string) $this->getData('status'));
            } else {
                $label = (string) $this->getData('status');
            }
            $this->setData('status_label', $label);
        }
        return (string) $label;
    }

    /**
     * Prepare data before save
     */
    #[\Override]
    protected function _beforeSave(): static
    {
        $rma = $this->getRma();
        if (!$this->getData('rma_entity_id') && $rma) {
            $this->setData('rma_entity_id', $rma->getId());
        }
        if ($this->getData('qty_authorized') === '') {
            $this->unsetData('qty_authorized');
        }
        if ($this->getData('qty_returned') === '') {
            $this->unsetData('qty_returned');
        }
        if ($this->getData('qty_approved') === '') {
            $this->unsetData('qty_approved');
        }
        return parent::_beforeSave();
    }

    /**
     * Prepare data after save
     */
    #[\Override]
    protected function _afterSave(): static
    {
        $qtyReturnedChange = 0.0;
        $origStatus = $this->getOrigData('status');
        $status = $this->getData('status');
        $qtyApproved = (float) $this->getData('qty_approved');
        $origQtyApproved = (float) $this->getOrigData('qty_approved');

        if ($origStatus == Enterprise_Rma_Model_Rma_Source_Status::STATE_APPROVED) {
            if ($status == Enterprise_Rma_Model_Rma_Source_Status::STATE_APPROVED) {
                $qtyReturnedChange = $qtyApproved - $origQtyApproved;
            } else {
                $qtyReturnedChange = -$origQtyApproved;
            }
        } elseif ($status == Enterprise_Rma_Model_Rma_Source_Status::STATE_APPROVED) {
            $qtyReturnedChange = $qtyApproved;
        }

        if ($qtyReturnedChange) {
            $item = Mage::getModel('sales/order_item');
            if ($item instanceof Mage_Sales_Model_Order_Item) {
                $item->load((int) $this->getData('order_item_id'));
                if ($item->getId()) {
                    $item->setData('qty_returned', (float) $item->getData('qty_returned') + $qtyReturnedChange);
                    $item->save();
                }
            }
        }
        return parent::_afterSave();
    }

    /**
     * Retrieve all item attributes
     *
     * @return array<string, Enterprise_Rma_Model_Item_Attribute>
     */
    public function getAttributes(): array
    {
        if ($this->_attributes === null) {
            $resource = $this->_getResource();
            if ($resource instanceof Enterprise_Rma_Model_Resource_Item) {
                $attributes = [];
                foreach ($resource->loadAllAttributes($this)->getSortedAttributes() as $code => $attribute) {
                    if ($attribute instanceof Enterprise_Rma_Model_Item_Attribute) {
                        $attributes[(string) $code] = $attribute;
                    }
                }
                $this->_attributes = $attributes;
            } else {
                $this->_attributes = [];
            }
        }
        return $this->_attributes;
    }

    /**
     * Retrieve all item errors
     *
     * @return array<int|string, string>
     */
    public function getErrors(): array
    {
        return $this->_errors;
    }

    /**
     * Get rma item attribute model object
     */
    public function getAttribute(string $attributeCode): ?Enterprise_Rma_Model_Item_Attribute
    {
        $this->getAttributes();
        $attribute = $this->_attributes[$attributeCode] ?? null;
        return $attribute instanceof Enterprise_Rma_Model_Item_Attribute ? $attribute : null;
    }

    /**
     * Prepares and adds $_POST data to item's attribute
     *
     * @param array<string, mixed> $itemPost
     * @return list<string>
     */
    public function prepareAttributes(array $itemPost, int $key): array
    {
        $itemForm = Mage::getModel('enterprise_rma/item_form');
        if (!$itemForm instanceof Enterprise_Rma_Model_Item_Form) {
            return [];
        }
        $itemForm->setFormCode('default')
            ->setEntity($this);

        $httpRequest = $itemForm->prepareRequest($itemPost);
        $itemData = $itemForm->extractData($httpRequest);

        $files = [];
        foreach ($itemData as $code => &$value) {
            if (is_array($value) && empty($value)) {
                if (array_key_exists($code . '_' . $key, $_FILES)) {
                    $value = $_FILES[$code . '_' . $key];
                    $files[] = $code;
                }
            }
        }
        unset($value);

        $itemErrors = $itemForm->validateData($itemData);
        if ($itemErrors !== true) {
            $this->_errors = array_merge($itemErrors, $this->_errors);
        } else {
            $itemForm->compactData($itemData);
        }

        if (!empty($files)) {
            foreach ($files as $code) {
                unset($_FILES[$code . '_' . $key]);
            }
            return $files;
        }
        return [];
    }

    /**
     * Gets item options
     *
     * @return array<int|string, mixed>|false
     */
    public function getOptions(): array|false
    {
        $result = [];
        $rawOptions = $this->getData('product_options');
        if (!is_string($rawOptions) || $rawOptions === '') {
            return false;
        }
        $options = @unserialize($rawOptions, ['allowed_classes' => false]);
        if ($options) {
            if (isset($options['options']) && is_array($options['options'])) {
                $result = array_merge($result, $options['options']);
            }
            if (isset($options['additional_options']) && is_array($options['additional_options'])) {
                $result = array_merge($result, $options['additional_options']);
            }
            if (isset($options['attributes_info']) && is_array($options['attributes_info'])) {
                $result = array_merge($result, $options['attributes_info']);
            }

            return $result;
        }
        return false;
    }
}
