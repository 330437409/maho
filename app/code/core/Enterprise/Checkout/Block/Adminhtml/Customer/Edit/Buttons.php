<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Additional buttons on customer edit form
 */
class Enterprise_Checkout_Block_Adminhtml_Customer_Edit_Buttons extends Mage_Adminhtml_Block_Customer_Edit
{
    /**
     * Add button to Shopping Cart Management etc.
     */
    public function addButtons(): static
    {
        $session = Mage::getSingleton('admin/session');
        $customer = Mage::registry('current_customer');
        if (!$customer instanceof Mage_Customer_Model_Customer
            || ((!$session->isAllowed('sales/enterprise_checkout/view')
                && !$session->isAllowed('sales/enterprise_checkout/update'))
                || Mage::app()->getStore()->getWebsiteId() == $customer->getWebsiteId())
        ) {
            return $this;
        }
        $container = $this->getParentBlock();
        if ($container instanceof Mage_Adminhtml_Block_Customer_Edit && $container->getCustomerId()) {
            $url = Mage::getSingleton('adminhtml/url')
                ->getUrl('*/checkout/index', ['customer' => $container->getCustomerId()]);
            $container->addButton('manage_quote', [
                'label' => Mage::helper('enterprise_checkout')->__('Manage Shopping Cart'),
                'onclick' => "setLocation('" . $url . "')",
            ], 0);
        }
        return $this;
    }
}
