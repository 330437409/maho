<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping items PDF total
 */
class Enterprise_GiftWrapping_Model_Sales_Pdf_Items extends Enterprise_GiftWrapping_Model_Sales_Pdf_Order
{
    /**
     * Get tax amount for gift wrapping for order items
     */
    #[\Override]
    protected function _getTaxAmount(): float
    {
        $source = $this->getSource();
        return $source ? (float) $source->getGwItemsTaxAmount() : 0.0;
    }
}
