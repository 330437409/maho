<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Request Details Block at RMA page
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Details extends Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Abstract
{
    /**
     * Get order link (href address)
     */
    public function getOrderLink(): string
    {
        $order = $this->getOrder();
        return $this->getUrl('*/sales_order/view', ['order_id' => $order ? $order->getId() : null]);
    }

    /**
     * Get order increment id
     */
    public function getOrderIncrementId(): string
    {
        $order = $this->getOrder();
        return $order ? (string) $order->getIncrementId() : '';
    }

    /**
     * Get Link to Customer's Page, null for guest-checkout orders
     */
    public function getCustomerLink(): ?string
    {
        $order = $this->getOrder();
        if (!$order || $order->getCustomerIsGuest()) {
            return null;
        }
        return $this->getUrl('*/customer/edit', ['id' => $order->getCustomerId()]);
    }

    /**
     * Get Customer Email
     */
    public function getCustomerEmail(): string
    {
        $order = $this->getOrder();
        return (string) $this->escapeHtml($order ? $order->getCustomerEmail() : '');
    }

    /**
     * Get Customer Contact Email
     */
    public function getCustomerContactEmail(): string
    {
        $email = $this->getRmaData('customer_custom_email');
        return (string) $this->escapeHtml(is_scalar($email) ? (string) $email : '');
    }
}
