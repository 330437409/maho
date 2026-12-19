<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping order view abstract block
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Order_View_Abstract extends Mage_Core_Block_Template
{
    protected ?Enterprise_GiftWrapping_Model_Resource_Wrapping_Collection $_designCollection = null;

    /**
     * Retrieve order model instance
     */
    public function getOrder(): ?Mage_Sales_Model_Order
    {
        $order = Mage::registry('sales_order');
        return $order instanceof Mage_Sales_Model_Order ? $order : null;
    }

    /**
     * Get store id
     */
    public function getStoreId(): int
    {
        $order = $this->getOrder();
        return $order ? (int) $order->getStoreId() : 0;
    }

    /**
     * Gift wrapping collection
     */
    public function getDesignCollection(): Enterprise_GiftWrapping_Model_Resource_Wrapping_Collection
    {
        if ($this->_designCollection === null) {
            $model = Mage::getModel('enterprise_giftwrapping/wrapping');
            if (!$model instanceof Enterprise_GiftWrapping_Model_Wrapping) {
                throw new Mage_Core_Exception('Gift wrapping model is unavailable.');
            }
            $collection = $model->getCollection();
            if (!$collection instanceof Enterprise_GiftWrapping_Model_Resource_Wrapping_Collection) {
                throw new Mage_Core_Exception('Gift wrapping collection is unavailable.');
            }
            $store = Mage::app()->getStore($this->getStoreId());
            $collection->addStoreAttributesToResult((int) $store->getId())
                ->applyStatusFilter()
                ->applyWebsiteFilter($store->getWebsiteId());
            $this->_designCollection = $collection;
        }
        return $this->_designCollection;
    }

    /**
     * Return gift wrapping designs info
     */
    public function getDesignsInfo(): Maho\DataObject
    {
        $data = [];
        foreach ($this->getDesignCollection()->getItems() as $item) {
            $temp = [];
            $temp['path'] = $item->getImageUrl();
            $temp['design'] = $this->escapeHtml((string) $item->getDesign());
            $data[$item->getId()] = $temp;
        }
        return new Maho\DataObject($data);
    }

    /**
     * Prepare prices for display
     */
    protected function _preparePrices(?float $basePrice, ?float $price): string
    {
        $helper = Mage::helper('adminhtml/sales');
        if ($helper instanceof Mage_Adminhtml_Helper_Sales) {
            return (string) $helper->displayPrices($this->getOrder(), $basePrice, $price);
        }
        return '';
    }

    /**
     * Check ability to display both prices for gift wrapping in backend sales
     */
    public function getDisplayWrappingBothPrices(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displaySalesWrappingBothPrices();
    }

    /**
     * Check ability to display prices including tax for gift wrapping in backend sales
     */
    public function getDisplayWrappingPriceInclTax(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displaySalesWrappingIncludeTaxPrice();
    }

    /**
     * Check ability to display both prices for printed card in backend sales
     */
    public function getDisplayCardBothPrices(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displaySalesCardBothPrices();
    }

    /**
     * Check ability to display prices including tax for printed card in backend sales
     */
    public function getDisplayCardPriceInclTax(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displaySalesCardIncludeTaxPrice();
    }
}
