<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Cart link block
 */
class Enterprise_GiftRegistry_Block_Cart_Link extends Mage_Core_Block_Template
{
    /**
     * Return add url
     */
    public function getAddUrl(): string
    {
        return $this->getUrl('giftregistry/index/cart', ['_secure' => $this->_isSecure()]);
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
}
