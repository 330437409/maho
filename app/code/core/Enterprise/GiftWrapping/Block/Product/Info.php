<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping info block
 */
class Enterprise_GiftWrapping_Block_Product_Info extends Mage_Core_Block_Template
{
    /**
     * Return product gift wrapping info
     */
    public function getGiftWrappingInfo(): ?Enterprise_GiftWrapping_Model_Wrapping
    {
        $layout = $this->getLayout();
        if (!$layout) {
            return null;
        }
        $block = $layout->getBlock('additional.product.info');
        if (!$block instanceof Maho\DataObject) {
            return null;
        }
        $item = $block->getData('item');
        if (!$item instanceof Maho\DataObject) {
            return null;
        }
        $wrappingId = $item->getGwId();

        if ($wrappingId) {
            $wrapping = Mage::getModel('enterprise_giftwrapping/wrapping');
            if ($wrapping instanceof Enterprise_GiftWrapping_Model_Wrapping) {
                $wrapping->load($wrappingId);
                return $wrapping;
            }
        }
        return null;
    }
}
