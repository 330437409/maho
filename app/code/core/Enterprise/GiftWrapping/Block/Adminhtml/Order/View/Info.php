<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping order view block
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Order_View_Info extends Enterprise_GiftWrapping_Block_Adminhtml_Order_View_Abstract
{
    /**
     * Prepare and return order info
     */
    public function getOrderInfo(): Maho\DataObject
    {
        $data = [];
        $order = $this->getOrder();
        if ($order && $order->getGwId()) {
            $gwBasePrice = (float) $order->getGwBasePrice();
            $gwPrice = (float) $order->getGwPrice();
            $gwBaseTaxAmount = (float) $order->getGwBaseTaxAmount();
            $gwTaxAmount = (float) $order->getGwTaxAmount();
            if ($this->getDisplayWrappingBothPrices()) {
                $data['price_excl_tax'] = $this->_preparePrices($gwBasePrice, $gwPrice);
                $data['price_incl_tax'] = $this->_preparePrices(
                    $gwBasePrice + $gwBaseTaxAmount,
                    $gwPrice + $gwTaxAmount,
                );
            } elseif ($this->getDisplayWrappingPriceInclTax()) {
                $data['price'] = $this->_preparePrices(
                    $gwBasePrice + $gwBaseTaxAmount,
                    $gwPrice + $gwTaxAmount,
                );
            } else {
                $data['price'] = $this->_preparePrices($gwBasePrice, $gwPrice);
            }
            $wrapping = Mage::getModel('enterprise_giftwrapping/wrapping');
            if ($wrapping instanceof Enterprise_GiftWrapping_Model_Wrapping) {
                $wrapping->load($order->getGwId());
                $data['path'] = $wrapping->getImageUrl();
                $data['design'] = $wrapping->getDesign();
            }
        }
        return new Maho\DataObject($data);
    }

    /**
     * Prepare and return printed card info
     */
    public function getCardInfo(): Maho\DataObject
    {
        $data = [];
        $order = $this->getOrder();
        if ($order && $order->getGwAddCard()) {
            $gwCardBasePrice = (float) $order->getGwCardBasePrice();
            $gwCardPrice = (float) $order->getGwCardPrice();
            $gwCardBaseTaxAmount = (float) $order->getGwCardBaseTaxAmount();
            $gwCardTaxAmount = (float) $order->getGwCardTaxAmount();
            if ($this->getDisplayCardBothPrices()) {
                $data['price_excl_tax'] = $this->_preparePrices(
                    $gwCardBasePrice,
                    $gwCardPrice,
                );
                $data['price_incl_tax'] = $this->_preparePrices(
                    $gwCardBasePrice + $gwCardBaseTaxAmount,
                    $gwCardPrice + $gwCardTaxAmount,
                );
            } elseif ($this->getDisplayCardPriceInclTax()) {
                $data['price'] = $this->_preparePrices(
                    $gwCardBasePrice + $gwCardBaseTaxAmount,
                    $gwCardPrice + $gwCardTaxAmount,
                );
            } else {
                $data['price'] = $this->_preparePrices(
                    $gwCardBasePrice,
                    $gwCardPrice,
                );
            }
        }
        return new Maho\DataObject($data);
    }

    /**
     * Check using printed card for order
     */
    public function getPrintedCard(): bool
    {
        $order = $this->getOrder();
        return $order && (bool) $order->getGwAddCard();
    }

    /**
     * Check allow gift receipt for order
     */
    public function getGiftReceipt(): bool
    {
        $order = $this->getOrder();
        return $order && (bool) $order->getGwAllowGiftReceipt();
    }

    /**
     * Check allow printed card
     */
    public function getAllowPrintedCard(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->allowPrintedCard($this->getStoreId());
    }

    /**
     * Check allow gift receipt
     */
    public function getAllowGiftReceipt(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->allowGiftReceipt($this->getStoreId());
    }

    /**
     * Check allow gift wrapping for order
     */
    public function canDisplayGiftWrapping(): bool
    {
        $order = $this->getOrder();
        return $order
            && ((bool) $order->getGwId() || $this->getGiftReceipt() || $this->getPrintedCard());
    }
}
