<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner resource model
 */
class Enterprise_Banner_Model_Resource_Banner extends Mage_Core_Model_Resource_Db_Abstract
{
    protected string $_salesRuleTable;
    protected string $_catalogRuleTable;
    protected string $_contentsTable;
    protected string $_customerSegmentTable;
    protected bool $_isSalesRuleRelatedToBanner = false;
    protected bool $_isCatalogRuleRelatedToBanner = false;
    /**
     * @var list<string>
     */
    protected array $_bannerTypesFilter = [];

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_banner/banner', 'banner_id');
        $this->_salesRuleTable = $this->getTable('enterprise_banner/salesrule');
        $this->_catalogRuleTable = $this->getTable('enterprise_banner/catalogrule');
        $this->_contentsTable = $this->getTable('enterprise_banner/content');
        $this->_customerSegmentTable = $this->getTable('enterprise_banner/customersegment');
    }

    /**
     * @param string|array<int, string>|null $types
     */
    public function filterByTypes(string|array|null $types = []): static
    {
        $this->_bannerTypesFilter = Mage::getSingleton('enterprise_banner/config')->explodeTypes($types);
        return $this;
    }

    /**
     * @param array<int, string> $contents
     * @param array<int, mixed> $notuse
     */
    public function saveStoreContents(int $bannerId, array $contents, array $notuse = []): static
    {
        $deleteContentsByStores = [];
        $adapter = $this->_getWriteAdapter();
        foreach ($contents as $storeId => $content) {
            if (!empty($content)) {
                $adapter->insertOnDuplicate(
                    $this->_contentsTable,
                    ['banner_id' => $bannerId, 'store_id' => $storeId, 'banner_content' => (string) $content],
                    ['banner_content'],
                );
            } else {
                $deleteContentsByStores[] = (int) $storeId;
            }
        }
        if (!empty($deleteContentsByStores) || !empty($notuse)) {
            $condition = [
                'banner_id = ?' => $bannerId,
                'store_id IN (?)' => array_merge($deleteContentsByStores, array_keys($notuse)),
            ];
            $adapter->delete($this->_contentsTable, $condition);
        }
        return $this;
    }

    /**
     * @param array<int, int|string> $rules
     */
    public function saveCatalogRules(int $bannerId, array $rules): static
    {
        $adapter = $this->_getWriteAdapter();
        if (empty($rules)) {
            $rules = [0];
        } else {
            foreach ($rules as $ruleId) {
                $adapter->insertOnDuplicate(
                    $this->_catalogRuleTable,
                    ['banner_id' => $bannerId, 'rule_id' => (int) $ruleId],
                    ['rule_id'],
                );
            }
        }
        $adapter->delete($this->_catalogRuleTable, [
            'banner_id = ?' => $bannerId,
            'rule_id NOT IN (?)' => $rules,
        ]);
        return $this;
    }

    /**
     * @param array<int, int|string> $rules
     */
    public function saveSalesRules(int $bannerId, array $rules): static
    {
        $adapter = $this->_getWriteAdapter();
        if (empty($rules)) {
            $rules = [0];
        } else {
            foreach ($rules as $ruleId) {
                $adapter->insertOnDuplicate(
                    $this->_salesRuleTable,
                    ['banner_id' => $bannerId, 'rule_id' => (int) $ruleId],
                    ['rule_id'],
                );
            }
        }
        $adapter->delete($this->_salesRuleTable, [
            'banner_id = ?' => $bannerId,
            'rule_id NOT IN (?)' => $rules,
        ]);
        return $this;
    }

    /**
     * Delete related banner content, rules and customer segments.
     */
    public function deleteRelatedData(int $bannerId): static
    {
        if ($bannerId <= 0) {
            return $this;
        }
        $adapter = $this->_getWriteAdapter();
        foreach ([
            $this->_contentsTable,
            $this->_catalogRuleTable,
            $this->_salesRuleTable,
            $this->_customerSegmentTable,
        ] as $table) {
            $adapter->delete($table, ['banner_id = ?' => $bannerId]);
        }
        return $this;
    }

    /**
     * @return array<int, string>
     */
    public function getStoreContents(int $bannerId): array
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from($this->_contentsTable, ['store_id', 'banner_content'])
            ->where('banner_id = ?', $bannerId);
        /** @var array<int, string> $result */
        $result = $adapter->fetchPairs($select);
        return $result;
    }

    /**
     * @param array<int, int> $segmentIds
     */
    public function getStoreContent(int $bannerId, int $storeId, array $segmentIds = []): string
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from(['main' => $this->_contentsTable], 'banner_content')
            ->where('main.banner_id = ?', $bannerId)
            ->where('main.store_id IN (?)', [$storeId, 0])
            ->order('main.store_id DESC')
            ->limit(1);

        if ($this->_bannerTypesFilter) {
            $select->joinInner(
                ['b' => $this->getTable('enterprise_banner/banner')],
                'main.banner_id = b.banner_id',
                [],
            );
            $filter = [];
            foreach ($this->_bannerTypesFilter as $type) {
                $filter[] = $adapter->prepareSqlCondition('b.types', ['finset' => $type]);
            }
            $select->where(implode(' OR ', $filter));
        }

        return (string) $adapter->fetchOne($select);
    }

    /**
     * @return list<int>
     */
    public function getRelatedSalesRule(int $bannerId): array
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from($this->_salesRuleTable, [])
            ->where('banner_id = ?', $bannerId);
        if (!$this->_isSalesRuleRelatedToBanner) {
            $select->join(
                ['rules' => $this->getTable('salesrule/rule')],
                $this->_salesRuleTable . '.rule_id = rules.rule_id',
                ['rule_id'],
            );
            $this->_isSalesRuleRelatedToBanner = true;
        }
        return array_map(intval(...), $adapter->fetchCol($select));
    }

    /**
     * @return list<int>
     */
    public function getRelatedCatalogRule(int $bannerId): array
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from($this->_catalogRuleTable, [])
            ->where('banner_id = ?', $bannerId);
        if (!$this->_isCatalogRuleRelatedToBanner) {
            $select->join(
                ['rules' => $this->getTable('catalogrule/rule')],
                $this->_catalogRuleTable . '.rule_id = rules.rule_id',
                ['rule_id'],
            );
            $this->_isCatalogRuleRelatedToBanner = true;
        }
        return array_map(intval(...), $adapter->fetchCol($select));
    }

    /**
     * @return list<int>
     */
    public function getRelatedBannersByCatalogRuleId(int $ruleId): array
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from($this->_catalogRuleTable, ['banner_id'])
            ->where('rule_id = ?', $ruleId);
        return array_map(intval(...), $adapter->fetchCol($select));
    }

    /**
     * @return list<int>
     */
    public function getRelatedBannersBySalesRuleId(int $ruleId): array
    {
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from($this->_salesRuleTable, ['banner_id'])
            ->where('rule_id = ?', $ruleId);
        return array_map(intval(...), $adapter->fetchCol($select));
    }

    /**
     * @param array<int, int|string> $banners
     */
    public function bindBannersToCatalogRule(int $ruleId, array $banners): static
    {
        $adapter = $this->_getWriteAdapter();
        foreach ($banners as $bannerId) {
            $adapter->insertOnDuplicate(
                $this->_catalogRuleTable,
                ['banner_id' => (int) $bannerId, 'rule_id' => $ruleId],
                ['rule_id'],
            );
        }
        if (empty($banners)) {
            $banners = [0];
        }
        $adapter->delete($this->_catalogRuleTable, [
            'rule_id = ?' => $ruleId,
            'banner_id NOT IN (?)' => $banners,
        ]);
        return $this;
    }

    /**
     * @param array<int, int|string> $banners
     */
    public function bindBannersToSalesRule(int $ruleId, array $banners): static
    {
        $adapter = $this->_getWriteAdapter();
        foreach ($banners as $bannerId) {
            $adapter->insertOnDuplicate(
                $this->_salesRuleTable,
                ['banner_id' => (int) $bannerId, 'rule_id' => $ruleId],
                ['rule_id'],
            );
        }
        if (empty($banners)) {
            $banners = [0];
        }
        $adapter->delete($this->_salesRuleTable, [
            'rule_id = ?' => $ruleId,
            'banner_id NOT IN (?)' => $banners,
        ]);
        return $this;
    }

    /**
     * @param array<int, int|string> $bannerIds
     * @return list<int>
     */
    public function getExistingBannerIdsBySpecifiedIds(array $bannerIds, bool $isActive = true): array
    {
        if (empty($bannerIds)) {
            return [];
        }
        $adapter = $this->_getReadAdapter();
        $select = $adapter->select()
            ->from($this->getMainTable(), ['banner_id'])
            ->where('banner_id IN (?)', $bannerIds);
        if ($isActive) {
            $select->where('is_enabled = ?', 1);
        }
        $existing = array_map(intval(...), $adapter->fetchCol($select));
        return array_values(array_intersect(array_map(intval(...), $bannerIds), $existing));
    }

    /**
     * @param array<int, int|string> $bannerIds
     * @param array<int, int> $segmentIds
     * @return array<int, string>
     */
    public function getBannersContent(array $bannerIds, int $storeId, array $segmentIds = []): array
    {
        $content = [];
        foreach ($bannerIds as $bannerId) {
            $bannerContent = $this->getStoreContent((int) $bannerId, $storeId, $segmentIds);
            if ($bannerContent !== '') {
                $content[(int) $bannerId] = $bannerContent;
            }
        }
        return $content;
    }

    /**
     * @param array<int, int> $matchedCustomerSegments
     * @param array<int, int> $appliedRules
     * @return list<int>
     */
    public function getSalesRuleRelatedBannerIds(
        array $matchedCustomerSegments,
        array $appliedRules,
        bool $enabledOnly = true,
    ): array {
        $adapter = $this->_getReadAdapter();
        /** @var Enterprise_Banner_Model_Resource_Salesrule_Collection $collection */
        $collection = Mage::getResourceModel('enterprise_banner/salesrule_collection');
        $collection->resetColumns()
            ->addBannersFilter($appliedRules, $enabledOnly)
            ->addCustomerSegmentFilter($matchedCustomerSegments);
        return array_map(intval(...), $adapter->fetchCol($collection->getSelect()));
    }

    /**
     * @param array<int, int> $matchedCustomerSegments
     * @return list<int>
     */
    public function getCatalogRuleRelatedBannerIds(
        int $websiteId,
        int $customerGroupId,
        array $matchedCustomerSegments,
        bool $enabledOnly = true,
    ): array {
        $adapter = $this->_getReadAdapter();
        /** @var Enterprise_Banner_Model_Resource_Catalogrule_Collection $collection */
        $collection = Mage::getResourceModel('enterprise_banner/catalogrule_collection');
        $collection->resetSelect()
            ->addAppliedRuleFilter($websiteId, $customerGroupId)
            ->addBannersFilter($enabledOnly)
            ->addCustomerSegmentFilter($matchedCustomerSegments);
        return array_map(intval(...), $adapter->fetchCol($collection->getSelect()));
    }

    /**
     * @param array<int, int|string> $segments
     */
    public function saveCustomerSegments(int $bannerId, array $segments): static
    {
        $adapter = $this->_getWriteAdapter();
        foreach ($segments as $segmentId) {
            $adapter->insertOnDuplicate(
                $this->_customerSegmentTable,
                ['banner_id' => $bannerId, 'segment_id' => (int) $segmentId],
                ['banner_id'],
            );
        }
        if (empty($segments)) {
            $segments = [0];
        }
        $adapter->delete($this->_customerSegmentTable, [
            'banner_id = ?' => $bannerId,
            'segment_id NOT IN (?)' => $segments,
        ]);
        return $this;
    }

    #[\Override]
    protected function _afterLoad(Mage_Core_Model_Abstract $object): static
    {
        $read = $this->_getReadAdapter();
        $select = $read->select()
            ->from($this->_customerSegmentTable)
            ->where('banner_id = ?', $object->getId());
        $segmentsArray = [];
        foreach ($read->fetchAll($select) as $row) {
            $segmentsArray[] = (int) $row['segment_id'];
        }
        if ($segmentsArray) {
            $object->setData('customer_segment_ids', $segmentsArray);
        }
        return parent::_afterLoad($object);
    }

    #[\Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object): static
    {
        $types = $object instanceof Enterprise_Banner_Model_Banner ? $object->getTypes() : [];
        $object->setData('types', $types ? implode(',', $types) : null);
        return parent::_beforeSave($object);
    }
}
