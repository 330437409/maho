<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Shipping address block at RMA page
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Shippingaddress extends Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Abstract
{
    /**
     * Get order shipping address
     */
    public function getOrderShippingAddress(): ?string
    {
        $order = $this->getOrder();
        $address = $order ? $order->getShippingAddress() : null;
        if ($address instanceof Mage_Sales_Model_Order_Address) {
            return $address->format('html');
        }
        return null;
    }
}
