<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward action for updating balance by administrator
 */
class Enterprise_Reward_Model_Action_Admin extends Enterprise_Reward_Model_Action_Abstract
{
    #[\Override]
    public function canAddRewardPoints(): bool
    {
        return true;
    }

    #[\Override]
    public function getHistoryMessage(array $args = []): string
    {
        return Mage::helper('enterprise_reward')->__('Updated by moderator.');
    }
}
