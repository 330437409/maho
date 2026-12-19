<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Front end block to show giftregistry mark
 */
class Enterprise_GiftRegistry_Block_Product_View extends Mage_Catalog_Block_Product_View
{
    /**
     * Giftregistry param flag value in url option params
     */
    public const string FLAG = 'giftregistry';

    /**
     * Prepare layout
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $block = $this->getLayout()->getBlock('customize.button');
        if ($block instanceof Mage_Core_Block_Abstract && $this->_isGiftRegistryRedirect()) {
            $block->setTemplate('giftregistry/product/customize.phtml');
        }

        $block = $this->getLayout()->getBlock('product.info.addtocart');
        if ($block instanceof Mage_Core_Block_Abstract && $this->_isGiftRegistryRedirect()) {
            $block->setTemplate('giftregistry/product/addtocart.phtml');
            $block->setAddToGiftregistryUrl($this->getAddToGiftregistryUrl());
        }
        return parent::_prepareLayout();
    }

    /**
     * Return giftregistry add cart items url
     */
    public function getAddToGiftregistryUrl(): string
    {
        return $this->getUrl(
            'giftregistry/index/cart',
            ['entity' => $this->getRequest()->getParam('entity')],
        );
    }

    /**
     * Return gift registry redirect flag
     */
    protected function _isGiftRegistryRedirect(): bool
    {
        return $this->getRequest()->getParam('options') == self::FLAG;
    }
}
