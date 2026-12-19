<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * "Add to Order by SKU" accordion
 */
class Enterprise_Checkout_Block_Adminhtml_Sales_Order_Create_Sku extends Mage_Adminhtml_Block_Sales_Order_Create_Abstract
{
    /**
     * Define ID
     */
    public function __construct()
    {
        parent::__construct();
        $this->setId('sales_order_create_sku');
    }

    /**
     * Retrieve accordion header
     */
    public function getHeaderText(): string
    {
        return $this->__('Add to Order by SKU');
    }

    /**
     * Retrieve CSS class for header
     */
    public function getHeaderCssClass(): string
    {
        return 'head-catalog-product';
    }

    /**
     * Retrieve "Add to order" button
     */
    public function getButtonsHtml(?string $area = null): string
    {
        $button = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if (!$button instanceof Mage_Core_Block_Abstract) {
            return '';
        }
        return $button->setData([
            'label' => $this->__('Add to Order'),
            'onclick' => 'addBySku.submitSkuForm()',
            'class' => 'add',
        ])->toHtml();
    }
}
