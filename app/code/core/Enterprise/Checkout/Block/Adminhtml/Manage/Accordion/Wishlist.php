<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Accordion grid for products in wishlist
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Wishlist extends Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Abstract
{
    #[\Override]
    protected string $_controlFieldName = 'wishlist_item_id';
    #[\Override]
    protected string $_listType = 'wishlist';
    #[\Override]
    protected string $_configureRoute = '*/checkout/configureWishlistItem';

    public function __construct()
    {
        parent::__construct();
        $this->setId('source_wishlist');
        $this->setDefaultSort('added_at');
        $this->setData('open', true);
        $this->setHeaderText(
            Mage::helper('enterprise_checkout')->__('Wishlist (%s)', $this->getItemsCount()),
        );
    }

    /**
     * Return custom object name for js grid
     */
    #[\Override]
    public function getJsObjectName(): string
    {
        return 'wishlistItemsGrid';
    }

    /**
     * Create wishlist item collection
     */
    protected function _createItemsCollection(): Mage_Wishlist_Model_Resource_Item_Collection
    {
        /** @var Mage_Wishlist_Model_Resource_Item_Collection $collection */
        $collection = Mage::getModel('wishlist/item')->getCollection();
        return $collection;
    }

    /**
     * Return items collection
     */
    #[\Override]
    public function getItemsCollection(): Maho\Data\Collection
    {
        if (!$this->hasData('items_collection')) {
            $store = $this->_getStore();
            $collection = $this->_createItemsCollection()
                ->addCustomerIdFilter($this->_getCustomer()->getId())
                ->addStoreFilter($store->getWebsite()?->getStoreIds() ?? [])
                ->setVisibilityFilter()
                ->setSalableFilter()
                ->resetSortOrder();

            foreach ($collection as $item) {
                $product = $item->getProduct();
                if (!$product->getStockItem()?->getIsInStock() || !$product->isInStock()) {
                    // Remove disabled and out of stock products from the grid
                    $collection->removeItemByKey($item->getId());
                } else {
                    $item->setName($product->getName());
                    $item->setPrice($product->getPrice());
                }
            }
            $this->setData('items_collection', $collection);
        }
        $collection = $this->getData('items_collection');
        if (!$collection instanceof Maho\Data\Collection) {
            return parent::getItemsCollection();
        }
        return $collection;
    }

    /**
     * Return grid URL for sorting and filtering
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/viewWishlist', ['_current' => true]);
    }

    /**
     * Add columns with controls to manage added products and their quantity.
     * Uses inherited methods, but modifies Qty column to change renderer.
     */
    #[\Override]
    protected function _addControlColumns(): static
    {
        parent::_addControlColumns();

        $this->addColumn('qty', [
            'sortable' => false,
            'header' => Mage::helper('enterprise_checkout')->__('Qty To Add'),
            'renderer' => 'enterprise_checkout/adminhtml_manage_grid_renderer_wishlist_qty',
            'name' => 'qty',
            'inline_css' => 'qty',
            'align' => 'right',
            'type' => 'input',
            'validate_class' => 'validate-number',
            'index' => 'qty',
            'width' => '1',
        ]);

        return $this;
    }
}
