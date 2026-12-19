<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation collection
 */
class Enterprise_Invitation_Model_Resource_Invitation_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * @var array<string, array<string, Maho\Db\Expr|string>>
     */
    #[\Override]
    protected ?array $_map = ['fields' => [
        'invitee_email' => 'c.email',
        'website_id' => 'w.website_id',
        'invitation_email' => 'main_table.email',
        'invitee_group_id' => 'main_table.group_id',
    ]];

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_invitation/invitation');
    }

    #[\Override]
    protected function _initSelect(): static
    {
        $this->getSelect()->from(
            ['main_table' => $this->getResource()->getMainTable()],
            ['*', 'invitation_email' => 'email', 'invitee_group_id' => 'group_id'],
        );
        return $this;
    }

    public function loadByCustomerId(int $id): static
    {
        $this->getSelect()->where('main_table.customer_id = ?', $id);
        return $this->load();
    }

    /**
     * @param int|list<int> $storeIds
     */
    public function addStoreFilter(int|array $storeIds): static
    {
        $this->getSelect()->where('main_table.store_id IN (?)', $storeIds);
        return $this;
    }

    public function addWebsiteInformation(): static
    {
        $this->getSelect()->joinInner(
            ['w' => $this->getTable('core/store')],
            'main_table.store_id = w.store_id',
            'w.website_id',
        );
        return $this;
    }

    public function addInviteeInformation(): static
    {
        $this->getSelect()->joinLeft(
            ['c' => $this->getTable('customer/entity')],
            'main_table.referral_id = c.entity_id',
            ['invitee_email' => 'c.email'],
        );
        return $this;
    }

    public function addCanBeSentFilter(): static
    {
        return $this->addFieldToFilter('status', Enterprise_Invitation_Model_Invitation::STATUS_NEW);
    }

    public function addCanBeCanceledFilter(): static
    {
        return $this->addFieldToFilter('status', ['nin' => [
            Enterprise_Invitation_Model_Invitation::STATUS_CANCELED,
            Enterprise_Invitation_Model_Invitation::STATUS_ACCEPTED,
        ]]);
    }
}
