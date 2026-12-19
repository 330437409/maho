<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item Status Manager
 */
class Enterprise_Rma_Model_Item_Status extends Maho\DataObject
{
    /**
     * Artificial "maximal" item status when whole order is closed
     */
    public const string STATUS_ORDER_IS_CLOSED = 'order_is_closed';

    /**
     * Artificial "minimal" item status when all allowed fields are editable
     */
    public const string STATUS_ALL_ARE_EDITABLE = 'all_are_editable';

    /**
     * Flag for artificial statuses
     */
    protected bool $_isSpecialStatus = false;

    /**
     * Get options array for display in grid, consisting only from allowed statuses
     *
     * @return array<string, string>
     */
    public function getAllowedStatuses(): array
    {
        $statusesAllowed = [
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_PENDING => [
                Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_PENDING,
                Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_AUTHORIZED,
                Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_DENIED,
            ],
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_AUTHORIZED => [
                Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_AUTHORIZED,
                Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_RECEIVED,
            ],
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_RECEIVED => [
                Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_RECEIVED,
                Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_APPROVED,
                Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_REJECTED,
            ],
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_APPROVED => [
                Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_APPROVED,
            ],
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_REJECTED => [
                Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_REJECTED,
            ],
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_DENIED => [
                Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_DENIED,
            ],
        ];
        $status = (string) $this->getData('status');
        $boundingArray = $statusesAllowed[$status] ?? [];
        $statusSource = Mage::getSingleton('enterprise_rma/item_attribute_source_status');
        if (!$statusSource instanceof Enterprise_Rma_Model_Item_Attribute_Source_Status) {
            return [];
        }
        return array_intersect_key(
            $statusSource->getAllOptionsForGrid(),
            array_flip($boundingArray),
        );
    }

    /**
     * Get item status sequence - linear order on item statuses set
     *
     * @return list<string>
     */
    protected function _getStatusSequence(): array
    {
        return [
            self::STATUS_ALL_ARE_EDITABLE,
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_PENDING,
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_AUTHORIZED,
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_RECEIVED,
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_APPROVED,
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_REJECTED,
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_DENIED,
            self::STATUS_ORDER_IS_CLOSED,
        ];
    }

    /**
     * Get Border status for each attribute
     */
    public function getBorderStatus(string $attribute): string
    {
        return match ($attribute) {
            'qty_requested' => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_PENDING,
            'qty_authorized' => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_AUTHORIZED,
            'qty_returned' => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_RECEIVED,
            'qty_approved' => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_APPROVED,
            'reason' => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_PENDING,
            'condition' => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_PENDING,
            'resolution' => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_APPROVED,
            'status' => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_APPROVED,
            'action' => self::STATUS_ORDER_IS_CLOSED,
            default => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_PENDING,
        };
    }

    /**
     * Get whether attribute is editable
     */
    public function getAttributeIsEditable(string $attribute): bool
    {
        $typeSequence = $this->_getStatusSequence();
        $itemStateKey = array_search($this->getData('sequence_status'), $typeSequence, true);
        if ($itemStateKey === false) {
            return false;
        }

        $borderKey = array_search($this->getBorderStatus($attribute), $typeSequence, true);
        return $borderKey !== false && $borderKey > $itemStateKey;
    }

    /**
     * Get whether editable attribute is disabled
     */
    public function getAttributeIsDisabled(string $attribute): bool
    {
        $sequenceStatus = $this->getData('sequence_status');
        if ($sequenceStatus === self::STATUS_ALL_ARE_EDITABLE) {
            return false;
        }

        $enabledStatus = match ($attribute) {
            'qty_authorized' => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_PENDING,
            'qty_returned' => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_AUTHORIZED,
            'qty_approved' => Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_RECEIVED,
            default => null,
        };
        if ($enabledStatus === null) {
            return false;
        }

        return $enabledStatus !== $sequenceStatus;
    }

    /**
     * Sets "maximal" status for closed orders
     */
    public function setOrderIsClosed(): void
    {
        $this->setData('sequence_status', self::STATUS_ORDER_IS_CLOSED);
        $this->_isSpecialStatus = true;
    }

    /**
     * Sets "minimal" status
     */
    public function setAllEditable(): void
    {
        $this->setData('sequence_status', self::STATUS_ALL_ARE_EDITABLE);
        $this->_isSpecialStatus = true;
    }

    /**
     * Sets status to object but not for self::STATUS_ORDER_IS_CLOSED status
     */
    public function setStatus(?string $status): static
    {
        if (!$this->getData('sequence_status') || !$this->_isSpecialStatus) {
            $this->setData('sequence_status', $status);
        }
        return $this->setData('status', $status);
    }
}
