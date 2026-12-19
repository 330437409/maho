<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Grid
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Initialize grid
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();

        $this->setId('rmaGrid');
        $this->setDefaultSort('date_requested');
        $this->setDefaultDir('DESC');
    }

    /**
     * Prepare related item collection
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $this->_beforePrepareCollection();
        return parent::_prepareCollection();
    }

    /**
     * Configuring and setting collection
     */
    protected function _beforePrepareCollection(): static
    {
        if (!$this->getCollection()) {
            $collection = Mage::getResourceModel('enterprise_rma/rma_grid_collection');
            if ($collection instanceof Enterprise_Rma_Model_Resource_Rma_Grid_Collection) {
                $this->setCollection($collection);
            }
        }
        return $this;
    }

    /**
     * Prepare grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_rma');
        $this->addColumn('increment_id', [
            'header' => $helper->__('RMA #'),
            'width'  => '50px',
            'type'   => 'text',
            'index'  => 'increment_id',
        ]);

        $this->addColumn('date_requested', [
            'header'          => $helper->__('Date Requested'),
            'index'           => 'date_requested',
            'type'            => 'datetime',
            'html_decorators' => ['nobr'],
            'width'           => 1,
        ]);

        $this->addColumn('order_increment_id', [
            'header' => $helper->__('Order #'),
            'width'  => '50px',
            'type'   => 'number',
            'index'  => 'order_increment_id',
        ]);

        $this->addColumn('order_date', [
            'header'          => $helper->__('Order Date'),
            'index'           => 'order_date',
            'type'            => 'datetime',
            'html_decorators' => ['nobr'],
            'width'           => 1,
        ]);

        $this->addColumn('customer_name', [
            'header' => $helper->__('Customer Name'),
            'index'  => 'customer_name',
        ]);

        $rmaModel = Mage::getModel('enterprise_rma/rma');
        $this->addColumn('status', [
            'header'  => $helper->__('Status'),
            'index'   => 'status',
            'type'    => 'options',
            'width'   => '100px',
            'options' => $rmaModel instanceof Enterprise_Rma_Model_Rma ? $rmaModel->getAllStatuses() : [],
        ]);

        $this->addColumn('action', [
            'header'    => $helper->__('Action'),
            'width'     => '100',
            'type'      => 'action',
            'getter'    => 'getId',
            'actions'   => [
                [
                    'caption' => $helper->__('View'),
                    'url'     => ['base' => $this->_getControllerUrl('edit')],
                    'field'   => 'id',
                ],
            ],
            'filter'    => false,
            'sortable'  => false,
            'index'     => 'stores',
            'is_system' => true,
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Prepare massaction
     */
    #[\Override]
    protected function _prepareMassaction(): static
    {
        $this->setMassactionIdField('entity_id');
        $this->getMassactionBlock()->setFormFieldName('entity_ids');

        $this->getMassactionBlock()->addItem('status', [
            'label'   => Mage::helper('enterprise_rma')->__('Close'),
            'url'     => $this->getUrl($this->_getControllerUrl('close')),
            'confirm' => Mage::helper('enterprise_rma')->__(
                "You have chosen to change status(es) of the selected RMA requests to Close.\nAre you sure you want to proceed?",
            ),
        ]);

        return $this;
    }

    /**
     * Get Url to action
     */
    protected function _getControllerUrl(string $action = ''): string
    {
        return '*/*/' . $action;
    }

    /**
     * Retrieve row url
     */
    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return $this->getUrl($this->_getControllerUrl('edit'), ['id' => $row->getId()]);
    }
}
