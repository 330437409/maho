<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA observer
 */
class Enterprise_Rma_Model_Observer
{
    /**
     * Add rma availability option to options column in customer's order grid
     */
    #[Maho\Config\Observer(
        'adminhtml_customer_orders_add_action_renderer',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_rma',
    )]
    public function addRmaOption(Maho\Event\Observer $observer): void
    {
        $event = $observer->getEvent();
        $renderer = $event?->getRenderer();
        $row = $event?->getRow();

        if (!$row instanceof Mage_Sales_Model_Order
            || !$renderer instanceof Mage_Adminhtml_Block_Sales_Reorder_Renderer_Action
        ) {
            return;
        }

        $helper = Mage::helper('enterprise_rma');
        if (!$helper instanceof Enterprise_Rma_Helper_Data || !$helper->canCreateRmaByAdmin($row)) {
            return;
        }

        $renderer->addToActions([
            '@' => ['href' => $renderer->getUrl('*/rma/new', ['order_id' => $row->getId()])],
            '#' => $helper->__('Return'),
        ]);
    }
}
