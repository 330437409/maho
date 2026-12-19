<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Customer account empty block used for adding reward points link to navigation
 */
class Enterprise_Reward_Block_Customer_Account extends Mage_Core_Block_Abstract
{
    #[\Override]
    protected function _prepareLayout(): static
    {
        parent::_prepareLayout();
        $layout = $this->getLayout();
        $navigationBlock = $layout ? $layout->getBlock('customer_account_navigation') : false;
        if ($navigationBlock instanceof Mage_Customer_Block_Account_Navigation
            && Mage::helper('enterprise_reward')->isEnabledOnFront()
        ) {
            $navigationBlock->addLink(
                'enterprise_reward',
                'reward/customer/info/',
                Mage::helper('enterprise_reward')->__('Reward Points'),
            );
        }
        return $this;
    }
}
