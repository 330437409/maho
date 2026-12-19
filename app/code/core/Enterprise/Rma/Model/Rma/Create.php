<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA create model
 */
class Enterprise_Rma_Model_Rma_Create extends Maho\DataObject
{
    /**
     * Customer object, RMA's order attached to
     */
    protected ?Mage_Customer_Model_Customer $_customer = null;

    /**
     * Order object, RMA attached to
     */
    protected ?Mage_Sales_Model_Order $_order = null;

    /**
     * Get Customer object
     */
    public function getCustomer(?int $customerId = null): ?Mage_Customer_Model_Customer
    {
        if ($this->_customer === null) {
            $customerId ??= (int) $this->getData('customer_id');

            if ($customerId) {
                $customer = Mage::getModel('customer/customer');
                if ($customer instanceof Mage_Customer_Model_Customer) {
                    $customer->load($customerId);
                    $this->_customer = $customer;
                }
            } elseif ((int) $this->getData('order_id')) {
                $order = $this->getOrder();
                if ($order && $order->getCustomerId()) {
                    return $this->getCustomer((int) $order->getCustomerId());
                }
            }
        }
        return $this->_customer;
    }

    /**
     * Get Order object
     */
    public function getOrder(?int $orderId = null): ?Mage_Sales_Model_Order
    {
        if ($this->_order === null) {
            $orderId ??= (int) $this->getData('order_id');
            if ($orderId) {
                $order = Mage::getModel('sales/order');
                if ($order instanceof Mage_Sales_Model_Order) {
                    $order->load($orderId);
                    $this->_order = $order;
                }
            }
        }
        return $this->_order;
    }
}
