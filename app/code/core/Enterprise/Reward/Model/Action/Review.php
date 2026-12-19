<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward action for review submission
 */
class Enterprise_Reward_Model_Action_Review extends Enterprise_Reward_Model_Action_Abstract
{
    #[\Override]
    public function getPoints(int $websiteId): int
    {
        return (int) Mage::helper('enterprise_reward')->getPointsConfig('review', $websiteId);
    }

    #[\Override]
    public function getRewardLimit(): int
    {
        return (int) Mage::helper('enterprise_reward')->getPointsConfig(
            'review_limit',
            (int) $this->getReward()?->getWebsiteId(),
        );
    }

    #[\Override]
    public function getHistoryMessage(array $args = []): string
    {
        return Mage::helper('enterprise_reward')->__('For submitting a product review.');
    }
}
