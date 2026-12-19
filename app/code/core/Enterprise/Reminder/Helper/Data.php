<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder rules data helper
 */
class Enterprise_Reminder_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const string XML_PATH_ENABLED = 'promo/enterprise_reminder/enabled';
    public const string XML_PATH_SEND_LIMIT = 'promo/enterprise_reminder/limit';
    public const string XML_PATH_EMAIL_IDENTITY = 'promo/enterprise_reminder/identity';
    public const string XML_PATH_EMAIL_THRESHOLD = 'promo/enterprise_reminder/threshold';
    public const string XML_PATH_SCHEDULE = 'promo/enterprise_reminder/schedule';

    /**
     * Check whether reminder rules are enabled.
     */
    public function isEnabled(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ENABLED);
    }

    /**
     * Return maximum emails sent in one run (0 means unlimited).
     */
    public function getOneRunLimit(): int
    {
        return max(0, (int) Mage::getStoreConfig(self::XML_PATH_SEND_LIMIT));
    }

    /**
     * Return email sender identity.
     */
    public function getEmailIdentity(): string
    {
        return (string) Mage::getStoreConfig(self::XML_PATH_EMAIL_IDENTITY);
    }

    /**
     * Return email failure threshold (0 means unlimited).
     */
    public function getSendFailureThreshold(): int
    {
        return max(0, (int) Mage::getStoreConfig(self::XML_PATH_EMAIL_THRESHOLD));
    }

    /**
     * Return configured cron expression.
     */
    public function getSchedule(): string
    {
        return trim((string) Mage::getStoreConfig(self::XML_PATH_SCHEDULE));
    }
}
