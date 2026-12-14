<?php

/**
 * Collection of China administrative region nodes.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Model_Resource_Region_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('chinaregions/region');
    }

    public function addParentFilter(?int $parentId): static
    {
        if ($parentId === null) {
            $this->getSelect()->where('main_table.parent_id IS NULL');
        } else {
            $this->getSelect()->where('main_table.parent_id = ?', $parentId);
        }

        return $this;
    }

    public function addLevelFilter(int $level): static
    {
        $this->getSelect()->where('main_table.level = ?', $level);
        return $this;
    }

    public function addEnabledFilter(): static
    {
        $this->getSelect()->where('main_table.status = ?', 1);
        return $this;
    }

    public function addAdcodeFilter(string $adcode): static
    {
        $this->getSelect()->where('main_table.adcode = ?', $adcode);
        return $this;
    }

    public function orderBySortOrder(): static
    {
        $this->getSelect()->order(['main_table.sort_order ASC', 'main_table.adcode ASC']);
        return $this;
    }
}
