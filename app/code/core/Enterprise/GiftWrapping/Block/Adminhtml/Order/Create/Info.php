<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping order create info block
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Order_Create_Info extends Enterprise_GiftWrapping_Block_Adminhtml_Order_Create_Abstract
{
    /**
     * Select element for choosing gift wrapping design
     */
    public function getDesignSelectHtml(): string
    {
        $layout = $this->getLayout();
        if (!$layout) {
            return '';
        }
        $select = $layout->createBlock('core/html_select');
        if (!$select instanceof Mage_Core_Block_Html_Select) {
            return '';
        }
        $select->setData([
            'id' => 'giftwrapping_design',
            'class' => 'select',
        ]);
        $select->setName('giftwrapping[' . $this->getEntityId() . '][design]');
        $select->setOptions($this->getDesignCollection()->toOptionArray());
        return (string) $select->toHtml();
    }

    /**
     * Retrieve wrapping design from current quote
     */
    public function getWrappingDesignValue(): int
    {
        $quote = $this->getQuote();
        return $quote ? (int) $quote->getGwId() : 0;
    }

    /**
     * Retrieve wrapping gift receipt from current quote
     */
    public function getWrappingGiftReceiptValue(): int
    {
        $quote = $this->getQuote();
        return $quote ? (int) $quote->getGwAllowGiftReceipt() : 0;
    }

    /**
     * Retrieve wrapping printed card from current quote
     */
    public function getWrappingPrintedCardValue(): int
    {
        $quote = $this->getQuote();
        return $quote ? (int) $quote->getGwAddCard() : 0;
    }

    /**
     * Check ability to display both prices for printed card in shopping cart
     */
    public function getDisplayCardBothPrices(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displayCartCardBothPrices($this->getStoreId());
    }

    /**
     * Check ability to display prices including tax for printed card in shopping cart
     */
    public function getDisplayCardPriceInclTax(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displayCartCardIncludeTaxPrice($this->getStoreId());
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
     * Check ability to display gift wrapping during backend order create
     */
    public function canDisplayGiftWrappingForOrder(): bool
    {
        $quote = $this->getQuote();
        if (!$quote || $quote->isVirtual()) {
            return false;
        }
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && ($helper->isGiftWrappingAvailableForOrder($this->getStoreId())
                || $this->getAllowPrintedCard()
                || $this->getAllowGiftReceipt());
    }

    /**
     * Checking for gift wrapping for the entire Order
     */
    public function isGiftWrappingForEntireOrder(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->isGiftWrappingAvailableForOrder($this->getStoreId());
    }

    /**
     * Get url for ajax to refresh Gift Wrapping block
     *
     * @deprecated since 1.12.0.0
     */
    public function getRefreshWrappingUrl(): string
    {
        return $this->getUrl('*/giftwrapping/orderOptions');
    }
}
