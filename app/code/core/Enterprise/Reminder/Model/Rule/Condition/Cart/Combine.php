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
class Enterprise_Reminder_Model_Rule_Condition_Cart_Combine extends Enterprise_Reminder_Model_Condition_Combine_Abstract
{
    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_cart_combine');
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        $prefix = 'enterprise_reminder/rule_condition_cart_';
        $options = parent::getNewChildSelectOptions();
        $options[] = $this->_getRecursiveChildSelectOption();
        foreach (['couponcode', 'itemsquantity', 'totalquantity', 'virtual', 'amount'] as $child) {
            $model = Mage::getModel($prefix . $child);
            if ($model instanceof Mage_Rule_Model_Condition_Abstract) {
                $options = array_merge($options, $model->getNewChildSelectOptions());
            }
        }
        $options[] = [
            'value' => 'enterprise_reminder/rule_condition_cart_subselection',
            'label' => Mage::helper('enterprise_reminder')->__('Items Subselection'),
        ];
        return $options;
    }
}
