<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward history resource model
 */
class Enterprise_Reward_Model_Resource_Reward_History extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_reward/reward_history', 'history_id');
    }

    #[\Override]
    protected function _afterLoad(Mage_Core_Model_Abstract $object): static
    {
        parent::_afterLoad($object);
        $additionalData = $object->getData('additional_data');
        if (is_string($additionalData)) {
            $unserialized = Mage::helper('core/string')->unserialize($additionalData);
            $object->setData('additional_data', is_array($unserialized) ? $unserialized : []);
        }
        return $this;
    }

    #[\Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object): static
    {
        parent::_beforeSave($object);
        if (is_array($object->getData('additional_data'))) {
            $object->setData('additional_data', serialize($object->getData('additional_data')));
        }
        return $this;
    }

    /**
     * Check if history update with given action, customer and entity exist.
     */
    public function isExistHistoryUpdate(int $customerId, int $action, int $websiteId, mixed $entity): bool
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return false;
        }
        $select = $adapter->select()
            ->from(['reward_table' => $this->getTable('enterprise_reward/reward')], [])
            ->joinInner(
                ['history_table' => $this->getMainTable()],
                'history_table.reward_id = reward_table.reward_id',
                [],
            )
            ->where('history_table.action = :action')
            ->where('history_table.website_id = :website_id')
            ->where('history_table.entity = :entity')
            ->columns(['history_table.history_id']);
        $bind = [
            'action' => $action,
            'website_id' => $websiteId,
            'entity' => $entity,
        ];
        return (bool) $adapter->fetchRow($select, $bind);
    }

    /**
     * Return total quantity rewards for specified action and customer.
     */
    public function getTotalQtyRewards(int $action, int $customerId, int $websiteId): int
    {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return 0;
        }
        $select = $read->select()
            ->from(['history_table' => $this->getMainTable()], ['COUNT(*)'])
            ->joinInner(
                ['reward_table' => $this->getTable('enterprise_reward/reward')],
                'history_table.reward_id = reward_table.reward_id',
                [],
            )
            ->where('history_table.action=:action')
            ->where('reward_table.customer_id=:customer_id')
            ->where('history_table.website_id=:website_id');
        $bind = [
            'action' => $action,
            'customer_id' => $customerId,
            'website_id' => $websiteId,
        ];
        return (int) $read->fetchOne($select, $bind);
    }

    /**
     * Retrieve actual history records that have unused points and update points_used field.
     */
    public function useAvailablePoints(Enterprise_Reward_Model_Reward_History $history, int $required): static
    {
        $required = abs($required);
        if (!$required) {
            return $this;
        }
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        try {
            $adapter->beginTransaction();
            $select = $adapter->select()
                ->from(
                    ['history' => $this->getMainTable()],
                    ['history_id', 'points_delta', 'points_used'],
                )
                ->where('reward_id = :reward_id')
                ->where('website_id = :website_id')
                ->where('is_expired=0')
                ->where('points_delta - points_used > 0')
                ->order('history_id')
                ->forUpdate(true);
            $bind = [
                ':reward_id' => $history->getRewardId(),
                ':website_id' => $history->getWebsiteId(),
            ];

            $stmt = $adapter->query($select, $bind);

            $data = [];
            while ($row = $stmt->fetch()) {
                if ($required <= 0) {
                    break;
                }
                $rowAvailable = (int) $row['points_delta'] - (int) $row['points_used'];
                $pointsUsed = min($required, $rowAvailable);
                $required -= $pointsUsed;
                $newPointsUsed = $pointsUsed + (int) $row['points_used'];
                $data[] = [
                    'history_id' => (int) $row['history_id'],
                    'points_used' => $newPointsUsed,
                ];
            }

            if ($data !== []) {
                foreach ($data as $row) {
                    $adapter->update(
                        $this->getMainTable(),
                        ['points_used' => (int) $row['points_used']],
                        ['history_id = ?' => (int) $row['history_id']],
                    );
                }
            }

            $adapter->commit();
        } catch (Exception $e) {
            $adapter->rollBack();
            throw $e;
        }

        return $this;
    }

    /**
     * Update history expired_at_dynamic field for specified websites when config changed.
     *
     * @param array<int|string> $websiteIds
     */
    public function updateExpirationDate(int $days, array $websiteIds): static
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        $days = abs($days);
        $update = [];
        if ($days) {
            $update['expired_at_dynamic'] = $adapter->getDateAddSql(
                'created_at',
                $days,
                Maho\Db\Adapter\AdapterInterface::INTERVAL_DAY,
            );
        } else {
            $update['expired_at_dynamic'] = new Maho\Db\Expr('NULL');
        }
        $where = ['website_id IN (?)' => $websiteIds];
        $adapter->update($this->getMainTable(), $update, $where);
        return $this;
    }

    /**
     * Make points expired for specified website.
     */
    public function expirePoints(int $websiteId, string $expiryType, int $limit): static
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        $now = (string) Mage::app()->getLocale()->formatDateForDb(time());
        $field = $expiryType === 'static' ? 'expired_at_static' : 'expired_at_dynamic';

        $select = $adapter->select()
            ->from($this->getMainTable())
            ->where('website_id = :website_id')
            ->where("{$field} < :time_now")
            ->where("{$field} IS NOT NULL")
            ->where('is_expired=?', 0)
            ->where('points_delta-points_used > ?', 0)
            ->limit($limit);
        $bind = [
            ':website_id' => $websiteId,
            ':time_now' => $now,
        ];
        $duplicates = [];
        $expiredAmounts = [];
        $expiredHistoryIds = [];
        $stmt = $adapter->query($select, $bind);
        while ($row = $stmt->fetch()) {
            $row['created_at'] = $now;
            $row['expired_at_static'] = null;
            $row['expired_at_dynamic'] = null;
            $row['is_expired'] = '1';
            $row['is_duplicate_of'] = $row['history_id'];
            $expiredHistoryIds[] = $row['history_id'];
            unset($row['history_id']);
            $rewardId = (int) $row['reward_id'];
            $expiredAmounts[$rewardId] ??= 0;
            $expiredAmount = (int) $row['points_delta'] - (int) $row['points_used'];
            $row['points_delta'] = -$expiredAmount;
            $row['points_used'] = 0;
            $expiredAmounts[$rewardId] += $expiredAmount;
            $duplicates[] = $row;
        }

        if ($expiredHistoryIds !== []) {
            // decrease points balance of rewards
            foreach ($expiredAmounts as $rewardId => $expired) {
                if ($expired == 0) {
                    continue;
                }
                $bind = [
                    'points_balance' => $adapter->getCheckSql(
                        "points_balance > {$expired}",
                        "points_balance-{$expired}",
                        '0',
                    ),
                ];
                $where = ['reward_id=?' => $rewardId];
                $adapter->update($this->getTable('enterprise_reward/reward'), $bind, $where);
            }

            // duplicate expired records
            $adapter->insertMultiple($this->getMainTable(), $duplicates);

            // update is_expired field
            $adapter->update(
                $this->getMainTable(),
                ['is_expired' => '1'],
                ['history_id IN (?)' => $expiredHistoryIds],
            );
        }

        return $this;
    }

    /**
     * Mark history records as notification was sent to customer.
     *
     * @param array<int|string> $ids
     */
    public function markAsNotified(array $ids): static
    {
        if ($ids === []) {
            return $this;
        }
        $adapter = $this->_getWriteAdapter();
        if ($adapter) {
            $adapter->update(
                $this->getMainTable(),
                ['notification_sent' => 1],
                ['history_id IN (?)' => $ids],
            );
        }
        return $this;
    }

    /**
     * Perform row-level data update.
     *
     * @param array<string, mixed> $data
     */
    public function updateHistoryRow(Enterprise_Reward_Model_Reward_History $object, array $data): static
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
}
