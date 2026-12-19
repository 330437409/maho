<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA status source model
 */
class Enterprise_Rma_Model_Rma_Source_Status extends Enterprise_Rma_Model_Rma_Source_Abstract
{
    /**
     * Status constants
     */
    public const string STATE_PENDING = 'pending';
    public const string STATE_AUTHORIZED = 'authorized';
    public const string STATE_PARTIAL_AUTHORIZED = 'partially_authorized';
    public const string STATE_RECEIVED = 'received';
    public const string STATE_RECEIVED_ON_ITEM = 'received_on_item';
    public const string STATE_APPROVED = 'approved';
    public const string STATE_APPROVED_ON_ITEM = 'approved_on_item';
    public const string STATE_REJECTED = 'rejected';
    public const string STATE_REJECTED_ON_ITEM = 'rejected_on_item';
    public const string STATE_DENIED = 'denied';
    public const string STATE_CLOSED = 'closed';
    public const string STATE_PROCESSED_CLOSED = 'processed_closed';

    /**
     * Get state label based on the code
     */
    #[\Override]
    public function getItemLabel(string $state): string
    {
        return match ($state) {
            self::STATE_PENDING => Mage::helper('enterprise_rma')->__('Pending'),
            self::STATE_AUTHORIZED => Mage::helper('enterprise_rma')->__('Authorized'),
            self::STATE_PARTIAL_AUTHORIZED => Mage::helper('enterprise_rma')->__('Partially Authorized'),
            self::STATE_RECEIVED => Mage::helper('enterprise_rma')->__('Return Received'),
            self::STATE_RECEIVED_ON_ITEM => Mage::helper('enterprise_rma')->__('Return Partially Received'),
            self::STATE_APPROVED => Mage::helper('enterprise_rma')->__('Approved'),
            self::STATE_APPROVED_ON_ITEM => Mage::helper('enterprise_rma')->__('Partially Approved'),
            self::STATE_REJECTED => Mage::helper('enterprise_rma')->__('Rejected'),
            self::STATE_REJECTED_ON_ITEM => Mage::helper('enterprise_rma')->__('Partially Rejected'),
            self::STATE_DENIED => Mage::helper('enterprise_rma')->__('Denied'),
            self::STATE_CLOSED => Mage::helper('enterprise_rma')->__('Closed'),
            self::STATE_PROCESSED_CLOSED => Mage::helper('enterprise_rma')->__('Processed and Closed'),
            default => $state,
        };
    }

    /**
     * Get RMA status by array of items status
     *
     * @param array<int|string, string> $itemStatusArray Array of RMA items status
     * @throws Mage_Core_Exception
     */
    public function getStatusByItems(array $itemStatusArray): string
    {
        if (empty($itemStatusArray)) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Wrong RMA item status.'));
        }

        $itemStatusArray = array_unique($itemStatusArray);

        $itemStatusModel = Mage::getModel('enterprise_rma/item_attribute_source_status');
        if (!$itemStatusModel instanceof Enterprise_Rma_Model_Item_Attribute_Source_Status) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Wrong RMA item status.'));
        }

        foreach ($itemStatusArray as $status) {
            if (!$itemStatusModel->checkStatus($status)) {
                Mage::throwException(Mage::helper('enterprise_rma')->__('Wrong RMA item status.'));
            }
        }

        $itemStatusToBits = [
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_PENDING => 1,
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_AUTHORIZED => 2,
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_DENIED => 4,
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_RECEIVED => 8,
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_APPROVED => 16,
            Enterprise_Rma_Model_Item_Attribute_Source_Status::STATE_REJECTED => 32,
        ];
        $rmaBitMaskStatus = 0;
        foreach ($itemStatusArray as $status) {
            $rmaBitMaskStatus += $itemStatusToBits[$status];
        }

        return match (true) {
            $rmaBitMaskStatus == 1 => self::STATE_PENDING,
            $rmaBitMaskStatus == 2 => self::STATE_AUTHORIZED,
            $rmaBitMaskStatus == 4 => self::STATE_CLOSED,
            $rmaBitMaskStatus == 5 => self::STATE_PENDING,
            $rmaBitMaskStatus < 8 => self::STATE_PARTIAL_AUTHORIZED,
            $rmaBitMaskStatus == 8 => self::STATE_RECEIVED,
            $rmaBitMaskStatus <= 15 => self::STATE_RECEIVED_ON_ITEM,
            $rmaBitMaskStatus == 16 => self::STATE_PROCESSED_CLOSED,
            $rmaBitMaskStatus == 20 => self::STATE_PROCESSED_CLOSED,
            $rmaBitMaskStatus <= 31 => self::STATE_APPROVED_ON_ITEM,
            $rmaBitMaskStatus == 32 => self::STATE_CLOSED,
            $rmaBitMaskStatus == 36 => self::STATE_CLOSED,
            $rmaBitMaskStatus <= 47 => self::STATE_REJECTED_ON_ITEM,
            $rmaBitMaskStatus == 48 => self::STATE_PROCESSED_CLOSED,
            $rmaBitMaskStatus == 52 => self::STATE_PROCESSED_CLOSED,
            default => self::STATE_APPROVED_ON_ITEM,
        };
    }

    /**
     * Get available states keys for entities
     *
     * @return list<string>
     */
    #[\Override]
    protected function _getAvailableValues(): array
    {
        return [
            self::STATE_PENDING,
            self::STATE_AUTHORIZED,
            self::STATE_PARTIAL_AUTHORIZED,
            self::STATE_RECEIVED,
            self::STATE_RECEIVED_ON_ITEM,
            self::STATE_APPROVED_ON_ITEM,
            self::STATE_REJECTED_ON_ITEM,
            self::STATE_CLOSED,
            self::STATE_PROCESSED_CLOSED,
        ];
    }

    /**
     * Get button disabled status
     */
    public function getButtonDisabledStatus(string $status): bool
    {
        return in_array(
            $status,
            [
                self::STATE_PARTIAL_AUTHORIZED,
                self::STATE_RECEIVED,
                self::STATE_RECEIVED_ON_ITEM,
                self::STATE_APPROVED_ON_ITEM,
                self::STATE_REJECTED_ON_ITEM,
                self::STATE_CLOSED,
                self::STATE_PROCESSED_CLOSED,
            ],
            true,
        );
    }
}
