<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Customer Order By SKU block
 */
class Enterprise_Checkout_Block_Customer_Sku extends Enterprise_Checkout_Block_Sku_Abstract
{
    /**
     * Retrieve form action URL
     */
    #[\Override]
    public function getFormAction(): string
    {
        return $this->getUrl('*/*/uploadFile', ['_secure' => $this->_isSecure()]);
    }

    /**
     * Check whether form should be multipart
     */
    #[\Override]
    public function getIsMultipart(): bool
    {
        return true;
    }
}
