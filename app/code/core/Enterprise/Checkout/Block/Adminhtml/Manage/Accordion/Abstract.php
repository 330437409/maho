<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Abstract class for accordion grids
 */
abstract class Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Abstract extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Collection field name for using in controls
     */
    protected string $_controlFieldName = 'entity_id';

    /**
     * Javascript list type name for this grid
     */
    protected string $_listType = 'product_to_add';

    /**
     * Url to configure this grid's items
     */
    protected string $_configureRoute = '*/checkout/configureProductToAdd';

    /**
     * Initialize Grid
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
    }

    /**
     * Workaround for displaying empty grid when no items found
     */
    public function getIsCollapsed(): bool
    {
        return $this->getItemsCount() == 0;
    }

    /**
     * Return items count
     */
    public function getItemsCount(): int
    {
        return count($this->getItemsCollection()->getItems());
    }

    /**
     * Return items collection
     */
    public function getItemsCollection(): Maho\Data\Collection
    {
        return new Maho\Data\Collection();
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
     * Returns special renderer for price column content
     */
    protected function _getPriceRenderer(): ?string
    {
        return null;
    }

    /**
     * Prepare Grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $this->addColumn('product_name', [
            'header' => Mage::helper('enterprise_checkout')->__('Product name'),
            'renderer' => 'enterprise_checkout/adminhtml_manage_grid_renderer_product',
            'index' => 'name',
            'sortable' => false,
        ]);

        $store = $this->_getStore();
        $currentCurrencyCode = $store->getCurrentCurrencyCode();
        $rate = Mage::helper('directory')->getRate($store->getBaseCurrencyCode(), $currentCurrencyCode);
        $this->addColumn('price', [
            'header' => Mage::helper('enterprise_checkout')->__('Price'),
            'renderer' => $this->_getPriceRenderer(),
            'align' => 'right',
            'type' => 'currency',
            'column_css_class' => 'price',
            'currency_code' => $currentCurrencyCode,
            'rate' => $rate,
            'index' => 'price',
            'sortable' => false,
        ]);

        $this->_addControlColumns();

        return parent::_prepareColumns();
    }

    /**
     * Add columns with controls to manage added products and their quantity
     */
    protected function _addControlColumns(): static
    {
        $this->addColumn('in_products', [
            'header_css_class' => 'a-center',
            'type' => 'checkbox',
            'field_name' => $this->getId(),
            'align' => 'center',
            'index' => $this->_controlFieldName,
            'use_index' => true,
            'sortable' => false,
        ]);

        $this->addColumn('qty', [
            'sortable' => false,
            'header' => Mage::helper('enterprise_checkout')->__('Qty To Add'),
            'renderer' => 'adminhtml/sales_order_create_search_grid_renderer_qty',
            'name' => 'qty',
            'inline_css' => 'qty',
            'align' => 'right',
            'type' => 'input',
            'validate_class' => 'validate-number',
            'index' => 'qty',
            'width' => '1',
        ]);

        return $this;
    }

    /**
     * Return current customer from registry
     */
    protected function _getCustomer(): Mage_Customer_Model_Customer
    {
        $customer = Mage::registry('checkout_current_customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Customer not found'));
        }
        return $customer;
    }

    /**
     * Return current store from registry
     */
    protected function _getStore(): Mage_Core_Model_Store
    {
        $store = Mage::registry('checkout_current_store');
        if (!$store instanceof Mage_Core_Model_Store) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Store not found.'));
        }
        return $store;
    }

    /**
     * Returns javascript list type of this grid
     */
    public function getListType(): string
    {
        return $this->_listType;
    }

    /**
     * Returns url to configure item
     */
    public function getConfigureUrl(): string
    {
        $params = [
            'customer' => $this->_getCustomer()->getId(),
            'store' => $this->_getStore()->getId(),
        ];
        return $this->getUrl($this->_configureRoute, $params);
    }

    /**
     * Returns additional javascript to init this grid
     */
    public function getAdditionalJavaScript(): string
    {
        return "window.addEventListener('load', function() {\n"
            . "setTimeout(function(){productConfigure.addListType('" . $this->getListType() . "', {urlFetch: '" . $this->getConfigureUrl() . "'});\n"
            . "checkoutObj.addSourceGrid({htmlId: '" . $this->getId() . "', listType: '" . $this->getListType() . "'});\n"
            . "}, 10);\n"
            . '});';
    }
}
