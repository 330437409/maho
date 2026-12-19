<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward action for new customer registration
 */
class Enterprise_Reward_Model_Action_Register extends Enterprise_Reward_Model_Action_Abstract
{
    #[\Override]
    public function getPoints(int $websiteId): int
    {
        return (int) Mage::helper('enterprise_reward')->getPointsConfig('register', $websiteId);
    }

    #[\Override]
    public function getHistoryMessage(array $args = []): string
    {
        return Mage::helper('enterprise_reward')->__('Registered as customer.');
    }
}
