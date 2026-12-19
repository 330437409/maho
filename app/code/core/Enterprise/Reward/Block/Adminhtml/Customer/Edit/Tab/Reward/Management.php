<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward management container
 */
class Enterprise_Reward_Block_Adminhtml_Customer_Edit_Tab_Reward_Management extends Mage_Adminhtml_Block_Template
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/reward/customer/edit/management.phtml');
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        $layout = $this->getLayout();
        if ($layout) {
            $total = $layout->createBlock('enterprise_reward/adminhtml_customer_edit_tab_reward_management_balance');
            if ($total) {
                $this->setChild('balance', $total);
            }

            $update = $layout->createBlock('enterprise_reward/adminhtml_customer_edit_tab_reward_management_update');
            if ($update) {
                $this->setChild('update', $update);
            }
        }

        return parent::_prepareLayout();
    }
}
