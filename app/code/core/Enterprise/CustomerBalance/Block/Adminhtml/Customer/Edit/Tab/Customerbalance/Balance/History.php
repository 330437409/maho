<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance history block
 */
class Enterprise_CustomerBalance_Block_Adminhtml_Customer_Edit_Tab_Customerbalance_Balance_History extends Mage_Adminhtml_Block_Template
{
    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('enterprise/customerbalance/balance/history.phtml');
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        $layout = $this->getLayout();
        if ($layout) {
            $grid = $layout->createBlock(
                'enterprise_customerbalance/adminhtml_customer_edit_tab_customerbalance_balance_history_grid',
                'customer.balance.history.grid',
            );
            if ($grid) {
                $this->setChild('grid', $grid);
            }
        }
        return parent::_prepareLayout();
    }
}
