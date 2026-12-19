<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA new page container
 */
class Enterprise_Rma_Block_Adminhtml_Rma_New extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'id';
        $this->_controller = 'adminhtml_rma';
        $this->_blockGroup = 'enterprise_rma';

        parent::__construct();

        $helper = Mage::helper('enterprise_rma');
        $this->_updateButton('reset', 'label', $helper->__('Cancel'));
        $this->_updateButton('reset', 'class', 'cancel');

        $orderId = false;
        $link = $this->getUrl('*/*/');
        $order = Mage::registry('current_order');
        if ($order instanceof Mage_Sales_Model_Order && $order->getId()) {
            $orderId = (int) $order->getId();
            $request = $this->getRequest();
            $referer = $request ? (string) $request->getServer('HTTP_REFERER') : '';
            if (str_contains($referer, 'customer')) {
                $link = $this->getUrl('*/customer/edit/', [
                    'id'         => $order->getCustomerId(),
                    'active_tab' => 'orders',
                ]);
            }
        }

        if ($helper->canCreateRmaByAdmin($orderId)) {
            $this->_updateButton('reset', 'onclick', "setLocation('" . $link . "')");
            $this->_updateButton('save', 'label', $helper->__('Submit RMA'));
        } else {
            $this->_updateButton('reset', 'onclick', "setLocation('" . $link . "')");
            $this->_removeButton('save');
        }
        $this->_removeButton('back');
    }

    #[\Override]
    public function getHeaderText(): string
    {
        $block = $this->getLayout()?->createBlock('enterprise_rma/adminhtml_rma_create_header');
        return $block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '';
    }

    #[\Override]
    public function getFormActionUrl(): ?string
    {
        $order = Mage::registry('current_order');
        return $this->getUrl('*/*/save', [
            'order_id' => $order instanceof Mage_Sales_Model_Order ? $order->getId() : null,
        ]);
    }
}
