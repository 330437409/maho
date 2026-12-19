<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift Wrapping Collection
 */
class Enterprise_GiftWrapping_Model_Resource_Wrapping_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * @var array<string, array<string, Maho\Db\Expr|string>>|null
     */
    #[\Override]
    protected ?array $_map = ['fields' => ['wrapping_id' => 'main_table.wrapping_id']];

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftwrapping/wrapping');
        $this->_map ??= ['fields' => []];
        $this->_map['fields']['wrapping_id'] = 'main_table.wrapping_id';
    }

    #[\Override]
    protected function _afterLoad(): static
    {
        parent::_afterLoad();
        $connection = $this->getConnection();
        if ($this->getFlag('add_websites_to_result') && $this->_items && $connection) {
            $select = $connection->select()
                ->from($this->getTable('enterprise_giftwrapping/website'), [
                    'wrapping_id',
                    'website_id',
                ])
                ->where('wrapping_id IN (?)', array_keys($this->_items));
            $websites = $connection->fetchAll($select);
            foreach ($this->_items as $item) {
                $websiteIds = [];
                foreach ($websites as $website) {
                    if ($item->getId() == $website['wrapping_id']) {
                        $websiteIds[] = $website['website_id'];
                    }
                }
                if (count($websiteIds)) {
                    $item->setWebsiteIds($websiteIds);
                }
            }
        }
        return $this;
    }

    /**
     * Init flag for adding wrapping website ids to collection result
     */
    public function addWebsitesToResult(?bool $flag = null): static
    {
        $flag ??= true;
        $this->setFlag('add_websites_to_result', $flag);
        return $this;
    }

    /**
     * Limit gift wrapping collection by specific website
     *
     * @param int|array<int, int|string>|string|Mage_Core_Model_Website|null $websiteId
     */
    public function applyWebsiteFilter(int|array|string|Mage_Core_Model_Website|null $websiteId = null): static
    {
        if (!$this->getFlag('is_website_table_joined')) {
            $this->setFlag('is_website_table_joined', true);
            $select = $this->getSelect();
            if ($select) {
                $select->joinInner(
                    ['website' => $this->getTable('enterprise_giftwrapping/website')],
                    'main_table.wrapping_id = website.wrapping_id',
                    [],
                );
            }
        }

        if ($websiteId instanceof Mage_Core_Model_Website) {
            $websiteId = $websiteId->getId();
        } elseif (is_string($websiteId) && is_numeric($websiteId)) {
            $websiteId = (int) $websiteId;
        }
        $select = $this->getSelect();
        if ($select) {
            $select->where('website.website_id IN (?)', $websiteId);
        }

        return $this;
    }

    /**
     * Limit gift wrapping collection by status
     */
    public function applyStatusFilter(): static
    {
        $select = $this->getSelect();
        if ($select) {
            $select->where('main_table.status = 1');
        }
        return $this;
    }

    /**
     * Add specified field to collection filter
     * Redeclared in order to be able to limit collection by specific website
     *
     * @param string|list<string>|null $field
     * @param array<int|string, mixed>|int|string|null $condition
     */
    #[\Override]
    public function addFieldToFilter(string|array|null $field, array|int|string|null $condition = null): static
    {
        if ($field === 'website_ids') {
            return $this->applyWebsiteFilter($condition);
        }
        return parent::addFieldToFilter($field, $condition);
    }

    /**
     * Convert collection to array for select options
     *
     * @return list<array{value: mixed, label: mixed}>
     */
    #[\Override]
    public function toOptionArray(): array
    {
        return array_merge(
            [[
                'value' => '',
                'label' => Mage::helper('enterprise_giftwrapping')->__('Please select'),
            ]],
            $this->_toOptionArray('wrapping_id', 'design'),
        );
    }

    /**
     * Add store attributes to collection
     */
    public function addStoreAttributesToResult(int $storeId = 0): static
    {
        $adapter = $this->getConnection();
        if (!$adapter) {
            return $this;
        }
        $select = $adapter->select();
        $select->from(['m' => $this->getMainTable()], ['*']);

        $select->joinLeft(
            ['d' => $this->getTable('enterprise_giftwrapping/attribute')],
            'd.wrapping_id = m.wrapping_id AND d.store_id = 0',
            [''],
        );

        $select->joinLeft(
            ['s' => $this->getTable('enterprise_giftwrapping/attribute')],
            's.wrapping_id = m.wrapping_id AND s.store_id = ' . $storeId,
            ['design' => $adapter->getIfNullSql('s.design', 'd.design')],
        );

        $mainSelect = $this->getSelect();
        if ($mainSelect) {
            $mainSelect->reset()->from(
                ['main_table' => $select],
                ['*'],
            );
        }

        return $this;
    }
}
