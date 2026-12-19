<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Balance history collection
 */
class Enterprise_CustomerBalance_Model_Resource_Balance_History_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * @var array<string, array<string, Maho\Db\Expr|string>>|null
     */
    #[\Override]
    protected ?array $_map = ['fields' => [
        'customer_id'        => 'b.customer_id',
        'website_id'         => 'b.website_id',
        'base_currency_code' => 'b.base_currency_code',
    ]];

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_customerbalance/balance_history');
    }

    #[\Override]
    protected function _initSelect(): static
    {
        parent::_initSelect();
        $select = $this->getSelect();
        if ($select) {
            $select->joinInner(
                ['b' => $this->getTable('enterprise_customerbalance/balance')],
                'main_table.balance_id = b.balance_id',
                [
                    'customer_id'        => 'b.customer_id',
                    'website_id'         => 'b.website_id',
                    'base_currency_code' => 'b.base_currency_code',
                ],
            );
        }
        return $this;
    }

    /**
     * Filter collection by specified websites.
     *
     * @param array<int|string>|int|string $websiteIds
     */
    public function addWebsitesFilter(array|int|string $websiteIds): static
    {
        $select = $this->getSelect();
        if ($select) {
            $select->where('b.website_id IN (?)', $websiteIds);
        }
        return $this;
    }

    /**
     * Retrieve history data.
     */
    public function loadHistoryData(
        int|string $customerId,
        int|string|null $websiteId = null,
    ): static {
        $this->addFieldToFilter('customer_id', $customerId)
            ->addOrder('updated_at', 'DESC')
            ->addOrder('history_id', 'DESC');
        if (!empty($websiteId)) {
            $select = $this->getSelect();
            if ($select) {
                $select->where('b.website_id IN (?)', $websiteId);
            }
        }
        return $this;
    }
}
