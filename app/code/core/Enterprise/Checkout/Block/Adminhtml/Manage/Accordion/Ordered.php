<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Accordion grid for recently ordered products
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Ordered extends Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Abstract
{
    #[\Override]
    protected string $_controlFieldName = 'item_id';
    #[\Override]
    protected string $_listType = 'ordered';
    #[\Override]
    protected string $_configureRoute = '*/checkout/configureOrderedItem';

    public function __construct()
    {
        parent::__construct();
        $this->setId('source_ordered');
        $this->setHeaderText(
            Mage::helper('enterprise_checkout')->__('Last ordered items (%s)', $this->getItemsCount()),
        );
    }

    /**
     * Returns custom last ordered products renderer for price column content
     */
    #[\Override]
    protected function _getPriceRenderer(): ?string
    {
        return 'enterprise_checkout/adminhtml_manage_grid_renderer_ordered_price';
    }

    /**
     * Prepare customer last ordered products collection
     */
    #[\Override]
    public function getItemsCollection(): Maho\Data\Collection
    {
        if (!$this->hasData('items_collection')) {
            $store = $this->_getStore();
            $storeIds = $store->getWebsite()?->getStoreIds() ?? [];

            // Load last order of a customer
            /** @var Mage_Sales_Model_Resource_Order_Collection $collection */
            $collection = Mage::getResourceModel('sales/order_collection')
                ->addAttributeToFilter('customer_id', $this->_getCustomer()->getId())
                ->addAttributeToFilter('store_id', ['in' => $storeIds])
                ->addAttributeToSort('created_at', 'desc')
                ->setPage(1, 1)
                ->load();
            $order = null;
            foreach ($collection as $loadedOrder) {
                $order = $loadedOrder;
                break;
            }

            // Add products to order items
            if ($order instanceof Mage_Sales_Model_Order) {
                $productIds = [];
                $itemCollection = $order->getItemsCollection();
                foreach ($itemCollection as $item) {
                    if ($item->getParentItem()) {
                        $itemCollection->removeItemByKey($item->getId());
                    } else {
                        $productIds[$item->getProductId()] = $item->getProductId();
                    }
                }
                if ($productIds) {
                    // Load products collection
                    $attributes = Mage::getSingleton('catalog/config')->getProductAttributes();
                    $availableTypes = Mage::getConfig()
                        ->getNode('adminhtml/sales/order/create/available_product_types');
                    $typeIds = $availableTypes ? array_keys($availableTypes->asArray()) : [];
                    /** @var Mage_Catalog_Model_Resource_Product_Collection $products */
                    $products = Mage::getModel('catalog/product')->getCollection()
                        ->setStore($store)
                        ->addAttributeToSelect($attributes)
                        ->addAttributeToSelect('sku')
                        ->addAttributeToFilter('type_id', $typeIds)
                        ->addAttributeToFilter('status', Mage_Catalog_Model_Product_Status::STATUS_ENABLED)
                        ->addStoreFilter($store)
                        ->addIdFilter($productIds);
                    Mage::getSingleton('cataloginventory/stock_status')->addIsInStockFilterToCollection($products);
                    $products->addOptionsToResult();

                    // Set products to items
                    foreach ($itemCollection as $item) {
                        $product = $products->getItemById($item->getProductId());
                        if ($product instanceof Mage_Catalog_Model_Product) {
                            $item->setProduct($product);
                        } else {
                            $itemCollection->removeItemByKey($item->getId());
                        }
                    }
                }
                if ($productIds) {
                    $this->setData('items_collection', $itemCollection);
                } else {
                    $this->setData('items_collection', parent::getItemsCollection());
                }
            } else {
                $this->setData('items_collection', parent::getItemsCollection());
            }
        }
        $collection = $this->getData('items_collection');
        if (!$collection instanceof Maho\Data\Collection) {
            return parent::getItemsCollection();
        }
        return $collection;
    }

    /**
     * Return grid URL for sorting and filtering
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/viewOrdered', ['_current' => true]);
    }
}
