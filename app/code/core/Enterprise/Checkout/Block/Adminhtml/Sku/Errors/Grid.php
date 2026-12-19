<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Add-by-SKU grid with errors
 */
class Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Set grid ID
     *
     * @param array<string, mixed> $attributes
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setId('sku_errors');
        $this->setRowClickCallback(null);
    }

    /**
     * Prepare collection of errors
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $collection = new Maho\Data\Collection();
        $removeButton = $this->getLayout()?->createBlock('adminhtml/widget_button', '', [
            'class' => 'delete',
            'label' => '',
            'onclick' => 'addBySku.removeFailedItem(this)',
            'type' => 'button',
        ]);
        $removeButtonHtml = $removeButton instanceof Mage_Core_Block_Abstract ? $removeButton->toHtml() : '';
        $parentBlock = $this->getParentBlock();
        if (!$parentBlock instanceof Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Abstract) {
            $this->setCollection($collection);
            return $this;
        }
        foreach ($parentBlock->getFailedItems() as $affectedItem) {
            if (!is_array($affectedItem) || !isset($affectedItem['item']) || !is_array($affectedItem['item'])) {
                continue;
            }
            // Escape user-submitted input
            if (isset($affectedItem['item']['qty'])) {
                $affectedItem['item']['qty'] = empty($affectedItem['item']['qty'])
                    ? ''
                    : (float) $affectedItem['item']['qty'];
            }
            $item = new Maho\DataObject();
            $item->setCode($affectedItem['code'] ?? '');
            if (isset($affectedItem['error'])) {
                $item->setError($affectedItem['error']);
            }
            $item->addData($affectedItem['item']);
            $item->setId($item->getSku());
            $product = Mage::getModel('catalog/product');
            if (!$product instanceof Mage_Catalog_Model_Product) {
                continue;
            }
            if (isset($affectedItem['item']['id'])) {
                $productId = (int) $affectedItem['item']['id'];
                $item->setProductId($productId);
                $product->load($productId);
                $stockStatus = Mage::getModel('cataloginventory/stock_status');
                if ($stockStatus instanceof Mage_CatalogInventory_Model_Stock_Status) {
                    $status = $stockStatus->getProductStatus($productId, $this->getWebsiteId());
                    if (!empty($status[$productId])) {
                        $product->setIsSalable($status[$productId]);
                    }
                }
                $item->setPrice(Mage::helper('core')->formatPrice((float) $product->getPrice()));
            }
            $descriptionBlock = $this->getLayout()?->createBlock(
                'enterprise_checkout/adminhtml_sku_errors_grid_description',
                '',
                ['product' => $product, 'item' => $item],
            );
            $item->setDescription(
                $descriptionBlock instanceof Mage_Core_Block_Abstract ? $descriptionBlock->toHtml() : '',
            );
            $item->setRemoveButton($removeButtonHtml);
            $collection->addItem($item);
        }
        $this->setCollection($collection);
        return $this;
    }

    /**
     * Describe columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        $this->addColumn('description', [
            'header' => $this->__('Product Name'),
            'index' => 'description',
            'class' => 'no-link',
            'sortable' => false,
            'renderer' => 'enterprise_checkout/adminhtml_sku_errors_grid_renderer_html',
        ]);

        $this->addColumn('price', [
            'header' => $this->__('Price'),
            'class' => 'no-link',
            'width' => 100,
            'index' => 'price',
            'sortable' => false,
            'type' => 'text',
        ]);

        $this->addColumn('qty', [
            'header' => $this->__('Qty'),
            'class' => 'no-link sku-error-qty',
            'width' => 40,
            'sortable' => false,
            'index' => 'qty',
            'renderer' => 'enterprise_checkout/adminhtml_sku_errors_grid_renderer_qty',
        ]);

        $this->addColumn('remove', [
            'header' => $this->__('Remove'),
            'class' => 'no-link',
            'width' => 80,
            'index' => 'remove_button',
            'sortable' => false,
            'renderer' => 'enterprise_checkout/adminhtml_sku_errors_grid_renderer_html',
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Disable unnecessary functionality
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $this->setFilterVisibility(false);
        $this->setPagerVisibility(false);
        return $this;
    }

    /**
     * Retrieve row css class for specified item
     */
    #[\Override]
    public function getRowClass(Maho\DataObject $item): string
    {
        if ($item->getCode() == Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_ALLOWED) {
            return 'qty-not-available';
        }
        return '';
    }

    /**
     * Get current website ID
     */
    public function getWebsiteId(): int
    {
        $parentBlock = $this->getParentBlock();
        if ($parentBlock instanceof Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Abstract) {
            return $parentBlock->getStore()->getWebsiteId();
        }
        return (int) Mage::app()->getStore()->getWebsiteId();
    }

    /**
     * Retrieve empty row URL for the grid
     */
    #[\Override]
    public function getRowUrl(Maho\DataObject $item): string
    {
        return '';
    }
}
