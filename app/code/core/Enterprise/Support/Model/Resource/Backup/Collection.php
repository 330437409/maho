<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support backup collection
 */
class Enterprise_Support_Model_Resource_Backup_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * Init Collection
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_support/backup');
    }

    /**
     * Get Backups with status processing
     */
    public function addProcessingStatusFilter(): static
    {
        $this->addFieldToFilter('status', ['eq' => Enterprise_Support_Model_Backup::STATUS_PROCESSING]);

        return $this;
    }

    /**
     * Filter Backups where status not failed
     */
    public function removeBackupsWhereStatusFailed(): static
    {
        $this->addFieldToFilter('status', ['neq' => Enterprise_Support_Model_Backup::STATUS_FAILED]);

        return $this;
    }
}
