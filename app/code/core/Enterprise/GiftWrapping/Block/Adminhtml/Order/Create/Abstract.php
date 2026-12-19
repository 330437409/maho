<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping order create abstract block
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Order_Create_Abstract extends Mage_Adminhtml_Block_Sales_Order_Create_Abstract
{
    protected ?Enterprise_GiftWrapping_Model_Resource_Wrapping_Collection $_designCollection = null;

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
            $store = $this->getStore();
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
            $basePrice = (float) $item->getBasePrice();
            if ($this->getDisplayWrappingBothPrices()) {
                $temp['price_incl_tax'] = $this->calculatePrice($item, $basePrice, true);
                $temp['price_excl_tax'] = $this->calculatePrice($item, $basePrice);
            } else {
                $temp['price'] = $this->calculatePrice(
                    $item,
                    $basePrice,
                    $this->getDisplayWrappingPriceInclTax(),
                );
            }
            $temp['path'] = $item->getImageUrl();
            $temp['design'] = $item->getDesign();
            $data[$item->getId()] = $temp;
        }
        return new Maho\DataObject($data);
    }

    /**
     * Prepare and return printed card info
     */
    public function getCardInfo(): Maho\DataObject
    {
        $data = [];
        if ($this->getAllowPrintedCard()) {
            $helper = Mage::helper('enterprise_giftwrapping');
            if ($helper instanceof Enterprise_GiftWrapping_Helper_Data) {
                $price = $helper->getPrintedCardPrice((int) $this->getStoreId());
                if ($this->getDisplayCardBothPrices()) {
                    $data['price_incl_tax'] = $this->calculatePrice(new Maho\DataObject(), $price, true);
                    $data['price_excl_tax'] = $this->calculatePrice(new Maho\DataObject(), $price);
                } else {
                    $data['price'] = $this->calculatePrice(
                        new Maho\DataObject(),
                        $price,
                        $this->getDisplayCardPriceInclTax(),
                    );
                }
            }
        }
        return new Maho\DataObject($data);
    }

    /**
     * Calculate price
     */
    public function calculatePrice(
        Maho\DataObject $item,
        float|int|string|null $basePrice,
        bool $includeTax = false,
    ): string {
        $quote = $this->getQuote();
        if (!$quote) {
            return '';
        }
        $shippingAddress = $quote->getShippingAddress();
        $billingAddress = $quote->getBillingAddress();

        $helper = Mage::helper('enterprise_giftwrapping');
        $coreHelper = Mage::helper('core');
        if (!$helper instanceof Enterprise_GiftWrapping_Helper_Data
            || !$coreHelper instanceof Mage_Core_Helper_Data
        ) {
            return '';
        }

        $taxClass = $helper->getWrappingTaxClass((int) $this->getStoreId());
        $item->setTaxClassId($taxClass);

        $price = $helper->getPrice(
            $item,
            $basePrice,
            $includeTax,
            $shippingAddress,
            $billingAddress,
        );
        return (string) $coreHelper->currency($price, true, false);
    }

    /**
     * Check ability to display both prices for gift wrapping in shopping cart
     */
    public function getDisplayWrappingBothPrices(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displayCartWrappingBothPrices($this->getStoreId());
    }

    /**
     * Check ability to display prices including tax for gift wrapping in shopping cart
     */
    public function getDisplayWrappingPriceInclTax(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displayCartWrappingIncludeTaxPrice($this->getStoreId());
    }

    /**
     * Return quote id
     */
    public function getEntityId(): int|string|null
    {
        return $this->getQuote()?->getId();
    }
}
