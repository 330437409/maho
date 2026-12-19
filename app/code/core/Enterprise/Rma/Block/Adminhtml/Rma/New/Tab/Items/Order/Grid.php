<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Admin RMA create order items grid block
 */
class Enterprise_Rma_Block_Adminhtml_Rma_New_Tab_Items_Order_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Variable to store store-dependent string values of attributes
     *
     * @var array<int|string, mixed>|null
     */
    protected ?array $_attributeOptionValues = null;

    /**
     * Default limit for order item collection
     */
    #[\Override]
    protected int $_defaultLimit = 0;

    /**
     * Block constructor
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('order_items_grid');
        $this->setDefaultSort('item_id');
        $this->setUseAjax(true);
        $this->setPagerVisibility(false);
    }

    /**
     * Prepare grid collection object
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $order = Mage::registry('current_order');
        $resource = Mage::getResourceModel('enterprise_rma/item');
        if ($order instanceof Mage_Sales_Model_Order && $resource instanceof Enterprise_Rma_Model_Resource_Item) {
            $orderItemsCollection = $resource->getOrderItemsCollectionForAdmin((int) $order->getId());
            $this->setCollection($orderItemsCollection);
        }

        return parent::_prepareCollection();
    }

    /**
     * After load collection processing
     */
    #[\Override]
    protected function _afterLoadCollection(): static
    {
        $order = Mage::registry('current_order');
        $resource = Mage::getResourceModel('enterprise_rma/item');
        $collection = $this->getCollection();
        if (!$order instanceof Mage_Sales_Model_Order
            || !$resource instanceof Enterprise_Rma_Model_Resource_Item
            || !$collection
        ) {
            return $this;
        }
        $orderId = (int) $order->getId();
        $itemsInActiveRmaArray = $resource->getItemsIdsByOrder($orderId);
        $fullItemsCollection = $resource->getOrderItemsCollectionForAdmin($orderId);

        /**
         * contains data that defines possibility of return for an order item
         *
         * @var array<int|string, array{self?: bool, child?: bool}> $parent
         */
        $parent = [];
        $product = Mage::getModel('catalog/product');
        if (!$product instanceof Mage_Catalog_Model_Product) {
            return $this;
        }

        foreach ($fullItemsCollection as $item) {
            $allowed = !in_array($item->getId(), $itemsInActiveRmaArray);
            if ($allowed) {
                $product->reset();
                $product->setStoreId($item->getStoreId());
                $product->load($item->getProductId());
                if (!Mage::helper('enterprise_rma')->canReturnProduct($product, $item->getStoreId())) {
                    $allowed = false;
                }
            }

            if ($item->getParentItemId()) {
                $parent[$item->getParentItemId()]['child'] ??= false;
                $parent[$item->getParentItemId()]['child'] = $parent[$item->getParentItemId()]['child'] || $allowed;
                $parent[$item->getItemId()]['self'] = false;
            } else {
                $parent[$item->getItemId()]['self'] = $allowed;
            }
        }

        foreach ($collection as $item) {
            if (!$item instanceof Mage_Sales_Model_Order_Item) {
                continue;
            }
            if (isset($parent[$item->getId()]['self']) && $parent[$item->getId()]['self'] === false) {
                $collection->removeItemByKey($item->getId());
                continue;
            }
            if (isset($parent[$item->getId()]['child']) && $parent[$item->getId()]['child'] === false) {
                $collection->removeItemByKey($item->getId());
                continue;
            }
            if ($item->getProductType() == Mage_Catalog_Model_Product_Type::TYPE_BUNDLE
                && !isset($parent[$item->getId()]['child'])
            ) {
                $collection->removeItemByKey($item->getId());
                continue;
            }

            if ($item->getProductType() == Mage_Catalog_Model_Product_Type::TYPE_CONFIGURABLE) {
                $productOptions = $item->getProductOptions();
                if (isset($productOptions['simple_sku'])) {
                    $product->reset();
                    $productId = $product->getIdBySku($productOptions['simple_sku']);
                    if ($productId) {
                        $product->load($productId);
                    }
                    if (!$productId || !Mage::helper('enterprise_rma')->canReturnProduct($product, $item->getStoreId())) {
                        $collection->removeItemByKey($item->getId());
                        continue;
                    }
                }
            }

            $item->setName(Mage::helper('enterprise_rma')->getAdminProductName($item));
        }

        return $this;
    }

    /**
     * Prepare columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_rma');
        $this->addColumn('select', [
            'header'   => $helper->__('Select'),
            'width'    => '40px',
            'type'     => 'checkbox',
            'align'    => 'center',
            'sortable' => false,
            'index'    => 'item_id',
            'values'   => $this->_getSelectedProducts(),
            'name'     => 'in_products',
        ]);

        $this->addColumn('product_name', [
            'header'   => $helper->__('Product Name'),
            'renderer' => 'enterprise_rma/adminhtml_product_bundle_product',
            'index'    => 'name',
            'escape'   => true,
        ]);

        $this->addColumn('sku', [
            'header' => $helper->__('SKU'),
            'width'  => '80px',
            'type'   => 'text',
            'index'  => 'sku',
            'escape' => true,
        ]);

        $this->addColumn('price', [
            'header' => $helper->__('Price'),
            'width'  => '80px',
            'type'   => 'currency',
            'index'  => 'price',
        ]);

        $this->addColumn('available_qty', [
            'header'   => $helper->__('Remaining Qty'),
            'width'    => '80px',
            'type'     => 'text',
            'index'    => 'available_qty',
            'renderer' => 'enterprise_rma/adminhtml_rma_edit_tab_items_grid_column_renderer_quantity',
            'filter'   => false,
            'sortable' => false,
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Grid Row JS Callback
     */
    public function getRowClickCallback(): string
    {
        return '
            function (grid, event) {
                return rma.addProductRowCallback(grid, event);
            }
        ';
    }

    /**
     * Checkbox Click JS Callback
     */
    public function getCheckboxCheckCallback(): string
    {
        return '
            function (grid, element, checked) {
                return rma.addProductCheckboxCheckCallback(grid, element, checked);
            }
        ';
    }

    /**
     * Get Url to action to reload grid
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/addProductGrid', ['_current' => true]);
    }

    /**
     * List of selected products
     *
     * @return array<int|string, int>
     */
    protected function _getSelectedProducts(): array
    {
        $request = $this->getRequest();
        $products = $request ? $request->getPost('products', []) : [];
        if (!is_array($products)) {
            return [];
        }
        foreach ($products as &$value) {
            $value = (int) $value;
        }
        unset($value);
        return $products;
    }

    /**
     * Setting column filters to collection
     */
    #[\Override]
    protected function _addColumnFilterToCollection(Mage_Adminhtml_Block_Widget_Grid_Column $column): static
    {
        if ($column->getId() === 'select') {
            $productIds = $this->_getSelectedProducts();
            if (empty($productIds)) {
                $productIds = [0];
            }
            $filter = $column->getFilter();
            $collection = $this->getCollection();
            if ($collection instanceof Mage_Sales_Model_Resource_Order_Item_Collection) {
                if ($filter && $filter->getValue()) {
                    $collection->addFieldToFilter('item_id', ['in' => $productIds]);
                } elseif ($productIds) {
                    $collection->addFieldToFilter('item_id', ['nin' => $productIds]);
                }
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }
        return $this;
    }
}
