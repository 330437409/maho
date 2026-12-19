<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping checkout process options block
 */
class Enterprise_GiftWrapping_Block_Checkout_Options extends Mage_Core_Block_Template
{
    protected ?Enterprise_GiftWrapping_Model_Resource_Wrapping_Collection $_designCollection = null;

    protected bool $_giftWrappingAvailable = false;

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
            $store = Mage::app()->getStore();
            $collection->addStoreAttributesToResult((int) $store->getId())
                ->applyStatusFilter()
                ->applyWebsiteFilter($store->getWebsiteId());
            $this->_designCollection = $collection;
        }
        return $this->_designCollection;
    }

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
            'id' => 'giftwrapping_{{id}}',
            'class' => 'select',
        ]);
        $select->setName('giftwrapping[{{id}}][design]');
        $select->setOptions($this->getDesignCollection()->toOptionArray());
        return (string) $select->toHtml();
    }

    /**
     * Get quote instance
     */
    protected function _getQuote(): ?Mage_Sales_Model_Quote
    {
        $session = Mage::getSingleton('checkout/session');
        if ($session instanceof Mage_Checkout_Model_Session) {
            return $session->getQuote();
        }
        return null;
    }

    /**
     * Calculate including tax price
     */
    public function calculatePrice(
        Maho\DataObject $item,
        float|int|string|null $basePrice,
        ?Mage_Sales_Model_Quote_Address $shippingAddress,
        bool $includeTax = false,
    ): string {
        $quote = $this->_getQuote();
        $billingAddress = $quote?->getBillingAddress();
        $helper = Mage::helper('enterprise_giftwrapping');
        $coreHelper = Mage::helper('core');
        if (!$helper instanceof Enterprise_GiftWrapping_Helper_Data
            || !$coreHelper instanceof Mage_Core_Helper_Data
        ) {
            return '';
        }
        $taxClass = $helper->getWrappingTaxClass();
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
     * Return gift wrapping designs info
     */
    public function getDesignsInfo(): Maho\DataObject
    {
        $data = [];
        $quote = $this->_getQuote();
        if ($quote) {
            foreach ($this->getDesignCollection()->getItems() as $item) {
                $temp = [];
                $basePrice = (float) $item->getBasePrice();
                foreach ($quote->getAllShippingAddresses() as $address) {
                    $entityId = $quote->getIsMultiShipping() ? $address->getId() : $quote->getId();
                    if ($this->getDisplayWrappingBothPrices()) {
                        $temp[$entityId]['price_incl_tax'] = $this->calculatePrice(
                            $item,
                            $basePrice,
                            $address,
                            true,
                        );
                        $temp[$entityId]['price_excl_tax'] = $this->calculatePrice(
                            $item,
                            $basePrice,
                            $address,
                        );
                    } else {
                        $temp[$entityId]['price'] = $this->calculatePrice(
                            $item,
                            $basePrice,
                            $address,
                            $this->getDisplayWrappingIncludeTaxPrice(),
                        );
                    }
                }
                $temp['path'] = $item->getImageUrl();
                $data[$item->getId()] = $temp;
            }
        }
        return new Maho\DataObject($data);
    }

    /**
     * Prepare and return quote items info
     */
    public function getItemsInfo(): Maho\DataObject
    {
        $data = [];
        $quote = $this->_getQuote();
        if ($quote) {
            if ($quote->getIsMultiShipping()) {
                foreach ($quote->getAllShippingAddresses() as $address) {
                    $this->_processItems($address->getAllItems() ?? [], $address, $data);
                }
            } else {
                $this->_processItems($quote->getAllItems(), $quote->getShippingAddress(), $data);
            }
        }
        return new Maho\DataObject($data);
    }

    /**
     * Process items
     *
     * @param iterable<Mage_Sales_Model_Quote_Item> $items
     * @param array<int|string, array<string, mixed>> $data
     * @return array<int|string, array<string, mixed>>
     */
    protected function _processItems(
        iterable $items,
        ?Mage_Sales_Model_Quote_Address $shippingAddress,
        array &$data,
    ): array {
        $helper = Mage::helper('enterprise_giftwrapping');
        if (!$helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            return $data;
        }
        foreach ($items as $item) {
            if ($item->getParentItem()) {
                continue;
            }
            $product = $item->getProduct();
            if (!$product instanceof Mage_Catalog_Model_Product) {
                continue;
            }
            $allowed = $product->getGiftWrappingAvailable();
            if ($helper->isGiftWrappingAvailableForProduct($allowed) && !$item->getIsVirtual()) {
                $temp = [];
                $price = $product->getGiftWrappingPrice();
                if ($price) {
                    if ($this->getDisplayWrappingBothPrices()) {
                        $temp['price_incl_tax'] = $this->calculatePrice(
                            new Maho\DataObject(),
                            (float) $price,
                            $shippingAddress,
                            true,
                        );
                        $temp['price_excl_tax'] = $this->calculatePrice(
                            new Maho\DataObject(),
                            (float) $price,
                            $shippingAddress,
                        );
                    } else {
                        $temp['price'] = $this->calculatePrice(
                            new Maho\DataObject(),
                            (float) $price,
                            $shippingAddress,
                            $this->getDisplayWrappingIncludeTaxPrice(),
                        );
                    }
                }
                $data[$item->getId()] = $temp;
            }
        }
        return $data;
    }

    /**
     * Prepare and return printed card info
     */
    public function getCardInfo(): Maho\DataObject
    {
        $data = [];
        $quote = $this->_getQuote();
        $helper = Mage::helper('enterprise_giftwrapping');
        if ($quote && $this->getAllowPrintedCard() && $helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            $price = $helper->getPrintedCardPrice();
            foreach ($quote->getAllShippingAddresses() as $address) {
                $entityId = $quote->getIsMultiShipping()
                    ? $address->getId()
                    : $quote->getId();

                if ($this->getDisplayCardBothPrices()) {
                    $data[$entityId]['price_incl_tax'] = $this->calculatePrice(
                        new Maho\DataObject(),
                        $price,
                        $address,
                        true,
                    );
                    $data[$entityId]['price_excl_tax'] = $this->calculatePrice(
                        new Maho\DataObject(),
                        $price,
                        $address,
                    );
                } else {
                    $data[$entityId]['price'] = $this->calculatePrice(
                        new Maho\DataObject(),
                        $price,
                        $address,
                        $this->getDisplayCardIncludeTaxPrice(),
                    );
                }
            }
        }
        return new Maho\DataObject($data);
    }

    /**
     * Check display both prices for gift wrapping
     */
    public function getDisplayWrappingBothPrices(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displayCartWrappingBothPrices();
    }

    /**
     * Check display both prices for printed card
     */
    public function getDisplayCardBothPrices(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displayCartCardBothPrices();
    }

    /**
     * Check display prices including tax for gift wrapping
     */
    public function getDisplayWrappingIncludeTaxPrice(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displayCartWrappingIncludeTaxPrice();
    }

    /**
     * Check display price including tax for printed card
     */
    public function getDisplayCardIncludeTaxPrice(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->displayCartCardIncludeTaxPrice();
    }

    /**
     * Check allow printed card
     */
    public function getAllowPrintedCard(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->allowPrintedCard();
    }

    /**
     * Check allow gift receipt
     */
    public function getAllowGiftReceipt(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->allowGiftReceipt();
    }

    /**
     * Check allow gift wrapping on order level
     */
    public function getAllowForOrder(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->isGiftWrappingAvailableForOrder();
    }

    /**
     * Check allow gift wrapping on order items
     */
    public function getAllowForItems(): bool
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->isGiftWrappingAvailableForItems();
    }

    /**
     * Check allow gift wrapping for order
     */
    public function canDisplayGiftWrapping(): bool
    {
        $cart = $this->_getModelInstance('checkout/cart');
        if ($cart instanceof Mage_Checkout_Model_Cart) {
            $cartItems = $cart->getItems();
            foreach ($cartItems as $item) {
                if (!$item instanceof Maho\DataObject) {
                    continue;
                }
                $product = $item->getProduct();
                if ($product instanceof Mage_Catalog_Model_Product && $product->getGiftWrappingAvailable()) {
                    $this->_giftWrappingAvailable = true;
                }
            }
        }

        return $this->getAllowForOrder()
            || $this->getAllowForItems()
            || $this->getAllowPrintedCard()
            || $this->getAllowGiftReceipt()
            || $this->_giftWrappingAvailable;
    }

    /**
     * Whether any cart item has gift wrapping available
     */
    public function getGiftWrappingAvailable(): bool
    {
        return $this->_giftWrappingAvailable;
    }

    /**
     * Get design collection count
     */
    public function getDesignCollectionCount(): int
    {
        return count($this->getDesignCollection());
    }

    /**
     * Get Mage Model
     *
     * @param array<string, mixed> $arguments
     */
    protected function _getModelInstance(string $modelClass = '', array $arguments = []): ?Maho\DataObject
    {
        $model = Mage::getModel($modelClass, $arguments);
        return $model instanceof Maho\DataObject ? $model : null;
    }
}
