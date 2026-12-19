<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA tracking popup block
 */
class Enterprise_Rma_Block_Return_Tracking_Popup extends Mage_Shipping_Block_Tracking_Popup
{
    /**
     * Retrieve array of tracking info
     *
     * @return array<int|string, list<Mage_Shipping_Model_Tracking_Result_Abstract|array{title: ?string, number: ?string}|string>>
     */
    #[\Override]
    public function getTrackingInfo(): array
    {
        $info = Mage::registry('rma_current_shipping');
        if (!$info instanceof Enterprise_Rma_Model_Shipping_Info) {
            return [];
        }
        return $info->getTrackingInfo();
    }
}
