<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward action to add points to inviter when referral becomes customer
 */
class Enterprise_Reward_Model_Action_InvitationCustomer extends Enterprise_Reward_Model_Action_Abstract
{
    #[\Override]
    public function getPoints(int $websiteId): int
    {
        return (int) Mage::helper('enterprise_reward')->getPointsConfig('invitation_customer', $websiteId);
    }

    #[\Override]
    public function canAddRewardPoints(): bool
    {
        $invitation = $this->getEntity();
        if (!$invitation instanceof Maho\DataObject) {
            return false;
        }
        if ($invitation->getData('status') != Enterprise_Invitation_Model_Invitation::STATUS_ACCEPTED) {
            return false;
        }
        return !$this->isRewardLimitExceeded();
    }

    #[\Override]
    public function getRewardLimit(): int
    {
        return (int) Mage::helper('enterprise_reward')->getPointsConfig(
            'invitation_customer_limit',
            (int) $this->getReward()?->getWebsiteId(),
        );
    }

    #[\Override]
    public function getHistoryMessage(array $args = []): string
    {
        $email = isset($args['email']) ? (string) $args['email'] : '';
        return Mage::helper('enterprise_reward')->__('Invitation to %s converted into a customer.', $email);
    }

    #[\Override]
    public function setEntity(Maho\DataObject $entity): static
    {
        parent::setEntity($entity);
        $this->getHistory()?->addAdditionalData([
            'email' => (string) $entity->getData('email'),
        ]);
        return $this;
    }
}
