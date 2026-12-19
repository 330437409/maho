<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation config model
 */
class Enterprise_Invitation_Model_Config extends Maho\DataObject
{
    public const string XML_PATH_ENABLED = 'enterprise_invitation/general/enabled';
    public const string XML_PATH_ENABLED_ON_FRONT = 'enterprise_invitation/general/enabled_on_front';
    public const string XML_PATH_USE_INVITATION_MESSAGE = 'enterprise_invitation/general/allow_customer_message';
    public const string XML_PATH_MAX_INVITATION_AMOUNT_PER_SEND = 'enterprise_invitation/general/max_invitation_amount_per_send';
    public const string XML_PATH_REGISTRATION_REQUIRED_INVITATION = 'enterprise_invitation/general/registration_required_invitation';
    public const string XML_PATH_REGISTRATION_USE_INVITER_GROUP = 'enterprise_invitation/general/registration_use_inviter_group';
    public const string XML_PATH_INTERVAL = 'enterprise_invitation/general/interval';

    public function getMaxInvitationsPerSend(int|string|null $storeId = null): int
    {
        $max = (int) Mage::getStoreConfig(self::XML_PATH_MAX_INVITATION_AMOUNT_PER_SEND, $storeId);
        return $max < 1 ? 1 : $max;
    }

    public function getInvitationRequired(int|string|null $storeId = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_REGISTRATION_REQUIRED_INVITATION, $storeId);
    }

    public function getUseInviterGroup(int|string|null $storeId = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_REGISTRATION_USE_INVITER_GROUP, $storeId);
    }

    public function isInvitationMessageAllowed(int|string|null $storeId = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_USE_INVITATION_MESSAGE, $storeId);
    }

    public function isEnabled(int|string|null $storeId = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ENABLED, $storeId);
    }

    public function isEnabledOnFront(int|string|null $storeId = null): bool
    {
        if ($this->isEnabled($storeId)) {
            return Mage::getStoreConfigFlag(self::XML_PATH_ENABLED_ON_FRONT, $storeId);
        }
        return false;
    }

    public function getMinInvitationPeriod(int|string|null $storeId = null): int
    {
        return (int) Mage::getStoreConfig(self::XML_PATH_INTERVAL, $storeId);
    }
}
