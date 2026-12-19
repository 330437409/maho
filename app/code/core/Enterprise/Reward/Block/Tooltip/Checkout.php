<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Checkout Tooltip block to show checkout cart message for gaining reward points
 */
class Enterprise_Reward_Block_Tooltip_Checkout extends Enterprise_Reward_Block_Tooltip
{
    /**
     * Set quote to the reward action instance.
     */
    #[\Override]
    public function initRewardType(int|string $action): static
    {
        parent::initRewardType($action);
        if ($this->_actionInstance !== null) {
            $session = Mage::getSingleton('checkout/session');
            $quote = $session instanceof Mage_Checkout_Model_Session ? $session->getQuote() : null;
            if ($quote instanceof Mage_Sales_Model_Quote
                && method_exists($this->_actionInstance, 'setQuote')
            ) {
                $this->_actionInstance->setQuote($quote);
            }
        }
        return $this;
    }
}
