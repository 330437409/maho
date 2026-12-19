<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner resource collection
 */
class Enterprise_Banner_Model_Resource_Banner_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_banner/banner');
        $this->_map['fields']['banner_id'] = 'main_table.banner_id';
    }

    #[\Override]
    protected function _afterLoad(): static
    {
        parent::_afterLoad();
        if ($this->getFlag('add_stores_column')) {
            $this->_addStoresVisibility();
        }
        foreach ($this as $item) {
            if ($item instanceof Enterprise_Banner_Model_Banner) {
                $item->getTypes();
            }
        }
        return $this;
    }

    public function addStoresVisibility(): static
    {
        $this->setFlag('add_stores_column', true);
        return $this;
    }

    protected function _addStoresVisibility(): static
    {
        $bannerIds = $this->getColumnValues('banner_id');
        $bannersStores = [];
        if (count($bannerIds) > 0) {
            $adapter = $this->getConnection();
            $select = $adapter->select()
                ->from($this->getTable('enterprise_banner/content'), ['store_id', 'banner_id'])
                ->where('banner_id IN (?)', $bannerIds);
            foreach ($adapter->fetchAll($select) as $banner) {
                $bannersStores[(int) $banner['banner_id']][] = (int) $banner['store_id'];
            }
        }
        foreach ($this as $item) {
            $item->setData('stores', $bannersStores[(int) $item->getId()] ?? []);
        }
        return $this;
    }

    /**
     * @param int|array<int, int|string> $storeIds
     */
    public function addStoreFilter(int|array $storeIds, bool $withAdmin = true): static
    {
        if (!$this->getFlag('store_filter')) {
            if ($withAdmin) {
                $storeIds = array_merge([0], is_array($storeIds) ? $storeIds : [$storeIds]);
            }
            $this->getSelect()->join(
                ['store_table' => $this->getTable('enterprise_banner/content')],
                'main_table.banner_id = store_table.banner_id',
                [],
            )->where('store_table.store_id IN (?)', $storeIds)
                ->group('main_table.banner_id');
            $this->setFlag('store_filter', true);
        }
        return $this;
    }

    /**
     * @param array<int, int|string> $bannerIds
     */
    public function addBannerIdsFilter(array $bannerIds, bool $exclude = false): static
    {
        $this->addFieldToFilter('main_table.banner_id', [($exclude ? 'nin' : 'in') => $bannerIds]);
        return $this;
    }
}
