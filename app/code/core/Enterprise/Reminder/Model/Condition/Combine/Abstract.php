<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Abstract class for reminder rule condition combinations
 */
abstract class Enterprise_Reminder_Model_Condition_Combine_Abstract extends Mage_Rule_Model_Condition_Combine implements Enterprise_Reminder_Model_Condition_SqlInterface
{
    use Enterprise_Reminder_Model_Condition_HelperTrait;

    /**
     * Preserve the operator and attribute of a combine node stored by older reminder rules.
     */
    #[\Override]
    public function loadArray(array $arr, string $key = 'conditions'): static
    {
        if (isset($arr['operator'])) {
            $this->setOperator($arr['operator']);
        }
        if (isset($arr['attribute'])) {
            $this->setAttribute($arr['attribute']);
        }
        return parent::loadArray($arr, $key);
    }

    /**
     * Build base select for matching customers.
     */
    protected function _prepareConditionsSql(
        mixed $customer,
        int|string|Maho\Db\Expr|null $website,
    ): Maho\Db\Select {
        $select = $this->getResource()->createSelect();
        $table = $this->getResource()->getTable('customer/entity');
        $select->from($table, [new Maho\Db\Expr('1')]);
        $select->where($this->_createCustomerFilter($customer, 'entity_id'));
        return $select;
    }

    /**
     * Check if condition validation is required.
     */
    protected function _getRequiredValidation(): bool
    {
        return (int) $this->getValue() === 1;
    }

    /**
     * Get SQL select for matching customers to condition combination.
     */
    #[\Override]
    public function getConditionsSql(
        mixed $customer,
        int|string|Maho\Db\Expr|null $website,
    ): Maho\Db\Select {
        $select = $this->_prepareConditionsSql($customer, $website);
        $required = $this->_getRequiredValidation();
        $operator = $required ? '=' : '<>';
        $gotConditions = false;
        $adapter = $select->getAdapter();

        foreach ($this->getConditions() as $condition) {
            if (!$condition instanceof Enterprise_Reminder_Model_Condition_SqlInterface) {
                continue;
            }
            $sql = $condition->getConditionsSql($customer, $website);
            $ifNull = (string) $adapter->getIfNullSql(new Maho\Db\Expr('(' . (string) $sql . ')'), 0);
            $this->_applyAggregatorWhere($select, '(' . $ifNull . " {$operator} 1)");
            $gotConditions = true;
        }

        $subfilterMap = $this->_getSubfilterMap();
        if ($subfilterMap !== []) {
            foreach ($this->getConditions() as $condition) {
                if (!$condition instanceof Enterprise_Reminder_Model_Condition_SubfilterInterface) {
                    continue;
                }
                $subfilterType = $condition->getSubfilterType();
                if (!isset($subfilterMap[$subfilterType])) {
                    continue;
                }
                $subfilter = $condition->getSubfilterSql(
                    $subfilterMap[$subfilterType],
                    $required,
                    $website,
                );
                if ($subfilter !== '') {
                    $this->_applyAggregatorWhere($select, $subfilter);
                    $gotConditions = true;
                }
            }
        }

        if (!$gotConditions) {
            $select->where('1=1');
        }

        return $select;
    }

    /**
     * Map subfilter condition types to the field of the parent select they constrain.
     *
     * @return array<string, string>
     */
    protected function _getSubfilterMap(): array
    {
        return [];
    }
}
