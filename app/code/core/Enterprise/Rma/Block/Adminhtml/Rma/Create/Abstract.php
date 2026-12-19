<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Admin RMA create form header
 */
abstract class Enterprise_Rma_Block_Adminhtml_Rma_Create_Abstract extends Mage_Adminhtml_Block_Widget
{
    /**
     * Retrieve create order model object
     */
    public function getCreateRmaModel(): Enterprise_Rma_Model_Rma_Create
    {
        $model = Mage::registry('rma_create_model');
        if (!$model instanceof Enterprise_Rma_Model_Rma_Create) {
            $model = Mage::getModel('enterprise_rma/rma_create');
            if (!$model instanceof Enterprise_Rma_Model_Rma_Create) {
                throw new Mage_Core_Exception('Invalid RMA create model.');
            }
        }
        return $model;
    }

    /**
     * Retrieve customer identifier
     */
    public function getCustomerId(): int
    {
        return (int) $this->getCreateRmaModel()->getData('customer_id');
    }

    /**
     * Retrieve store identifier
     */
    public function getStoreId(): int
    {
        return (int) $this->getCreateRmaModel()->getData('store_id');
    }

    /**
     * Retrieve customer object
     */
    public function getCustomer(): ?Mage_Customer_Model_Customer
    {
        return $this->getCreateRmaModel()->getCustomer();
    }

    /**
     * Retrieve customer name
     */
    public function getCustomerName(): string
    {
        $customer = $this->getCustomer();
        return (string) $this->escapeHtml($customer ? $customer->getName() : '');
    }

    /**
     * Retrieve order identifier
     */
    public function getOrderId(): int
    {
        return (int) $this->getCreateRmaModel()->getData('order_id');
    }

    /**
     * Set Customer Id
     */
    public function setCustomerId(int|string|null $id): static
    {
        $this->getCreateRmaModel()->setData('customer_id', $id);
        return $this;
    }

    /**
     * Set Order Id
     */
    public function setOrderId(int|string|null $id): static
    {
        $this->getCreateRmaModel()->setData('order_id', $id);
        return $this;
    }
}
