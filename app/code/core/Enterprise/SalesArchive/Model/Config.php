<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Order archive config model
 */
class Enterprise_SalesArchive_Model_Config
{
    public const string XML_PATH_ARCHIVE_ACTIVE = 'sales/enterprise_salesarchive/active';
    public const string XML_PATH_ARCHIVE_AGE = 'sales/enterprise_salesarchive/age';
    public const string XML_PATH_ARCHIVE_ORDER_STATUSES = 'sales/enterprise_salesarchive/order_statuses';

    /**
     * Check archiving activity
     */
    public function isArchiveActive(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ARCHIVE_ACTIVE);
    }

    /**
     * Retrieve archive age
     */
    public function getArchiveAge(): int
    {
        return Mage::getStoreConfigAsInt(self::XML_PATH_ARCHIVE_AGE);
    }

    /**
     * Retrieve order statuses for archiving
     *
     * @return list<string>
     */
    public function getArchiveOrderStatuses(): array
    {
        $statuses = Mage::getStoreConfig(self::XML_PATH_ARCHIVE_ORDER_STATUSES);

        if (!is_string($statuses) || empty($statuses)) {
            return [];
        }

        return explode(',', $statuses);
    }

    /**
     * Check order archiveability for single archiving
     */
    public function isOrderArchiveable(Mage_Sales_Model_Order $order, bool $checkAge = false): bool
    {
        if (in_array($order->getStatus(), $this->getArchiveOrderStatuses(), true)) {
            return true;
        }

        return false;
    }
}
