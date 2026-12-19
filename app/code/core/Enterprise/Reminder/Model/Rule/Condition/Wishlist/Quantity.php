<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Wishlist items quantity condition
 */
class Enterprise_Reminder_Model_Rule_Condition_Wishlist_Quantity extends Enterprise_Reminder_Model_Condition_Abstract
{
    #[\Override]
    protected ?string $_inputType = 'numeric';

    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_wishlist_quantity');
        $this->setValue(null);
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        return [
            [
                'value' => $this->getType(),
                'label' => Mage::helper('enterprise_reminder')->__('Number of Items'),
            ],
        ];
    }

    #[\Override]
    public function asHtml(): string
    {
        return $this->getTypeElementHtml()
            . Mage::helper('enterprise_reminder')->__(
                'Number of wishlist items %s %s ',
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
        $select = $resource->createSelect();
        $adapter = $select->getAdapter();
        $operator = $resource->getSqlOperator((string) $this->getOperator());
        $value = (int) $this->getValue();
        $result = $adapter->getCheckSql("COUNT(*) {$operator} {$value}", '1', '0');

        $select->from(['item' => $resource->getTable('wishlist/item')], [new Maho\Db\Expr((string) $result)]);
        $select->joinInner(
            ['list' => $resource->getTable('wishlist/wishlist')],
            'item.wishlist_id = list.wishlist_id',
            [],
        );
        $this->_limitByStoreWebsite($select, $website, 'item.store_id');
        $select->where($this->_createCustomerFilter($customer, 'list.customer_id'));

        return $select;
    }
}
