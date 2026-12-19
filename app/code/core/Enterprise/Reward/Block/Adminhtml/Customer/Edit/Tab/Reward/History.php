<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward history container
 */
class Enterprise_Reward_Block_Adminhtml_Customer_Edit_Tab_Reward_History extends Mage_Adminhtml_Block_Template
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/reward/customer/edit/history.phtml');
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        $layout = $this->getLayout();
        if ($layout) {
            $grid = $layout->createBlock('enterprise_reward/adminhtml_customer_edit_tab_reward_history_grid');
            if ($grid) {
                $grid->setData('customer_id', $this->getData('customer_id'));
                $this->setChild('grid', $grid);
            }
        }
        return parent::_prepareLayout();
    }
}
