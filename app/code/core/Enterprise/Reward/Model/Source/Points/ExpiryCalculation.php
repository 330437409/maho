<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Source model for list of expiry calculation algorithms
 */
class Enterprise_Reward_Model_Source_Points_ExpiryCalculation
{
    /**
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'static', 'label' => Mage::helper('enterprise_reward')->__('Static')],
            ['value' => 'dynamic', 'label' => Mage::helper('enterprise_reward')->__('Dynamic')],
        ];
    }
}
