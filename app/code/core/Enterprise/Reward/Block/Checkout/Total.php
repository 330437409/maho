<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward checkout total block
 */
class Enterprise_Reward_Block_Checkout_Total extends Mage_Checkout_Block_Total_Default
{
    #[\Override]
    protected ?string $_template = 'reward/checkout/total.phtml';

    /**
     * Return url to remove reward points from totals calculation.
     */
    public function getRemoveRewardTotalUrl(): string
    {
        return $this->getUrl('reward/cart/remove');
    }
}
