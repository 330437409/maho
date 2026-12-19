<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support backup interface
 */
interface Enterprise_Support_Model_Backup_Interface
{
    /**
     * Add Item
     */
    public function addItem(Enterprise_Support_Model_Backup_Item_Abstract $item): static;

    /**
     * Get Items
     *
     * @return array<int|string, Enterprise_Support_Model_Backup_Item_Abstract>
     */
    public function getItems(): array;

    /**
     * Get Item
     */
    public function getItem(int|string $key): Enterprise_Support_Model_Backup_Item_Abstract|false;

    /**
     * Run commands from each items
     */
    public function run(): string;

    /**
     * Validate
     *
     * @return list<string>
     */
    public function validate(): array;

    /**
     * Update Status Backup
     */
    public function updateStatus(): static;
}
