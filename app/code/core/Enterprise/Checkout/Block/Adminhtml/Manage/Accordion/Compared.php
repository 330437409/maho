<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Accordion grid for products in compared list
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Compared extends Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Abstract
{
    #[\Override]
    protected string $_listType = 'compared';

    public function __construct()
    {
        parent::__construct();
        $this->setId('source_compared');
        $this->setHeaderText(
            Mage::helper('enterprise_checkout')->__(
                'Products in the Comparison List (%s)',
                $this->getItemsCount(),
            ),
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
            $attributes = Mage::getSingleton('catalog/config')->getProductAttributes();
            /** @var Mage_Catalog_Model_Resource_Product_Compare_Item_Collection $collection */
            $collection = Mage::getModel('catalog/product_compare_list')
                ->getItemCollection()
                ->useProductItem()
                ->setStoreId($store->getId())
                ->addStoreFilter($store->getId())
                ->setCustomerId((int) $this->_getCustomer()->getId());
            $collection->addAttributeToSelect($attributes)
                ->addAttributeToFilter('status', Mage_Catalog_Model_Product_Status::STATUS_ENABLED);
            Mage::getSingleton('cataloginventory/stock_status')->addIsInStockFilterToCollection($collection);
            /** @var Mage_Catalog_Model_Resource_Product_Collection $filteredCollection */
            $filteredCollection = Mage::helper('adminhtml/sales')->applySalableProductTypesFilter($collection);
            $filteredCollection->addOptionsToResult();
            $this->setData('items_collection', $filteredCollection);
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
        return $this->getUrl('*/*/viewCompared', ['_current' => true]);
    }
}
