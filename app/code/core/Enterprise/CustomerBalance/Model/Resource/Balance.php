<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance resource model
 */
class Enterprise_CustomerBalance_Model_Resource_Balance extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_customerbalance/balance', 'balance_id');
    }

    /**
     * Load customer balance data by customer id and website id.
     */
    public function loadByCustomerAndWebsiteIds(
        Enterprise_CustomerBalance_Model_Balance $object,
        int $customerId,
        int $websiteId,
    ): void {
        $read = $this->getReadConnection();
        if (!$read) {
            return;
        }
        $select = $read->select()
            ->from($this->getMainTable())
            ->where('customer_id = ?', $customerId)
            ->where('website_id = ?', $websiteId)
            ->limit(1);
        $data = $read->fetchRow($select);
        if ($data) {
            $object->addData($data);
        }
    }

    /**
     * Update customers balance currency code per website id.
     */
    public function setCustomersBalanceCurrencyTo(int $websiteId, string $currencyCode): static
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        $adapter->update(
            $this->getMainTable(),
            ['base_currency_code' => $currencyCode],
            ['website_id = ?' => $websiteId, 'base_currency_code IS NULL'],
        );
        return $this;
    }

    /**
     * Delete customer orphan balances.
     */
    public function deleteBalancesByCustomerId(int $customerId): static
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        $adapter->delete(
            $this->getMainTable(),
            ['customer_id = ?' => $customerId, 'website_id IS NULL'],
        );
        return $this;
    }

    /**
     * Get customer orphan balances count.
     */
    public function getOrphanBalancesCount(int $customerId): int
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return 0;
        }
        $select = $adapter->select()
            ->from($this->getMainTable(), ['cnt' => 'count(*)'])
            ->where('customer_id = ?', $customerId)
            ->where('website_id IS NULL');
        return (int) $adapter->fetchOne($select);
    }
}
