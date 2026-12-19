<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance controller for shopping cart
 */
class Enterprise_CustomerBalance_CartController extends Mage_Core_Controller_Front_Action
{
    /**
     * Only logged in users can use this functionality.
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();

        if (!Mage::getSingleton('customer/session')->authenticate($this)) {
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        return $this;
    }

    /**
     * Remove store credit from current quote
     */
    #[Maho\Config\Route('/storecredit/cart/remove', methods: ['POST'])]
    public function removeAction(): void
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            $this->_redirect('customer/account/');
            return;
        }

        $session = Mage::getSingleton('checkout/session');
        $quote = $session->getQuote();
        if ($quote instanceof Mage_Sales_Model_Quote && $quote->getUseCustomerBalance()) {
            $session->addSuccess(
                Mage::helper('enterprise_customerbalance')->__(
                    'The store credit payment has been removed from shopping cart.',
                ),
            );
            $quote->setUseCustomerBalance(false)->collectTotals()->save();
        } else {
            $session->addError(
                Mage::helper('enterprise_customerbalance')->__(
                    'Store Credit payment is not being used in your shopping cart.',
                ),
            );
        }

        $this->_redirect('checkout/cart');
    }
}
