<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Accordion grid for recently viewed products
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Rviewed extends Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Abstract
{
    #[\Override]
    protected string $_listType = 'rviewed';

    public function __construct()
    {
        parent::__construct();
        $this->setId('source_rviewed');
        $this->setHeaderText(
            Mage::helper('enterprise_checkout')->__('Recently Viewed Products (%s)', $this->getItemsCount()),
        );
    }

    /**
     * Prepare customer recently viewed product collection
     */
    #[\Override]
    public function getItemsCollection(): Maho\Data\Collection
    {
        if (!$this->hasData('items_collection')) {
            $store = $this->_getStore();
            $collection = Mage::getModel('reports/event')
                ->getCollection()
                ->addStoreFilter($store->getWebsite()?->getStoreIds() ?? [])
                ->addRecentlyFiler(
                    Mage_Reports_Model_Event::EVENT_PRODUCT_VIEW,
                    (int) $this->_getCustomer()->getId(),
                    0,
                );
            $productIds = [];
            foreach ($collection as $event) {
                $productIds[] = $event->getObjectId();
            }

            $productCollection = parent::getItemsCollection();
            if ($productIds) {
                $attributes = Mage::getSingleton('catalog/config')->getProductAttributes();
                /** @var Mage_Catalog_Model_Resource_Product_Collection $productCollection */
                $productCollection = Mage::getModel('catalog/product')->getCollection()
                    ->setStoreId($store->getId())
                    ->addStoreFilter($store->getId())
                    ->addAttributeToSelect($attributes)
                    ->addIdFilter($productIds)
                    ->addAttributeToFilter('status', Mage_Catalog_Model_Product_Status::STATUS_ENABLED);

                Mage::getSingleton('cataloginventory/stock_status')
                    ->addIsInStockFilterToCollection($productCollection);
                $productCollection = Mage::helper('adminhtml/sales')
                    ->applySalableProductTypesFilter($productCollection);
                $productCollection->addOptionsToResult();
            }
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
        return $this->getUrl('*/*/viewRecentlyViewed', ['_current' => true]);
    }
}
