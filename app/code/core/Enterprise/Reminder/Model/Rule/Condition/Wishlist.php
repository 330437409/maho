<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Customer wishlist conditions combine
 */
class Enterprise_Reminder_Model_Rule_Condition_Wishlist extends Enterprise_Reminder_Model_Condition_Combine_Abstract
{
    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_wishlist');
        $this->setValue(null);
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        return Mage::getModel('enterprise_reminder/rule_condition_wishlist_combine')->getNewChildSelectOptions();
    }

    #[\Override]
    public function getValueElementType(): string
    {
        return 'text';
    }

    #[\Override]
    public function loadValueOptions(): static
    {
        $this->setValueOption([]);
        return $this;
    }

    #[\Override]
    public function loadOperatorOptions(): static
    {
        $this->setOperatorOption([
            '==' => Mage::helper('rule')->__('for'),
            '>' => Mage::helper('rule')->__('for greater than'),
            '>=' => Mage::helper('rule')->__('for or greater than'),
        ]);
        return $this;
    }

    #[\Override]
    protected function _getRequiredValidation(): bool
    {
        return true;
    }

    #[\Override]
    public function asHtml(): string
    {
        return $this->getTypeElementHtml()
            . Mage::helper('enterprise_reminder')->__(
                'Wishlist is not empty and abandoned %s %s days and %s of these conditions match:',
                $this->getOperatorElementHtml(),
                $this->getValueElementHtml(),
                $this->getAggregatorElement()->getHtml(),
            )
            . $this->getRemoveLinkHtml();
    }

    #[\Override]
    protected function _prepareConditionsSql(
        mixed $customer,
        int|string|Maho\Db\Expr|null $website,
    ): Maho\Db\Select {
        $conditionValue = (int) $this->getValue();
        if ($conditionValue < 1) {
            Mage::throwException(
                Mage::helper('enterprise_reminder')->__(
                    'Root wishlist condition should have days value at least 1.',
                ),
            );
        }

        $resource = $this->getResource();
        $select = $resource->createSelect();
        $select->from(['item' => $resource->getTable('wishlist/item')], [new Maho\Db\Expr('1')]);
        $select->joinInner(
            ['list' => $resource->getTable('wishlist/wishlist')],
            'item.wishlist_id = list.wishlist_id',
            [],
        );
        $this->_limitByStoreWebsite($select, $website, 'item.store_id');

        $adapter = $select->getAdapter();
        $currentTime = Mage::app()->getLocale()->formatDateForDb('now');
        $operator = $resource->getSqlOperator((string) $this->getOperator());
        $daysDiffSql = $adapter->getDateDiffSql(
            new Maho\Db\Expr("'" . $currentTime . "'"),
            'list.updated_at',
        );

        $select->where((string) $daysDiffSql . " {$operator} ?", $conditionValue);
        $select->where($this->_createCustomerFilter($customer, 'list.customer_id'));
        $select->limit(1);

        return $select;
    }

    #[\Override]
    public function getConditionsSql(
        mixed $customer,
        int|string|Maho\Db\Expr|null $website,
    ): Maho\Db\Select {
        $select = $this->_prepareConditionsSql($customer, $website);
        $required = $this->_getRequiredValidation();
        $operator = $required ? '=' : '<>';
        $adapter = $select->getAdapter();

        foreach ($this->getConditions() as $condition) {
            if (!$condition instanceof Enterprise_Reminder_Model_Condition_SqlInterface) {
                continue;
            }
            $sql = $condition->getConditionsSql($customer, $website);
            $ifNull = (string) $adapter->getIfNullSql(new Maho\Db\Expr('(' . (string) $sql . ')'), 0);
            $this->_applyAggregatorWhere($select, '(' . $ifNull . " {$operator} 1)");
        }

        return $select;
    }
}
