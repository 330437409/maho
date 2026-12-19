<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * "Add by SKU" accordion
 *
 * @method string getHeaderText()
 * @method $this setHeaderText(string $value)
 */
class Enterprise_Checkout_Block_Adminhtml_Manage_Accordion_Sku extends Enterprise_Checkout_Block_Adminhtml_Sku_Abstract
{
    public function __construct()
    {
        parent::__construct();
        $this->setHeaderText(Mage::helper('enterprise_checkout')->__('Add to Shopping Cart by SKU'));
    }

    /**
     * Register grid with instance of AdminCheckout, register new list type and URL to fetch configure popup HTML
     */
    #[\Override]
    public function getAdditionalJavascript(): string
    {
        // Origin of configure popup HTML
        $js = $this->getJsOrderObject() . ".addSourceGrid({htmlId: \"{$this->getId()}\", "
            . "listType: \"{$this->getListType()}\"});";
        $js .= $this->getJsOrderObject() . ".addNoCleanSource('{$this->getId()}');";
        $js .= 'addBySku.observeAddToCart();';
        return $js;
    }

    /**
     * Retrieve JavaScript AdminCheckout instance name
     */
    #[\Override]
    public function getJsOrderObject(): string
    {
        return 'checkoutObj';
    }

    /**
     * Retrieve container ID for error grid
     */
    #[\Override]
    public function getErrorGridId(): string
    {
        return 'checkout_errors';
    }

    /**
     * Retrieve file upload URL
     */
    #[\Override]
    public function getFileUploadUrl(): string
    {
        return $this->getUrl('*/checkout/uploadSkuCsv');
    }

    /**
     * Retrieve context specific JavaScript
     */
    #[\Override]
    public function getContextSpecificJs(): string
    {
        return "if (document.readyState === 'loading') {\n"
            . "    document.addEventListener('DOMContentLoaded', initSku);\n"
            . "} else {\n"
            . "    initSku();\n"
            . '}';
    }
}
