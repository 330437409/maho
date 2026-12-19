<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Root rule condition (top level condition)
 */
class Enterprise_Reminder_Model_Rule_Condition_Combine_Root extends Enterprise_Reminder_Model_Rule_Condition_Combine
{
    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_combine_root');
    }

    /**
     * Prepare base select with limitation by customer.
     */
    #[\Override]
    protected function _prepareConditionsSql(
        mixed $customer,
        int|string|Maho\Db\Expr|null $website,
    ): Maho\Db\Select {
        $resource = $this->getResource();
        $select = $resource->createSelect();
        $rootTable = $resource->getTable('customer/entity');
        $couponTable = $resource->getTable('enterprise_reminder/coupon');

        $select->from(['root' => $rootTable], ['entity_id']);
        $select->joinLeft(
            ['c' => $couponTable],
            'c.customer_id = root.entity_id AND c.rule_id = :rule_id',
            ['c.coupon_id'],
        );

        if ($customer === null) {
            $configShare = Mage::getSingleton('customer/config_share');
            if ($configShare && $configShare->isWebsiteScope()) {
                if ($website instanceof Maho\Db\Expr) {
                    $select->where('root.website_id = ' . (string) $website);
                } else {
                    $select->where('root.website_id = ?', (int) $website);
                }
            }
        }

        return $select;
    }

    /**
     * Get SQL select for matching customers to root condition tree.
     */
    #[\Override]
    public function getConditionsSql(
        mixed $customer,
        int|string|Maho\Db\Expr|null $website,
    ): Maho\Db\Select {
        $select = $this->_prepareConditionsSql($customer, $website);
        $required = $this->_getRequiredValidation();
        $operator = $required ? '=' : '<>';
        $conditions = [];
        $adapter = $select->getAdapter();

        foreach ($this->getConditions() as $condition) {
            if (!$condition instanceof Enterprise_Reminder_Model_Condition_SqlInterface) {
                continue;
            }
            $sql = $condition->getConditionsSql($customer, $website);
            $ifNull = (string) $adapter->getIfNullSql(new Maho\Db\Expr('(' . (string) $sql . ')'), 0);
            $conditions[] = '(' . $ifNull . " {$operator} 1)";
        }

        if ($conditions !== []) {
            $select->where(implode($this->getAggregator() === 'all' ? ' AND ' : ' OR ', $conditions));
        } else {
            $select->reset();
        }

        return $select;
    }
}
