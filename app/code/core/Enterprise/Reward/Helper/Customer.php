<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward helper for operations with customer
 */
class Enterprise_Reward_Helper_Customer extends Mage_Core_Helper_Abstract
{
    /**
     * Return unsubscribe notification URL.
     */
    public function getUnsubscribeUrl(
        bool|string $notification = false,
        int|string|Mage_Core_Model_Store|null $storeId = null,
    ): string {
        $params = [];

        if ($notification) {
            $params['notification'] = $notification;
        }
        if ($storeId !== null) {
            $params['store_id'] = $storeId;
        }
        return Mage::app()->getStore($storeId)->getUrl('reward/customer/unsubscribe/', $params);
    }
}
