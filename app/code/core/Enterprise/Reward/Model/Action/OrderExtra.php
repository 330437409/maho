<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward action for converting spent money to points
 */
class Enterprise_Reward_Model_Action_OrderExtra extends Enterprise_Reward_Model_Action_Abstract
{
    /**
     * Quote instance, required for estimating checkout reward.
     */
    protected ?Mage_Sales_Model_Quote $_quote = null;

    #[\Override]
    public function getHistoryMessage(array $args = []): string
    {
        $incrementId = isset($args['increment_id']) ? (string) $args['increment_id'] : '';
        return Mage::helper('enterprise_reward')->__('Earned points for order #%s.', $incrementId);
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

    public function setQuote(Mage_Sales_Model_Quote $quote): static
    {
        $this->_quote = $quote;
        return $this;
    }

    #[\Override]
    public function getPoints(int $websiteId): int
    {
        $reward = $this->getReward();
        if (!$reward instanceof Enterprise_Reward_Model_Reward
            || !Mage::helper('enterprise_reward')->isOrderAllowed((int) $reward->getWebsiteId())
        ) {
            return 0;
        }
        if ($this->_quote !== null) {
            $quote = $this->_quote;
            // known issue: no support for multishipping quote
            $address = $quote->getIsVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();
            $monetaryAmount = (float) $quote->getData('base_grand_total')
                - (float) $address->getData('base_shipping_amount')
                - (float) $address->getData('base_tax_amount');
            $monetaryAmount = $monetaryAmount < 0 ? 0.0 : $monetaryAmount;
        } else {
            $entity = $this->getEntity();
            if (!$entity instanceof Maho\DataObject) {
                return 0;
            }
            $monetaryAmount = (float) $entity->getData('base_total_paid')
                - (float) $entity->getData('base_shipping_amount')
                - (float) $entity->getData('base_tax_amount');
        }
        return $reward->getRateToPoints()->calculateToPoints((float) $monetaryAmount);
    }

    #[\Override]
    public function canAddRewardPoints(): bool
    {
        $websiteId = (int) $this->getReward()?->getWebsiteId();
        return parent::canAddRewardPoints()
            && Mage::helper('enterprise_reward')->isOrderAllowed($websiteId);
    }
}
