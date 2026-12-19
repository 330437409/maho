<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Cart items quantity condition
 */
class Enterprise_Reminder_Model_Rule_Condition_Cart_Itemsquantity extends Enterprise_Reminder_Model_Condition_Abstract
{
    #[\Override]
    protected ?string $_inputType = 'numeric';

    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_cart_itemsquantity');
        $this->setValue(null);
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        return [
            [
                'value' => $this->getType(),
                'label' => Mage::helper('enterprise_reminder')->__('Cart Line Items'),
            ],
        ];
    }

    #[\Override]
    public function asHtml(): string
    {
        return $this->getTypeElementHtml()
            . Mage::helper('enterprise_reminder')->__(
                'Number of shopping cart line items %s %s:',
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

        $this->_limitByStoreWebsite($select, $website, 'quote.store_id');
        $select->where('quote.is_active = ?', 1);
        $select->where('quote.items_count ' . $operator . ' ?', $this->getValue());
        $select->where($this->_createCustomerFilter($customer, 'quote.customer_id'));
        $select->limit(1);

        return $select;
    }
}
