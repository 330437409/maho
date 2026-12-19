<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance history grid
 */
class Enterprise_CustomerBalance_Block_Adminhtml_Customer_Edit_Tab_Customerbalance_Balance_History_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('historyGrid');
        $this->setUseAjax(true);
        $this->setDefaultSort('updated_at');
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $model = Mage::getModel('enterprise_customerbalance/balance_history');
        if ($model instanceof Enterprise_CustomerBalance_Model_Balance_History) {
            $collection = $model->getCollection();
            if ($collection instanceof Enterprise_CustomerBalance_Model_Resource_Balance_History_Collection) {
                $collection->addFieldToFilter('customer_id', (int) $this->getRequest()?->getParam('id'));
                $this->setCollection($collection);
            }
        }
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_customerbalance');
        $history = Mage::getSingleton('enterprise_customerbalance/balance_history');
        $store = Mage::getSingleton('adminhtml/system_store');

        $this->addColumn('updated_at', [
            'header'   => $helper->__('Date'),
            'index'    => 'updated_at',
            'type'     => 'datetime',
            'filter'   => false,
            'width'    => 200,
        ]);

        $this->addColumn('website_id', [
            'header'   => $helper->__('Website'),
            'index'    => 'website_id',
            'type'     => 'options',
            'options'  => $store instanceof Mage_Adminhtml_Model_System_Store
                ? $store->getWebsiteOptionHash()
                : [],
            'sortable' => false,
            'width'    => 200,
        ]);

        $this->addColumn('balance_action', [
            'header'   => $helper->__('Action'),
            'width'    => 70,
            'index'    => 'action',
            'sortable' => false,
            'type'     => 'options',
            'options'  => $history instanceof Enterprise_CustomerBalance_Model_Balance_History
                ? $history->getActionNamesArray()
                : [],
        ]);

        $this->addColumn('balance_delta', [
            'header'   => $helper->__('Balance Change'),
            'width'    => 50,
            'index'    => 'balance_delta',
            'type'     => 'price',
            'sortable' => false,
            'filter'   => false,
            'renderer' => 'enterprise_customerbalance/adminhtml_widget_grid_column_renderer_currency',
        ]);

        $this->addColumn('balance_amount', [
            'header'   => $helper->__('Balance'),
            'width'    => 50,
            'index'    => 'balance_amount',
            'sortable' => false,
            'filter'   => false,
            'renderer' => 'enterprise_customerbalance/adminhtml_widget_grid_column_renderer_currency',
        ]);

        $this->addColumn('is_customer_notified', [
            'header'   => $helper->__('Customer notified?'),
            'index'    => 'is_customer_notified',
            'type'     => 'options',
            'options'  => [
                '1' => $helper->__('Notified'),
                '0' => $helper->__('No'),
            ],
            'sortable' => false,
            'filter'   => false,
            'width'    => 75,
        ]);

        $this->addColumn('additional_info', [
            'header'   => $helper->__('Additional information'),
            'index'    => 'additional_info',
            'sortable' => false,
        ]);

        return parent::_prepareColumns();
    }

    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/gridHistory', ['_current' => true]);
    }

    /**
     * Add sorting by id for correct items order with same date.
     */
    #[\Override]
    protected function _setCollectionOrder(Mage_Adminhtml_Block_Widget_Grid_Column $column): static
    {
        parent::_setCollectionOrder($column);
        $collection = $this->getCollection();
        if ($collection instanceof Maho\Data\Collection\Db) {
            $collection->addOrder('history_id', strtoupper((string) $column->getDir()));
        }
        return $this;
    }
}
