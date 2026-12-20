<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward model
 */
class Enterprise_Reward_Model_Reward extends Mage_Core_Model_Abstract
{
    public const string XML_PATH_BALANCE_UPDATE_TEMPLATE = 'enterprise_reward/notification/balance_update_template';
    public const string XML_PATH_BALANCE_WARNING_TEMPLATE = 'enterprise_reward/notification/expiry_warning_template';
    public const string XML_PATH_EMAIL_IDENTITY = 'enterprise_reward/notification/email_sender';
    public const string XML_PATH_MIN_POINTS_BALANCE = 'enterprise_reward/general/min_points_balance';

    public const int REWARD_ACTION_ADMIN = 0;
    public const int REWARD_ACTION_ORDER = 1;
    public const int REWARD_ACTION_REGISTER = 2;
    public const int REWARD_ACTION_NEWSLETTER = 3;
    public const int REWARD_ACTION_INVITATION_CUSTOMER = 4;
    public const int REWARD_ACTION_INVITATION_ORDER = 5;
    public const int REWARD_ACTION_REVIEW = 6;
    public const int REWARD_ACTION_TAG = 7;
    public const int REWARD_ACTION_ORDER_EXTRA = 8;
    public const int REWARD_ACTION_CREDITMEMO = 9;
    public const int REWARD_ACTION_SALESRULE = 10;
    public const int REWARD_ACTION_REVERT = 11;
    public const int REWARD_ACTION_CREDITMEMO_VOID = 12;

    protected bool $_modelLoadedByCustomer = false;

    /**
     * @var array<int, string>
     */
    protected static array $_actionModelClasses = [];

    /**
     * @var array<int, Enterprise_Reward_Model_Reward_Rate>
     */
    protected array $_rates = [];

    /**
     * Identifies that reward balance was updated or not.
     */
    protected bool $_rewardPointsUpdated = false;

    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->_init('enterprise_reward/reward');
        self::$_actionModelClasses = self::$_actionModelClasses + [
            self::REWARD_ACTION_ADMIN => 'enterprise_reward/action_admin',
            self::REWARD_ACTION_ORDER => 'enterprise_reward/action_order',
            self::REWARD_ACTION_REGISTER => 'enterprise_reward/action_register',
            self::REWARD_ACTION_NEWSLETTER => 'enterprise_reward/action_newsletter',
            self::REWARD_ACTION_INVITATION_CUSTOMER => 'enterprise_reward/action_invitationCustomer',
            self::REWARD_ACTION_INVITATION_ORDER => 'enterprise_reward/action_invitationOrder',
            self::REWARD_ACTION_REVIEW => 'enterprise_reward/action_review',
            self::REWARD_ACTION_TAG => 'enterprise_reward/action_tag',
            self::REWARD_ACTION_ORDER_EXTRA => 'enterprise_reward/action_orderExtra',
            self::REWARD_ACTION_CREDITMEMO => 'enterprise_reward/action_creditmemo',
            self::REWARD_ACTION_SALESRULE => 'enterprise_reward/action_salesrule',
            self::REWARD_ACTION_REVERT => 'enterprise_reward/action_orderRevert',
            self::REWARD_ACTION_CREDITMEMO_VOID => 'enterprise_reward/action_creditmemoVoid',
        ];
    }

    #[\Override]
    public function getResource(): Enterprise_Reward_Model_Resource_Reward
    {
        $resource = parent::getResource();
        if (!$resource instanceof Enterprise_Reward_Model_Resource_Reward) {
            throw new Mage_Core_Exception('Reward resource model is unavailable.');
        }
        return $resource;
    }

    public function getRewardId(): ?int
    {
        $value = $this->_getData('reward_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function getCustomerId(): ?int
    {
        $value = $this->_getData('customer_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setCustomerId(int|string|null $value): static
    {
        return $this->setData('customer_id', $value === null || $value === '' ? null : (int) $value);
    }

    public function getWebsiteId(): ?int
    {
        if (!$this->_getData('website_id') && ($store = $this->getStore())) {
            $this->setData('website_id', $store->getWebsiteId());
        }
        $value = $this->_getData('website_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setWebsiteId(int|string|null $value): static
    {
        return $this->setData('website_id', $value === null || $value === '' ? null : (int) $value);
    }

    public function getPointsBalance(): int
    {
        return (int) ($this->_getData('points_balance') ?? 0);
    }

    public function setPointsBalance(int|float|string|null $value): static
    {
        return $this->setData('points_balance', (int) ($value ?? 0));
    }

    public function hasPointsDelta(): bool
    {
        return $this->hasData('points_delta');
    }

    public function getPointsDelta(): ?int
    {
        if ($this->_getData('points_delta') === null) {
            $this->_preparePointsDelta();
        }
        $value = $this->_getData('points_delta');
        return $value === null ? null : (int) $value;
    }

    public function setPointsDelta(int|float|string|null $value): static
    {
        return $this->setData('points_delta', $value === null ? null : (int) $value);
    }

    public function getCustomerGroupId(): int
    {
        $customer = $this->getCustomer();
        if (!$this->_getData('customer_group_id') && $customer) {
            $this->setData('customer_group_id', $customer->getGroupId());
        }
        return (int) ($this->_getData('customer_group_id') ?? 0);
    }

    public function setCustomerGroupId(int|string|null $value): static
    {
        return $this->setData('customer_group_id', $value === null || $value === '' ? null : (int) $value);
    }

    public function getAction(): ?int
    {
        $value = $this->_getData('action');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setAction(int|string|null $value): static
    {
        return $this->setData('action', $value === null || $value === '' ? null : (int) $value);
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

    public function getCroppedPoints(): int
    {
        return (int) ($this->_getData('cropped_points') ?? 0);
    }

    public function getIsCappedReward(): bool
    {
        return (bool) $this->_getData('is_capped_reward');
    }

    public function setStore(Mage_Core_Model_Store|int|string|null $store): static
    {
        return $this->setData('store', $store);
    }

    public function getCurrencyAmount(): float
    {
        if ($this->_getData('currency_amount') === null) {
            $this->_prepareCurrencyAmount();
        }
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

    public function getWebsiteCurrencyCode(): string
    {
        if (!$this->_getData('website_currency_code')) {
            $website = Mage::app()->getWebsite($this->getWebsiteId());
            $code = $website instanceof Mage_Core_Model_Website ? $website->getBaseCurrencyCode() : '';
            $this->setData('website_currency_code', $code);
        }
        return (string) $this->_getData('website_currency_code');
    }

    /**
     * Return formatted currency amount in website currency.
     */
    public function getFormatedCurrencyAmount(): string
    {
        return Mage::app()->getLocale()->formatCurrency($this->getCurrencyAmount(), $this->getWebsiteCurrencyCode());
    }

    /**
     * Set action id and action model class.
     */
    public static function setActionModelClass(int $actionId, string $actionModelClass): void
    {
        self::$_actionModelClasses[$actionId] = $actionModelClass;
    }

    #[\Override]
    protected function _beforeSave(): static
    {
        $this->loadByCustomer()
            ->_preparePointsDelta()
            ->_preparePointsBalance();
        return parent::_beforeSave();
    }

    #[\Override]
    protected function _afterSave(): static
    {
        if ((int) $this->getPointsDelta() !== 0 || $this->getIsCappedReward()) {
            $this->_prepareCurrencyAmount();
            $this->getHistory()
                ->prepareFromReward()
                ->save();
            $this->sendBalanceUpdateNotification();
        }
        return parent::_afterSave();
    }

    /**
     * Return instance of action wrapper.
     */
    public function getActionInstance(
        int|string|null $action,
        bool $isFactoryName = false,
    ): ?Enterprise_Reward_Model_Action_Abstract {
        if ($action === null || $action === '') {
            return null;
        }
        if ($isFactoryName) {
            $found = array_search($action, self::$_actionModelClasses, true);
            if ($found === false) {
                return null;
            }
            $action = $found;
        }
        $registered = Mage::registry('_reward_actions' . $action);
        $instance = $registered instanceof Enterprise_Reward_Model_Action_Abstract ? $registered : null;
        if ($instance === null && array_key_exists((int) $action, self::$_actionModelClasses)) {
            $model = Mage::getModel(self::$_actionModelClasses[(int) $action]);
            if (!$model instanceof Enterprise_Reward_Model_Action_Abstract) {
                return null;
            }
            $instance = $model;
            $instance->setAction((int) $action);
            $instance->setReward($this);
            Mage::register('_reward_actions' . $action, $instance);
        }
        if ($instance === null) {
            return null;
        }
        $instance->setHistory($this->getHistory());
        $actionEntity = $this->getData('action_entity');
        if ($actionEntity instanceof Maho\DataObject) {
            $instance->setEntity($actionEntity);
        }
        return $instance;
    }

    /**
     * Check if reward points can be updated.
     */
    public function canUpdateRewardPoints(): bool
    {
        $action = $this->getActionInstance($this->getAction());
        return $action !== null && $action->canAddRewardPoints();
    }

    public function getRewardPointsUpdated(): bool
    {
        return $this->_rewardPointsUpdated;
    }

    /**
     * Save reward points.
     */
    public function updateRewardPoints(): static
    {
        $this->_rewardPointsUpdated = false;
        if ($this->canUpdateRewardPoints()) {
            try {
                $this->save();
                $this->_rewardPointsUpdated = true;
            } catch (Throwable $e) {
                $this->_rewardPointsUpdated = false;
                throw $e;
            }
        }
        return $this;
    }

    public function setCustomer(Mage_Customer_Model_Customer $customer): static
    {
        $this->setData('customer_id', $customer->getId());
        $this->setData('customer_group_id', $customer->getGroupId());
        $this->setData('customer', $customer);
        return $this;
    }

    public function getCustomer(): ?Mage_Customer_Model_Customer
    {
        $customer = $this->_getData('customer');
        if (!$customer instanceof Mage_Customer_Model_Customer && $this->getCustomerId()) {
            $loaded = Mage::getModel('customer/customer');
            if ($loaded instanceof Mage_Customer_Model_Customer) {
                $loaded->load($this->getCustomerId());
                $this->setCustomer($loaded);
                $customer = $loaded;
            }
        }
        return $customer instanceof Mage_Customer_Model_Customer ? $customer : null;
    }

    /**
     * Getter for store (for emails etc).
     */
    public function getStore(): ?Mage_Core_Model_Store
    {
        $store = null;
        if ($this->hasData('store') || $this->hasData('store_id')) {
            $store = $this->getDataSetDefault('store', $this->_getData('store_id'));
        } else {
            $customer = $this->getCustomer();
            if ($customer && $customer->getStoreId()) {
                $store = $customer->getStore();
                $this->setData('store', $store);
            }
        }
        if ($store instanceof Mage_Core_Model_Store) {
            return $store;
        }
        if ($store !== null && (is_int($store) || is_string($store) || is_bool($store))) {
            return Mage::app()->getStore($store);
        }
        return null;
    }

    public function getHistory(): Enterprise_Reward_Model_Reward_History
    {
        $history = $this->_getData('history');
        if (!$history instanceof Enterprise_Reward_Model_Reward_History) {
            $model = Mage::getModel('enterprise_reward/reward_history');
            if (!$model instanceof Enterprise_Reward_Model_Reward_History) {
                throw new Mage_Core_Exception('Reward history model is unavailable.');
            }
            $history = $model;
            $this->setData('history', $history);
            $history->setReward($this);
        }
        return $history;
    }

    /**
     * Initialize and fetch rate by given direction.
     */
    protected function _getRateByDirection(int $direction): Enterprise_Reward_Model_Reward_Rate
    {
        if (!isset($this->_rates[$direction])) {
            $model = Mage::getModel('enterprise_reward/reward_rate');
            if (!$model instanceof Enterprise_Reward_Model_Reward_Rate) {
                throw new Mage_Core_Exception('Reward rate model is unavailable.');
            }
            $this->_rates[$direction] = $model->fetch(
                $this->getCustomerGroupId(),
                (int) $this->getWebsiteId(),
                $direction,
            );
        }
        return $this->_rates[$direction];
    }

    public function getRate(): Enterprise_Reward_Model_Reward_Rate
    {
        return $this->_getRateByDirection($this->getRateDirectionByAction());
    }

    public function getRateToCurrency(): Enterprise_Reward_Model_Reward_Rate
    {
        return $this->_getRateByDirection(Enterprise_Reward_Model_Reward_Rate::RATE_EXCHANGE_DIRECTION_TO_CURRENCY);
    }

    public function getRateToPoints(): Enterprise_Reward_Model_Reward_Rate
    {
        return $this->_getRateByDirection(Enterprise_Reward_Model_Reward_Rate::RATE_EXCHANGE_DIRECTION_TO_POINTS);
    }

    public function getRateDirectionByAction(): int
    {
        return $this->getAction() === self::REWARD_ACTION_ORDER_EXTRA
            ? Enterprise_Reward_Model_Reward_Rate::RATE_EXCHANGE_DIRECTION_TO_POINTS
            : Enterprise_Reward_Model_Reward_Rate::RATE_EXCHANGE_DIRECTION_TO_CURRENCY;
    }

    /**
     * Load by customer and website.
     */
    public function loadByCustomer(): static
    {
        if (!$this->_modelLoadedByCustomer && $this->getCustomerId() && $this->getWebsiteId()) {
            $this->getResource()->loadByCustomerId(
                $this,
                (int) $this->getCustomerId(),
                (int) $this->getWebsiteId(),
            );
            $this->_modelLoadedByCustomer = true;
        }
        return $this;
    }

    /**
     * Estimate available points reward for specified action.
     */
    public function estimateRewardPoints(Enterprise_Reward_Model_Action_Abstract $action): int
    {
        $websiteId = (int) $this->getWebsiteId();
        $uncappedPoints = (int) $action->getPoints($websiteId);
        $max = (int) Mage::helper('enterprise_reward')->getGeneralConfig('max_points_balance', $websiteId);
        if ($max > 0) {
            return min(max($max - $this->getPointsBalance(), 0), $uncappedPoints);
        }
        return $uncappedPoints;
    }

    /**
     * Estimate available monetary reward for specified action.
     */
    public function estimateRewardAmount(Enterprise_Reward_Model_Action_Abstract $action): ?float
    {
        if (!$this->getCustomerId()) {
            return null;
        }
        $rate = $this->getRateToCurrency();
        if (!$rate->getId()) {
            return null;
        }
        return $rate->calculateToCurrency($this->estimateRewardPoints($action), false);
    }

    /**
     * Prepare points delta, get points delta from config by action.
     */
    protected function _preparePointsDelta(): static
    {
        $delta = 0;
        $action = $this->getActionInstance($this->getAction());
        if ($action !== null) {
            $delta = $action->getPoints((int) $this->getWebsiteId());
        }
        if ($delta) {
            if ($this->hasPointsDelta()) {
                $delta += (int) $this->getPointsDelta();
            }
            $this->setPointsDelta((int) $delta);
        }
        return $this;
    }

    /**
     * Prepare points balance.
     */
    protected function _preparePointsBalance(): static
    {
        $points = 0;
        if ($this->hasPointsDelta()) {
            $points = (int) $this->getPointsDelta();
        }
        $currentBalance = $this->getPointsBalance();
        $pointsBalance = $currentBalance + $points;
        $maxPointsBalance = (int) Mage::helper('enterprise_reward')
            ->getGeneralConfig('max_points_balance', $this->getWebsiteId());
        if ($maxPointsBalance !== 0 && $pointsBalance > $maxPointsBalance) {
            $pointsBalance = $maxPointsBalance;
            $pointsDelta = $maxPointsBalance - $currentBalance;
            $croppedPoints = (int) $this->getPointsDelta() - $pointsDelta;
            $this->setPointsDelta($pointsDelta)
                ->setData('is_capped_reward', true)
                ->setData('cropped_points', $croppedPoints);
        }
        $this->setPointsBalance($pointsBalance);
        return $this;
    }

    /**
     * Prepare currency amount and currency delta.
     */
    protected function _prepareCurrencyAmount(): static
    {
        $amountDelta = 0.0;
        if ($this->hasPointsDelta()) {
            $amountDelta = $this->_convertPointsToCurrency((int) $this->getPointsDelta());
        }
        $amount = $this->_convertPointsToCurrency($this->getPointsBalance());
        $this->setCurrencyDelta($amountDelta);
        $this->setCurrencyAmount($amount);
        return $this;
    }

    /**
     * Convert points to currency.
     */
    protected function _convertPointsToCurrency(int|float $points): float
    {
        return $points ? $this->getRateToCurrency()->calculateToCurrency($points) : 0.0;
    }

    /**
     * Check is enough points (currency amount) to cover given amount.
     */
    public function isEnoughPointsToCoverAmount(float|int|string $amount): bool
    {
        return (bool) ($this->getId() && $this->getCurrencyAmount() >= (float) $amount);
    }

    /**
     * Return points equivalent of given amount.
     */
    public function getPointsEquivalent(float|int|string $amount): int
    {
        if (!$amount) {
            return 0;
        }
        $rate = $this->getRateToCurrency();
        $ratePointsCount = $rate->getPoints();
        $rateCurrencyAmount = (float) $rate->getCurrencyAmount();
        $points = 0;
        if ($rateCurrencyAmount > 0) {
            $delta = (float) $amount / $rateCurrencyAmount;
            if ($delta > 0) {
                $points = (int) ($ratePointsCount * ceil($delta));
            }
        }
        return $points;
    }

    /**
     * Send balance update notification to customer if notification is enabled.
     */
    public function sendBalanceUpdateNotification(): static
    {
        $customer = $this->getCustomer();
        if (!$customer || !$customer->getRewardUpdateNotification()) {
            return $this;
        }
        $delta = (int) $this->getPointsDelta();
        if ($delta === 0) {
            return $this;
        }
        $history = $this->getHistory();
        $store = Mage::app()->getStore($this->getStore());
        $mail = Mage::getModel('core/email_template');
        if (!$mail instanceof Mage_Core_Model_Email_Template) {
            return $this;
        }
        $mail->setDesignConfig(['area' => 'frontend', 'store' => $store->getId()]);
        $templateVars = [
            'store' => $store,
            'customer' => $customer,
            'unsubscription_url' => Mage::helper('enterprise_reward/customer')
                ->getUnsubscribeUrl('update', $store->getId()),
            'points_balance' => $this->getPointsBalance(),
            'reward_amount_was' => Mage::helper('enterprise_reward')->formatAmount(
                $this->getCurrencyAmount() - $history->getCurrencyDelta(),
                true,
                $store->getStoreId(),
            ),
            'reward_amount_now' => Mage::helper('enterprise_reward')->formatAmount(
                $this->getCurrencyAmount(),
                true,
                $store->getStoreId(),
            ),
            'reward_pts_was' => $this->getPointsBalance() - $delta,
            'reward_pts_change' => $delta,
            'update_message' => $history->getMessage(),
            'update_comment' => $history->getComment(),
        ];
        $mail->sendTransactional(
            (string) $store->getConfig(self::XML_PATH_BALANCE_UPDATE_TEMPLATE),
            (string) $store->getConfig(self::XML_PATH_EMAIL_IDENTITY),
            (string) $customer->getEmail(),
            null,
            $templateVars,
            $store->getId(),
        );
        if ($mail->getSentSuccess()) {
            $this->setData('balance_update_sent', true);
        }
        return $this;
    }

    /**
     * Send low balance warning notification to customer if notification is enabled.
     */
    public function sendBalanceWarningNotification(
        Enterprise_Reward_Model_Reward_History $item,
        int $websiteId,
    ): static {
        $mail = Mage::getModel('core/email_template');
        if (!$mail instanceof Mage_Core_Model_Email_Template) {
            return $this;
        }
        $storeId = (int) $item->getStoreId();
        $mail->setDesignConfig(['area' => 'frontend', 'store' => $storeId]);
        $store = Mage::app()->getStore($storeId);
        $amount = Mage::helper('enterprise_reward')->getRateFromRatesArray(
            (int) $item->getPointsBalanceTotal(),
            $websiteId,
            (int) $item->getCustomerGroupId(),
        );
        $reward = Mage::getSingleton('enterprise_reward/reward');
        $action = $reward instanceof Enterprise_Reward_Model_Reward
            ? $reward->getActionInstance((int) $item->getAction())
            : null;
        $customerName = trim(implode(' ', array_filter([
            (string) $item->getData('customer_firstname'),
            (string) $item->getData('customer_middlename'),
            (string) $item->getData('customer_lastname'),
        ], static fn(string $part): bool => $part !== '')));
        if ($customerName === '') {
            $customerName = (string) $item->getData('customer_email');
        }
        $additionalData = $item->getAdditionalData();
        $templateVars = [
            'store' => $store,
            'customer_name' => $customerName,
            'unsubscription_url' => Mage::helper('enterprise_reward/customer')->getUnsubscribeUrl('warning'),
            'remaining_days' => $store->getConfig('enterprise_reward/notification/expiry_day_before'),
            'points_balance' => $item->getPointsBalanceTotal(),
            'points_expiring' => $item->getTotalExpired(),
            'reward_amount_now' => Mage::helper('enterprise_reward')->formatAmount($amount, true, $storeId),
            'update_message' => $action?->getHistoryMessage($additionalData) ?? '',
        ];
        $mail->sendTransactional(
            (string) $store->getConfig(self::XML_PATH_BALANCE_WARNING_TEMPLATE),
            (string) $store->getConfig(self::XML_PATH_EMAIL_IDENTITY),
            (string) $item->getCustomerEmail(),
            null,
            $templateVars,
            $store->getId(),
        );
        return $this;
    }

    /**
     * Prepare orphan points by given website id and website base currency code.
     */
    public function prepareOrphanPoints(int $websiteId, string $baseCurrencyCode): static
    {
        if ($websiteId) {
            $this->getResource()->prepareOrphanPoints($websiteId, $baseCurrencyCode);
        }
        return $this;
    }

    /**
     * Delete orphan points by given customer.
     */
    public function deleteOrphanPointsByCustomer(Mage_Customer_Model_Customer|int|null $customer = null): static
    {
        $customer ??= $this->getCustomerId() ?: $this->getCustomer();
        if ($customer instanceof Mage_Customer_Model_Customer) {
            $customer = $customer->getId();
        }
        if ($customer) {
            $this->getResource()->deleteOrphanPointsByCustomer((int) $customer);
        }
        return $this;
    }

    /**
     * Setter for entity and customer group id from order.
     */
    public function setActionEntity(Maho\DataObject $entity): static
    {
        if ($entity->getData('customer_group_id')) {
            $this->setCustomerGroupId((int) $entity->getData('customer_group_id'));
        }
        return parent::setData('action_entity', $entity);
    }

    public function getActionEntity(): ?Maho\DataObject
    {
        $entity = $this->_getData('action_entity');
        return $entity instanceof Maho\DataObject ? $entity : null;
    }
}
