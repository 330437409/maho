<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry type grid
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();

        $this->setId('giftregistryGrid');
        $this->setDefaultSort('type_id');
        $this->setDefaultDir('ASC');
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $type = Mage::getModel('enterprise_giftregistry/type');
        if ($type instanceof Enterprise_GiftRegistry_Model_Type) {
            $collection = $type->getCollection();
            if ($collection instanceof Enterprise_GiftRegistry_Model_Resource_Type_Collection) {
                $collection->addStoreData();
            }
            $this->setCollection($collection);
        }
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_giftregistry');
        $this->addColumn('type_id', [
            'header' => $helper->__('ID'),
            'align' => 'right',
            'width' => 50,
            'index' => 'type_id',
        ]);

        $this->addColumn('code', [
            'header' => $helper->__('Code'),
            'index' => 'code',
        ]);

        $this->addColumn('label', [
            'header' => $helper->__('Label'),
            'index' => 'label',
        ]);

        $this->addColumn('sort_order', [
            'header' => $helper->__('Sort Order'),
            'index' => 'sort_order',
            'default' => '-',
        ]);

        $this->addColumn('is_listed', [
            'header' => $helper->__('Is Listed'),
            'index' => 'is_listed',
            'type' => 'options',
            'options' => [
                '0' => $helper->__('No'),
                '1' => $helper->__('Yes'),
            ],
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
        ]);
    }
}
