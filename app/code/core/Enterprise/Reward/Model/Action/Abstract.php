<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward action model
 */
abstract class Enterprise_Reward_Model_Action_Abstract extends Maho\DataObject
{
    /**
     * Reward instance.
     */
    protected ?Enterprise_Reward_Model_Reward $_reward = null;

    /**
     * Reward history instance.
     */
    protected ?Enterprise_Reward_Model_Reward_History $_history = null;

    /**
     * Entity instance.
     */
    protected ?Maho\DataObject $_entity = null;

    /**
     * Retrieve points delta for action.
     */
    public function getPoints(int $websiteId): int
    {
        return 0;
    }

    /**
     * Check whether rewards can be added for action.
     */
    public function canAddRewardPoints(): bool
    {
        if ($this->getEntity() !== null) {
            $exist = (bool) $this->getHistory()?->isExistHistoryUpdate(
                (int) $this->getReward()?->getCustomerId(),
                (int) $this->getAction(),
                (int) $this->getReward()?->getWebsiteId(),
                $this->getEntity()->getId(),
            );
        } else {
            $exist = false;
        }
        $exceeded = $this->isRewardLimitExceeded();
        return !$exist && !$exceeded;
    }

    /**
     * Check whether rewards limit is exceeded for action.
     */
    public function isRewardLimitExceeded(): bool
    {
        $limit = $this->getRewardLimit();
        if (!$limit) {
            return false;
        }
        $total = (int) $this->getHistory()?->getTotalQtyRewards(
            (int) $this->getAction(),
            (int) $this->getReward()?->getCustomerId(),
            (int) $this->getReward()?->getWebsiteId(),
        );
        return $limit <= $total;
    }

    /**
     * Return pre-configured limit of rewards for action.
     */
    public function getRewardLimit(): int
    {
        return 0;
    }

    /**
     * Estimate rewards available quantity.
     */
    public function estimateRewardsQtyLimit(): ?int
    {
        $maxQty = $this->getRewardLimit();
        if ($maxQty > 0) {
            $usedQty = (int) $this->getHistory()?->getTotalQtyRewards(
                (int) $this->getAction(),
                (int) $this->getReward()?->getCustomerId(),
                (int) $this->getReward()?->getWebsiteId(),
            );
            return min(max($maxQty - $usedQty, 0), $maxQty);
        }
        return null;
    }

    /**
     * Return action message for history log.
     *
     * @param array<string, mixed> $args Additional history data
     */
    abstract public function getHistoryMessage(array $args = []): string;

    public function setReward(Enterprise_Reward_Model_Reward $reward): static
    {
        $this->_reward = $reward;
        return $this;
    }

    public function getReward(): ?Enterprise_Reward_Model_Reward
    {
        return $this->_reward;
    }

    public function setHistory(Enterprise_Reward_Model_Reward_History $history): static
    {
        $this->_history = $history;
        return $this;
    }

    public function getHistory(): ?Enterprise_Reward_Model_Reward_History
    {
        return $this->_history;
    }

    /**
     * Setter for entity and assign entity id to history.
     */
    public function setEntity(Maho\DataObject $entity): static
    {
        $this->_entity = $entity;
        $history = $this->getHistory();
        if ($history instanceof Enterprise_Reward_Model_Reward_History) {
            $id = $entity->getId();
            $history->setEntity(is_int($id) || is_string($id) ? $id : null);
        }
        return $this;
    }

    public function getEntity(): ?Maho\DataObject
    {
        return $this->_entity;
    }
}
