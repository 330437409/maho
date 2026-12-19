<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward action for newsletter subscription
 */
class Enterprise_Reward_Model_Action_Newsletter extends Enterprise_Reward_Model_Action_Abstract
{
    #[\Override]
    public function getPoints(int $websiteId): int
    {
        return (int) Mage::helper('enterprise_reward')->getPointsConfig('newsletter', $websiteId);
    }

    #[\Override]
    public function canAddRewardPoints(): bool
    {
        $subscriber = $this->getEntity();
        if (!$subscriber instanceof Maho\DataObject) {
            return false;
        }
        $subscriberStatuses = [
            Mage_Newsletter_Model_Subscriber::STATUS_SUBSCRIBED,
            Mage_Newsletter_Model_Subscriber::STATUS_UNCONFIRMED,
        ];
        if (!in_array((int) $subscriber->getData('subscriber_status'), $subscriberStatuses, true)) {
            return false;
        }

        $subscribers = Mage::getResourceModel('newsletter/subscriber_collection');
        if (!$subscribers instanceof Maho\Data\Collection\Db) {
            return false;
        }
        $subscribers->addFieldToFilter('customer_id', $subscriber->getData('customer_id'))
            ->load();
        // check for existing customer subscriptions
        $found = false;
        foreach ($subscribers as $item) {
            if ($subscriber->getData('subscriber_id') != $item->getData('subscriber_id')) {
                $found = true;
                break;
            }
        }
        $exceeded = $this->isRewardLimitExceeded();
        return !$found && !$exceeded;
    }

    #[\Override]
    public function getHistoryMessage(array $args = []): string
    {
        $email = isset($args['email']) ? (string) $args['email'] : '';
        return Mage::helper('enterprise_reward')->__('Signed up for newsletter with email %s.', $email);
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
