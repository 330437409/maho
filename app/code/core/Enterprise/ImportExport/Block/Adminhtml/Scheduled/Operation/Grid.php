<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled operation grid
 */
class Enterprise_ImportExport_Block_Adminhtml_Scheduled_Operation_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('operationGrid');
        $this->setUseAjax(true);
        $this->setDefaultSort('id');
        $this->setDefaultDir('desc');
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        /** @var Enterprise_ImportExport_Model_Resource_Scheduled_Operation_Collection $collection */
        $collection = Mage::getResourceModel('enterprise_importexport/scheduled_operation_collection');
        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_importexport');

        $this->addColumn('name', [
            'header' => $helper->__('Name'),
            'index' => 'name',
            'type' => 'text',
            'escape' => true,
        ]);

        /** @var Enterprise_ImportExport_Model_Scheduled_Operation_Data $dataModel */
        $dataModel = Mage::getSingleton('enterprise_importexport/scheduled_operation_data');
        $this->addColumn('operation_type', [
            'header' => $helper->__('Operation'),
            'width' => '30px',
            'index' => 'operation_type',
            'type' => 'options',
            'options' => $dataModel->getOperationsOptionArray(),
        ]);

        $this->addColumn('entity_type', [
            'header' => $helper->__('Entity type'),
            'index' => 'entity_type',
            'type' => 'options',
            'options' => $dataModel->getEntitiesOptionArray(),
        ]);

        $this->addColumn('last_run_date', [
            'header' => $helper->__('Last Run Date'),
            'index' => 'last_run_date',
            'type' => 'datetime',
        ]);

        $this->addColumn('freq', [
            'header' => $helper->__('Frequency'),
            'index' => 'freq',
            'type' => 'options',
            'options' => $dataModel->getFrequencyOptionArray(),
            'width' => '100px',
        ]);

        $this->addColumn('status', [
            'header' => $helper->__('Status'),
            'index' => 'status',
            'type' => 'options',
            'options' => $dataModel->getStatusesOptionArray(),
        ]);

        $this->addColumn('is_success', [
            'header' => $helper->__('Last Outcome'),
            'index' => 'is_success',
            'type' => 'options',
            'width' => '200px',
            'options' => $dataModel->getResultOptionArray(),
        ]);

        $this->addColumn('action', [
            'header' => $helper->__('Action'),
            'width' => '50px',
            'type' => 'action',
            'getter' => 'getId',
            'actions' => [
                [
                    'caption' => $helper->__('Edit'),
                    'url' => ['base' => '*/*/edit'],
                    'field' => 'id',
                ],
                [
                    'caption' => $helper->__('Run'),
                    'url' => ['base' => '*/scheduled_operation/cron'],
                    'field' => 'operation',
                ],
            ],
            'filter' => false,
            'sortable' => false,
            'index' => 'id',
        ]);

        return parent::_prepareColumns();
    }

    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return $this->getUrl('*/*/edit', ['id' => $row->getData('id')]);
    }

    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/grid', ['_current' => true]);
    }

    #[\Override]
    protected function _prepareMassaction(): static
    {
        $helper = Mage::helper('enterprise_importexport');
        $this->setMassactionIdField('id');
        $this->getMassactionBlock()->setFormFieldName('operation');

        $this->getMassactionBlock()->addItem('delete', [
            'label' => $helper->__('Delete'),
            'url' => $this->getUrl('*/*/massDelete'),
            'confirm' => $helper->__(
                'Are you sure you want to delete the selected scheduled imports/exports?',
            ),
        ]);

        $statuses = Mage::getSingleton('enterprise_importexport/scheduled_operation_data')
            ->getStatusesOptionArray();
        $this->getMassactionBlock()->addItem('status', [
            'label' => $helper->__('Change status'),
            'url' => $this->getUrl('*/*/massChangeStatus', ['_current' => true]),
            'additional' => [
                'visibility' => [
                    'name' => 'status',
                    'type' => 'select',
                    'class' => 'required-entry',
                    'label' => $helper->__('Status'),
                    'values' => $statuses,
                ],
            ],
        ]);

        return $this;
    }
}
