<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Customer wishlist item report grid
 */
class Enterprise_Wishlist_Block_Adminhtml_Report_Customer_Wishlist_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Set grid Id
     */
    public function __construct()
    {
        parent::__construct();
        $this->setId('gridReportWishlists');
    }

    /**
     * Prepare wishlist item collection
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $collection = Mage::getResourceModel('enterprise_wishlist/item_report_collection');
        if ($collection instanceof Enterprise_Wishlist_Model_Resource_Item_Report_Collection) {
            $collection->filterByStoreIds($this->_getStoreIds());
            $this->setCollection($collection);
        }

        return parent::_prepareCollection();
    }

    /**
     * Get allowed store ids array intersected with selected scope in store switcher
     *
     * @return list<int>
     */
    protected function _getStoreIds(): array
    {
        $storeIdsStr = $this->getRequest()?->getParam('store_ids');
        $allowedStoreIds = array_map(intval(...), array_keys(Mage::app()->getStores()));
        if (is_string($storeIdsStr) && $storeIdsStr !== '') {
            $storeIds = array_map(intval(...), explode(',', $storeIdsStr));
            $storeIds = array_intersect($allowedStoreIds, $storeIds);
        } else {
            $storeIds = $allowedStoreIds;
        }
        return array_values($storeIds);
    }

    /**
     * Add grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_wishlist');

        $this->addColumn('added_at', [
            'header' => $helper->__('Added at'),
            'align' => 'right',
            'width' => 100,
            'index' => 'added_at',
            'type' => 'datetime',
        ]);
        $this->addColumn('customer_name', [
            'header' => $helper->__('Customer Name'),
            'align' => 'right',
            'width' => 250,
            'index' => 'customer_name',
            'filter' => false,
        ]);
        $this->addColumn('wishlist_name', [
            'header' => $helper->__('Wishlist Name'),
            'align' => 'right',
            'width' => 150,
            'index' => 'wishlist_name',
        ]);
        $this->addColumn('visibility', [
            'header' => $helper->__('Wishlist Status'),
            'align' => 'left',
            'index' => 'visibility',
            'type' => 'options',
            'width' => 100,
            'options' => [
                1 => $helper->__('Public'),
                0 => $helper->__('Private'),
            ],
        ]);
        $this->addColumn('product_name', [
            'header' => $helper->__('Product Name'),
            'align' => 'right',
            'width' => 250,
            'index' => 'product_name',
            'sortable' => false,
            'filter' => false,
        ]);
        $this->addColumn('product_sku', [
            'header' => $helper->__('Product SKU'),
            'align' => 'right',
            'width' => 100,
            'index' => 'product_sku',
            'filter' => false,
            'sortable' => false,
        ]);
        $this->addColumn('item_comment', [
            'header' => $helper->__('Comment'),
            'align' => 'right',
            'width' => 350,
            'index' => 'description',
        ]);
        $this->addColumn('item_qty', [
            'header' => $helper->__('Qty in wishlist'),
            'align' => 'right',
            'width' => 80,
            'index' => 'item_qty',
            'type' => 'number',
        ]);

        if (Mage::helper('catalog')->isModuleEnabled('Mage_CatalogInventory')) {
            $this->addColumn('product_qty', [
                'header' => $helper->__('Qty available in store'),
                'align' => 'right',
                'width' => 80,
                'index' => 'product_qty',
                'type' => 'number',
            ]);
            $this->addColumn('qty_diff', [
                'header' => $helper->__('Difference between qtys'),
                'align' => 'right',
                'width' => 80,
                'index' => 'qty_diff',
                'type' => 'number',
            ]);
        }

        $storeIds = $this->_getStoreIds();
        $store = Mage::app()->getStore($storeIds[0] ?? 0);
        $this->addColumn('product_price', [
            'header' => $helper->__('Price'),
            'align' => 'right',
            'width' => 80,
            'index' => 'product_price',
            'sortable' => false,
            'filter' => false,
            'type' => 'price',
            'currency_code' => $store->getBaseCurrency()->getCode(),
        ]);

        $this->addExportType('*/*/exportCsv', Mage::helper('adminhtml')->__('CSV'));
        $this->addExportType('*/*/exportExcel', Mage::helper('adminhtml')->__('Excel XML'));

        return parent::_prepareColumns();
    }
}
