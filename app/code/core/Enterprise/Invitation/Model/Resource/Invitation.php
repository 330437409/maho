<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation data resource model
 */
class Enterprise_Invitation_Model_Resource_Invitation extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_invitation/invitation', 'invitation_id');
        $this->addUniqueField([
            'field' => ['customer_id', 'email'],
            'title' => Mage::helper('enterprise_invitation')->__('Invitation for same email address'),
        ]);
    }

    public function trackReferral(int $inviterId, int $referralId): void
    {
        $data = [
            'inviter_id' => $inviterId,
            'referral_id' => $referralId,
        ];
        $this->_getWriteAdapter()->insertOnDuplicate(
            $this->getTable('enterprise_invitation/invitation_track'),
            $data,
            array_keys($data),
        );
    }
}
