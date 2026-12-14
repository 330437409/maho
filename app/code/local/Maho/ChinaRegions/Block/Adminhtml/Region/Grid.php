<?php

/**
 * Grid of China administrative region nodes.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Block_Adminhtml_Region_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('chinaRegionsGrid');
        $this->setDefaultSort('region_node_id');
        $this->setDefaultDir('ASC');
        $this->setSaveParametersInSession(true);
        $this->setUseAjax(true);
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $collection = Mage::getResourceModel('chinaregions/region_collection');
        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('chinaregions');

        $this->addColumn('region_node_id', [
            'header' => $helper->__('ID'),
            'align' => 'right',
            'width' => '60px',
            'index' => 'region_node_id',
            'type' => 'number',
        ]);

        $this->addColumn('adcode', [
            'header' => $helper->__('Adcode'),
            'width' => '120px',
            'index' => 'adcode',
            'type' => 'text',
        ]);

        $this->addColumn('name', [
            'header' => $helper->__('Name'),
            'index' => 'name',
            'type' => 'text',
        ]);

        $this->addColumn('level', [
            'header' => $helper->__('Level'),
            'width' => '150px',
            'index' => 'level',
            'type' => 'options',
            'options' => $helper->getLevelOptions(),
        ]);

        $this->addColumn('parent_id', [
            'header' => $helper->__('Parent'),
            'width' => '220px',
            'index' => 'parent_id',
            'renderer' => 'chinaregions/adminhtml_region_renderer_parent',
            'filter' => false,
            'sortable' => false,
        ]);

        $this->addColumn('status', [
            'header' => $helper->__('Status'),
            'width' => '100px',
            'index' => 'status',
            'type' => 'options',
            'options' => $helper->getStatusOptions(),
        ]);

        $this->addColumn('sort_order', [
            'header' => $helper->__('Sort Order'),
            'width' => '100px',
            'index' => 'sort_order',
            'type' => 'number',
        ]);

        $this->addColumn('action', [
            'header' => Mage::helper('adminhtml')->__('Action'),
            'width' => '80px',
            'type' => 'action',
            'getter' => 'getRegionNodeId',
            'actions' => [
                [
                    'caption' => Mage::helper('adminhtml')->__('Edit'),
                    'url' => ['base' => '*/*/edit'],
                    'field' => 'id',
                ],
            ],
            'filter' => false,
            'sortable' => false,
            'is_system' => true,
        ]);

        return parent::_prepareColumns();
    }

    #[\Override]
    protected function _prepareMassaction(): static
    {
        $this->setMassactionIdField('region_node_id');
        $this->getMassactionBlock()->setFormFieldName('region_ids');

        $this->getMassactionBlock()->addItem('delete', [
            'label' => Mage::helper('adminhtml')->__('Delete'),
            'url' => $this->getUrl('*/*/massDelete'),
            'confirm' => Mage::helper('chinaregions')->__('Delete the selected regions? Regions with children are skipped.'),
        ]);

        return $this;
    }

    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/grid', ['_current' => true]);
    }

    #[\Override]
    public function getRowUrl(\Maho\DataObject $row): string
    {
        return $this->getUrl('*/*/edit', ['id' => $row->getRegionNodeId()]);
    }
}
