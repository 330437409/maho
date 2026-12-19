<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Reports invitation general report collection
 */
class Enterprise_Invitation_Model_Resource_Report_Invitation_Collection extends Enterprise_Invitation_Model_Resource_Invitation_Collection implements Mage_Reports_Model_Report_CollectionInterface
{
    #[\Override]
    public function setDateRange(string $from, string $to): static
    {
        $this->_reset();

        $adapter = $this->getConnection();
        $canceledField = $adapter->getCheckSql(
            'main_table.status = ' . $adapter->quote(Enterprise_Invitation_Model_Invitation::STATUS_CANCELED),
            '1',
            '0',
        );
        $canceledRate = $adapter->getCheckSql(
            'COUNT(main_table.invitation_id) = 0',
            '0',
            'SUM(' . $canceledField . ') / COUNT(main_table.invitation_id) * 100',
        );
        $acceptedRate = $adapter->getCheckSql(
            'COUNT(main_table.invitation_id) = 0',
            '0',
            'COUNT(DISTINCT main_table.referral_id) / COUNT(main_table.invitation_id) * 100',
        );

        $this->addFieldToFilter('invitation_date', ['from' => $from, 'to' => $to, 'time' => true])
            ->getSelect()
            ->reset(Maho\Db\Select::COLUMNS)
            ->columns([
                'sent' => new Maho\Db\Expr('COUNT(main_table.invitation_id)'),
                'accepted' => new Maho\Db\Expr('COUNT(DISTINCT main_table.referral_id)'),
                'canceled' => new Maho\Db\Expr('SUM(' . $canceledField . ')'),
                'canceled_rate' => $canceledRate,
                'accepted_rate' => $acceptedRate,
            ]);

        $this->_joinFields($from, $to);

        return $this;
    }

    protected function _joinFields(string $from = '', string $to = ''): static
    {
        return $this;
    }

    #[\Override]
    public function setStoreIds(?array $storeIds): static
    {
        if ($storeIds) {
            $this->addFieldToFilter('main_table.store_id', ['in' => $storeIds]);
        }
        return $this;
    }
}
