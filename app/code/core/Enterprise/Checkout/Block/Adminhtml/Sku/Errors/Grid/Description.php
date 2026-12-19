<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Block with description of why item has not been added to ordered items list
 *
 * @method Maho\DataObject getItem()
 * @method Mage_Catalog_Model_Product getProduct()
 * @method $this setItem(Maho\DataObject $value)
 * @method $this setProduct(Mage_Catalog_Model_Product $value)
 */
class Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Grid_Description extends Mage_Adminhtml_Block_Template
{
    /**
     * Define template
     */
    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('enterprise/checkout/sku/errors/grid/description.phtml');
    }

    /**
     * Retrieves HTML code of "Configure" button
     */
    public function getConfigureButtonHtml(): string
    {
        $product = $this->getProduct();
        $item = $this->getItem();
        $canConfigure = $product instanceof Mage_Catalog_Model_Product
            && $product->canConfigure()
            && $item instanceof Maho\DataObject
            && !$item->getIsConfigureDisabled();
        $productId = $this->escapeHtml(
            Mage::helper('core')->jsonEncode($product instanceof Mage_Catalog_Model_Product ? $product->getId() : null),
        );
        $itemSku = $this->escapeHtml(
            Mage::helper('core')->jsonEncode($item instanceof Maho\DataObject ? (string) $item->getSku() : ''),
        );

        $button = $this->getLayout()?->createBlock('adminhtml/widget_button', '', [
            'class' => $canConfigure ? '' : 'disabled',
            'onclick' => $canConfigure ? "addBySku.configure({$productId}, {$itemSku})" : '',
            'disabled' => !$canConfigure,
            'label' => Mage::helper('enterprise_checkout')->__('Configure'),
            'type' => 'button',
        ]);

        return $button instanceof Mage_Core_Block_Abstract ? $button->toHtml() : '';
    }

    /**
     * Retrieve HTML name for element
     */
    public function getSourceId(): string
    {
        $grid = $this->_prepareLayout()->getLayout()?->getBlock('sku_error_grid');
        return $grid instanceof Mage_Core_Block_Abstract ? $grid->getId() : '';
    }

    /**
     * Returns error message of the item
     *
     * @see Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_* constants for $code
     */
    public function getErrorMessage(Maho\DataObject $item): string
    {
        return Mage::helper('enterprise_checkout')->getMessageByItem($item);
    }
}
