<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward resource model
 */
class Enterprise_Reward_Model_Resource_Reward extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_reward/reward', 'reward_id');
    }

    /**
     * Fetch reward by customer and website and set data to reward object.
     */
    public function loadByCustomerId(
        Enterprise_Reward_Model_Reward $reward,
        int $customerId,
        int $websiteId,
    ): static {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return $this;
        }
        $select = $read->select()
            ->from($this->getMainTable())
            ->where('customer_id = :customer_id')
            ->where('website_id = :website_id');
        $bind = [
            ':customer_id' => $customerId,
            ':website_id' => $websiteId,
        ];
        $data = $read->fetchRow($select, $bind);
        if ($data) {
            $reward->addData($data);
        }
        $this->_afterLoad($reward);
        return $this;
    }

    /**
     * Perform row-level data update.
     *
     * @param array<string, mixed> $data
     */
    public function updateRewardRow(Enterprise_Reward_Model_Reward $object, array $data): static
    {
        if (!$object->getId()) {
            return $this;
        }
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        $adapter->update(
            $this->getMainTable(),
            $data,
            [$this->getIdFieldName() . '=?' => $object->getId()],
        );
        return $this;
    }

    /**
     * Prepare orphan points after website was deleted.
     */
    public function prepareOrphanPoints(int $websiteId, string $baseCurrencyCode): static
    {
        $adapter = $this->_getWriteAdapter();
        if ($adapter && $websiteId) {
            $adapter->update(
                $this->getMainTable(),
                [
                    'website_id' => null,
                    'website_currency_code' => $baseCurrencyCode,
                ],
                ['website_id = ?' => $websiteId],
            );
        }
        return $this;
    }

    /**
     * Delete orphan (points of deleted website) points by given customer.
     */
    public function deleteOrphanPointsByCustomer(int $customerId): static
    {
        $adapter = $this->_getWriteAdapter();
        if ($adapter && $customerId) {
            $adapter->delete(
                $this->getMainTable(),
                [
                    'customer_id = ?' => $customerId,
                    'website_id IS NULL',
                ],
            );
        }
        return $this;
    }

    /**
     * Save salesrule reward points delta.
     */
    public function saveRewardSalesrule(int $ruleId, int $pointsDelta): static
    {
        $adapter = $this->_getWriteAdapter();
        if ($adapter) {
            $adapter->insertOnDuplicate(
                $this->getTable('enterprise_reward/reward_salesrule'),
                [
                    'rule_id' => $ruleId,
                    'points_delta' => $pointsDelta,
                ],
                ['points_delta'],
            );
        }
        return $this;
    }

    /**
     * Retrieve reward salesrule data by given rule id or array of ids.
     *
     * @param int|array<int|string> $rule
     * @return array<int|string, mixed>
     */
    public function getRewardSalesrule(int|array $rule): array
    {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return [];
        }
        $select = $read->select()
            ->from($this->getTable('enterprise_reward/reward_salesrule'))
            ->where('rule_id IN (?)', $rule);
        if (is_array($rule)) {
            return $read->fetchAll($select);
        }
        $row = $read->fetchRow($select);
        return $row !== false ? $row : [];
    }
}
