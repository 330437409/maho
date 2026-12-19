<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Events grid
 */
class Enterprise_CatalogEvent_Block_Adminhtml_Event_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('catalogEventGrid');
        $this->setDefaultSort('event_id');
        $this->setDefaultDir('ASC');
        $this->setSaveParametersInSession(true);
    }

    /**
     * Prepares events collection
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        /** @var Enterprise_CatalogEvent_Model_Resource_Event_Collection $collection */
        $collection = Mage::getModel('enterprise_catalogevent/event')->getCollection();
        if ($collection instanceof Enterprise_CatalogEvent_Model_Resource_Event_Collection) {
            $collection->addCategoryData();
            $this->setCollection($collection);
        }

        return parent::_prepareCollection();
    }

    /**
     * Prepare event grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_catalogevent');

        $this->addColumn('event_id', [
            'header' => $helper->__('ID'),
            'width' => '80px',
            'type' => 'text',
            'index' => 'event_id',
        ]);

        $this->addColumn('category_id', [
            'header' => $helper->__('Category ID'),
            'index' => 'category_id',
            'type' => 'text',
            'width' => 70,
        ]);

        $this->addColumn('category', [
            'header' => $helper->__('Category'),
            'index' => 'category_name',
            'type' => 'text',
            'escape' => true,
        ]);

        $this->addColumn('date_start', [
            'header' => $helper->__('Starts On'),
            'index' => 'date_start',
            'type' => 'datetime',
            'filter_time' => true,
            'width' => 150,
        ]);

        $this->addColumn('date_end', [
            'header' => $helper->__('Ends On'),
            'index' => 'date_end',
            'type' => 'datetime',
            'filter_time' => true,
            'width' => 150,
        ]);

        $this->addColumn('status', [
            'header' => $helper->__('Status'),
            'index' => 'status',
            'type' => 'options',
            'options' => [
                Enterprise_CatalogEvent_Model_Event::STATUS_UPCOMING => $helper->__('Upcoming'),
                Enterprise_CatalogEvent_Model_Event::STATUS_OPEN => $helper->__('Open'),
                Enterprise_CatalogEvent_Model_Event::STATUS_CLOSED => $helper->__('Closed'),
            ],
            'width' => 140,
        ]);

        $this->addColumn('display_state', [
            'header' => $helper->__('Display Countdown Ticker On'),
            'index' => 'display_state',
            'type' => 'options',
            'renderer' => 'enterprise_catalogevent/adminhtml_event_grid_column_renderer_bitmask',
            'options' => [
                0 => $helper->__('Lister Block'),
                Enterprise_CatalogEvent_Model_Event::DISPLAY_CATEGORY_PAGE => $helper->__('Category Page'),
                Enterprise_CatalogEvent_Model_Event::DISPLAY_PRODUCT_PAGE => $helper->__('Product Page'),
            ],
        ]);

        $this->addColumn('sort_order', [
            'header' => $helper->__('Sort Order'),
            'index' => 'sort_order',
            'type' => 'text',
            'width' => 70,
        ]);

        $this->addColumn('actions', [
            'header' => $helper->__('Action'),
            'width' => 15,
            'sortable' => false,
            'filter' => false,
            'type' => 'action',
            'getter' => 'getId',
            'actions' => [
                [
                    'caption' => $helper->__('Edit'),
                    'url' => ['base' => '*/*/edit'],
                    'field' => 'id',
                ],
            ],
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Grid row event edit url
     */
    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return $this->getUrl('*/*/edit', ['id' => $row->getId()]);
    }
}
