<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Adminhtml customer cart items grid block
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Customer_Edit_Cart extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('giftregistry_customer_cart_grid');
        $this->setSortable(false);
        $this->setPagerVisibility(false);
        $this->setFilterVisibility(false);
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $entity = $this->getEntity();
        $quote = Mage::getModel('sales/quote');
        if ($quote instanceof Mage_Sales_Model_Quote) {
            $quote->setWebsite(Mage::app()->getWebsite($entity->getWebsiteId()));
            $customer = Mage::getModel('customer/customer')->load($entity->getCustomerId());
            if ($customer instanceof Mage_Customer_Model_Customer) {
                $quote->loadByCustomer($customer);
            }
            $collection = $quote->getItemsCollection(false);
            $collection->addFieldToFilter('parent_item_id', ['null' => true]);
        } else {
            $collection = new Maho\Data\Collection();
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
            'width' => '100px',
        ]);

        $this->addColumn('name', [
            'header' => $helper->__('Product Name'),
            'index' => 'name',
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
            'header' => $helper->__('Quantity'),
            'index' => 'qty',
            'type' => 'number',
            'width' => '120px',
        ]);

        $this->addColumn('total', [
            'header' => $helper->__('Total'),
            'index' => 'row_total',
            'type' => 'currency',
            'width' => '120px',
            'currency_code' => (string) Mage::getStoreConfig(Mage_Directory_Model_Currency::XML_PATH_CURRENCY_BASE),
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Prepare mass action options for this grid
     */
    #[\Override]
    protected function _prepareMassaction(): static
    {
        $helper = Mage::helper('enterprise_giftregistry');
        $this->setMassactionIdField('item_id');
        $this->getMassactionBlock()->setFormFieldName('products');
        $this->getMassactionBlock()->addItem('add', [
            'label' => $helper->__('Add to Gift Registry'),
            'url' => $this->getUrl('*/*/add', ['id' => $this->getEntity()->getId()]),
            'confirm' => $helper->__('Are you sure you want to add these products?'),
        ]);

        return $this;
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
