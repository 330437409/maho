<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward history model
 */
class Enterprise_Reward_Model_Reward_History extends Mage_Core_Model_Abstract
{
    protected ?Enterprise_Reward_Model_Reward $_reward = null;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_reward/reward_history');
    }

    #[\Override]
    public function getResource(): Enterprise_Reward_Model_Resource_Reward_History
    {
        $resource = parent::getResource();
        if (!$resource instanceof Enterprise_Reward_Model_Resource_Reward_History) {
            throw new Mage_Core_Exception('Reward history resource model is unavailable.');
        }
        return $resource;
    }

    public function getRewardId(): ?int
    {
        $value = $this->_getData('reward_id');
        return $value === null ? null : (int) $value;
    }

    public function setRewardId(int|string|null $value): static
    {
        return $this->setData('reward_id', $value === null ? null : (int) $value);
    }

    public function getWebsiteId(): ?int
    {
        $value = $this->_getData('website_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setWebsiteId(int|string|null $value): static
    {
        return $this->setData('website_id', $value === null || $value === '' ? null : (int) $value);
    }

    public function getStoreId(): ?int
    {
        $value = $this->_getData('store_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setStoreId(int|string|null $value): static
    {
        return $this->setData('store_id', $value === null || $value === '' ? null : (int) $value);
    }

    public function getAction(): ?int
    {
        $value = $this->_getData('action');
        return $value === null ? null : (int) $value;
    }

    public function setAction(int|string|null $value): static
    {
        return $this->setData('action', $value === null ? null : (int) $value);
    }

    public function getEntity(): ?int
    {
        $value = $this->_getData('entity');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setEntity(int|string|null $value): static
    {
        return $this->setData('entity', $value === null || $value === '' ? null : (int) $value);
    }

    public function getPointsBalance(): int
    {
        return (int) ($this->_getData('points_balance') ?? 0);
    }

    public function setPointsBalance(int|float|string|null $value): static
    {
        return $this->setData('points_balance', (int) ($value ?? 0));
    }

    public function getPointsDelta(): int
    {
        return (int) ($this->_getData('points_delta') ?? 0);
    }

    public function setPointsDelta(int|float|string|null $value): static
    {
        return $this->setData('points_delta', (int) ($value ?? 0));
    }

    public function getPointsUsed(): int
    {
        return (int) ($this->_getData('points_used') ?? 0);
    }

    public function setPointsUsed(int|float|string|null $value): static
    {
        return $this->setData('points_used', (int) ($value ?? 0));
    }

    public function getPointsVoided(): int
    {
        return (int) ($this->_getData('points_voided') ?? 0);
    }

    public function setPointsVoided(int|float|string|null $value): static
    {
        return $this->setData('points_voided', (int) ($value ?? 0));
    }

    public function getCurrencyAmount(): float
    {
        return (float) ($this->_getData('currency_amount') ?? 0);
    }

    public function setCurrencyAmount(float|int|string|null $value): static
    {
        return $this->setData('currency_amount', (float) ($value ?? 0));
    }

    public function getCurrencyDelta(): float
    {
        return (float) ($this->_getData('currency_delta') ?? 0);
    }

    public function setCurrencyDelta(float|int|string|null $value): static
    {
        return $this->setData('currency_delta', (float) ($value ?? 0));
    }

    public function getBaseCurrencyCode(): ?string
    {
        $value = $this->_getData('base_currency_code');
        return $value === null ? null : (string) $value;
    }

    public function setBaseCurrencyCode(?string $value): static
    {
        return $this->setData('base_currency_code', $value);
    }

    public function getComment(): ?string
    {
        $value = $this->_getData('comment');
        return $value === null ? null : (string) $value;
    }

    public function setComment(?string $value): static
    {
        return $this->setData('comment', $value);
    }

    public function getExpiredAtStatic(): ?string
    {
        $value = $this->_getData('expired_at_static');
        return $value === null ? null : (string) $value;
    }

    public function setExpiredAtStatic(?string $value): static
    {
        return $this->setData('expired_at_static', $value);
    }

    public function getExpiredAtDynamic(): ?string
    {
        $value = $this->_getData('expired_at_dynamic');
        return $value === null ? null : (string) $value;
    }

    public function setExpiredAtDynamic(?string $value): static
    {
        return $this->setData('expired_at_dynamic', $value);
    }

    public function getIsExpired(): int
    {
        return (int) ($this->_getData('is_expired') ?? 0);
    }

    public function setIsExpired(int|string|null $value): static
    {
        return $this->setData('is_expired', $value === null ? 0 : (int) $value);
    }

    public function getIsDuplicateOf(): ?int
    {
        $value = $this->_getData('is_duplicate_of');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setIsDuplicateOf(int|string|null $value): static
    {
        return $this->setData('is_duplicate_of', $value === null || $value === '' ? null : (int) $value);
    }

    public function getNotificationSent(): int
    {
        return (int) ($this->_getData('notification_sent') ?? 0);
    }

    public function setNotificationSent(int|string|null $value): static
    {
        return $this->setData('notification_sent', $value === null ? 0 : (int) $value);
    }

    public function getPointsBalanceTotal(): int
    {
        return (int) ($this->_getData('points_balance_total') ?? 0);
    }

    public function getTotalExpired(): int
    {
        return (int) ($this->_getData('total_expired') ?? 0);
    }

    public function getCustomerId(): ?int
    {
        $value = $this->_getData('customer_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function getCustomerGroupId(): ?int
    {
        $value = $this->_getData('customer_group_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function getCustomerEmail(): ?string
    {
        $value = $this->_getData('customer_email');
        return $value === null ? null : (string) $value;
    }

    #[\Override]
    protected function _beforeSave(): static
    {
        $websiteId = $this->getWebsiteId();
        if ($websiteId) {
            $website = Mage::app()->getWebsite($websiteId);
            if ($website instanceof Mage_Core_Model_Website) {
                $this->setBaseCurrencyCode($website->getBaseCurrencyCode());
            }
        }
        if ($this->getPointsDelta() < 0) {
            $this->_spendAvailablePoints($this->getPointsDelta());
        }

        $now = time();
        $this->addData([
            'created_at' => Mage::app()->getLocale()->formatDateForDb($now),
            'expired_at_static' => null,
            'expired_at_dynamic' => null,
            'notification_sent' => 0,
        ]);

        $lifetime = (int) Mage::helper('enterprise_reward')
            ->getGeneralConfig('expiration_days', $websiteId);
        if ($lifetime > 0) {
            $expires = Mage::app()->getLocale()->formatDateForDb($now + $lifetime * 86400);
            $this->addData([
                'expired_at_static' => $expires,
                'expired_at_dynamic' => $expires,
            ]);
        }

        return parent::_beforeSave();
    }

    public function setReward(Enterprise_Reward_Model_Reward $reward): static
    {
        $this->_reward = $reward;
        return $this;
    }

    public function getReward(): ?Enterprise_Reward_Model_Reward
    {
        return $this->_reward;
    }

    /**
     * Create history data from reward object.
     */
    public function prepareFromReward(): static
    {
        $reward = $this->getReward();
        if (!$reward instanceof Enterprise_Reward_Model_Reward) {
            throw new Mage_Core_Exception('Reward model is not set for history record.');
        }
        $store = $reward->getStore();
        $store ??= Mage::app()->getStore();
        $this->setRewardId($reward->getId() !== null ? (int) $reward->getId() : null)
            ->setWebsiteId($reward->getWebsiteId())
            ->setStoreId($store->getId())
            ->setPointsBalance($reward->getPointsBalance())
            ->setPointsDelta($reward->getPointsDelta())
            ->setCurrencyAmount($reward->getCurrencyAmount())
            ->setCurrencyDelta($reward->getCurrencyDelta())
            ->setAction($reward->getAction())
            ->setComment($reward->getComment());

        $website = Mage::app()->getWebsite($reward->getWebsiteId());
        $this->addAdditionalData([
            'rate' => [
                'points' => $reward->getRate()->getPoints(),
                'currency_amount' => $reward->getRate()->getCurrencyAmount(),
                'direction' => $reward->getRate()->getDirection(),
                'currency_code' => $website instanceof Mage_Core_Model_Website
                    ? $website->getBaseCurrencyCode()
                    : '',
            ],
        ]);

        if ($reward->getIsCappedReward()) {
            $this->addAdditionalData([
                'is_capped_reward' => true,
                'cropped_points' => $reward->getCroppedPoints(),
            ]);
        }
        return $this;
    }

    /**
     * Getter for additional_data. Unserialize if needed.
     *
     * @return array<string, mixed>
     */
    public function getAdditionalData(): array
    {
        $data = $this->_getData('additional_data');
        if (is_string($data)) {
            $unserialized = Mage::helper('core/string')->unserialize($data);
            $data = is_array($unserialized) ? $unserialized : [];
            $this->setData('additional_data', $data);
        }
        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, mixed>|string|null $value
     */
    public function setAdditionalData(array|string|null $value): static
    {
        if (is_string($value)) {
            $unserialized = Mage::helper('core/string')->unserialize($value);
            $value = is_array($unserialized) ? $unserialized : [];
        }
        return $this->setData('additional_data', $value);
    }

    /**
     * Return value of unserialized additional data item by given key.
     */
    public function getAdditionalDataByKey(string $key): mixed
    {
        $data = $this->getAdditionalData();
        if ($data !== [] && isset($data[$key])) {
            return $data[$key];
        }
        return null;
    }

    /**
     * Add additional values to additional_data.
     *
     * @param array<string, mixed> $data
     */
    public function addAdditionalData(array $data): static
    {
        $additional = $this->getDataSetDefault('additional_data', []);
        if (!is_array($additional)) {
            $additional = [];
        }
        foreach ($data as $key => $value) {
            $additional[$key] = $value;
        }
        $this->setData('additional_data', $additional);
        return $this;
    }

    /**
     * Retrieve translated and prepared message.
     */
    public function getMessage(): string
    {
        if (!$this->hasData('message')) {
            $reward = Mage::getSingleton('enterprise_reward/reward');
            $action = $reward instanceof Enterprise_Reward_Model_Reward
                ? $reward->getActionInstance($this->getAction())
                : null;
            $message = '';
            if ($action !== null) {
                $message = $action->getHistoryMessage($this->getAdditionalData());
            }
            $this->setData('message', $message);
        }
        return (string) $this->_getData('message');
    }

    /**
     * Rate text getter.
     */
    public function getRateText(): ?string
    {
        $rate = $this->getAdditionalDataByKey('rate');
        if (is_array($rate)
            && isset($rate['points'], $rate['currency_amount'], $rate['direction'])
        ) {
            return Enterprise_Reward_Model_Reward_Rate::getRateText(
                (int) $rate['direction'],
                (int) $rate['points'],
                (float) $rate['currency_amount'],
                $this->getBaseCurrencyCode(),
            );
        }
        return null;
    }

    /**
     * Check if history update with given action, customer and entity exist.
     */
    public function isExistHistoryUpdate(int $customerId, int $action, int $websiteId, mixed $entity): bool
    {
        return $this->getResource()->isExistHistoryUpdate($customerId, $action, $websiteId, $entity);
    }

    /**
     * Return total quantity rewards for specified action and customer.
     */
    public function getTotalQtyRewards(int $action, int $customerId, int $websiteId): int
    {
        return $this->getResource()->getTotalQtyRewards($action, $customerId, $websiteId);
    }

    /**
     * Getter for date when the record is supposed to expire.
     */
    public function getExpiresAt(): ?string
    {
        if ($this->getPointsDelta() <= 0) {
            return null;
        }
        return Mage::helper('enterprise_reward')->getGeneralConfig('expiry_calculation') === 'static'
            ? $this->getExpiredAtStatic()
            : $this->getExpiredAtDynamic();
    }

    /**
     * Spend unused points for required amount.
     */
    protected function _spendAvailablePoints(int $required): static
    {
        $this->getResource()->useAvailablePoints($this, $required);
        return $this;
    }
}
