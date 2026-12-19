<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance history resource model
 */
class Enterprise_CustomerBalance_Model_Resource_Balance_History extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_customerbalance/balance_history', 'history_id');
    }

    /**
     * Set updated_at automatically before saving.
     */
    #[\Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object): static
    {
        $object->setData('updated_at', Mage::app()->getLocale()->formatDateForDb('now'));
        return parent::_beforeSave($object);
    }

    /**
     * Mark specified balance history record as sent to customer.
     */
    public function markAsSent(int $id): void
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return;
        }
        $adapter->update(
            $this->getMainTable(),
            ['is_customer_notified' => 1],
            ['history_id = ?' => $id],
        );
    }
}
