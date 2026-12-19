<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * GiftWrapping total calculator for quote
 */
class Enterprise_GiftWrapping_Model_Total_Quote_Giftwrapping extends Mage_Sales_Model_Quote_Address_Total_Abstract
{
    protected ?Mage_Core_Model_Store $_store = null;

    protected ?Mage_Sales_Model_Quote $_quote = null;

    protected Mage_Sales_Model_Quote|Mage_Sales_Model_Quote_Address|null $_quoteEntity = null;

    public function __construct()
    {
        $this->setCode('giftwrapping');
    }

    /**
     * Collect gift wrapping totals
     */
    #[\Override]
    public function collect(Mage_Sales_Model_Quote_Address $address): static
    {
        parent::collect($address);
        if ($address->getAddressType() != Mage_Sales_Model_Quote_Address::TYPE_SHIPPING) {
            return $this;
        }

        $quote = $address->getQuote();
        if (!$quote) {
            return $this;
        }
        $this->_quote = $quote;
        $this->_store = $quote->getStore();
        if ($quote->getIsMultiShipping()) {
            $this->_quoteEntity = $address;
        } else {
            $this->_quoteEntity = $quote;
        }

        $this->_collectWrappingForItems($address)
            ->_collectWrappingForQuote($address)
            ->_collectPrintedCard($address);

        $address->setBaseGrandTotal(
            (float) $address->getBaseGrandTotal()
            + (float) $address->getGwItemsBasePrice()
            + (float) $address->getGwBasePrice()
            + (float) $address->getGwCardBasePrice(),
        );
        $address->setGrandTotal(
            (float) $address->getGrandTotal()
            + (float) $address->getGwItemsPrice()
            + (float) $address->getGwPrice()
            + (float) $address->getGwCardPrice(),
        );

        if ($quote->getIsNewGiftWrappingCollecting()) {
            $quote->setGwItemsBasePrice(0);
            $quote->setGwItemsPrice(0);
            $quote->setGwBasePrice(0);
            $quote->setGwPrice(0);
            $quote->setGwCardBasePrice(0);
            $quote->setGwCardPrice(0);
            $quote->setIsNewGiftWrappingCollecting(false);
        }
        $quote->setGwItemsBasePrice((float) $address->getGwItemsBasePrice() + (float) $quote->getGwItemsBasePrice());
        $quote->setGwItemsPrice((float) $address->getGwItemsPrice() + (float) $quote->getGwItemsPrice());
        $quote->setGwBasePrice((float) $address->getGwBasePrice() + (float) $quote->getGwBasePrice());
        $quote->setGwPrice((float) $address->getGwPrice() + (float) $quote->getGwPrice());
        $quote->setGwCardBasePrice((float) $address->getGwCardBasePrice() + (float) $quote->getGwCardBasePrice());
        $quote->setGwCardPrice((float) $address->getGwCardPrice() + (float) $quote->getGwCardPrice());

        return $this;
    }

    /**
     * Collect wrapping total for items
     */
    protected function _collectWrappingForItems(Mage_Sales_Model_Quote_Address $address): static
    {
        $store = $this->_store ?? Mage::app()->getStore();
        $items = $this->_getAddressItems($address);
        $wrappingForItemsBaseTotal = 0.0;
        $wrappingForItemsTotal = 0.0;

        foreach ($items as $item) {
            $product = $item->getProduct();
            if (!$product instanceof Mage_Catalog_Model_Product
                || $product->isVirtual()
                || $item->getParentItem()
                || !$item->getGwId()
            ) {
                continue;
            }
            $productPrice = $product->getGiftWrappingPrice();
            if ($productPrice) {
                $wrappingBasePrice = (float) $productPrice;
            } else {
                $wrapping = $this->_getWrapping((int) $item->getGwId(), $store);
                $wrappingBasePrice = (float) $wrapping->getBasePrice();
            }
            $wrappingPrice = (float) $store->convertPrice($wrappingBasePrice);
            $item->setGwBasePrice($wrappingBasePrice);
            $item->setGwPrice($wrappingPrice);
            $qty = (float) $item->getQty();
            $wrappingForItemsBaseTotal += $wrappingBasePrice * $qty;
            $wrappingForItemsTotal += $wrappingPrice * $qty;
        }
        $address->setGwItemsBasePrice($wrappingForItemsBaseTotal);
        $address->setGwItemsPrice($wrappingForItemsTotal);

        return $this;
    }

    /**
     * Collect wrapping total for quote
     */
    protected function _collectWrappingForQuote(Mage_Sales_Model_Quote_Address $address): static
    {
        $store = $this->_store ?? Mage::app()->getStore();
        $wrappingBasePrice = 0.0;
        $wrappingPrice = 0.0;
        if ($this->_quoteEntity && $this->_quoteEntity->getGwId()) {
            $wrapping = $this->_getWrapping((int) $this->_quoteEntity->getGwId(), $store);
            $wrappingBasePrice = (float) $wrapping->getBasePrice();
            $wrappingPrice = (float) $store->convertPrice($wrappingBasePrice);
        }
        $address->setGwBasePrice($wrappingBasePrice);
        $address->setGwPrice($wrappingPrice);
        return $this;
    }

    /**
     * Collect printed card total for quote
     */
    protected function _collectPrintedCard(Mage_Sales_Model_Quote_Address $address): static
    {
        $store = $this->_store ?? Mage::app()->getStore();
        $printedCardBasePrice = 0.0;
        $printedCardPrice = 0.0;
        if ($this->_quoteEntity && $this->_quoteEntity->getGwAddCard()) {
            $helper = Mage::helper('enterprise_giftwrapping');
            if ($helper instanceof Enterprise_GiftWrapping_Helper_Data) {
                $printedCardBasePrice = $helper->getPrintedCardPrice($store);
                $printedCardPrice = (float) $store->convertPrice($printedCardBasePrice);
            }
        }
        $address->setGwCardBasePrice($printedCardBasePrice);
        $address->setGwCardPrice($printedCardPrice);
        return $this;
    }

    /**
     * Return wrapping model for wrapping ID
     */
    protected function _getWrapping(int $wrappingId, Mage_Core_Model_Store $store): Enterprise_GiftWrapping_Model_Wrapping
    {
        $wrapping = Mage::getModel('enterprise_giftwrapping/wrapping');
        if (!$wrapping instanceof Enterprise_GiftWrapping_Model_Wrapping) {
            throw new Mage_Core_Exception('Gift wrapping model is unavailable.');
        }
        $wrapping->setStoreId((int) $store->getId());
        $wrapping->load($wrappingId);
        return $wrapping;
    }

    /**
     * Assign wrapping totals and labels to address object
     */
    #[\Override]
    public function fetch(Mage_Sales_Model_Quote_Address $address): static
    {
        $address->addTotal([
            'code' => 'giftwrapping',
            'title' => (string) $this->getLabel(),
            'value' => (float) $address->getGwPrice()
                + (float) $address->getGwItemsPrice()
                + (float) $address->getGwCardPrice(),
        ]);
        return $this;
    }
}
