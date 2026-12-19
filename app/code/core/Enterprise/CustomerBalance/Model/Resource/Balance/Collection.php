<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance collection
 */
class Enterprise_CustomerBalance_Model_Resource_Balance_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_customerbalance/balance');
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
            $select->where('main_table.website_id IN (?)', $websiteIds);
        }
        return $this;
    }

    #[\Override]
    protected function _afterLoad(): static
    {
        parent::_afterLoad();
        $this->walk('afterLoad');
        return $this;
    }
}
