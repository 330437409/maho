<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Resource collection of customers matched by a reminder rule
 */
class Enterprise_Reminder_Model_Resource_Customer_Collection extends Mage_Customer_Model_Resource_Customer_Collection
{
    /**
     * Instantiate select to get matched customers.
     */
    #[\Override]
    protected function _initSelect(): static
    {
        $rule = Mage::registry('current_reminder_rule');
        if (!$rule instanceof Enterprise_Reminder_Model_Rule || !$rule->getId()) {
            return parent::_initSelect();
        }

        $adapter = $this->getConnection();
        $select = $this->getSelect();
        $customerTable = $this->getTable('customer/entity');
        $couponTable = $this->getTable('enterprise_reminder/coupon');
        $logTable = $this->getTable('enterprise_reminder/log');
        $salesRuleCouponTable = $this->getTable('salesrule/coupon');
        $ruleId = (int) $rule->getId();

        $select->from(['c' => $couponTable], ['associated_at', 'emails_failed', 'is_active']);
        $select->where('c.rule_id = ?', $ruleId);
        $select->joinInner(['e' => $customerTable], 'e.entity_id = c.customer_id', ['entity_id', 'email']);

        $subSelect = $adapter->select()
            ->from(
                ['g' => $logTable],
                [
                    'customer_id',
                    'rule_id',
                    'emails_sent' => new Maho\Db\Expr('COUNT(log_id)'),
                    'last_sent' => new Maho\Db\Expr('MAX(sent_at)'),
                ],
            )
            ->where('rule_id = ?', $ruleId)
            ->group(['customer_id', 'rule_id']);

        $select->joinLeft(
            ['l' => $subSelect],
            'l.rule_id = c.rule_id AND l.customer_id = c.customer_id',
            ['l.emails_sent', 'l.last_sent'],
        );
        $select->joinLeft(
            ['sc' => $salesRuleCouponTable],
            'sc.coupon_id = c.coupon_id',
            ['code', 'usage_limit', 'usage_per_customer'],
        );

        $this->_joinFields['associated_at'] = ['table' => 'c', 'field' => 'associated_at'];
        $this->_joinFields['emails_failed'] = ['table' => 'c', 'field' => 'emails_failed'];
        $this->_joinFields['is_active'] = ['table' => 'c', 'field' => 'is_active'];
        $this->_joinFields['code'] = ['table' => 'sc', 'field' => 'code'];
        $this->_joinFields['usage_limit'] = ['table' => 'sc', 'field' => 'usage_limit'];
        $this->_joinFields['usage_per_customer'] = ['table' => 'sc', 'field' => 'usage_per_customer'];
        $this->_joinFields['emails_sent'] = ['table' => 'l', 'field' => 'emails_sent'];
        $this->_joinFields['last_sent'] = ['table' => 'l', 'field' => 'last_sent'];

        return $this;
    }
}
