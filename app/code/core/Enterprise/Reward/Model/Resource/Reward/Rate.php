<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward rate resource model
 */
class Enterprise_Reward_Model_Resource_Reward_Rate extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_reward/reward_rate', 'rate_id');
    }

    /**
     * Fetch rate by customer group and website.
     */
    public function fetch(
        Enterprise_Reward_Model_Reward_Rate $rate,
        int $customerGroupId,
        int $websiteId,
        int $direction,
    ): static {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return $this;
        }
        $select = $read->select()
            ->from($this->getMainTable())
            ->where('website_id IN (?)', [$websiteId, 0])
            ->where('customer_group_id IN (?)', [$customerGroupId, 0])
            ->where('direction = ?', $direction)
            ->order('customer_group_id DESC')
            ->order('website_id DESC')
            ->limit(1);

        $row = $read->fetchRow($select);
        if ($row) {
            $rate->addData($row);
        }

        $this->_afterLoad($rate);
        return $this;
    }

    /**
     * Retrieve rate data by given params or empty array if rate does not exist.
     *
     * @return array<string, mixed>
     */
    public function getRateData(int $websiteId, int $customerGroupId, int $direction): array
    {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return [];
        }
        $select = $read->select()
            ->from($this->getMainTable())
            ->where('website_id = ?', $websiteId)
            ->where('customer_group_id = ?', $customerGroupId)
            ->where('direction = ?', $direction);
        $data = $read->fetchRow($select);
        return $data !== false ? $data : [];
    }
}
