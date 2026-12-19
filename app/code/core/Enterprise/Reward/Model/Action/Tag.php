<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward action for tag submission
 */
class Enterprise_Reward_Model_Action_Tag extends Enterprise_Reward_Model_Action_Abstract
{
    #[\Override]
    public function getPoints(int $websiteId): int
    {
        return (int) Mage::helper('enterprise_reward')->getPointsConfig('tag', $websiteId);
    }

    #[\Override]
    public function getRewardLimit(): int
    {
        return (int) Mage::helper('enterprise_reward')->getPointsConfig(
            'tag_limit',
            (int) $this->getReward()?->getWebsiteId(),
        );
    }

    #[\Override]
    public function getHistoryMessage(array $args = []): string
    {
        $tag = isset($args['tag']) ? (string) $args['tag'] : '';
        return Mage::helper('enterprise_reward')->__('For submitting tag (%s).', $tag);
    }

    #[\Override]
    public function setEntity(Maho\DataObject $entity): static
    {
        parent::setEntity($entity);
        $this->getHistory()?->addAdditionalData([
            'tag' => (string) $entity->getData('name'),
        ]);
        return $this;
    }
}
