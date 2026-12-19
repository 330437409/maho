<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Admin RMA create order grid block
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Create_Order_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Block constructor
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('enterprise_rma_rma_create_order_grid');
        $this->setDefaultSort('entity_id');
    }

    /**
     * Prepare grid collection object
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $collection = Mage::getResourceModel('sales/order_grid_collection');
        if ($collection instanceof Mage_Sales_Model_Resource_Order_Grid_Collection) {
            $collection->setOrder('entity_id');
            $this->setCollection($collection);
        }
        return parent::_prepareCollection();
    }

    /**
     * Prepare columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $this->addColumn('real_order_id', [
            'header' => Mage::helper('sales')->__('Order #'),
            'width'  => '80px',
            'type'   => 'text',
            'index'  => 'increment_id',
            'escape' => true,
        ]);

        if (!Mage::app()->isSingleStoreMode()) {
            $this->addColumn('store_id', [
                'header'          => Mage::helper('sales')->__('Purchased From (Store)'),
                'index'           => 'store_id',
                'type'            => 'store',
                'store_view'      => true,
                'display_deleted' => true,
            ]);
        }

        $this->addColumn('created_at', [
            'header' => Mage::helper('sales')->__('Purchased On'),
            'index'  => 'created_at',
            'type'   => 'datetime',
            'width'  => '100px',
        ]);

        $this->addColumn('billing_name', [
            'header' => Mage::helper('sales')->__('Bill to Name'),
            'index'  => 'billing_name',
        ]);

        $this->addColumn('shipping_name', [
            'header' => Mage::helper('sales')->__('Ship to Name'),
            'index'  => 'shipping_name',
        ]);

        $this->addColumn('base_grand_total', [
            'header'   => Mage::helper('sales')->__('G.T. (Base)'),
            'index'    => 'base_grand_total',
            'type'     => 'currency',
            'currency' => 'base_currency_code',
        ]);

        $this->addColumn('grand_total', [
            'header'   => Mage::helper('sales')->__('G.T. (Purchased)'),
            'index'    => 'grand_total',
            'type'     => 'currency',
            'currency' => 'order_currency_code',
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Retrieve row url
     */
    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return $this->getUrl('*/*/new', ['order_id' => $row->getId()]);
    }
}
