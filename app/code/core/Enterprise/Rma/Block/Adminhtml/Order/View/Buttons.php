<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Additional buttons on order view page
 */
class Enterprise_Rma_Block_Adminhtml_Order_View_Buttons extends Mage_Adminhtml_Block_Sales_Order_View
{
    /**
     * Add button to Shopping Cart Management etc.
     */
    public function addButtons(): static
    {
        $container = $this->getParentBlock();
        if ($container instanceof Mage_Adminhtml_Block_Sales_Order_View && $container->getOrderId()) {
            $isReturnable = Mage::helper('enterprise_rma')->canCreateRmaByAdmin($container->getOrder());
            if ($isReturnable) {
                $urlModel = Mage::getSingleton('adminhtml/url');
                $url = $urlModel instanceof Mage_Adminhtml_Model_Url
                    ? $urlModel->getUrl('*/rma/new', ['order_id' => $container->getOrderId()])
                    : '';
                $order = 35;
                if (isset($this->_buttons[0]['send_notification']['sort_order'])) {
                    $order = (int) $this->_buttons[0]['send_notification']['sort_order'] + 5;
                }
                $container->addButton('create_rma', [
                    'label'   => Mage::helper('enterprise_rma')->__('Create RMA'),
                    'onclick' => "setLocation('" . $url . "')",
                ], 0, $order);
            }
        }
        return $this;
    }
}
