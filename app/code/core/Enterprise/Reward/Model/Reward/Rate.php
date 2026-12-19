<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward rate model
 */
class Enterprise_Reward_Model_Reward_Rate extends Mage_Core_Model_Abstract
{
    public const int RATE_EXCHANGE_DIRECTION_TO_CURRENCY = 1;
    public const int RATE_EXCHANGE_DIRECTION_TO_POINTS = 2;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_reward/reward_rate');
    }

    #[\Override]
    public function getResource(): Enterprise_Reward_Model_Resource_Reward_Rate
    {
        $resource = parent::getResource();
        if (!$resource instanceof Enterprise_Reward_Model_Resource_Reward_Rate) {
            throw new Mage_Core_Exception('Reward rate resource model is unavailable.');
        }
        return $resource;
    }

    /**
     * Rate text getter.
     */
    public static function getRateText(int $direction, int $points, float $amount, ?string $currencyCode = null): ?string
    {
        return match ($direction) {
            self::RATE_EXCHANGE_DIRECTION_TO_CURRENCY => Mage::helper('enterprise_reward')->formatRateToCurrency($points, $amount, $currencyCode),
            self::RATE_EXCHANGE_DIRECTION_TO_POINTS => Mage::helper('enterprise_reward')->formatRateToPoints($points, $amount, $currencyCode),
            default => null,
        };
    }

    public function getWebsiteId(): int
    {
        return (int) ($this->_getData('website_id') ?? 0);
    }

    public function setWebsiteId(int|string|null $value): static
    {
        return $this->setData('website_id', (int) ($value ?? 0));
    }

    public function getCustomerGroupId(): int
    {
        return (int) ($this->_getData('customer_group_id') ?? 0);
    }

    public function setCustomerGroupId(int|string|null $value): static
    {
        return $this->setData('customer_group_id', (int) ($value ?? 0));
    }

    public function getDirection(): int
    {
        return (int) ($this->_getData('direction') ?? 0);
    }

    public function setDirection(int|string|null $value): static
    {
        return $this->setData('direction', (int) ($value ?? 0));
    }

    public function getOriginalWebsiteId(): ?int
    {
        $value = $this->_getData('original_website_id');
        return $value === null ? null : (int) $value;
    }

    public function getOriginalCustomerGroupId(): ?int
    {
        $value = $this->_getData('original_customer_group_id');
        return $value === null ? null : (int) $value;
    }

    #[\Override]
    protected function _beforeSave(): static
    {
        parent::_beforeSave();
        $this->_prepareRateValues();
        return $this;
    }

    /**
     * Validate rate data.
     */
    public function validate(): bool
    {
        return true;
    }

    /**
     * Reset rate data.
     */
    public function reset(): static
    {
        $this->setData([]);
        return $this;
    }

    /**
     * Check if given rate data (website, customer group, direction) is unique to current rate.
     */
    public function getIsRateUniqueToCurrent(int $websiteId, int $customerGroupId, int $direction): bool
    {
        $data = $this->getResource()->getRateData($websiteId, $customerGroupId, $direction);
        if ($data && (int) $data['rate_id'] != $this->getId()) {
            return false;
        }
        return true;
    }

    /**
     * Prepare values in order to defined direction.
     */
    protected function _prepareRateValues(): static
    {
        if ($this->_getData('direction') == self::RATE_EXCHANGE_DIRECTION_TO_CURRENCY) {
            $this->setData('points', (int) $this->_getData('value'));
            $this->setData('currency_amount', (float) $this->_getData('equal_value'));
        } elseif ($this->_getData('direction') == self::RATE_EXCHANGE_DIRECTION_TO_POINTS) {
            $this->setData('currency_amount', (float) $this->_getData('value'));
            $this->setData('points', (int) $this->_getData('equal_value'));
        }
        return $this;
    }

    /**
     * Fetch rate by customer group and website.
     */
    public function fetch(int $customerGroupId, int $websiteId, int $direction): static
    {
        $this->setData('original_website_id', $websiteId)
            ->setData('original_customer_group_id', $customerGroupId);
        $this->getResource()->fetch($this, $customerGroupId, $websiteId, $direction);
        return $this;
    }

    /**
     * Calculate currency amount of given points by rate.
     */
    public function calculateToCurrency(int|float $points, bool $rounded = true): float
    {
        $amount = 0.0;
        $ratePoints = $this->getPoints();
        if ($ratePoints) {
            if ($rounded) {
                $roundedPoints = (int) ($points / $ratePoints);
            } else {
                $roundedPoints = round($points / $ratePoints, 2);
            }
            if ($roundedPoints) {
                $amount = (float) $this->getCurrencyAmount() * $roundedPoints;
            }
        }
        return (float) $amount;
    }

    /**
     * Calculate points of given amount by rate.
     */
    public function calculateToPoints(float|int|string $amount): int
    {
        $points = 0;
        $currencyAmount = (float) $this->getCurrencyAmount();
        if ($currencyAmount && (float) $amount >= $currencyAmount) {
            /**
             * Type casting made in such way to avoid wrong automatic type casting and calculation.
             */
            $amountValue = (int) ((float) $amount / $currencyAmount);
            if ($amountValue) {
                $points = $this->getPoints() * $amountValue;
            }
        }
        return (int) $points;
    }

    /**
     * Retrieve option array of rate directions with labels.
     *
     * @return array<int, string>
     */
    public function getDirectionsOptionArray(): array
    {
        return [
            self::RATE_EXCHANGE_DIRECTION_TO_CURRENCY => Mage::helper('enterprise_reward')->__('Points to Currency'),
            self::RATE_EXCHANGE_DIRECTION_TO_POINTS => Mage::helper('enterprise_reward')->__('Currency to Points'),
        ];
    }

    /**
     * Getter for currency part of the rate.
     */
    public function getCurrencyAmount(bool $formatted = false): float|string
    {
        $amount = (float) ($this->_getData('currency_amount') ?? 0);
        if ($formatted) {
            $websiteId = $this->getOriginalWebsiteId();
            $websiteId ??= $this->getWebsiteId();
            $website = Mage::app()->getWebsite($websiteId);
            $currencyCode = $website instanceof Mage_Core_Model_Website
                ? $website->getBaseCurrencyCode()
                : '';
            return Mage::app()->getLocale()->formatCurrency($amount, $currencyCode);
        }
        return $amount;
    }

    public function setCurrencyAmount(float|int|string|null $value): static
    {
        return $this->setData('currency_amount', (float) ($value ?? 0));
    }

    /**
     * Getter for points part of the rate.
     */
    public function getPoints(bool $formatted = false): int
    {
        return (int) ($this->_getData('points') ?? 0);
    }

    public function setPoints(int|string|null $value): static
    {
        return $this->setData('points', (int) ($value ?? 0));
    }
}
