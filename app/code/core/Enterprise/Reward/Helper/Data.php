<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward helper
 */
class Enterprise_Reward_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const string XML_PATH_SECTION_GENERAL = 'enterprise_reward/general/';
    public const string XML_PATH_SECTION_POINTS = 'enterprise_reward/points/';
    public const string XML_PATH_SECTION_NOTIFICATIONS = 'enterprise_reward/notification/';
    public const string XML_PATH_ENABLED = 'enterprise_reward/general/is_enabled';
    public const string XML_PATH_LANDING_PAGE = 'enterprise_reward/general/landing_page';
    public const string XML_PATH_AUTO_REFUND = 'enterprise_reward/general/refund_automatically';

    public const string XML_PATH_PERMISSION_BALANCE = 'customer/manage/reward_balance';
    public const string XML_PATH_PERMISSION_AFFECT = 'sales/order/actions/create/reward_spend';

    /**
     * @var array<int, Maho\DataObject>|null
     */
    protected ?array $_expiryConfig = null;

    protected bool $_hasRates = true;

    /**
     * @var array<int, array<int, Enterprise_Reward_Model_Reward_Rate>>|null
     */
    protected ?array $_ratesArray = null;

    /**
     * Setter for hasRates flag.
     */
    public function setHasRates(bool $flag): static
    {
        $this->_hasRates = $flag;
        return $this;
    }

    /**
     * Getter for hasRates flag.
     */
    public function getHasRates(): bool
    {
        return $this->_hasRates;
    }

    /**
     * Check whether reward module is enabled in system config.
     */
    public function isEnabled(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ENABLED);
    }

    /**
     * Check whether reward module is enabled in system config on front per website.
     */
    public function isEnabledOnFront(int|string|null $websiteId = null): bool
    {
        $websiteId ??= Mage::app()->getStore()->getWebsiteId();
        return $this->isEnabled() && $this->getGeneralConfig('is_enabled_on_front', (int) $websiteId) === '1';
    }

    /**
     * Check whether reward points can be gained for spending money.
     */
    public function isOrderAllowed(int|string|null $websiteId = null): bool
    {
        $websiteId ??= Mage::app()->getStore()->getWebsiteId();
        return (bool) (int) $this->getPointsConfig('order', (int) $websiteId);
    }

    /**
     * Retrieve value of given field and website from config.
     */
    public function getConfigValue(string $section, string $field, int|string|null $websiteId = null): string
    {
        $websiteId ??= Mage::app()->getWebsite()?->getId();
        return (string) Mage::getConfig()->getNode($section . $field, 'website', (int) $websiteId);
    }

    /**
     * Retrieve config value from General section.
     */
    public function getGeneralConfig(string $field, int|string|null $websiteId = null): string
    {
        return $this->getConfigValue(self::XML_PATH_SECTION_GENERAL, $field, $websiteId);
    }

    /**
     * Retrieve config value from Points section.
     */
    public function getPointsConfig(string $field, int|string|null $websiteId = null): string
    {
        return $this->getConfigValue(self::XML_PATH_SECTION_POINTS, $field, $websiteId);
    }

    /**
     * Retrieve config value from Notification section.
     */
    public function getNotificationConfig(string $field, int|string|null $websiteId = null): string
    {
        return $this->getConfigValue(self::XML_PATH_SECTION_NOTIFICATIONS, $field, $websiteId);
    }

    /**
     * Return array of websites expiration points config.
     *
     * @return array<int, Maho\DataObject>
     */
    public function getExpiryConfig(): array
    {
        if ($this->_expiryConfig === null) {
            $result = [];
            foreach (Mage::app()->getWebsites() as $website) {
                $websiteId = (int) $website->getId();
                $result[$websiteId] = new Maho\DataObject([
                    'expiration_days' => $this->getGeneralConfig('expiration_days', $websiteId),
                    'expiry_calculation' => $this->getGeneralConfig('expiry_calculation', $websiteId),
                    'expiry_day_before' => $this->getNotificationConfig('expiry_day_before', $websiteId),
                ]);
            }
            $this->_expiryConfig = $result;
        }

        return $this->_expiryConfig;
    }

    /**
     * Format (add + or - sign) before given points count.
     */
    public function formatPointsDelta(int|float|string $points): string
    {
        $points = (int) $points;
        $formattedPoints = (string) $points;
        if ($points > 0) {
            $formattedPoints = '+' . $points;
        } elseif ($points < 0) {
            $formattedPoints = '-' . (-1 * $points);
        }
        return $formattedPoints;
    }

    /**
     * Getter for "Learn More" landing page URL.
     */
    public function getLandingPageUrl(): string
    {
        $pageIdentifier = (string) Mage::getStoreConfig(self::XML_PATH_LANDING_PAGE);
        return Mage::getUrl('', ['_direct' => $pageIdentifier]);
    }

    /**
     * Render a reward message as X points Y money.
     */
    public function formatReward(
        int|float|string $points,
        float|int|string|null $amount = null,
        int|string|null $storeId = null,
        string $pointsFormat = '%s',
        string $amountFormat = '%s',
    ): string {
        $points = sprintf($pointsFormat, $points);
        if ($amount !== null && $this->getHasRates()) {
            $formattedAmount = $this->formatAmount($amount, true, $storeId);
            if ($formattedAmount !== null) {
                $amount = sprintf($amountFormat, $formattedAmount);
                return $this->__('%s Reward points (%s)', $points, $amount);
            }
        }
        return $this->__('%s Reward points', $points);
    }

    /**
     * Format an amount as currency or rounded value.
     */
    public function formatAmount(
        float|int|string|null $amount,
        bool $asCurrency = true,
        int|string|null $storeId = null,
    ): ?string {
        if ($amount === null) {
            return null;
        }
        if ($asCurrency) {
            return (string) Mage::app()->getStore($storeId)->convertPrice((float) $amount, true, false);
        }
        return sprintf('%.2F', (float) $amount);
    }

    /**
     * Format points to currency rate.
     */
    public function formatRateToCurrency(
        int|string $points,
        float|int|string $amount,
        ?string $currencyCode = null,
    ): string {
        return $this->_formatRate('%1$s points = %2$s', $points, $amount, $currencyCode);
    }

    /**
     * Format currency to points rate.
     */
    public function formatRateToPoints(
        int|string $points,
        float|int|string $amount,
        ?string $currencyCode = null,
    ): string {
        return $this->_formatRate('%2$s = %1$s points', $points, $amount, $currencyCode);
    }

    /**
     * Format rate according to format.
     */
    protected function _formatRate(
        string $format,
        int|string $points,
        float|int|string $amount,
        ?string $currencyCode,
    ): string {
        $points = (int) $points;
        if (!$currencyCode) {
            $amountFormatted = sprintf('%.2F', (float) $amount);
        } else {
            $amountFormatted = Mage::app()->getLocale()->formatCurrency((float) $amount, $currencyCode);
        }
        return sprintf($format, $points, $amountFormatted);
    }

    /**
     * Loading history collection data and setting up rate to currency array.
     *
     * @return array<int, array<int, Enterprise_Reward_Model_Reward_Rate>>
     */
    protected function _loadRatesArray(): array
    {
        $ratesArray = [];
        $rateModel = Mage::getModel('enterprise_reward/reward_rate');
        if (!$rateModel instanceof Enterprise_Reward_Model_Reward_Rate) {
            return $ratesArray;
        }
        $collection = $rateModel->getCollection();
        if (!$collection instanceof Enterprise_Reward_Model_Resource_Reward_Rate_Collection) {
            return $ratesArray;
        }
        $collection->addFieldToFilter(
            'direction',
            Enterprise_Reward_Model_Reward_Rate::RATE_EXCHANGE_DIRECTION_TO_CURRENCY,
        );
        foreach ($collection as $rate) {
            if (!$rate instanceof Enterprise_Reward_Model_Reward_Rate) {
                continue;
            }
            $ratesArray[(int) $rate->getCustomerGroupId()][(int) $rate->getWebsiteId()] = $rate;
        }
        return $ratesArray;
    }

    /**
     * Fetch rate for given website_id and group_id from index_array.
     */
    public function getRateFromRatesArray(int $points, int $websiteId, int $customerGroupId): ?float
    {
        if (!$this->_ratesArray) {
            $this->_ratesArray = $this->_loadRatesArray();
        }
        $rate = null;
        if (isset($this->_ratesArray[$customerGroupId])) {
            if (isset($this->_ratesArray[$customerGroupId][$websiteId])) {
                $rate = $this->_ratesArray[$customerGroupId][$websiteId];
            } elseif (isset($this->_ratesArray[$customerGroupId][0])) {
                $rate = $this->_ratesArray[$customerGroupId][0];
            }
        } elseif (isset($this->_ratesArray[0])) {
            if (isset($this->_ratesArray[0][$websiteId])) {
                $rate = $this->_ratesArray[0][$websiteId];
            } elseif (isset($this->_ratesArray[0][0])) {
                $rate = $this->_ratesArray[0][0];
            }
        }
        if ($rate !== null) {
            return $rate->calculateToCurrency($points);
        }
        return null;
    }

    /**
     * Check if automatically refund is enabled.
     */
    public function isAutoRefundEnabled(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_AUTO_REFUND);
    }
}
