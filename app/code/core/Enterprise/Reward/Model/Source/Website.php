<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Source model for websites, including "All" option
 */
class Enterprise_Reward_Model_Source_Website
{
    /**
     * Prepare and return array of website ids and their names.
     *
     * @return array<int, string>
     */
    public function toOptionArray(bool $withAll = true): array
    {
        $store = Mage::getSingleton('adminhtml/system_store');
        $websites = $store instanceof Mage_Adminhtml_Model_System_Store
            ? $store->getWebsiteOptionHash()
            : [];
        if ($withAll) {
            $websites = [0 => Mage::helper('enterprise_reward')->__('All Websites')] + $websites;
        }
        return $websites;
    }
}
