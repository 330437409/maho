<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Cart items subselection condition
 */
class Enterprise_Reminder_Model_Rule_Condition_Cart_Subselection extends Enterprise_Reminder_Model_Condition_Combine_Abstract
{
    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_cart_subselection');
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        $model = Mage::getModel('enterprise_reminder/rule_condition_cart_subcombine');
        return $model instanceof Mage_Rule_Model_Condition_Abstract
            ? $model->getNewChildSelectOptions()
            : [];
    }

    #[\Override]
    public function loadOperatorOptions(): static
    {
        parent::loadOperatorOptions();
        $this->setOperatorOption([
            '==' => Mage::helper('enterprise_reminder')->__('found'),
            '!=' => Mage::helper('enterprise_reminder')->__('not found'),
        ]);
        return $this;
    }

    #[\Override]
    public function asHtml(): string
    {
        return $this->getTypeElementHtml()
            . Mage::helper('enterprise_reminder')->__(
                'If an item is %s in the shopping cart with %s of these conditions match:',
                $this->getOperatorElementHtml(),
                $this->getAggregatorElement()->getHtml(),
            )
            . $this->getRemoveLinkHtml();
    }

    #[\Override]
    protected function _prepareConditionsSql(
        mixed $customer,
        int|string|Maho\Db\Expr|null $website,
    ): Maho\Db\Select {
        $resource = $this->getResource();
        $select = $resource->createSelect();
        $select->from(['item' => $resource->getTable('sales/quote_item')], [new Maho\Db\Expr('1')]);
        $select->joinInner(
            ['quote' => $resource->getTable('sales/quote')],
            'item.quote_id = quote.entity_id',
            [],
        );
        $this->_limitByStoreWebsite($select, $website, 'quote.store_id');
        $select->where('quote.is_active = ?', 1);
        $select->where($this->_createCustomerFilter($customer, 'quote.customer_id'));
        $select->limit(1);

        return $select;
    }

    #[\Override]
    protected function _getRequiredValidation(): bool
    {
        return $this->getOperator() === '==';
    }
}
