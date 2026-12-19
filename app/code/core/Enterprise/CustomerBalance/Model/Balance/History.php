<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance history model
 */
class Enterprise_CustomerBalance_Model_Balance_History extends Mage_Core_Model_Abstract
{
    public const int ACTION_UPDATED  = 1;
    public const int ACTION_CREATED  = 2;
    public const int ACTION_USED     = 3;
    public const int ACTION_REFUNDED = 4;
    public const int ACTION_REVERTED = 5;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_customerbalance/balance_history');
    }

    #[\Override]
    public function getResource(): Enterprise_CustomerBalance_Model_Resource_Balance_History
    {
        $resource = parent::getResource();
        if (!$resource instanceof Enterprise_CustomerBalance_Model_Resource_Balance_History) {
            throw new Mage_Core_Exception('Customer balance history resource model is unavailable.');
        }
        return $resource;
    }

    public function getBalanceId(): ?int
    {
        $value = $this->getData('balance_id');
        return $value === null ? null : (int) $value;
    }

    public function setBalanceId(int|string|null $value): static
    {
        return $this->setData('balance_id', $value === null ? null : (int) $value);
    }

    public function getUpdatedAt(): ?string
    {
        $value = $this->getData('updated_at');
        return $value === null ? null : (string) $value;
    }

    public function getAction(): ?int
    {
        $value = $this->getData('action');
        return $value === null ? null : (int) $value;
    }

    public function setAction(?int $value): static
    {
        return $this->setData('action', $value);
    }

    public function getBalanceAmount(): float
    {
        return (float) ($this->getData('balance_amount') ?? 0);
    }

    public function setBalanceAmount(float|int|string|null $value): static
    {
        return $this->setData('balance_amount', $value === null ? null : (float) $value);
    }

    public function getBalanceDelta(): float
    {
        return (float) ($this->getData('balance_delta') ?? 0);
    }

    public function setBalanceDelta(float|int|string|null $value): static
    {
        return $this->setData('balance_delta', $value === null ? null : (float) $value);
    }

    public function getAdditionalInfo(): ?string
    {
        $value = $this->getData('additional_info');
        return $value === null ? null : (string) $value;
    }

    public function setAdditionalInfo(?string $value): static
    {
        return $this->setData('additional_info', $value);
    }

    public function getIsCustomerNotified(): ?int
    {
        $value = $this->getData('is_customer_notified');
        return $value === null ? null : (int) $value;
    }

    public function setIsCustomerNotified(bool|int|null $value): static
    {
        return $this->setData('is_customer_notified', $value === null ? null : (int) (bool) $value);
    }

    public function getBalanceModel(): ?Enterprise_CustomerBalance_Model_Balance
    {
        $value = $this->getData('balance_model');
        return $value instanceof Enterprise_CustomerBalance_Model_Balance ? $value : null;
    }

    public function setBalanceModel(Enterprise_CustomerBalance_Model_Balance $value): static
    {
        return $this->setData('balance_model', $value);
    }

    /**
     * Available action names.
     *
     * @return array<int, string>
     */
    public function getActionNamesArray(): array
    {
        return [
            self::ACTION_CREATED  => Mage::helper('enterprise_customerbalance')->__('Created'),
            self::ACTION_UPDATED  => Mage::helper('enterprise_customerbalance')->__('Updated'),
            self::ACTION_USED     => Mage::helper('enterprise_customerbalance')->__('Used'),
            self::ACTION_REFUNDED => Mage::helper('enterprise_customerbalance')->__('Refunded'),
            self::ACTION_REVERTED => Mage::helper('enterprise_customerbalance')->__('Reverted'),
        ];
    }

    #[\Override]
    protected function _beforeSave(): static
    {
        $balance = $this->getBalanceModel();
        if (!$balance instanceof Enterprise_CustomerBalance_Model_Balance || !$balance->getId()) {
            Mage::throwException(
                Mage::helper('enterprise_customerbalance')->__(
                    'Balance history cannot be saved without existing balance.',
                ),
            );
        }

        $this->addData([
            'balance_id'     => $balance->getId(),
            'updated_at'     => Mage::app()->getLocale()->formatDateForDb('now'),
            'balance_amount' => $balance->getAmount(),
            'balance_delta'  => $balance->getAmountDelta(),
        ]);

        switch ((int) $balance->getHistoryAction()) {
            case self::ACTION_CREATED:
            case self::ACTION_UPDATED:
                if (!$balance->getUpdatedActionAdditionalInfo()) {
                    $user = Mage::getSingleton('admin/session')->getUser();
                    if ($user instanceof Mage_Admin_Model_User && $user->getUsername()) {
                        $comment = trim((string) $balance->getComment());
                        if ($comment === '') {
                            $this->setAdditionalInfo(
                                (string) Mage::helper('enterprise_customerbalance')->__(
                                    'By admin: %s.',
                                    $user->getUsername(),
                                ),
                            );
                        } else {
                            $this->setAdditionalInfo(
                                (string) Mage::helper('enterprise_customerbalance')->__(
                                    'By admin: %1$s. (%2$s)',
                                    $user->getUsername(),
                                    $comment,
                                ),
                            );
                        }
                    }
                } else {
                    $this->setAdditionalInfo($balance->getUpdatedActionAdditionalInfo());
                }
                break;
            case self::ACTION_USED:
                $order = $this->_requireBalanceOrder($balance);
                $this->setAdditionalInfo(
                    (string) Mage::helper('enterprise_customerbalance')->__('Order #%s', $order->getIncrementId()),
                );
                break;
            case self::ACTION_REFUNDED:
                $order = $this->_requireBalanceOrder($balance);
                $creditMemo = $balance->getCreditMemo();
                if (!$creditMemo instanceof Mage_Sales_Model_Order_Creditmemo || !$creditMemo->getIncrementId()) {
                    Mage::throwException(
                        Mage::helper('enterprise_customerbalance')->__('There is no creditmemo set to balance model.'),
                    );
                }
                $this->setAdditionalInfo(
                    (string) Mage::helper('enterprise_customerbalance')->__(
                        'Order #%s, creditmemo #%s',
                        $order->getIncrementId(),
                        $creditMemo->getIncrementId(),
                    ),
                );
                break;
            case self::ACTION_REVERTED:
                $order = $this->_requireBalanceOrder($balance);
                $this->setAdditionalInfo(
                    (string) Mage::helper('enterprise_customerbalance')->__('Order #%s', $order->getIncrementId()),
                );
                break;
            default:
                Mage::throwException(
                    Mage::helper('enterprise_customerbalance')->__('Unknown balance history action code'),
                );
        }
        $this->setAction((int) $balance->getHistoryAction());

        return parent::_beforeSave();
    }

    #[\Override]
    protected function _afterSave(): static
    {
        parent::_afterSave();

        // attempt to send email
        $this->setIsCustomerNotified(false);
        $balance = $this->getBalanceModel();
        if ($balance && $balance->getNotifyByEmail()) {
            $storeId = (int) $balance->getStoreId();
            $email = Mage::getModel('core/email_template');
            if (!$email instanceof Mage_Core_Model_Email_Template) {
                return $this;
            }
            $email->setDesignConfig(['store' => $storeId]);
            $customer = $balance->getCustomer();
            if (!$customer instanceof Mage_Customer_Model_Customer) {
                return $this;
            }
            $website = Mage::app()->getWebsite($balance->getWebsiteId());
            $currency = $website instanceof Mage_Core_Model_Website ? $website->getBaseCurrency() : null;
            $balanceValue = $currency instanceof Mage_Directory_Model_Currency
                ? $currency->format($balance->getAmount(), [], false)
                : Mage::app()->getStore()->formatPrice($balance->getAmount(), false);

            $email->sendTransactional(
                (string) Mage::getStoreConfig('customer/enterprise_customerbalance/email_template', $storeId),
                (string) Mage::getStoreConfig('customer/enterprise_customerbalance/email_identity', $storeId),
                (string) $customer->getEmail(),
                (string) $customer->getName(),
                [
                    'balance' => $balanceValue,
                    'name'    => (string) $customer->getName(),
                ],
                $storeId,
            );
            if ($email->getSentSuccess()) {
                $this->getResource()->markAsSent((int) $this->getId());
                $this->setIsCustomerNotified(true);
            }
        }

        return $this;
    }

    protected function _requireBalanceOrder(Enterprise_CustomerBalance_Model_Balance $balance): Mage_Sales_Model_Order
    {
        $order = $balance->getOrder();
        if (!$order instanceof Mage_Sales_Model_Order || !$order->getIncrementId()) {
            Mage::throwException(
                Mage::helper('enterprise_customerbalance')->__('There is no order set to balance model.'),
            );
        }
        return $order;
    }

    /**
     * Retrieve history data items as array.
     *
     * @return list<array<string, mixed>>
     */
    public function getHistoryData(int|string $customerId, int|string|null $websiteId = null): array
    {
        $result = [];
        $collection = $this->getCollection();
        if (!$collection instanceof Enterprise_CustomerBalance_Model_Resource_Balance_History_Collection) {
            return $result;
        }
        $collection->loadHistoryData($customerId, $websiteId);
        foreach ($collection as $historyItem) {
            $result[] = $historyItem->getData();
        }
        return $result;
    }
}
