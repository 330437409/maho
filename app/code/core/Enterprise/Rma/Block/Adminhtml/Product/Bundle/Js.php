<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Bundle JS block
 */
class Enterprise_Rma_Block_Adminhtml_Product_Bundle_Js extends Mage_Adminhtml_Block_Template
{
    /**
     * Get url for Bundle AJAX Action
     */
    public function getLoadBundleUrl(): string
    {
        return $this->getUrl('*/*/showBundleItems');
    }

    /**
     * Get url for Details AJAX Action
     */
    public function getLoadAttributesUrl(): string
    {
        $order = Mage::registry('current_order');
        return $this->getUrl('*/*/loadNewAttributes', [
            'order_id' => $order instanceof Mage_Sales_Model_Order ? $order->getId() : null,
        ]);
    }

    /**
     * Get load order id
     */
    public function getLoadOrderId(): int
    {
        $request = $this->getRequest();
        return $request ? (int) $request->getParam('order_id') : 0;
    }
}
