<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Rule conditions container
 */
class Enterprise_Reminder_Model_Rule_Condition_Combine extends Enterprise_Reminder_Model_Condition_Combine_Abstract
{
    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_combine');
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        $conditions = [
            [
                'value' => 'enterprise_reminder/rule_condition_wishlist',
                'label' => Mage::helper('enterprise_reminder')->__('Wishlist'),
            ],
            [
                'value' => 'enterprise_reminder/rule_condition_cart',
                'label' => Mage::helper('enterprise_reminder')->__('Shopping Cart'),
            ],
        ];

        return array_merge_recursive(parent::getNewChildSelectOptions(), $conditions);
    }
}
