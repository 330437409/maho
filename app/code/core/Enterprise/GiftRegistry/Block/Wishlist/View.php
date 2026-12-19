<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Wishlist view block
 */
class Enterprise_GiftRegistry_Block_Wishlist_View extends Mage_Wishlist_Block_Customer_Wishlist
{
    /**
     * Prepare block layout, override wishlist block with different template
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $outputEnabled = Mage::helper('core')->isModuleOutputEnabled((string) $this->getModuleName());
        if ($outputEnabled) {
            $wrapper = $this->getLayout()?->getBlock('my.account.wrapper');
            if ($wrapper instanceof Mage_Core_Block_Abstract) {
                $oldBlock = $this->getLayout()?->getBlock('customer.wishlist');
                if ($oldBlock instanceof Mage_Core_Block_Abstract) {
                    $wrapper->unsetChild('customer.wishlist');
                    if (method_exists($oldBlock, 'getOptionsRenderCfgs')
                        && method_exists($this, 'setOptionsRenderCfgs')
                    ) {
                        $this->setOptionsRenderCfgs($oldBlock->getOptionsRenderCfgs());
                    }
                }
                $wrapper->append($this, 'customer.wishlist');
            }
        }
        return parent::_prepareLayout();
    }

    /**
     * Return add url
     */
    public function getAddUrl(): string
    {
        return $this->getUrl('giftregistry/index/wishlist');
    }

    /**
     * Check whether module is available
     */
    public function getEnabled(): bool
    {
        return Mage::helper('enterprise_giftregistry')->isEnabled();
    }

    /**
     * Return list of current customer gift registries
     *
     * @return list<Maho\DataObject>
     */
    public function getEntityValues(): array
    {
        return Mage::helper('enterprise_giftregistry')->getCurrentCustomerEntityOptions();
    }

    /**
     * Check if wishlist item can be added to gift registry
     */
    public function checkProductType(mixed $item): bool
    {
        return Mage::helper('enterprise_giftregistry')->canAddToGiftRegistry($item);
    }
}
