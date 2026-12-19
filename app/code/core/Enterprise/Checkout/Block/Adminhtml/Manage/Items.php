<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Shopping Cart items grid
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Items extends Mage_Adminhtml_Block_Template
{
    /**
     * Retrieve grid id in template
     */
    public function getJsObjectName(): string
    {
        return 'checkoutItemsGrid';
    }

    /**
     * Prepare items collection
     *
     * @return list<Mage_Sales_Model_Quote_Item>
     */
    public function getItems(): array
    {
        return $this->getQuote()->getAllVisibleItems();
    }

    /**
     * Return current customer id
     */
    public function getCustomerId(): int
    {
        return (int) $this->getCustomer()->getId();
    }

    /**
     * Check if we need display grid totals include tax
     */
    public function displayTotalsIncludeTax(): bool
    {
        $taxConfig = Mage::getSingleton('tax/config');
        return $taxConfig->displayCartSubtotalInclTax($this->getStore())
            || $taxConfig->displayCartSubtotalBoth($this->getStore());
    }

    /**
     * Return quote subtotal
     */
    public function getSubtotal(): float
    {
        $quote = $this->getQuote();
        if ($quote->isVirtual()) {
            $address = $quote->getBillingAddress();
        } else {
            $address = $quote->getShippingAddress();
        }
        if ($this->displayTotalsIncludeTax()) {
            return (float) $address->getSubtotal() + (float) $address->getTaxAmount();
        }
        return (float) $address->getSubtotal();
    }

    /**
     * Return quote subtotal with discount applied
     */
    public function getSubtotalWithDiscount(): float
    {
        $address = $this->getQuote()->getShippingAddress();
        if ($this->displayTotalsIncludeTax()) {
            return (float) $address->getSubtotal() + (float) $address->getTaxAmount()
                + $this->getDiscountAmount();
        }
        return (float) $address->getSubtotal() + $this->getDiscountAmount();
    }

    /**
     * Return quote discount
     */
    public function getDiscountAmount(): float
    {
        return (float) $this->getQuote()->getShippingAddress()->getDiscountAmount();
    }

    /**
     * Return formatted price
     */
    public function formatPrice(
        float|int|string|null $value,
        bool $includeContainer = true,
        bool $addBrackets = false,
    ): string {
        return $this->getStore()->formatPrice($value, $includeContainer);
    }

    /**
     * Check whether to use custom price for item
     */
    public function usedCustomPriceForItem(mixed $item): bool
    {
        return false;
    }

    /**
     * ACL limitations
     */
    public function isAllowedActionColumn(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed('sales/enterprise_checkout/update');
    }

    /**
     * Return current quote from registry
     */
    public function getQuote(): Mage_Sales_Model_Quote
    {
        $quote = Mage::registry('checkout_current_quote');
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Unable to load quote.'));
        }
        return $quote;
    }

    /**
     * Return current store from registry
     */
    public function getStore(): Mage_Core_Model_Store
    {
        $store = Mage::registry('checkout_current_store');
        if (!$store instanceof Mage_Core_Model_Store) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Store not found.'));
        }
        return $store;
    }

    /**
     * Return current customer from registry
     */
    public function getCustomer(): Mage_Customer_Model_Customer
    {
        $customer = Mage::registry('checkout_current_customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Customer not found'));
        }
        return $customer;
    }

    /**
     * Generate configure button html
     */
    public function getConfigureButtonHtml(Mage_Sales_Model_Quote_Item $item): string
    {
        $product = $item->getProduct();
        if ($product && $product->canConfigure()) {
            $class = '';
            $addAttributes = sprintf('onclick="checkoutObj.showQuoteItemConfiguration(%s)"', $item->getId());
        } else {
            $class = 'disabled';
            $addAttributes = 'disabled="disabled"';
        }
        return sprintf(
            '<button type="button" class="scalable %s" %s><span><span><span>%s</span></span></span></button>',
            $class,
            $addAttributes,
            Mage::helper('sales')->__('Configure'),
        );
    }

    /**
     * Returns whether moving to wishlist is allowed for this item
     */
    public function isMoveToWishlistAllowed(Mage_Sales_Model_Quote_Item $item): bool
    {
        return (bool) $item->getProduct()?->isVisibleInSiteVisibility();
    }

    /**
     * Retrieve collection of customer wishlists
     */
    public function getCustomerWishlists(): Mage_Wishlist_Model_Resource_Wishlist_Collection
    {
        /** @var Mage_Wishlist_Model_Wishlist $wishlist */
        $wishlist = Mage::getModel('wishlist/wishlist');
        /** @var Mage_Wishlist_Model_Resource_Wishlist_Collection $collection */
        $collection = $wishlist->getCollection()->filterByCustomerId($this->getCustomerId());
        return $collection;
    }
}
