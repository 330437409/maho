<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Cart items store view subselection condition
 */
class Enterprise_Reminder_Model_Rule_Condition_Cart_Storeview extends Enterprise_Reminder_Model_Condition_Abstract
{
    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_cart_storeview');
        $this->setValue(null);
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        return [
            [
                'value' => $this->getType(),
                'label' => Mage::helper('enterprise_reminder')->__('Store View'),
            ],
        ];
    }

    #[\Override]
    public function asHtml(): string
    {
        return $this->getTypeElementHtml()
            . Mage::helper('enterprise_reminder')->__(
                'Item was added to shopping cart %s store view %s',
                $this->getOperatorElementHtml(),
                $this->getValueElementHtml(),
            )
            . $this->getRemoveLinkHtml();
    }

    #[\Override]
    public function getValueSelectOptions(): array
    {
        return $this->_getStoreViewValueOptions();
    }

    #[\Override]
    public function getValueElementType(): string
    {
        return 'select';
    }

    #[\Override]
    public function loadOperatorOptions(): static
    {
        parent::loadOperatorOptions();
        $this->setOperatorOption([
            '==' => Mage::helper('rule')->__('from'),
            '!=' => Mage::helper('rule')->__('not from'),
        ]);
        return $this;
    }

    #[\Override]
    public function getConditionsSql(
        mixed $customer,
        int|string|Maho\Db\Expr|null $website,
    ): Maho\Db\Select {
        $resource = $this->getResource();
        $operator = $resource->getSqlOperator((string) $this->getOperator());
        $select = $resource->createSelect();
        $select->from(['item' => $resource->getTable('sales/quote_item')], [new Maho\Db\Expr('1')]);
        $select->joinInner(
            ['quote' => $resource->getTable('sales/quote')],
            'item.quote_id = quote.entity_id',
            [],
        );
        $this->_limitByStoreWebsite($select, $website, 'quote.store_id');
        $select->where('quote.is_active = ?', 1);
        $select->where('item.store_id ' . $operator . ' ?', $this->getValue());
        $select->where($this->_createCustomerFilter($customer, 'quote.customer_id'));
        $select->limit(1);

        return $select;
    }
}
