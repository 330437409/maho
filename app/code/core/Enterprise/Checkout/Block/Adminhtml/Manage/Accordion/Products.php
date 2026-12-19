<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Accordion grid for catalog salable products
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Products extends Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Abstract
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('source_products');
        $this->setDefaultSort('entity_id');
        $this->setPagerVisibility(true);
        $this->setFilterVisibility(true);
        $this->setHeaderText(Mage::helper('enterprise_checkout')->__('Products'));
    }

    /**
     * Return custom object name for js grid
     */
    #[\Override]
    public function getJsObjectName(): string
    {
        return 'productsGrid';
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
            $availableTypes = Mage::getConfig()->getNode('adminhtml/sales/order/create/available_product_types');
            $typeIds = $availableTypes ? array_keys($availableTypes->asArray()) : [];
            /** @var Mage_Catalog_Model_Resource_Product_Collection $collection */
            $collection = Mage::getModel('catalog/product')->getCollection()
                ->setStore($store)
                ->addAttributeToSelect($attributes)
                ->addAttributeToSelect('sku')
                ->addAttributeToFilter('type_id', $typeIds)
                ->addAttributeToFilter('status', Mage_Catalog_Model_Product_Status::STATUS_ENABLED)
                ->addStoreFilter($store);
            Mage::getSingleton('cataloginventory/stock_status')->addIsInStockFilterToCollection($collection);
            $this->setData('items_collection', $collection);
        }
        $collection = $this->getData('items_collection');
        if (!$collection instanceof Maho\Data\Collection) {
            return parent::getItemsCollection();
        }
        return $collection;
    }

    /**
     * Prepare Grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $store = $this->_getStore();
        $currentCurrencyCode = $store->getCurrentCurrencyCode();
        $this->addColumn('entity_id', [
            'header' => Mage::helper('enterprise_checkout')->__('ID'),
            'sortable' => true,
            'width' => '60',
            'index' => 'entity_id',
        ]);

        $this->addColumn('name', [
            'header' => Mage::helper('enterprise_checkout')->__('Product Name'),
            'renderer' => 'adminhtml/sales_order_create_search_grid_renderer_product',
            'index' => 'name',
        ]);

        $this->addColumn('sku', [
            'header' => Mage::helper('enterprise_checkout')->__('SKU'),
            'width' => '80',
            'index' => 'sku',
        ]);

        $this->addColumn('price', [
            'header' => Mage::helper('enterprise_checkout')->__('Price'),
            'type' => 'currency',
            'column_css_class' => 'price',
            'currency_code' => $currentCurrencyCode,
            'rate' => Mage::helper('directory')->getRate($store->getBaseCurrencyCode(), $currentCurrencyCode),
            'index' => 'price',
            'renderer' => 'adminhtml/sales_order_create_search_grid_renderer_price',
        ]);

        $this->_addControlColumns();

        return $this;
    }

    /**
     * Custom products grid search callback
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        parent::_prepareLayout();
        $button = $this->getChild('search_button');
        if ($button instanceof Mage_Core_Block_Abstract) {
            $button->setOnclick('checkoutObj.searchProducts()');
        }
        return $this;
    }

    /**
     * Search by selected products
     */
    #[\Override]
    protected function _addColumnFilterToCollection(Mage_Adminhtml_Block_Widget_Grid_Column $column): static
    {
        // Set custom filter for in products flag
        if ($column->getId() == 'in_products') {
            $productIds = $this->_getSelectedProducts();
            if (!$productIds) {
                $productIds = [0];
            }
            $filter = $column->getFilter();
            $collection = $this->getCollection();
            if ($collection instanceof Maho\Data\Collection\Db) {
                if ($filter && $filter->getValue()) {
                    $collection->addFieldToFilter('entity_id', ['in' => $productIds]);
                } elseif ($productIds) {
                    $collection->addFieldToFilter('entity_id', ['nin' => $productIds]);
                }
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }
        return $this;
    }

    /**
     * Return array of selected product IDs from request
     *
     * @return list<int|string>|false
     */
    protected function _getSelectedProducts(): array|false
    {
        $request = $this->getRequest();
        if ($request && $request->getPost('source')) {
            $source = Mage::helper('core')->jsonDecode($request->getPost('source'));
            if (is_array($source) && isset($source['source_products']) && is_array($source['source_products'])) {
                return array_keys($source['source_products']);
            }
        }
        return false;
    }

    /**
     * Return grid URL for sorting and filtering
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/products', ['_current' => true]);
    }

    /**
     * Add columns with controls to manage added products and their quantity
     */
    #[\Override]
    protected function _addControlColumns(): static
    {
        parent::_addControlColumns();
        $column = $this->getColumn('in_products');
        if ($column) {
            $column->setHeader(' ');
        }
        return $this;
    }

    /**
     * Add custom options to product collection
     */
    #[\Override]
    protected function _afterLoadCollection(): static
    {
        $collection = $this->getCollection();
        if ($collection instanceof Mage_Catalog_Model_Resource_Product_Collection) {
            $collection->addOptionsToResult();
        }
        return parent::_afterLoadCollection();
    }
}
