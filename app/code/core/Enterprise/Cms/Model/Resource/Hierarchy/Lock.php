<?php

/**
 * Hierarchy lock resource model.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Resource_Hierarchy_Lock extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_cms/hierarchy_lock', 'lock_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function getLockData(): array
    {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return [];
        }
        $select = $read->select()
            ->from($this->getMainTable())
            ->order('lock_id ' . Maho\Db\Select::SQL_DESC)
            ->limit(1);
        $data = $read->fetchRow($select);
        return is_array($data) ? $data : [];
    }
}
