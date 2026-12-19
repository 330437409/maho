<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward points balance container
 */
class Enterprise_Reward_Block_Adminhtml_Customer_Edit_Tab_Reward_Management_Balance extends Mage_Adminhtml_Block_Template
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/reward/customer/edit/management/balance.phtml');
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        if (!Mage::getSingleton('admin/session')
            ->isAllowed(Enterprise_Reward_Helper_Data::XML_PATH_PERMISSION_BALANCE)
        ) {
            // unset template to get empty output
            $this->setTemplate(null);
        } else {
            $layout = $this->getLayout();
            if ($layout) {
                $grid = $layout->createBlock(
                    'enterprise_reward/adminhtml_customer_edit_tab_reward_management_balance_grid',
                );
                if ($grid) {
                    $this->setChild('grid', $grid);
                }
            }
        }
        return parent::_prepareLayout();
    }
}
