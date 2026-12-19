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
class Enterprise_Rma_Block_Adminhtml_Rma_Create_Header extends Enterprise_Rma_Block_Adminhtml_Rma_Create_Abstract
{
    #[\Override]
    protected function _toHtml(): string
    {
        $customerId = $this->getCustomerId();
        $storeId = $this->getStoreId();
        $out = '';
        if ($customerId && $storeId) {
            $storeName = Mage::app()->getStore($storeId)->getName();
            $customerName = $this->getCustomerName();
            $out .= Mage::helper('enterprise_rma')->__('Create New RMA for %s in %s', $customerName, $storeName);
        } elseif ($customerId) {
            $out .= Mage::helper('enterprise_rma')->__('Create New RMA for %s', $this->getCustomerName());
        } else {
            $out .= Mage::helper('enterprise_rma')->__('Create New RMA');
        }
        $out = (string) $this->escapeHtml($out);
        return '<h3 class="icon-head head-sales-order">' . $out . '</h3>';
    }
}
