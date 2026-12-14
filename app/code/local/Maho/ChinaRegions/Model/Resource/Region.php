<?php

/**
 * Resource model for the China administrative region tree.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Model_Resource_Region extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('chinaregions/region', 'region_node_id');
    }

    public function hasChildren(int $regionNodeId): bool
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from($this->getMainTable(), 'COUNT(*)')
            ->where('parent_id = ?', $regionNodeId);

        return (int) $adapter->fetchOne($select) > 0;
    }

    public function isAdcodeUnique(string $adcode, ?int $excludeId = null): bool
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from($this->getMainTable(), 'COUNT(*)')
            ->where('adcode = ?', $adcode);

        if ($excludeId !== null) {
            $select->where('region_node_id != ?', $excludeId);
        }

        return (int) $adapter->fetchOne($select) === 0;
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getByAdcode(string $adcode): array|false
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from($this->getMainTable())
            ->where('adcode = ?', $adcode);

        return $adapter->fetchRow($select);
    }
}
