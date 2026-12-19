<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Cart items attributes subselection condition
 */
class Enterprise_Reminder_Model_Rule_Condition_Cart_Attributes extends Enterprise_Reminder_Model_Condition_Abstract
{
    #[\Override]
    protected ?string $_inputType = 'numeric';

    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_cart_attributes');
        $this->setValue(null);
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        return [
            [
                'value' => $this->getType(),
                'label' => Mage::helper('enterprise_reminder')->__('Numeric Attribute'),
            ],
        ];
    }

    #[\Override]
    public function loadAttributeOptions(): static
    {
        $this->setAttributeOption([
            'weight' => Mage::helper('enterprise_reminder')->__('weight'),
            'row_weight' => Mage::helper('enterprise_reminder')->__('row weight'),
            'qty' => Mage::helper('enterprise_reminder')->__('quantity'),
            'price' => Mage::helper('enterprise_reminder')->__('base price'),
            'base_cost' => Mage::helper('enterprise_reminder')->__('base cost'),
        ]);
        return $this;
    }

    #[\Override]
    public function asHtml(): string
    {
        return $this->getTypeElementHtml()
            . Mage::helper('enterprise_reminder')->__(
                'Item %s %s %s:',
                $this->getAttributeElementHtml(),
                $this->getOperatorElementHtml(),
                $this->getValueElementHtml(),
            )
            . $this->getRemoveLinkHtml();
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

        $field = match ($this->getAttribute()) {
            'weight' => 'item.weight',
            'row_weight' => 'item.row_weight',
            'qty' => 'item.qty',
            'price' => 'item.price',
            'base_cost' => 'item.base_cost',
            default => throw new Mage_Core_Exception(
                Mage::helper('enterprise_reminder')->__('Unknown attribute specified'),
            ),
        };

        $this->_limitByStoreWebsite($select, $website, 'quote.store_id');
        $select->where('quote.is_active = ?', 1);
        $select->where($field . ' ' . $operator . ' ?', $this->getValue());
        $select->where($this->_createCustomerFilter($customer, 'quote.customer_id'));
        $select->limit(1);

        return $select;
    }
}
