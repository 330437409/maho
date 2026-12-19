<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled operation interface
 */
interface Enterprise_ImportExport_Model_Scheduled_Operation_Interface
{
    /**
     * Run operation through cron
     */
    public function runSchedule(
        Enterprise_ImportExport_Model_Scheduled_Operation $operation,
    ): bool;

    /**
     * Initialize operation model from scheduled operation
     */
    public function initialize(
        Enterprise_ImportExport_Model_Scheduled_Operation $operation,
    ): object;

    /**
     * Log debug data to file
     *
     * @param string|list<string> $debugData
     */
    public function addLogComment(string|array $debugData): static;

    /**
     * Return human readable debug trace
     */
    public function getFormatedLogTrace(): string;

    /**
     * Get file name for scheduled running
     */
    public function getScheduledFileName(): string;
}
