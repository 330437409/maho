<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Abstract class for reminder rule conditions
 */
class Enterprise_Reminder_Model_Condition_Abstract extends Mage_Rule_Model_Condition_Abstract implements Enterprise_Reminder_Model_Condition_SqlInterface
{
    use Enterprise_Reminder_Model_Condition_HelperTrait;

    #[\Override]
    public function getConditionsSql(
        mixed $customer,
        int|string|Maho\Db\Expr|null $website,
    ): Maho\Db\Select {
        return $this->getResource()->createSelect()
            ->from(['root' => $this->getResource()->getTable('customer/entity')], ['entity_id'])
            ->where($this->_createCustomerFilter($customer, 'root.entity_id'));
    }
}
