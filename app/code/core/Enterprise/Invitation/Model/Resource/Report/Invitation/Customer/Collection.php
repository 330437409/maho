<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Reports invitation customer report collection
 */
class Enterprise_Invitation_Model_Resource_Report_Invitation_Customer_Collection extends Mage_Reports_Model_Resource_Customer_Collection implements Mage_Reports_Model_Report_CollectionInterface
{
    #[\Override]
    public function setDateRange(string $from, string $to): static
    {
        $this->_reset();
        $select = $this->getSelect();
        if ($select === null) {
            return $this;
        }
        $select->join(
            ['invitation' => $this->getTable('enterprise_invitation/invitation')],
            'invitation.customer_id = e.entity_id',
            [
                'sent' => new Maho\Db\Expr('COUNT(invitation.invitation_id)'),
                'accepted' => new Maho\Db\Expr('COUNT(invitation.referral_id)'),
            ],
        )->group('e.entity_id');

        $this->_joinFields['invitation_store_id'] = ['table' => 'invitation', 'field' => 'store_id'];
        $this->_joinFields['invitation_date'] = ['table' => 'invitation', 'field' => 'invitation_date'];

        // Filter by date range
        $this->addFieldToFilter('invitation_date', ['from' => $from, 'to' => $to, 'time' => true]);

        // Add customer name
        $this->addNameToSelect();

        // Add customer group
        $this->addAttributeToSelect('group_id', 'inner');
        $this->joinField('group_name', 'customer/customer_group', 'customer_group_code', 'customer_group_id=group_id');

        $this->orderByCustomerRegistration();

        $this->_useAnalyticFunction = true;

        return $this;
    }

    #[\Override]
    public function setStoreIds(?array $storeIds): static
    {
        if ($storeIds) {
            $this->addFieldToFilter('invitation_store_id', ['in' => $storeIds]);
        }
        return $this;
    }
}
