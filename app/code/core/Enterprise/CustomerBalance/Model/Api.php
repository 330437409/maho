<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Store credit API
 *
 * @deprecated since 26.7 Use Maho_ApiPlatform instead.
 */
class Enterprise_CustomerBalance_Model_Api extends Mage_Api_Model_Resource_Abstract
{
    /**
     * Retrieve customer store credit balance information.
     */
    public function balance(int|string $customerId, int|string $websiteId): float
    {
        try {
            $balanceModel = Mage::getModel('enterprise_customerbalance/balance');
            if (!$balanceModel instanceof Enterprise_CustomerBalance_Model_Balance) {
                $this->_fault('data_invalid');
            }
            $balanceModel->setCustomerId((int) $customerId)
                ->setWebsiteId((int) $websiteId)
                ->loadByCustomer();
        } catch (Exception $e) {
            $this->_fault('data_invalid', $e->getMessage());
        }

        if (!$balanceModel->getId()) {
            $this->_fault('balance_not_found');
        }

        return $balanceModel->getAmount();
    }

    /**
     * Retrieve customer store credit history information.
     *
     * @return list<array<string, mixed>>
     */
    public function history(int|string $customerId, int|string|null $websiteId = null): array
    {
        try {
            $model = Mage::getModel('enterprise_customerbalance/balance_history');
            if (!$model instanceof Enterprise_CustomerBalance_Model_Balance_History) {
                $this->_fault('data_invalid');
            }
            $result = $model->getHistoryData($customerId, $websiteId);
        } catch (Exception $e) {
            $this->_fault('data_invalid', $e->getMessage());
        }

        if ($result === []) {
            $this->_fault('history_not_found');
        }

        return $result;
    }
}
