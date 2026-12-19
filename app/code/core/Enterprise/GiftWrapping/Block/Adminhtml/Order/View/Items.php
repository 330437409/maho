<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping order items view block
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Order_View_Items extends Enterprise_GiftWrapping_Block_Adminhtml_Order_View_Abstract
{
    /**
     * Prepare and return order items info
     */
    public function getItemsInfo(): Maho\DataObject
    {
        $data = [];
        $order = $this->getOrder();
        if ($order) {
            foreach ($order->getAllItems() as $item) {
                $temp = [];
                $gwBasePrice = (float) $item->getGwBasePrice();
                $gwPrice = (float) $item->getGwPrice();
                $gwBaseTaxAmount = (float) $item->getGwBaseTaxAmount();
                $gwTaxAmount = (float) $item->getGwTaxAmount();
                if ($this->getDisplayWrappingBothPrices()) {
                    $temp['price_excl_tax'] = $this->_preparePrices($gwBasePrice, $gwPrice);
                    $temp['price_incl_tax'] = $this->_preparePrices(
                        $gwBasePrice + $gwBaseTaxAmount,
                        $gwPrice + $gwTaxAmount,
                    );
                } elseif ($this->getDisplayWrappingPriceInclTax()) {
                    $temp['price'] = $this->_preparePrices(
                        $gwBasePrice + $gwBaseTaxAmount,
                        $gwPrice + $gwTaxAmount,
                    );
                } else {
                    $temp['price'] = $this->_preparePrices($gwBasePrice, $gwPrice);
                }
                $temp['design'] = $item->getGwId();
                $data[$item->getId()] = $temp;
            }
        }
        return new Maho\DataObject($data);
    }

    /**
     * Check ability to display gift wrapping for order items
     */
    public function canDisplayGiftWrappingForItems(): bool
    {
        $order = $this->getOrder();
        if ($order) {
            foreach ($order->getAllItems() as $item) {
                if ($item->getGwId()) {
                    return true;
                }
            }
        }
        return false;
    }
}
