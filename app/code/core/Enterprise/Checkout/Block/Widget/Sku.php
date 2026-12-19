<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Order by SKU Widget Block
 */
class Enterprise_Checkout_Block_Widget_Sku extends Enterprise_Checkout_Block_Sku_Abstract implements Mage_Widget_Block_Interface
{
    /**
     * Retrieve form action URL
     */
    #[\Override]
    public function getFormAction(): string
    {
        return $this->getUrl('checkout/cart/advancedAdd', ['_secure' => $this->_isSecure()]);
    }
}
