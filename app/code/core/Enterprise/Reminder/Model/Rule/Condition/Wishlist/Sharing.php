<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Wishlist sharing condition
 */
class Enterprise_Reminder_Model_Rule_Condition_Wishlist_Sharing extends Enterprise_Reminder_Model_Condition_Abstract
{
    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_wishlist_sharing');
        $this->setValue(1);
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        return [
            [
                'value' => $this->getType(),
                'label' => Mage::helper('enterprise_reminder')->__('Sharing'),
            ],
        ];
    }

    #[\Override]
    public function asHtml(): string
    {
        return $this->getTypeElementHtml()
            . Mage::helper('enterprise_reminder')->__('Wishlist %s shared', $this->getValueElementHtml())
            . $this->getRemoveLinkHtml();
    }

    #[\Override]
    public function getValueElementType(): string
    {
        return 'select';
    }

    #[\Override]
    public function loadValueOptions(): static
    {
        $this->setValueOption([
            '1' => Mage::helper('enterprise_reminder')->__('is'),
            '0' => Mage::helper('enterprise_reminder')->__('is not'),
        ]);
        return $this;
    }

    #[\Override]
    public function getConditionsSql(
        mixed $customer,
        int|string|Maho\Db\Expr|null $website,
    ): Maho\Db\Select {
        $resource = $this->getResource();
        $select = $resource->createSelect();
        $select->from(['list' => $resource->getTable('wishlist/wishlist')], [new Maho\Db\Expr('1')]);
        $select->where('list.shared = ?', $this->getValue());
        $select->where($this->_createCustomerFilter($customer, 'list.customer_id'));
        $select->limit(1);

        return $select;
    }
}
