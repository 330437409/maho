<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance grid
 */
class Enterprise_CustomerBalance_Block_Adminhtml_Customer_Edit_Tab_Customerbalance_Balance_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('balanceGrid');
        $this->setUseAjax(true);
        $this->setDefaultSort('name');
        $this->setFilterVisibility(false);
        $this->setPagerVisibility(false);
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $model = Mage::getModel('enterprise_customerbalance/balance');
        if ($model instanceof Enterprise_CustomerBalance_Model_Balance) {
            $collection = $model->getCollection();
            if ($collection instanceof Enterprise_CustomerBalance_Model_Resource_Balance_Collection) {
                $collection->addFieldToFilter('customer_id', (int) $this->getRequest()?->getParam('id'));
                $this->setCollection($collection);
            }
        }
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $this->addColumn('amount', [
            'header'   => Mage::helper('enterprise_customerbalance')->__('Balance'),
            'width'    => 50,
            'index'    => 'amount',
            'sortable' => false,
            'renderer' => 'enterprise_customerbalance/adminhtml_widget_grid_column_renderer_currency',
        ]);

        $store = Mage::getSingleton('adminhtml/system_store');
        $this->addColumn('website_id', [
            'header'   => Mage::helper('enterprise_customerbalance')->__('Website'),
            'index'    => 'website_id',
            'sortable' => false,
            'type'     => 'options',
            'options'  => $store instanceof Mage_Adminhtml_Model_System_Store
                ? $store->getWebsiteOptionHash()
                : [],
        ]);

        return parent::_prepareColumns();
    }
}
