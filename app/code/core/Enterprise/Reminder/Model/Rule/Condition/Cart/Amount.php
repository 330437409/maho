<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Cart totals amount condition
 */
class Enterprise_Reminder_Model_Rule_Condition_Cart_Amount extends Enterprise_Reminder_Model_Condition_Abstract
{
    #[\Override]
    protected ?string $_inputType = 'numeric';

    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_cart_amount');
        $this->setValue(null);
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        return [
            [
                'value' => $this->getType(),
                'label' => Mage::helper('enterprise_reminder')->__('Total Amount'),
            ],
        ];
    }

    #[\Override]
    public function loadAttributeOptions(): static
    {
        $this->setAttributeOption([
            'subtotal' => Mage::helper('enterprise_reminder')->__('subtotal'),
            'grand_total' => Mage::helper('enterprise_reminder')->__('grand total'),
        ]);
        return $this;
    }

    #[\Override]
    public function asHtml(): string
    {
        return $this->getTypeElementHtml()
            . Mage::helper('enterprise_reminder')->__(
                'Shopping cart %s amount %s %s:',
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
        $select->from(['quote' => $resource->getTable('sales/quote')], [new Maho\Db\Expr('1')]);

        $field = match ($this->getAttribute()) {
            'subtotal' => 'quote.base_subtotal',
            'grand_total' => 'quote.base_grand_total',
            default => throw new Mage_Core_Exception(
                Mage::helper('enterprise_reminder')->__('Unknown quote total specified'),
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
