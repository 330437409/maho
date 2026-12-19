<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Form for adding products by SKU on order creation page
 */
class Enterprise_Checkout_Block_Adminhtml_Sales_Order_Create_Sku_Add extends Enterprise_Checkout_Block_Adminhtml_Sku_Abstract
{
    /**
     * Returns JavaScript variable name of AdminCheckout or AdminOrder instance
     */
    #[\Override]
    public function getJsOrderObject(): string
    {
        return 'order';
    }

    /**
     * Returns HTML ID of the error grid
     */
    #[\Override]
    public function getErrorGridId(): string
    {
        return 'order_errors';
    }

    /**
     * Retrieve file upload URL
     */
    #[\Override]
    public function getFileUploadUrl(): string
    {
        return $this->getUrl('*/sales_order_create/processData');
    }

    /**
     * Retrieve context specific JavaScript
     */
    #[\Override]
    public function getContextSpecificJs(): string
    {
        return '
            var parentAreasLoaded = ' . $this->getJsOrderObject() . '.areasLoaded;
            ' . $this->getJsOrderObject() . '.areasLoaded = function () {
                initSku();
                parentAreasLoaded();
            };';
    }
}
