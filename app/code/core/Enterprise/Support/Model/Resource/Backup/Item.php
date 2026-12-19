<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support backup item resource model
 */
class Enterprise_Support_Model_Resource_Backup_Item extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Resource initialization
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_support/backup_item', 'item_id');
    }

    /**
     * Load Item By Backup ID and Type
     */
    public function loadItemByBackupIdAndType(
        Enterprise_Support_Model_Backup_Item_Abstract $item,
        int|string|null $backupId,
        int $type,
    ): static {
        $adapter = $this->_getReadAdapter();
        if (!$adapter || $backupId === null) {
            return $this;
        }
        $select = $adapter->select()
            ->from($this->getTable('enterprise_support/backup_item'))
            ->where('backup_id = ?', $backupId)
            ->where('type = ?', $type);

        $result = $adapter->fetchRow($select);
        if (is_array($result)) {
            $item->addData($result);
        }

        return $this;
    }
}
