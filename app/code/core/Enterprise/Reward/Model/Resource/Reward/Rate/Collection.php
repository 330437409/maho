<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward rate collection
 */
class Enterprise_Reward_Model_Resource_Reward_Rate_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_reward/reward_rate');
    }

    /**
     * Add filter by website id.
     *
     * @param int|string|array<int|string> $websiteId
     */
    public function addWebsiteFilter(int|string|array $websiteId): static
    {
        $websiteIds = array_merge((array) $websiteId, [0]);
        $select = $this->getSelect();
        if ($select) {
            $select->where('main_table.website_id IN (?)', $websiteIds);
        }
        return $this;
    }
}
