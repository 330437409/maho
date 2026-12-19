<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Adminhtml customer view gift registry items block
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Customer_Edit_Items extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('giftregistry_customer_items_grid');
        $this->setSortable(false);
        $this->setPagerVisibility(false);
        $this->setFilterVisibility(false);
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $item = Mage::getModel('enterprise_giftregistry/item');
        if (!$item instanceof Enterprise_GiftRegistry_Model_Item) {
            return parent::_prepareCollection();
        }
        $collection = $item->getCollection();
        if ($collection instanceof Enterprise_GiftRegistry_Model_Resource_Item_Collection) {
            $collection->addRegistryFilter($this->getEntity()->getId());
            $collection->updateItemAttributes();
        }
        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_giftregistry');
        $this->addColumn('product_id', [
            'header' => $helper->__('Product ID'),
            'index' => 'product_id',
            'type' => 'number',
            'width' => '120px',
        ]);

        $this->addColumn('name', [
            'header' => $helper->__('Product Name'),
            'index' => 'product_name',
        ]);

        $this->addColumn('sku', [
            'header' => $helper->__('Product SKU'),
            'index' => 'sku',
            'width' => '200px',
        ]);

        $this->addColumn('price', [
            'header' => $helper->__('Price'),
            'index' => 'price',
            'type' => 'currency',
            'width' => '120px',
            'currency_code' => (string) Mage::getStoreConfig(Mage_Directory_Model_Currency::XML_PATH_CURRENCY_BASE),
        ]);

        $this->addColumn('qty', [
            'header' => $helper->__('Requested Quantity'),
            'index' => 'qty',
            'width' => '120px',
            'renderer' => 'enterprise_giftregistry/adminhtml_widget_grid_column_renderer_qty',
        ]);

        $this->addColumn('qty_fulfilled', [
            'header' => $helper->__('Fulfilled Quantity'),
            'index' => 'qty_fulfilled',
            'type' => 'number',
            'width' => '120px',
        ]);

        $this->addColumn('note', [
            'header' => $helper->__('Note'),
            'index' => 'note',
            'width' => '120px',
        ]);

        $this->addColumn('action', [
            'header' => $helper->__('Action'),
            'width' => '120px',
            'options' => [
                0 => $helper->__('Action'),
                'update' => $helper->__('Update Qty'),
                'remove' => $helper->__('Remove Item'),
            ],
            'renderer' => 'enterprise_giftregistry/adminhtml_widget_grid_column_renderer_action',
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Return grid row url
     */
    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        return $this->getUrl('*/catalog_product/edit', ['id' => $row->getProductId()]);
    }

    /**
     * Return gift registry entity object
     */
    public function getEntity(): Enterprise_GiftRegistry_Model_Entity
    {
        $entity = Mage::registry('current_giftregistry_entity');
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            throw new Mage_Core_Exception('Gift registry entity is unavailable.');
        }
        return $entity;
    }
}
