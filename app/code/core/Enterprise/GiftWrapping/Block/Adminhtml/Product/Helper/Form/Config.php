<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Adminhtml additional helper block for product configuration
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Product_Helper_Form_Config extends Mage_Adminhtml_Block_Catalog_Product_Helper_Form_Config
{
    /**
     * Get config value data
     */
    #[\Override]
    protected function _getValueFromConfig(): bool|string
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->isGiftWrappingAvailableForItems();
    }
}
