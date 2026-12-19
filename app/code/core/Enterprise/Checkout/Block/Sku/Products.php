<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * SKU failed products Block
 */
class Enterprise_Checkout_Block_Sku_Products extends Mage_Checkout_Block_Cart
{
    /**
     * Return list of product items
     *
     * @return list<Mage_Sales_Model_Quote_Item>
     */
    #[\Override]
    public function getItems(): array
    {
        return $this->_getHelper()->getFailedItems();
    }

    /**
     * Retrieve helper instance
     */
    protected function _getHelper(): Enterprise_Checkout_Helper_Data
    {
        $helper = Mage::helper('enterprise_checkout');
        if (!$helper instanceof Enterprise_Checkout_Helper_Data) {
            Mage::throwException('Unable to load enterprise checkout helper.');
        }
        return $helper;
    }

    /**
     * Retrieve link for deleting all failed items
     */
    public function getDeleteAllItemsUrl(): string
    {
        return $this->getUrl('checkout/cart/removeAllFailed');
    }

    /**
     * Retrieve failed items form action URL
     */
    #[\Override]
    public function getFormActionUrl(): string
    {
        return $this->getUrl('checkout/cart/addFailedItems', ['_secure' => $this->_isSecure()]);
    }

    /**
     * Prepare cart items URLs
     *
     * @deprecated after 1.12.0.2
     */
    public function prepareItemUrls(): void
    {
        $products = [];
        /** @var Mage_Sales_Model_Quote_Item $item */
        foreach ($this->getItems() as $item) {
            if ($item->getProductType() == 'undefined') {
                continue;
            }
            $product = $item->getProduct();
            $option = $item->getOptionByCode('product_type');
            if ($option) {
                $product = $option->getProduct();
            }
            if (!$product) {
                continue;
            }

            if ($item->getStoreId() != Mage::app()->getStore()->getId()
                && !$item->getRedirectUrl()
                && !$product->isVisibleInSiteVisibility()
            ) {
                $products[$product->getId()] = $item->getStoreId();
            }
        }

        if ($products) {
            $products = Mage::getResourceSingleton('catalog/url')
                ->getRewriteByProductStore($products);
            foreach ($this->getItems() as $item) {
                if ($item->getProductType() == 'undefined') {
                    continue;
                }
                $product = $item->getProduct();
                $option = $item->getOptionByCode('product_type');
                if ($option) {
                    $product = $option->getProduct();
                }
                if (!$product) {
                    continue;
                }

                if (isset($products[$product->getId()])) {
                    $object = new Maho\DataObject($products[$product->getId()]);
                    $product->setUrlDataObject($object);
                }
            }
        }
    }

    /**
     * Get item row html
     */
    #[\Override]
    public function getItemHtml(Mage_Sales_Model_Quote_Item $item): string
    {
        $renderer = $this->getItemRenderer($item->getProductType())->setQtyMode(false);
        if ($item->getProductType() == 'undefined') {
            $product = $item->getProduct();
            $imageHelper = Mage::helper('catalog/image');
            if ($product instanceof Mage_Catalog_Model_Product && $imageHelper instanceof Mage_Catalog_Helper_Image) {
                $renderer->overrideProductThumbnail($imageHelper->init($product, 'thumbnail'));
            }
            $renderer->setProductName('');
        }
        $renderer->setDeleteUrl(
            $this->getUrl('checkout/cart/removeFailed', [
                'sku' => Mage::helper('core/url')->urlEncode($item->getSku()),
            ]),
        );
        $renderer->setIgnoreProductUrl(!$this->showItemLink($item));

        // Don't display subtotal column
        $item->setNoSubtotal(true);
        return parent::getItemHtml($item);
    }

    /**
     * Check whether item link should be rendered
     */
    public function showItemLink(Mage_Sales_Model_Quote_Item $item): bool
    {
        $product = $item->getProduct();
        if (!$product) {
            return false;
        }
        if ($product->isComposite()) {
            $productsByGroups = $product->getTypeInstance(true)->getProductsToPurchaseByReqGroups($product);
            foreach ($productsByGroups as $productsInGroup) {
                foreach ($productsInGroup as $childProduct) {
                    if ($childProduct->hasStockItem() && $childProduct->getStockItem()?->getIsInStock()
                        && !$childProduct->isDisabled()
                    ) {
                        return true;
                    }
                }
            }
            return false;
        }
        return true;
    }
}
