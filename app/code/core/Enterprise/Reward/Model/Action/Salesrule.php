<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward action for updating balance by salesrule
 */
class Enterprise_Reward_Model_Action_Salesrule extends Enterprise_Reward_Model_Action_Abstract
{
    /**
     * Quote instance, required for estimating checkout reward.
     */
    protected ?Mage_Sales_Model_Quote $_quote = null;

    #[\Override]
    public function getPoints(int $websiteId): int
    {
        $pointsDelta = 0;
        if ($this->_quote !== null) {
            $appliedRuleIds = $this->_quote->getAppliedRuleIds();
            if ($appliedRuleIds) {
                $ruleIds = array_unique(explode(',', (string) $appliedRuleIds));
                $resource = Mage::getResourceModel('enterprise_reward/reward');
                if ($resource instanceof Enterprise_Reward_Model_Resource_Reward) {
                    $data = $resource->getRewardSalesrule($ruleIds);
                    foreach ($data as $rule) {
                        if (is_array($rule)) {
                            $pointsDelta += (int) ($rule['points_delta'] ?? 0);
                        }
                    }
                }
            }
        }
        return $pointsDelta;
    }

    public function setQuote(Mage_Sales_Model_Quote $quote): static
    {
        $this->_quote = $quote;
        return $this;
    }

    #[\Override]
    public function canAddRewardPoints(): bool
    {
        return true;
    }

    #[\Override]
    public function getHistoryMessage(array $args = []): string
    {
        $incrementId = isset($args['increment_id']) ? (string) $args['increment_id'] : '';
        return Mage::helper('enterprise_reward')
            ->__('Earned promotion extra points from order #%s.', $incrementId);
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
