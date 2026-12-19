<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance edit tab balance block
 */
class Enterprise_CustomerBalance_Block_Adminhtml_Customer_Edit_Tab_Customerbalance_Balance extends Mage_Adminhtml_Block_Template
{
    /**
     * @deprecated after 1.3.2.3
     */
    public function getOneBalanceTotal(): int
    {
        return 0;
    }

    /**
     * @deprecated after 1.3.2.3
     */
    public function shouldShowOneBalance(): bool
    {
        return false;
    }

    /**
     * Get delete orphan balances button.
     */
    public function getDeleteOrphanBalancesButton(): string
    {
        $customer = Mage::registry('current_customer');
        if (!$customer instanceof Mage_Customer_Model_Customer || !$customer->getId()) {
            return '';
        }

        $balance = Mage::getModel('enterprise_customerbalance/balance');
        if (!$balance instanceof Enterprise_CustomerBalance_Model_Balance) {
            return '';
        }
        if ($balance->getOrphanBalancesCount((int) $customer->getId()) <= 0) {
            return '';
        }

        $layout = $this->getLayout();
        if (!$layout) {
            return '';
        }
        $button = $layout->createBlock('adminhtml/widget_button');
        if (!$button) {
            return '';
        }

        return $button->setData([
            'label'   => Mage::helper('enterprise_customerbalance')->__('Delete Orphan Balances'),
            'onclick' => "setLocation('" . $this->getDeleteOrphanBalancesUrl() . "')",
            'class'   => 'scalable delete',
        ])->toHtml();
    }

    /**
     * Get delete orphan balances URL.
     */
    public function getDeleteOrphanBalancesUrl(): string
    {
        return $this->getUrl(
            '*/customerbalance/deleteOrphanBalances',
            ['_current' => true, 'tab' => 'customer_info_tabs_customerbalance'],
        );
    }
}
