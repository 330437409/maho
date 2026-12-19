<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Notifications about incorrect tax settings
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Notifications extends Mage_Tax_Block_Adminhtml_Notifications
{
    /**
     * Check if tax calculation type and price display settings are compatible
     */
    #[\Override]
    public function checkDisplaySettings(?Mage_Core_Model_Store $store = null): bool
    {
        if (!parent::checkDisplaySettings($store)) {
            return false;
        }
        $helper = $this->_factory?->getHelper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->checkDisplaySettings($store);
    }
}
