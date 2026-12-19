<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * SKU failed information Block
 *
 * @method Mage_Sales_Model_Quote_Item getItem()
 */
class Enterprise_Checkout_Block_Sku_Products_Info extends Mage_Core_Block_Template
{
    protected ?Enterprise_Checkout_Helper_Data $_helper = null;

    /**
     * Retrieve helper instance
     */
    protected function _getHelper(): Enterprise_Checkout_Helper_Data
    {
        if ($this->_helper === null) {
            $helper = Mage::helper('enterprise_checkout');
            if (!$helper instanceof Enterprise_Checkout_Helper_Data) {
                Mage::throwException('Unable to load enterprise checkout helper.');
            }
            $this->_helper = $helper;
        }
        return $this->_helper;
    }

    /**
     * Retrieve item's message
     */
    public function getMessage(): string
    {
        $item = $this->getItem();
        switch ($item->getCode()) {
            case Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_OUT_OF_STOCK:
                return '<span class="sku-out-of-stock" id="sku-stock-failed-' . $item->getId() . '">'
                    . $this->_getHelper()->getMessage(
                        Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_OUT_OF_STOCK,
                    ) . '</span>';
            case Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_ALLOWED:
                $message = $this->_getHelper()->getMessage(
                    Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_ALLOWED,
                );
                $message .= '<br/>' . $this->__(
                    'Only %s%g%s left in stock',
                    '<span class="sku-failed-qty" id="sku-stock-failed-' . $item->getId() . '">',
                    $item->getQtyMaxAllowed(),
                    '</span>',
                );
                return $message;
            case Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_ALLOWED_IN_CART:
                $message = $this->_getHelper()->getMessage(
                    Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_ALLOWED_IN_CART,
                );
                $message .= '<br/>';
                if ($item->getQtyMaxAllowed()) {
                    $message .= Mage::helper('cataloginventory')->__(
                        'The maximum quantity allowed for purchase is %s.',
                        '<span class="sku-failed-qty" id="sku-stock-failed-' . $item->getId() . '">'
                        . ($item->getQtyMaxAllowed() * 1) . '</span>',
                    );
                } elseif ($item->getQtyMinAllowed()) {
                    $message .= Mage::helper('cataloginventory')->__(
                        'The minimum quantity allowed for purchase is %s.',
                        '<span class="sku-failed-qty" id="sku-stock-failed-' . $item->getId() . '">'
                        . ($item->getQtyMinAllowed() * 1) . '</span>',
                    );
                }
                return $message;
            default:
                $error = $this->_getHelper()->getMessage((string) $item->getCode());
                if ($error === '') {
                    $error = (string) $item->getError();
                }
                return $error !== '' ? (string) $this->escapeHtml($error) : '';
        }
    }

    /**
     * Check whether item is 'SKU failed'
     */
    public function isItemSkuFailed(): bool
    {
        return $this->getItem()->getCode() == Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_SKU;
    }

    /**
     * Get not empty template only for failed items
     */
    #[\Override]
    protected function _toHtml(): string
    {
        return $this->getItem()->getCode() ? parent::_toHtml() : '';
    }

    /**
     * Get configure/notification/other link
     */
    public function getLink(): string
    {
        $item = $this->getItem();
        switch ($item->getCode()) {
            case Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_CONFIGURE:
                $link = $this->getUrl('checkout/cart/configureFailed', [
                    'id' => $item->getProductId(),
                    'qty' => $item->getQty(),
                    'sku' => $item->getSku(),
                ]);
                return '<a href="' . $link . '" class="configure-popup">'
                    . $this->__('Specify the product\'s options')
                    . '</a>';
            case Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_OUT_OF_STOCK:
                /** @var Mage_ProductAlert_Helper_Data $helper */
                $helper = Mage::helper('productalert');
                if (!$helper->isStockAlertAllowed()) {
                    return '';
                }

                $product = $item->getProduct();
                if (!$product) {
                    return '';
                }
                $helper->setProduct($product);
                $signUpLabel = $this->escapeHtml($this->__('Get notified when back in stock'));
                return '<a href="'
                    . $this->escapeHtml($helper->getSaveUrl('stock'))
                    . '" title="' . $signUpLabel . '">' . $signUpLabel . '</a>';
            default:
                return '';
        }
    }

    /**
     * Get html of tier price
     */
    public function getTierPriceHtml(): string
    {
        $product = $this->getItem()->getProduct();
        if (!$product || !$product->getId()) {
            return '';
        }

        $productTierPrices = $product->getData('tier_price');
        if (!is_array($productTierPrices)) {
            $productAttributes = $product->getAttributes();
            if (!isset($productAttributes['tier_price'])
                || !($productAttributes['tier_price'] instanceof Mage_Catalog_Model_Resource_Eav_Attribute)
            ) {
                return '';
            }
            $productAttributes['tier_price']->getBackend()->afterLoad($product);
        }

        Mage::unregister('product');
        Mage::register('product', $product);
        $productViewBlock = $this->getData('product_view_block');
        if (!$productViewBlock instanceof Mage_Catalog_Block_Product_Abstract) {
            $productViewBlock = $this->getLayout()?->createBlock('catalog/product_view');
            if (!$productViewBlock instanceof Mage_Catalog_Block_Product_Abstract) {
                return '';
            }
            $this->setData('product_view_block', $productViewBlock);
        }
        return (string) $productViewBlock->getTierPriceHtml();
    }
}
