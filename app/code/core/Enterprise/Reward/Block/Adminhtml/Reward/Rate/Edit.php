<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward rate edit container
 */
class Enterprise_Reward_Block_Adminhtml_Reward_Rate_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'rate_id';
        $this->_blockGroup = 'enterprise_reward';
        $this->_controller = 'adminhtml_reward_rate';
        parent::__construct();
    }

    /**
     * Return header text to create or edit rate.
     */
    #[\Override]
    public function getHeaderText(): string
    {
        $rate = Mage::registry('current_reward_rate');
        if ($rate instanceof Enterprise_Reward_Model_Reward_Rate && $rate->getId()) {
            return Mage::helper('enterprise_reward')->__('Edit Reward Exchange Rate');
        }
        return Mage::helper('enterprise_reward')->__('New Reward Exchange Rate');
    }

    #[\Override]
    public function getFormActionUrl(): ?string
    {
        return $this->getUrl('*/*/save', ['_current' => true]);
    }

    /**
     * Rate validation URL getter.
     */
    public function getValidationUrl(): string
    {
        return $this->getUrl('*/*/validate', ['_current' => true]);
    }
}
