<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward cart controller
 */
class Enterprise_Reward_CartController extends Mage_Core_Controller_Front_Action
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
     * Remove Reward Points payment from current quote.
     */
    #[Maho\Config\Route('/reward/cart/remove', methods: ['POST'])]
    public function removeAction(): void
    {
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront()
            || !Mage::helper('enterprise_reward')->getHasRates()
        ) {
            $this->_redirect('customer/account/');
            return;
        }

        $session = Mage::getSingleton('checkout/session');
        if (!$session instanceof Mage_Checkout_Model_Session) {
            $this->_redirect('checkout/cart');
            return;
        }
        $quote = $session->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            $this->_redirect('checkout/cart');
            return;
        }

        if ($quote->getData('use_reward_points')) {
            $quote->setData('use_reward_points', false)->collectTotals()->save();
            $session->addSuccess(
                $this->__('The reward points have been removed from the order.'),
            );
        } else {
            $session->addError(
                $this->__('Reward points will not be used in this order.'),
            );
        }

        $this->_redirect('checkout/cart');
    }
}
