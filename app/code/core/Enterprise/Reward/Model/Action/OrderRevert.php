<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward action for reverting points
 */
class Enterprise_Reward_Model_Action_OrderRevert extends Enterprise_Reward_Model_Action_Abstract
{
    #[\Override]
    public function canAddRewardPoints(): bool
    {
        return true;
    }

    #[\Override]
    public function getHistoryMessage(array $args = []): string
    {
        $incrementId = isset($args['increment_id']) ? (string) $args['increment_id'] : '';
        return Mage::helper('enterprise_reward')->__('Reverted from incomplete order #%s.', $incrementId);
    }

    #[\Override]
    public function setEntity(Maho\DataObject $entity): static
    {
        parent::setEntity($entity);
        $this->getHistory()?->addAdditionalData([
            'increment_id' => (string) $entity->getData('increment_id'),
        ]);
        return $this;
    }
}
