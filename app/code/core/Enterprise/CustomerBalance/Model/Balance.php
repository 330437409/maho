<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance model
 */
class Enterprise_CustomerBalance_Model_Balance extends Mage_Core_Model_Abstract
{
    #[\Override]
    protected string $_eventPrefix = 'customer_balance';
    #[\Override]
    protected string $_eventObject = 'balance';

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_customerbalance/balance');
    }

    #[\Override]
    public function getResource(): Enterprise_CustomerBalance_Model_Resource_Balance
    {
        $resource = parent::getResource();
        if (!$resource instanceof Enterprise_CustomerBalance_Model_Resource_Balance) {
            throw new Mage_Core_Exception('Customer balance resource model is unavailable.');
        }
        return $resource;
    }

    /**
     * @deprecated after 1.3.2.3
     */
    public function shouldCustomerHaveOneBalance(Mage_Customer_Model_Customer $customer): bool
    {
        return false;
    }

    public function getCustomerId(): ?int
    {
        $value = $this->getData('customer_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setCustomerId(int|string|null $value): static
    {
        return $this->setData('customer_id', $value === null || $value === '' ? null : (int) $value);
    }

    public function getWebsiteId(): ?int
    {
        $value = $this->getData('website_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setWebsiteId(int|string|null $value): static
    {
        return $this->setData('website_id', $value === null || $value === '' ? null : (int) $value);
    }

    public function hasWebsiteId(): bool
    {
        return $this->getData('website_id') !== null;
    }

    public function getAmount(): float
    {
        return (float) ($this->getData('amount') ?? 0);
    }

    public function setAmount(float|int|string|null $value): static
    {
        return $this->setData('amount', $value === null ? null : (float) $value);
    }

    public function getAmountDelta(): float
    {
        return (float) ($this->getData('amount_delta') ?? 0);
    }

    public function setAmountDelta(float|int|string|null $value): static
    {
        return $this->setData('amount_delta', $value === null ? null : (float) $value);
    }

    public function hasAmountDelta(): bool
    {
        return $this->getData('amount_delta') !== null;
    }

    public function getBaseCurrencyCode(): ?string
    {
        $value = $this->getData('base_currency_code');
        return $value === null ? null : (string) $value;
    }

    public function setBaseCurrencyCode(?string $value): static
    {
        return $this->setData('base_currency_code', $value);
    }

    public function getNotifyByEmail(): bool
    {
        return (bool) $this->getData('notify_by_email');
    }

    public function getStoreId(): ?int
    {
        $value = $this->getData('store_id');
        return $value === null || $value === '' ? null : (int) $value;
    }

    public function setStoreId(int|string|null $value): static
    {
        return $this->setData('store_id', $value === null || $value === '' ? null : (int) $value);
    }

    public function hasStoreId(): bool
    {
        return $this->getData('store_id') !== null;
    }

    public function getComment(): ?string
    {
        $value = $this->getData('comment');
        return $value === null ? null : (string) $value;
    }

    public function setComment(?string $value): static
    {
        return $this->setData('comment', $value);
    }

    public function getHistoryAction(): ?int
    {
        $value = $this->getData('history_action');
        return $value === null ? null : (int) $value;
    }

    public function setHistoryAction(?int $value): static
    {
        return $this->setData('history_action', $value);
    }

    public function hasHistoryAction(): bool
    {
        return $this->getData('history_action') !== null;
    }

    public function getUpdatedActionAdditionalInfo(): ?string
    {
        $value = $this->getData('updated_action_additional_info');
        return $value === null ? null : (string) $value;
    }

    public function setUpdatedActionAdditionalInfo(?string $value): static
    {
        return $this->setData('updated_action_additional_info', $value);
    }

    public function getCustomer(): ?Mage_Customer_Model_Customer
    {
        $value = $this->getData('customer');
        return $value instanceof Mage_Customer_Model_Customer ? $value : null;
    }

    public function setCustomer(?Mage_Customer_Model_Customer $value): static
    {
        return $this->setData('customer', $value);
    }

    public function getOrder(): ?Mage_Sales_Model_Order
    {
        $value = $this->getData('order');
        return $value instanceof Mage_Sales_Model_Order ? $value : null;
    }

    public function setOrder(?Mage_Sales_Model_Order $value): static
    {
        return $this->setData('order', $value);
    }

    public function getCreditMemo(): ?Mage_Sales_Model_Order_Creditmemo
    {
        $value = $this->getData('credit_memo');
        return $value instanceof Mage_Sales_Model_Order_Creditmemo ? $value : null;
    }

    public function setCreditMemo(?Mage_Sales_Model_Order_Creditmemo $value): static
    {
        return $this->setData('credit_memo', $value);
    }

    /**
     * Load balance by customer.
     *
     * @throws Mage_Core_Exception
     */
    public function loadByCustomer(): static
    {
        $this->_ensureCustomer();
        if ($this->hasWebsiteId()) {
            $websiteId = (int) $this->getWebsiteId();
        } else {
            if (Mage::app()->getStore()->isAdmin()) {
                Mage::throwException(Mage::helper('enterprise_customerbalance')->__('Website ID must be set.'));
            }
            $websiteId = (int) Mage::app()->getStore()->getWebsiteId();
        }
        $this->getResource()->loadByCustomerAndWebsiteIds($this, (int) $this->getCustomerId(), $websiteId);
        return $this;
    }

    /**
     * Specify whether an email notification should be sent.
     *
     * @throws Mage_Core_Exception
     */
    public function setNotifyByEmail(bool $shouldNotify, int|string|null $storeId = null): static
    {
        $this->setData('notify_by_email', $shouldNotify);
        if ($shouldNotify) {
            if ($storeId === null || $storeId === '') {
                Mage::throwException(Mage::helper('enterprise_customerbalance')->__('Please set store ID as well.'));
            }
            $this->setStoreId($storeId);
        }
        return $this;
    }

    #[\Override]
    protected function _beforeSave(): static
    {
        $this->_ensureCustomer();

        // make sure appropriate website was set. Admin website is disallowed
        if (!$this->getWebsiteId()) {
            Mage::throwException(Mage::helper('enterprise_customerbalance')->__('Website ID must be set.'));
        }

        // check history action
        if (!$this->getId()) {
            $this->loadByCustomer();
            $loadedId = $this->getData('balance_id');
            if (!$loadedId) {
                $this->setHistoryAction(Enterprise_CustomerBalance_Model_Balance_History::ACTION_CREATED);
            }
        }
        if (!$this->hasHistoryAction()) {
            $this->setHistoryAction(Enterprise_CustomerBalance_Model_Balance_History::ACTION_UPDATED);
        }

        // check balance delta and email notification settings
        $delta = $this->_prepareAmountDelta();
        if ($delta == 0) {
            $this->setNotifyByEmail(false);
        }
        if ($this->getNotifyByEmail() && !$this->hasStoreId()) {
            Mage::throwException(
                Mage::helper('enterprise_customerbalance')->__(
                    'In order to send email notification, the Store ID must be set.',
                ),
            );
        }

        return parent::_beforeSave();
    }

    #[\Override]
    protected function _afterSave(): static
    {
        parent::_afterSave();

        // save history action
        if (abs($this->getAmountDelta())) {
            $history = Mage::getModel('enterprise_customerbalance/balance_history');
            if ($history instanceof Enterprise_CustomerBalance_Model_Balance_History) {
                $history->setBalanceModel($this)->save();
            }
        }

        return $this;
    }

    /**
     * Make sure proper customer information is set. Load customer if required.
     *
     * @throws Mage_Core_Exception
     */
    protected function _ensureCustomer(): Mage_Customer_Model_Customer
    {
        $customer = $this->getCustomer();
        if ($customer && $customer->getId()) {
            $this->setCustomerId((int) $customer->getId());
        }
        $customerId = $this->getCustomerId();
        if (!$customerId) {
            Mage::throwException(Mage::helper('enterprise_customerbalance')->__('Customer ID must be specified.'));
        }
        if (!$customer) {
            $loaded = Mage::getModel('customer/customer');
            if (!$loaded instanceof Mage_Customer_Model_Customer) {
                Mage::throwException(
                    Mage::helper('enterprise_customerbalance')->__('Customer is not set or does not exist.'),
                );
            }
            $loaded->load($customerId);
            $this->setCustomer($loaded);
            $customer = $loaded;
        }
        if (!$customer->getId()) {
            Mage::throwException(
                Mage::helper('enterprise_customerbalance')->__('Customer is not set or does not exist.'),
            );
        }
        return $customer;
    }

    /**
     * Validate and adjust the amount change.
     */
    protected function _prepareAmountDelta(): float
    {
        $result = 0.0;
        if ($this->hasAmountDelta()) {
            $result = $this->getAmountDelta();
            if ($this->getId()) {
                if ($result < 0 && ($this->getAmount() + $result) < 0) {
                    $result = -1 * $this->getAmount();
                }
            } elseif ($result <= 0) {
                $result = 0.0;
            }
        }
        $this->setAmountDelta($result);
        if (!$this->getId()) {
            $this->setAmount($result);
        } else {
            $this->setAmount($this->getAmount() + $result);
        }
        return $result;
    }

    /**
     * Check whether the balance completely covers the specified quote.
     */
    public function isFullAmountCovered(Mage_Sales_Model_Quote $quote, bool $isEstimation = false): bool
    {
        if (!$isEstimation && !$quote->getUseCustomerBalance()) {
            return false;
        }
        return $this->getAmount()
            >= ((float) $quote->getBaseGrandTotal() + (float) $quote->getBaseCustomerBalAmountUsed());
    }

    /**
     * @deprecated after 1.3.2.3
     */
    public function isFulAmountCovered(Mage_Sales_Model_Quote $quote): bool
    {
        return $this->isFullAmountCovered($quote);
    }

    /**
     * Update customers balance currency code per website id.
     */
    public function setCustomersBalanceCurrencyTo(int $websiteId, string $currencyCode): static
    {
        $this->getResource()->setCustomersBalanceCurrencyTo($websiteId, $currencyCode);
        return $this;
    }

    /**
     * Delete customer orphan balances.
     */
    public function deleteBalancesByCustomerId(int $customerId): static
    {
        $this->getResource()->deleteBalancesByCustomerId($customerId);
        return $this;
    }

    /**
     * Get customer orphan balances count.
     */
    public function getOrphanBalancesCount(int $customerId): int
    {
        return $this->getResource()->getOrphanBalancesCount($customerId);
    }

    /**
     * Public version of afterLoad.
     */
    #[\Override]
    public function afterLoad(): static
    {
        return $this->_afterLoad();
    }
}
