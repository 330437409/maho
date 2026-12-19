<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Cart coupon code condition
 */
class Enterprise_Reminder_Model_Rule_Condition_Cart_Couponcode extends Enterprise_Reminder_Model_Condition_Abstract
{
    public function __construct()
    {
        parent::__construct();
        $this->setType('enterprise_reminder/rule_condition_cart_couponcode');
        $this->setValue(1);
    }

    #[\Override]
    public function getNewChildSelectOptions(): array
    {
        return [
            [
                'value' => $this->getType(),
                'label' => Mage::helper('enterprise_reminder')->__('Coupon Code'),
            ],
        ];
    }

    #[\Override]
    public function asHtml(): string
    {
        return $this->getTypeElementHtml()
            . Mage::helper('enterprise_reminder')->__('Shopping cart %s a coupon applied', $this->getValueElementHtml())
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
            '1' => Mage::helper('enterprise_reminder')->__('has'),
            '0' => Mage::helper('enterprise_reminder')->__('does not have'),
        ]);
        return $this;
    }

    #[\Override]
    public function getConditionsSql(
        mixed $customer,
        int|string|Maho\Db\Expr|null $website,
    ): Maho\Db\Select {
        $resource = $this->getResource();
        $inversion = (int) $this->getValue() ? '' : 'NOT';
        $select = $resource->createSelect();
        $select->from(['quote' => $resource->getTable('sales/quote')], [new Maho\Db\Expr('1')]);

        $this->_limitByStoreWebsite($select, $website, 'quote.store_id');
        $select->where('quote.is_active = ?', 1);
        $select->where(
            ($inversion !== '' ? $inversion . ' ' : '')
            . "(quote.coupon_code IS NOT NULL AND quote.coupon_code <> '')",
        );
        $select->where($this->_createCustomerFilter($customer, 'quote.customer_id'));
        $select->limit(1);

        return $select;
    }
}
