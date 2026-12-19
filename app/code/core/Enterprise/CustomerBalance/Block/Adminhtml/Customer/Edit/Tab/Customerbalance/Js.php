<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance edit tab JavaScript data block
 */
class Enterprise_CustomerBalance_Block_Adminhtml_Customer_Edit_Tab_Customerbalance_Js extends Mage_Adminhtml_Block_Template
{
    public function getCustomerWebsite(): int
    {
        $customer = Mage::registry('current_customer');
        return $customer instanceof Mage_Customer_Model_Customer ? (int) $customer->getWebsiteId() : 0;
    }

    public function getWebsitesJson(): string
    {
        /** @var array<int, array<string, mixed>> $result */
        $result = [];
        foreach (Mage::app()->getWebsites() as $websiteId => $website) {
            $groups = [];
            foreach ($website->getGroups() ?? [] as $groupId => $group) {
                $stores = [];
                foreach ($group->getStores() ?? [] as $storeId => $store) {
                    $stores[] = [
                        'name'     => $store->getName(),
                        'store_id' => (int) $storeId,
                    ];
                }
                $groups[(int) $groupId] = [
                    'name'   => $group->getName(),
                    'stores' => $stores,
                ];
            }
            $result[(int) $websiteId] = [
                'name'          => $website->getName(),
                'website_id'    => (int) $websiteId,
                'currency_code' => $website->getBaseCurrencyCode(),
                'groups'        => $groups,
            ];
        }

        return Mage::helper('core')->jsonEncode($result);
    }
}
