<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Return address block at RMA page
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Returnaddress extends Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Abstract
{
    /**
     * Constructor
     */
    #[\Override]
    protected function _construct(): void
    {
        $order = Mage::registry('current_order');
        if ($order instanceof Mage_Sales_Model_Order && $order->getId()) {
            $this->setData('store_id', $order->getStoreId());
        } else {
            $rma = Mage::registry('current_rma');
            if ($rma instanceof Enterprise_Rma_Model_Rma && $rma->getId()) {
                $this->setData('store_id', $rma->getStoreId());
            }
        }
    }

    /**
     * Get Return Address
     */
    public function getReturnAddress(): string
    {
        return Mage::helper('enterprise_rma')->getReturnAddress('html', [], $this->getData('store_id'));
    }
}
