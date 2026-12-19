<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Accordion grid for recently compared products
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Rcompared extends Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Abstract
{
    #[\Override]
    protected string $_listType = 'rcompared';

    public function __construct()
    {
        parent::__construct();
        $this->setId('source_rcompared');
        $this->setHeaderText(
            Mage::helper('enterprise_checkout')->__('Recently Compared Products (%s)', $this->getItemsCount()),
        );
    }

    /**
     * Return items collection
     */
    #[\Override]
    public function getItemsCollection(): Maho\Data\Collection
    {
        if (!$this->hasData('items_collection')) {
            $store = $this->_getStore();
            $skipProducts = [];
            $collection = Mage::getModel('catalog/product_compare_list')
                ->getItemCollection()
                ->useProductItem()
                ->setStoreId($store->getId())
                ->addStoreFilter($store->getId())
                ->setCustomerId((int) $this->_getCustomer()->getId());
            foreach ($collection as $_item) {
                $skipProducts[] = $_item->getProductId();
            }

            // prepare products collection and apply visitors log to it
            $attributes = Mage::getSingleton('catalog/config')->getProductAttributes();
            if (!in_array('status', $attributes)) {
                // Status attribute is required even if it is not used in product listings
                $attributes[] = 'status';
            }
            /** @var Mage_Catalog_Model_Resource_Product_Collection $productCollection */
            $productCollection = Mage::getModel('catalog/product')->getCollection()
                ->setStoreId($store->getId())
                ->addStoreFilter($store->getId())
                ->addAttributeToSelect($attributes);
            Mage::getResourceSingleton('reports/event')->applyLogToCollection(
                $productCollection,
                Mage_Reports_Model_Event::EVENT_PRODUCT_COMPARE,
                (int) $this->_getCustomer()->getId(),
                0,
                $skipProducts,
            );
            $productCollection = Mage::helper('adminhtml/sales')->applySalableProductTypesFilter($productCollection);
            // Remove disabled and out of stock products from the grid
            foreach ($productCollection as $product) {
                if (!$product->getStockItem()?->getIsInStock() || !$product->isInStock()) {
                    $productCollection->removeItemByKey($product->getId());
                }
            }
            $productCollection->addOptionsToResult();
            $this->setData('items_collection', $productCollection);
        }
        $collection = $this->getData('items_collection');
        if (!$collection instanceof Maho\Data\Collection) {
            return parent::getItemsCollection();
        }
        return $collection;
    }

    /**
     * Retrieve Grid URL
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/viewRecentlyCompared', ['_current' => true]);
    }
}
