<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward customer groups source model
 */
class Enterprise_Reward_Model_Source_Customer_Groups
{
    /**
     * Retrieve option array of customer groups.
     *
     * @return array<int, string>
     */
    public function toOptionArray(): array
    {
        $collection = Mage::getResourceModel('customer/group_collection');
        $groups = [];
        if ($collection instanceof Mage_Customer_Model_Resource_Group_Collection) {
            $groups = $collection
                ->addFieldToFilter('customer_group_id', ['gt' => 0])
                ->load()
                ->toOptionHash();
        }
        $all = [0 => Mage::helper('enterprise_reward')->__('All Customer Groups')];
        return $all + $groups;
    }
}
