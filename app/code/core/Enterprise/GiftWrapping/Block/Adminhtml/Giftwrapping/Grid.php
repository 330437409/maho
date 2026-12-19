<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift Wrapping Grid
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Giftwrapping_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Initialize grid
     */
    public function __construct()
    {
        parent::__construct();

        $this->setId('giftwrappingGrid');
        $this->setDefaultSort('wrapping_id');
        $this->setDefaultDir('ASC');
    }

    /**
     * Prepare related item collection
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $model = Mage::getModel('enterprise_giftwrapping/wrapping');
        if (!$model instanceof Enterprise_GiftWrapping_Model_Wrapping) {
            return parent::_prepareCollection();
        }
        $collection = $model->getCollection();
        if ($collection instanceof Enterprise_GiftWrapping_Model_Resource_Wrapping_Collection) {
            $collection->addStoreAttributesToResult()
                ->addWebsitesToResult();
        }

        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    /**
     * Prepare grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        $this->addColumn('wrapping_id', [
            'header' => $helper->__('ID'),
            'width' => '50px',
            'type' => 'number',
            'index' => 'wrapping_id',
        ]);

        $this->addColumn('design', [
            'header' => $helper->__('Gift Wrapping Design'),
            'index' => 'design',
        ]);

        if (!Mage::app()->isSingleStoreMode()) {
            $systemStore = Mage::getSingleton('adminhtml/system_store');
            $websiteOptions = $systemStore instanceof Mage_Adminhtml_Model_System_Store
                ? $systemStore->getWebsiteOptionHash()
                : [];
            $this->addColumn('websites', [
                'header' => $helper->__('Websites'),
                'index' => 'website_ids',
                'type' => 'options',
                'sortable' => false,
                'options' => $websiteOptions,
            ]);
        }

        $statusList = [
            $helper->__('Disabled'),
            $helper->__('Enabled'),
        ];
        $this->addColumn('status', [
            'header' => $helper->__('Status'),
            'index' => 'status',
            'type' => 'options',
            'width' => '100px',
            'options' => $statusList,
        ]);

        $this->addColumn('base_price', [
            'header' => $helper->__('Price'),
            'index' => 'base_price',
            'type' => 'price',
            'currency_code' => Mage::app()->getWebsite()->getBaseCurrencyCode(),
        ]);

        $this->addColumn('action', [
            'header' => $helper->__('Action'),
            'width' => '50px',
            'type' => 'action',
            'getter' => 'getId',
            'actions' => [
                [
                    'caption' => $helper->__('Edit'),
                    'url' => [
                        'base' => '*/*/edit',
                        'params' => [],
                    ],
                    'field' => 'id',
                ],
            ],
            'filter' => false,
            'sortable' => false,
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Prepare massaction
     */
    #[\Override]
    protected function _prepareMassaction(): static
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        $this->setMassactionIdField('wrapping_id');
        $this->getMassactionBlock()->setFormFieldName('wrapping_ids');

        $this->getMassactionBlock()->addItem('delete', [
            'label' => $helper->__('Delete'),
            'url' => $this->getUrl('*/*/massDelete'),
            'confirm' => $helper->__('Are you sure you want to delete the selected gift wrappings?'),
        ]);

        $statusList = [
            ['label' => '', 'value' => ''],
            ['label' => $helper->__('Enabled'), 'value' => '1'],
            ['label' => $helper->__('Disabled'), 'value' => '0'],
        ];

        $this->getMassactionBlock()->addItem('status', [
            'label' => $helper->__('Change status'),
            'url' => $this->getUrl('*/*/changeStatus', ['_current' => true]),
            'additional' => [
                'visibility' => [
                    'name' => 'status',
                    'type' => 'select',
                    'class' => 'required-entry',
                    'label' => $helper->__('Status'),
                    'values' => $statusList,
                ],
            ],
        ]);

        return $this;
    }

    /**
     * Retrieve row url
     */
    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return $this->getUrl('*/*/edit', [
            'id' => $row->getId(),
        ]);
    }
}
