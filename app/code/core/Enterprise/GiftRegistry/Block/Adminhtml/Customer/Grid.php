<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Customer gift registries grid
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Customer_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();

        $this->setId('customerGrid');
        $this->setUseAjax(true);
        $this->setDefaultSort('entity_id');
        $this->setDefaultDir('ASC');
    }

    /**
     * Instantiate and prepare collection
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $model = Mage::getModel('enterprise_giftregistry/entity');
        if ($model instanceof Enterprise_GiftRegistry_Model_Entity) {
            $collection = $model->getCollection();
            if ($collection instanceof Enterprise_GiftRegistry_Model_Resource_Entity_Collection) {
                $collection->filterByCustomerId((int) $this->getRequest()->getParam('id'));
                $collection->addRegistryInfo();
            }
            $this->setCollection($collection);
        }
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_giftregistry');
        $this->addColumn('title', [
            'header' => $helper->__('Event'),
            'index' => 'title',
        ]);

        $this->addColumn('registrants', [
            'header' => $helper->__('Recipients'),
            'index' => 'registrants',
        ]);

        $this->addColumn('event_date', [
            'header' => $helper->__('Event Date'),
            'index' => 'event_date',
            'type' => 'date',
            'default' => '--',
        ]);

        $this->addColumn('qty', [
            'header' => $helper->__('Total Items'),
            'index' => 'qty',
            'type' => 'number',
        ]);

        $this->addColumn('qty_fulfilled', [
            'header' => $helper->__('Items Fulfilled'),
            'index' => 'qty_fulfilled',
            'type' => 'number',
        ]);

        $this->addColumn('qty_remaining', [
            'header' => $helper->__('Items Remaining'),
            'index' => 'qty_remaining',
            'type' => 'number',
        ]);

        $this->addColumn('is_public', [
            'header' => $helper->__('Is Public'),
            'index' => 'is_public',
            'type' => 'options',
            'options' => [
                '0' => $helper->__('No'),
                '1' => $helper->__('Yes'),
            ],
        ]);

        $this->addColumn('website_id', [
            'header' => $helper->__('Website'),
            'index' => 'website_id',
            'type' => 'options',
            'options' => Mage::getSingleton('adminhtml/system_store')->getWebsiteOptionHash(),
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Retrieve row url
     */
    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return $this->getUrl('*/*/edit', [
            'id' => $row->getId(),
            'customer' => $row->getCustomerId(),
        ]);
    }

    /**
     * Retrieve grid URL
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/grid', ['_current' => true]);
    }
}
