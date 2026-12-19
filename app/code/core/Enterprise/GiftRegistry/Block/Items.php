<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Front end block to show gift registry items
 */
class Enterprise_GiftRegistry_Block_Items extends Mage_Checkout_Block_Cart
{
    /**
     * Return list of gift registry items
     *
     * @return list<Mage_Sales_Model_Quote_Item>
     */
    #[\Override]
    public function getItems(): array
    {
        if (!$this->hasData('item_collection')) {
            $item = Mage::getModel('enterprise_giftregistry/item');
            if (!$item instanceof Enterprise_GiftRegistry_Model_Item) {
                return [];
            }
            $collection = $item->getCollection();
            if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Item_Collection) {
                return [];
            }
            $entity = $this->getEntity();
            $collection->addRegistryFilter($entity ? (int) $entity->getId() : 0)
                ->addWebsiteFilter();

            $quoteItemsCollection = [];
            $quote = Mage::getModel('sales/quote');
            if (!$quote instanceof Mage_Sales_Model_Quote) {
                return [];
            }
            $quote->setItemCount(true);
            $emptyQuoteItem = Mage::getModel('sales/quote_item');
            if (!$emptyQuoteItem instanceof Mage_Sales_Model_Quote_Item) {
                return [];
            }

            foreach ($collection as $regItem) {
                if (!$regItem instanceof Enterprise_GiftRegistry_Model_Item) {
                    continue;
                }
                $product = $regItem->getProduct();
                if (!$product instanceof Mage_Catalog_Model_Product) {
                    continue;
                }
                $remainingQty = $regItem->getQty() - $regItem->getQtyFulfilled();
                if ($remainingQty < 0) {
                    $remainingQty = 0;
                }
                // Create a new quote item and import data from gift registry item to it
                $quoteItem = clone $emptyQuoteItem;
                $quoteItem->addData($regItem->getData())
                    ->setQuote($quote)
                    ->setProduct($product)
                    ->setRemainingQty($remainingQty)
                    ->setOptions($regItem->getOptions());

                $product->setCustomOptions($regItem->getOptionsByCode());
                if (Mage::helper('catalog')->canApplyMsrp($product)) {
                    $quoteItem->setCanApplyMsrp(true);
                    $product->setRealPriceHtml(
                        Mage::app()->getStore()->formatPrice(
                            Mage::app()->getStore()->convertPrice(
                                Mage::helper('tax')->getPrice($product, $product->getFinalPrice(), true),
                            ),
                        ),
                    );
                    $product->setAddToCartUrl($this->helper('checkout/cart')->getAddUrl($product));
                } else {
                    $quoteItem->setGiftRegistryPrice($product->getFinalPrice());
                    $quoteItem->setCanApplyMsrp(false);
                }

                $quoteItemsCollection[] = $quoteItem;
            }

            $this->setData('item_collection', $quoteItemsCollection);
        }
        $collection = $this->_getData('item_collection');
        return is_array($collection) ? $collection : [];
    }

    /**
     * Return current gift registry entity
     */
    public function getEntity(): ?Enterprise_GiftRegistry_Model_Entity
    {
        if (!$this->hasData('entity')) {
            $entity = Mage::registry('current_entity');
            $this->setData('entity', $entity instanceof Enterprise_GiftRegistry_Model_Entity ? $entity : null);
        }
        $entity = $this->_getData('entity');
        return $entity instanceof Enterprise_GiftRegistry_Model_Entity ? $entity : null;
    }

    /**
     * Return "add to cart" url
     */
    public function getActionUrl(): string
    {
        return $this->getUrl('*/*/addToCart', ['_current' => true, '_secure' => $this->_isSecure()]);
    }

    /**
     * Return update action form url
     */
    public function getActionUpdateUrl(): string
    {
        return $this->getUrl('*/*/updateItems', ['_current' => true, '_secure' => $this->_isSecure()]);
    }

    /**
     * Return back url
     */
    public function getBackUrl(): string
    {
        return $this->getUrl('giftregistry');
    }
}
