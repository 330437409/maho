<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Accordion grid for products in customer wishlists.
 *
 * Standalone implementation because Enterprise_Checkout has not been ported yet.
 */
class Enterprise_Wishlist_Block_Adminhtml_Manage_Accordion_Wishlist extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Collection field name for using in controls
     */
    protected string $_controlFieldName = 'wishlist_item_id';

    /**
     * Javascript list type name for this grid
     */
    protected string $_listType = 'wishlist';

    /**
     * Url to configure this grid's items
     */
    protected string $_configureRoute = '*/checkout/configureWishlistItem';

    /**
     * Initialize grid
     */
    public function __construct()
    {
        parent::__construct();
        $this->setUseAjax(true);
        $this->setPagerVisibility(false);
        $this->setFilterVisibility(false);
        $this->setRowClickCallback('checkoutObj.productGridRowClick.bind(checkoutObj)');
        $this->setCheckboxCheckCallback('checkoutObj.productGridCheckboxCheck.bind(checkoutObj)');
        $this->setRowInitCallback('checkoutObj.productGridRowInit.bind(checkoutObj)');
        $this->setId('source_wishlist');
        $this->setDefaultSort('added_at');
        $this->setData('open', true);
        $this->setHeaderText(
            Mage::helper('enterprise_wishlist')->__('Wishlist (%s)', $this->getItemsCount()),
        );
    }

    /**
     * Return custom object name for js grid
     */
    #[\Override]
    public function getJsObjectName(): string
    {
        return 'wishlistItemsGrid';
    }

    /**
     * Return whether the grid is collapsed
     */
    public function getIsCollapsed(): bool
    {
        return $this->getItemsCount() === 0;
    }

    /**
     * Return items count
     */
    public function getItemsCount(): int
    {
        return count($this->getItemsCollection()->getItems());
    }

    /**
     * Create wishlist item collection
     */
    protected function _createItemsCollection(): Mage_Wishlist_Model_Resource_Item_Collection
    {
        /** @var Mage_Wishlist_Model_Resource_Item_Collection $collection */
        $collection = Mage::getModel('enterprise_wishlist/item')->getCollection();
        return $collection;
    }

    /**
     * Return items collection
     */
    public function getItemsCollection(): \Maho\Data\Collection
    {
        if (!$this->hasData('items_collection')) {
            $collection = $this->_createItemsCollection();
            $customer = $this->_getCustomer();
            $store = $this->_getStore();
            if ($customer && $store) {
                $collection
                    ->addCustomerIdFilter((int) $customer->getId())
                    ->addStoreFilter($store->getWebsite()->getStoreIds())
                    ->setVisibilityFilter()
                    ->setSalableFilter()
                    ->resetSortOrder();

                foreach ($collection as $item) {
                    $product = $item->getProduct();
                    if (!$product->getStockItem()->getIsInStock() || !$product->isInStock()) {
                        $collection->removeItemByKey($item->getId());
                    } else {
                        $item->setName($product->getName());
                        $item->setPrice($product->getPrice());
                    }
                }
            }
            $this->setData('items_collection', $collection);
        }
        $collection = $this->getData('items_collection');
        return $collection instanceof \Maho\Data\Collection ? $collection : new \Maho\Data\Collection();
    }

    /**
     * Return grid URL for sorting and filtering
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/viewWishlist', ['_current' => true]);
    }

    /**
     * Return current customer from registry
     */
    protected function _getCustomer(): ?Mage_Customer_Model_Customer
    {
        $customer = Mage::registry('checkout_current_customer');
        return $customer instanceof Mage_Customer_Model_Customer ? $customer : null;
    }

    /**
     * Return current store from registry
     */
    protected function _getStore(): ?Mage_Core_Model_Store
    {
        $store = Mage::registry('checkout_current_store');
        return $store instanceof Mage_Core_Model_Store ? $store : null;
    }

    /**
     * Return javascript list type of this grid
     */
    public function getListType(): string
    {
        return $this->_listType;
    }

    /**
     * Return url to configure item
     */
    public function getConfigureUrl(): string
    {
        $customer = $this->_getCustomer();
        $store = $this->_getStore();
        return $this->getUrl($this->_configureRoute, [
            'customer' => $customer?->getId(),
            'store' => $store?->getId(),
        ]);
    }

    /**
     * Return additional javascript to init this grid
     */
    public function getAdditionalJavaScript(): string
    {
        return "window.addEventListener('load', function () {\n"
            . "    setTimeout(function () {\n"
            . "        if (typeof productConfigure !== 'undefined') {\n"
            . "            productConfigure.addListType('" . $this->getListType() . "', {urlFetch: '"
            . $this->getConfigureUrl() . "'});\n"
            . "        }\n"
            . "        if (typeof checkoutObj !== 'undefined') {\n"
            . "            checkoutObj.addSourceGrid({htmlId: '" . $this->getId() . "', listType: '"
            . $this->getListType() . "'});\n"
            . "        }\n"
            . "    }, 10);\n"
            . '});';
    }

    /**
     * Prepare collection for grid
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $this->setCollection($this->getItemsCollection());
        return parent::_prepareCollection();
    }

    /**
     * Prepare grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_wishlist');
        $store = $this->_getStore() ?? Mage::app()->getStore();

        $this->addColumn('wishlist_name', [
            'header' => $helper->__('Wishlist name'),
            'index' => 'wishlist_name',
            'sortable' => false,
        ]);
        $this->addColumn('product_name', [
            'header' => Mage::helper('sales')->__('Product name'),
            'renderer' => 'adminhtml/widget_grid_column_renderer_text',
            'index' => 'name',
            'sortable' => false,
        ]);
        $this->addColumn('price', [
            'header' => Mage::helper('sales')->__('Price'),
            'align' => 'right',
            'type' => 'currency',
            'column_css_class' => 'price',
            'currency_code' => $store->getCurrentCurrencyCode(),
            'rate' => Mage::helper('directory')->getRate($store->getBaseCurrencyCode(), $store->getCurrentCurrencyCode()),
            'index' => 'price',
            'sortable' => false,
        ]);

        $this->addColumn('in_products', [
            'header_css_class' => 'a-center',
            'type' => 'checkbox',
            'field_name' => $this->getId() ?: 'source_product',
            'align' => 'center',
            'index' => $this->_controlFieldName,
            'use_index' => true,
            'sortable' => false,
        ]);
        $this->addColumn('qty', [
            'sortable' => false,
            'header' => Mage::helper('sales')->__('Qty To Add'),
            'renderer' => 'adminhtml/sales_order_create_search_grid_renderer_qty',
            'name' => 'qty',
            'inline_css' => 'qty',
            'align' => 'right',
            'type' => 'input',
            'validate_class' => 'validate-number',
            'index' => 'qty',
            'width' => '1',
        ]);

        return parent::_prepareColumns();
    }
}
