<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Reports invitation order conversion report collection
 */
class Enterprise_Invitation_Model_Resource_Report_Invitation_Order_Collection extends Enterprise_Invitation_Model_Resource_Report_Invitation_Collection
{
    #[\Override]
    protected function _joinFields(string $from = '', string $to = ''): static
    {
        $adapter = $this->getConnection();
        $acceptedExpr = 'SUM('
            . $adapter->getCheckSql(
                'main_table.status = '
                    . $adapter->quote(Enterprise_Invitation_Model_Invitation::STATUS_ACCEPTED)
                    . ' AND main_table.referral_id IS NOT NULL',
                '1',
                '0',
            )
            . ')';
        $canceledExpr = 'SUM('
            . $adapter->getCheckSql(
                'main_table.status = '
                    . $adapter->quote(Enterprise_Invitation_Model_Invitation::STATUS_CANCELED),
                '1',
                '0',
            )
            . ')';

        $select = $this->getSelect();
        if ($select !== null) {
            $select->reset(Maho\Db\Select::COLUMNS)
                ->columns(['sent' => new Maho\Db\Expr('COUNT(main_table.invitation_id)')])
                ->columns(['accepted' => new Maho\Db\Expr($acceptedExpr)])
                ->columns(['canceled' => new Maho\Db\Expr($canceledExpr)]);
        }

        return $this;
    }

    #[\Override]
    protected function _afterLoad(): static
    {
        parent::_afterLoad();

        foreach ($this->getItems() as $item) {
            if ($item->getData('sent')) {
                $sent = (float) $item->getData('sent');
                $item->setData('canceled_rate', (float) $item->getData('canceled') / $sent * 100);
                $item->setData('accepted_rate', (float) $item->getData('accepted') / $sent * 100);
            } else {
                $item->setData('canceled_rate', 0);
                $item->setData('accepted_rate', 0);
            }

            $select = $this->getSelect();
            if ($select !== null) {
                $item->setData('purchased', $this->_getPurchaseNumber(clone $select));
            } else {
                $item->setData('purchased', 0);
            }

            if ($item->getData('accepted')) {
                $item->setData(
                    'purchased_rate',
                    (float) $item->getData('purchased') / (float) $item->getData('accepted') * 100,
                );
            } else {
                $item->setData('purchased_rate', 0);
            }
        }

        return $this;
    }

    protected function _getPurchaseNumber(Maho\Db\Select $select): int
    {
        $select->reset(Maho\Db\Select::COLUMNS)
            ->joinRight(
                ['o' => $this->getTable('sales/order')],
                'o.customer_id = main_table.referral_id AND o.store_id = main_table.store_id',
                ['cnt' => 'COUNT(main_table.invitation_id)'],
            );
        return (int) $this->getConnection()->fetchOne($select);
    }
}
