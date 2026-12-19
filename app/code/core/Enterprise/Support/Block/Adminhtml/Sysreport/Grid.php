<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support system reports grid
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->setId('enterprise_support_report');
        $this->setDefaultSort('report_id');
        $this->setDefaultDir('DESC');
        $this->setSaveParametersInSession(true);
        $this->setUseAjax(true);
    }

    /**
     * Prepare grid collection object
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        /** @var Enterprise_Support_Model_Resource_Sysreport_Collection $collection */
        $collection = Mage::getResourceModel('enterprise_support/sysreport_collection');
        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    /**
     * Get grid URL
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/grid', ['_current' => true]);
    }

    /**
     * Define grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_support');

        $this->addColumn('report_id', [
            'header' => $helper->__('ID'),
            'index' => 'report_id',
            'type' => 'number',
            'width' => '65px',
        ]);

        $this->addColumn('created_at', [
            'header' => $helper->__('Date Generated'),
            'index' => 'created_at',
            'type' => 'datetime',
            'width' => '350px',
            'renderer' => Enterprise_Support_Block_Adminhtml_Sysreport_Grid_Column_Renderer_Date::class,
        ]);

        $this->addColumn('report_types', [
            'header' => $helper->__('Report Types'),
            'index' => 'report_types',
            'type' => 'text',
            'escape' => true,
            'sortable' => false,
            'filter' => false,
            'renderer' => Enterprise_Support_Block_Adminhtml_Sysreport_Grid_Column_Renderer_Types::class,
        ]);

        $this->addColumn('report_version', [
            'header' => $helper->__('Report Version'),
            'index' => 'report_version',
            'type' => 'text',
            'escape' => true,
            'width' => '50px',
        ]);

        $this->addColumn('action', [
            'header' => $helper->__('Action'),
            'width' => '150px',
            'type' => 'action',
            'getter' => 'getId',
            'actions' => [
                [
                    'caption' => $helper->__('View'),
                    'url' => ['base' => '*/*/view'],
                    'field' => 'id',
                ],
                [
                    'caption' => $helper->__('Download'),
                    'url' => ['base' => '*/*/download'],
                    'field' => 'id',
                ],
                [
                    'caption' => $helper->__('Delete'),
                    'url' => ['base' => '*/*/delete'],
                    'field' => 'id',
                    'confirm' => $helper->__('Are you sure you want to delete the system report?'),
                ],
            ],
            'filter' => false,
            'sortable' => false,
            'index' => 'stores',
            'is_system' => true,
            'renderer' => Enterprise_Support_Block_Adminhtml_Sysreport_Grid_Column_Renderer_Action::class,
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Prepare mass action options for this grid
     */
    #[\Override]
    protected function _prepareMassaction(): static
    {
        $helper = Mage::helper('enterprise_support');
        $this->setMassactionIdField('report_id');
        $this->getMassactionBlock()->setFormFieldName('reports');

        $this->getMassactionBlock()->addItem('delete', [
            'label' => $helper->__('Delete'),
            'url' => $this->getUrl('*/*/massDelete'),
            'confirm' => $helper->__('Are you sure you want to delete these system reports?'),
        ]);

        return $this;
    }

    /**
     * Row click url
     */
    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return $this->getUrl('*/*/view', ['id' => $row->getId()]);
    }
}
