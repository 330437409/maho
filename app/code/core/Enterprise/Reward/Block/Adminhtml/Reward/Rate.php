<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward rate grid container
 */
class Enterprise_Reward_Block_Adminhtml_Reward_Rate extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_blockGroup = 'enterprise_reward';
        $this->_controller = 'adminhtml_reward_rate';
        $this->_headerText = Mage::helper('enterprise_reward')->__('Manage Reward Exchange Rates');
        parent::__construct();
        $this->_updateButton('add', 'label', Mage::helper('enterprise_reward')->__('Add New Rate'));
    }
}
