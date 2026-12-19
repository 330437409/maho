<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA customer order info block
 */
class Enterprise_Rma_Block_Order_Info extends Mage_Core_Block_Template
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();

        if (Mage::helper('enterprise_rma')->isEnabled()) {
            $order = Mage::registry('current_order');
            $customer = Mage::getSingleton('customer/session')->getCustomer();
            if (!$order instanceof Mage_Sales_Model_Order || !$customer instanceof Mage_Customer_Model_Customer) {
                return;
            }
            $collection = Mage::getResourceModel('enterprise_rma/rma_grid_collection');
            if (!$collection instanceof Enterprise_Rma_Model_Resource_Rma_Grid_Collection) {
                return;
            }
            $returns = $collection
                ->addFieldToSelect('*')
                ->addFieldToFilter('customer_id', $customer->getId())
                ->addFieldToFilter('order_id', $order->getId())
                ->count();

            if (!empty($returns)) {
                $infoBlock = Mage::app()->getLayout()?->getBlock('sales.order.info');
                if ($infoBlock && method_exists($infoBlock, 'addLink')) {
                    $infoBlock->addLink('returns', 'rma/return/returns', 'Returns');
                }
            }
        }
    }
}
