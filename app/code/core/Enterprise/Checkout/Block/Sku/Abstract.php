<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Abstract block of form with SKUs data
 */
abstract class Enterprise_Checkout_Block_Sku_Abstract extends Mage_Core_Block_Template
{
    /**
     * Retrieve form action URL
     */
    abstract public function getFormAction(): string;

    /**
     * Get request parameter name of SKU file imported flag
     */
    public function getRequestParameterSkuFileImportedFlag(): string
    {
        return Enterprise_Checkout_Helper_Data::REQUEST_PARAMETER_SKU_FILE_IMPORTED_FLAG;
    }

    /**
     * Check whether form should be multipart
     */
    public function getIsMultipart(): bool
    {
        return false;
    }

    /**
     * Get link to "Order by SKU" on customer's account page
     */
    public function getLink(): string
    {
        $data = $this->getData();
        if (empty($data['link_display']) || empty($data['link_text'])) {
            return '';
        }

        /** @var Enterprise_Checkout_Helper_Data $helper */
        $helper = Mage::helper('enterprise_checkout');
        if (!$helper->isSkuEnabled() || !$helper->isSkuApplied()) {
            return '';
        }

        return '<a href="' . $helper->getAccountSkuUrl() . '">'
            . $this->escapeHtml($data['link_text']) . '</a>';
    }
}
