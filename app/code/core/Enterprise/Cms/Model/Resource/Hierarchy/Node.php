<?php

/**
 * CMS Hierarchy pages node resource model.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Resource_Hierarchy_Node extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected bool $_isPkAutoIncrement = false;

    protected string $_metadataTable = '';

    protected bool $_appendActivePagesOnly = false;

    protected bool $_appendIncludedPagesOnly = false;

    protected int $_treeMaxDepth = 0;

    protected bool $_treeIsBrief = false;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_cms/hierarchy_node', 'node_id');
        $this->_metadataTable = $this->getTable('enterprise_cms/hierarchy_metadata');
    }

    #[\Override]
    protected function _getLoadSelect(string $field, int|string $value, Mage_Core_Model_Abstract $object): Maho\Db\Select
    {
        $select = parent::_getLoadSelect($field, $value, $object);
        $this->_joinLoadTables($select);
        $this->_applyParamFilters($select);
        return $select;
    }

    protected function _joinLoadTables(Maho\Db\Select $select): Maho\Db\Select
    {
        $select->joinLeft(
            ['page_table' => $this->getTable('cms/page')],
            $this->getMainTable() . '.page_id = page_table.page_id',
            [
                'page_title' => 'title',
                'page_identifier' => 'identifier',
                'page_is_active' => 'is_active',
            ],
        )->joinLeft(
            ['metadata_table' => $this->_metadataTable],
            sprintf('%s.%s = metadata_table.node_id', $this->getMainTable(), $this->getIdFieldName()),
            [
                'meta_first_last',
                'meta_next_previous',
                'meta_chapter',
                'meta_section',
                'meta_cs_enabled',
                'pager_visibility',
                'pager_frame',
                'pager_jump',
                'menu_visibility',
                'menu_layout',
                'menu_brief',
                'menu_excluded',
                'menu_levels_down',
                'menu_ordered',
                'menu_list_type',
                'top_menu_visibility',
                'top_menu_excluded',
            ],
        );
        return $select;
    }

    protected function _applyParamFilters(Maho\Db\Select $select): static
    {
        if ($this->_appendActivePagesOnly) {
            $condition = sprintf('page_table.is_active=1 OR %s.page_id IS NULL', $this->getMainTable());
            $select->where($condition);
        }
        if ($this->_appendIncludedPagesOnly) {
            $select->where('metadata_table.menu_excluded = ?', 0);
        }
        return $this;
    }

    public function setAppendActivePagesOnly(bool $flag): static
    {
        $this->_appendActivePagesOnly = $flag;
        return $this;
    }

    public function setAppendIncludedPagesOnly(bool $flag): static
    {
        $this->_appendIncludedPagesOnly = $flag;
        return $this;
    }

    public function loadByRequestUrl(Enterprise_Cms_Model_Hierarchy_Node $object, ?string $url): static
    {
        $read = $this->_getReadAdapter();
        if ($read && $url !== null) {
            $select = $this->_getLoadSelect('request_url', $url, $object);
            $select->where('scope = ?', $object->getScope())
                ->where('scope_id = ?', $object->getScopeId());
            $data = $read->fetchRow($select);

            if ($data) {
                $object->setData($data);
            }
        }

        return $this;
    }

    public function loadFirstChildByParent(
        Enterprise_Cms_Model_Hierarchy_Node $object,
        int|string|null $parentNodeId,
    ): static {
        $read = $this->_getReadAdapter();
        if ($read && $parentNodeId !== null) {
            $select = $this->_getLoadSelect('parent_node_id', $parentNodeId, $object)
                ->order([$this->getMainTable() . '.sort_order'])
                ->limit(1);
            $data = $read->fetchRow($select);

            if ($data) {
                $object->setData($data);
            }
        }

        return $this;
    }

    public function removeTreeChilds(Enterprise_Cms_Model_Hierarchy_Node $object): static
    {
        $write = $this->_getWriteAdapter();
        if ($write) {
            $write->delete($this->getMainTable(), ['parent_node_id = ?' => (int) $object->getId()]);
        }
        return $this;
    }

    /**
     * @return list<string>
     */
    public function getTreeXpathsByPage(int $pageId): array
    {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return [];
        }
        $select = $read->select()
            ->from($this->getMainTable(), ['xpath'])
            ->where('page_id = ?', $pageId);

        $rowset = $read->fetchAll($select);
        $treeXpaths = [];
        foreach ($rowset as $row) {
            $treeXpaths[] = (string) $row['xpath'];
        }
        return $treeXpaths;
    }

    public function updateRequestUrlsForTreeByXpath(string $xpath): static
    {
        $read = $this->_getReadAdapter();
        $write = $this->_getWriteAdapter();
        if (!$read || !$write) {
            return $this;
        }

        $select = $read->select()
            ->from(
                ['node_table' => $this->getMainTable()],
                [
                    $this->getIdFieldName(),
                    'parent_node_id',
                    'page_id',
                    'identifier',
                    'request_url',
                    'level',
                    'sort_order',
                ],
            )
            ->joinLeft(
                ['page_table' => $this->getTable('cms/page')],
                'node_table.page_id = page_table.page_id',
                ['page_identifier' => 'identifier'],
            )
            ->where(
                $read->quoteInto('xpath LIKE ?', $xpath . '/%')
                . ' OR ' . $read->quoteInto('xpath = ?', $xpath),
            )
            ->order(['level', 'sort_order']);

        $nodes = [];
        $rowSet = $read->fetchAll($select);
        foreach ($rowSet as $row) {
            $nodes[(int) $row['parent_node_id']][$row[$this->getIdFieldName()]] = $row;
        }

        if (!$nodes) {
            return $this;
        }

        $keys = array_keys($nodes);
        $parentNodeId = array_shift($keys);
        $this->_updateNodeRequestUrls($nodes, $parentNodeId);

        return $this;
    }

    /**
     * @param array<int|string, array<int|string, array<string, mixed>>> $nodes
     */
    protected function _updateNodeRequestUrls(array $nodes, int|string $parentNodeId = 0, ?string $path = null): static
    {
        $write = $this->_getWriteAdapter();
        if (!$write || !isset($nodes[$parentNodeId])) {
            return $this;
        }
        foreach ($nodes[$parentNodeId] as $nodeRow) {
            $identifier = $nodeRow['page_id'] ? $nodeRow['page_identifier'] : $nodeRow['identifier'];

            if ($path !== null && $path !== '') {
                $requestUrl = $path . '/' . $identifier;
            } else {
                $route = explode('/', (string) $nodeRow['request_url']);
                array_pop($route);
                $route[] = $identifier;
                $requestUrl = implode('/', $route);
            }

            if ($nodeRow['request_url'] != $requestUrl) {
                $where = $write->quoteInto($this->getIdFieldName() . '=?', $nodeRow[$this->getIdFieldName()]);
                $write->update($this->getMainTable(), ['request_url' => $requestUrl], $where);
            }

            $nodeId = $nodeRow[$this->getIdFieldName()];
            if (isset($nodes[$nodeId])) {
                $this->_updateNodeRequestUrls($nodes, $nodeId, $requestUrl);
            }
        }

        return $this;
    }

    public function checkIdentifier(?string $identifier, int $storeId): bool
    {
        if ($identifier === null) {
            return false;
        }
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return false;
        }
        $select = $adapter->select()
            ->from(['main_table' => $this->getTable('cms/page')], ['page_id', 'website_root'])
            ->join(
                ['cps' => $this->getTable('cms/page_store')],
                'main_table.page_id = cps.page_id',
                [],
            )
            ->where('main_table.identifier = ?', $identifier)
            ->where('main_table.is_active = 1 AND cps.store_id IN (0, ?)', $storeId)
            ->order('store_id ' . Maho\Db\Select::SQL_DESC)
            ->limit(1);

        $page = $adapter->fetchRow($select);

        if (!$page || (int) ($page['website_root'] ?? 1) === 1) {
            return false;
        }

        return true;
    }

    #[\Override]
    protected function _afterSave(Mage_Core_Model_Abstract $object): static
    {
        if (!$object instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            return parent::_afterSave($object);
        }
        $write = $this->_getWriteAdapter();
        if ($write && $object->dataHasChangedFor($this->getIdFieldName())) {
            $xpath = (string) $object->getData('xpath') . $object->getId();
            $where = $write->quoteInto($this->getIdFieldName() . '=?', $object->getId());
            $write->update($this->getMainTable(), ['xpath' => $xpath], $where);
            $object->setData('xpath', $xpath);
        }

        return $this;
    }

    public function saveMetaData(Mage_Core_Model_Abstract $object): static
    {
        $write = $this->_getWriteAdapter();
        if (!$write) {
            return $this;
        }
        $preparedData = $this->_prepareDataForTable($object, $this->_metadataTable);
        if ($preparedData === []) {
            return $this;
        }
        $write->insertOnDuplicate($this->_metadataTable, $preparedData, array_keys($preparedData));
        return $this;
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getMetaNodeDataByType(Enterprise_Cms_Model_Hierarchy_Node $node, string $type): array|false
    {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return false;
        }

        $select = $this->_getLoadSelectWithoutWhere();
        $found = false;
        $addParentNodeCondition = false;

        switch ($type) {
            case Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_CHAPTER:
            case Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_SECTION:
                $fieldName = 'meta_chapter';
                if ($type === Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_SECTION) {
                    $fieldName = 'meta_section';
                }
                if ($node->getData($fieldName)) {
                    $found = $node->getData();
                    break;
                }
                $xpath = explode('/', (string) $node->getData('xpath'));
                array_pop($xpath);
                if (count($xpath) > 0) {
                    $found = true;
                    $select->where($this->getMainTable() . '.node_id IN (?)', $xpath)
                        ->where('metadata_table.' . $fieldName . '=1')
                        ->order([$this->getMainTable() . '.level ' . Maho\Db\Select::SQL_DESC])
                        ->limit(1);
                }
                break;

            case Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_FIRST:
                $found = true;
                $addParentNodeCondition = true;
                $select->order($this->getMainTable() . '.sort_order ' . Maho\Db\Select::SQL_ASC);
                $select->limit(1);
                break;

            case Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_PREVIOUS:
                $sortOrder = (int) $node->getData('sort_order');
                if ($sortOrder > 0) {
                    $found = true;
                    $addParentNodeCondition = true;
                    $select->where($this->getMainTable() . '.sort_order<?', $sortOrder);
                    $select->order($this->getMainTable() . '.sort_order ' . Maho\Db\Select::SQL_DESC);
                    $select->limit(1);
                }
                break;

            case Enterprise_Cms_Model_Hierarchy_Node::META_NODE_TYPE_NEXT:
                $found = true;
                $addParentNodeCondition = true;
                $sortOrder = (int) $node->getData('sort_order');
                $select->where($this->getMainTable() . '.sort_order>?', $sortOrder);
                $select->order($this->getMainTable() . '.sort_order ' . Maho\Db\Select::SQL_ASC);
                $select->limit(1);
                break;
        }

        if (is_array($found)) {
            return $found;
        }

        if (!$found) {
            return false;
        }

        if ($addParentNodeCondition) {
            $parentNodeId = $node->getData('parent_node_id');
            if ($parentNodeId) {
                $select->where($this->getMainTable() . '.parent_node_id=?', (int) $parentNodeId);
            } else {
                $select->where($this->getMainTable() . '.parent_node_id IS NULL');
            }
        }

        return $read->fetchRow($select);
    }

    public function setTreeMaxDepth(int $depth): static
    {
        $this->_treeMaxDepth = $depth;
        return $this;
    }

    public function setTreeIsBrief(bool $brief): static
    {
        $this->_treeIsBrief = $brief;
        return $this;
    }

    /**
     * @return array<int|string, array<int|string, array<string, mixed>>>
     */
    public function getTreeSlice(Enterprise_Cms_Model_Hierarchy_Node $object, int $up = 0, int $down = 0): array
    {
        $tree = [];
        $level = (int) $object->getData('level');
        if ($this->_treeMaxDepth > 0 && $level > $this->_treeMaxDepth) {
            return $tree;
        }

        $xpath = explode('/', (string) $object->getData('xpath'));
        if (!$this->_treeIsBrief) {
            array_pop($xpath);
        }
        $parentIds = [];
        $useUp = $up > 0;
        while (count($xpath) > 0) {
            if ($useUp && $up === 0) {
                break;
            }
            $parentIds[] = array_pop($xpath);
            if ($useUp) {
                $up--;
            }
        }

        $read = $this->_getReadAdapter();
        if (!$read) {
            return $tree;
        }

        $children = [];
        if ($this->_treeMaxDepth > 0 && $this->_treeMaxDepth > $level || $this->_treeMaxDepth === 0) {
            $children = $this->_getSliceChildren($object, $down);
        }

        if ($parentIds) {
            if ($this->_treeIsBrief) {
                $where = $read->quoteInto($this->getMainTable() . '.node_id IN (?)', $parentIds);
                if (count($children) === 0) {
                    $where .= $read->quoteInto(' OR parent_node_id=?', (int) $object->getData('parent_node_id'));
                }
            } else {
                $where = $read->quoteInto('parent_node_id IN (?) OR parent_node_id IS NULL', $parentIds);
            }
        } else {
            $where = 'parent_node_id IS NULL';
        }

        $select = $this->_getLoadSelectWithoutWhere()
            ->where($where)
            ->where('scope = ?', $object->getScope())
            ->where('scope_id = ?', $object->getScopeId())
            ->order(['level', $this->getMainTable() . '.sort_order']);
        $nodes = $read->fetchAll($select);
        $tree = $this->_prepareRelatedStructure($nodes, 0, $tree);

        if (count($children) > 0) {
            $tree = $this->_prepareRelatedStructure($children, 0, $tree);
        }

        return $tree;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function _getSliceChildren(Enterprise_Cms_Model_Hierarchy_Node $object, int $down = 0): array
    {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return [];
        }
        $select = $this->_getLoadSelectWithoutWhere();
        $select->where('xpath LIKE ?', (string) $object->getData('xpath') . '/%');

        $level = (int) $object->getData('level');
        if (max($down, $this->_treeMaxDepth) > 0) {
            $maxLevel = $this->_treeMaxDepth > 0
                ? min($this->_treeMaxDepth, $level + $down)
                : $level + $down;
            $select->where('level <= ?', $maxLevel);
        }
        $select->order(['level', $this->getMainTable() . '.sort_order']);
        return $read->fetchAll($select);
    }

    /**
     * @param list<array<string, mixed>> $nodes
     * @param array<int|string, array<int|string, array<string, mixed>>> $tree
     * @return array<int|string, array<int|string, array<string, mixed>>>
     */
    protected function _prepareRelatedStructure(array $nodes, int $startNodeId, array $tree): array
    {
        foreach ($nodes as $row) {
            $parentNodeId = (int) $row['parent_node_id'] === $startNodeId ? 0 : $row['parent_node_id'];
            $tree[$parentNodeId][$row[$this->getIdFieldName()]] = $row;
        }

        return $tree;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getParentNodeChildren(Enterprise_Cms_Model_Hierarchy_Node $object): array
    {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return [];
        }
        $parentNodeId = $object->getData('parent_node_id');
        if ($parentNodeId === null) {
            $where = 'parent_node_id IS NULL';
        } else {
            $where = $read->quoteInto('parent_node_id=?', (int) $parentNodeId);
        }
        $select = $this->_getLoadSelectWithoutWhere()
            ->where($where)
            ->order($this->getMainTable() . '.sort_order');
        return $read->fetchAll($select);
    }

    /**
     * @param array<int|string>|int|string $values
     * @return array<string, mixed>|null
     */
    public function getParentMetadataParams(
        Enterprise_Cms_Model_Hierarchy_Node $object,
        string $fieldName,
        array|int|string $values,
    ): ?array {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return null;
        }
        $values = is_array($values) ? $values : [$values];
        $parentIds = preg_split('/\/{1}/', (string) $object->getData('xpath'), -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($parentIds)) {
            return null;
        }
        array_pop($parentIds);
        if ($parentIds === []) {
            return null;
        }
        $select = $this->_getLoadSelectWithoutWhere()
            ->where($this->getMainTable() . '.node_id IN (?)', $parentIds)
            ->where('metadata_table.' . $fieldName . ' IN (?)', $values)
            ->order([$this->getMainTable() . '.level ' . Maho\Db\Select::SQL_DESC])
            ->limit(1);
        $params = $read->fetchRow($select);

        if (is_array($params) && count($params) > 0) {
            return $params;
        }
        return null;
    }

    public function loadPageData(Enterprise_Cms_Model_Hierarchy_Node $object): static
    {
        $pageId = $object->getData('page_id');
        $read = $this->_getReadAdapter();
        if (!empty($pageId) && $read) {
            $select = $read->select()
                ->from($this->getTable('cms/page'), [
                    'page_title' => 'title',
                    'page_identifier' => 'identifier',
                    'page_is_active' => 'is_active',
                ])
                ->where('page_id=?', (int) $pageId)
                ->limit(1);
            $row = $read->fetchRow($select);
            if ($row) {
                $object->addData($row);
            }
        }
        return $this;
    }

    /**
     * @param array<int|string>|int|string $nodes
     */
    public function removePageFromNodes(int $pageId, array|int|string $nodes): static
    {
        $write = $this->_getWriteAdapter();
        if ($write) {
            $write->delete($this->getMainTable(), [
                'page_id = ?' => $pageId,
                'parent_node_id IN (?)' => is_array($nodes) ? $nodes : [$nodes],
            ]);
        }

        return $this;
    }

    /**
     * @param array<int|string>|int|string $nodeIds
     */
    public function dropNodes(array|int|string $nodeIds): static
    {
        $write = $this->_getWriteAdapter();
        if ($write) {
            $write->delete($this->getMainTable(), [
                'node_id IN (?)' => is_array($nodeIds) ? $nodeIds : [$nodeIds],
            ]);
        }
        return $this;
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getTreeMetaData(Enterprise_Cms_Model_Hierarchy_Node $object): array|false
    {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return false;
        }
        $xpath = explode('/', (string) $object->getData('xpath'));
        $rootId = $xpath[0] ?? 0;
        $select = $read->select()
            ->from($this->_metadataTable)
            ->where('node_id = ?', (int) $rootId);

        return $read->fetchRow($select);
    }

    public function _getLoadSelectWithoutWhere(): Maho\Db\Select
    {
        $read = $this->_getReadAdapter();
        if (!$read) {
            throw new Mage_Core_Exception('Database connection is unavailable.');
        }
        $select = $read->select()->from($this->getMainTable());
        $this->_joinLoadTables($select);
        $this->_applyParamFilters($select);
        return $select;
    }

    public function updateSortOrder(int $nodeId, int $sortOrder): static
    {
        $write = $this->_getWriteAdapter();
        if ($write) {
            $where = $write->quoteInto($this->getIdFieldName() . ' = ?', $nodeId);
            $write->update($this->getMainTable(), ['sort_order' => $sortOrder], $where);
        }
        return $this;
    }

    public function copyTo(
        string $scope,
        int $scopeId,
        Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection $collection,
    ): static {
        $nodesModel = Mage::getModel('enterprise_cms/hierarchy_node', [
            'scope' => $scope,
            'scope_id' => $scopeId,
        ]);
        if (!$nodesModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            throw new Mage_Core_Exception('Hierarchy node model is unavailable.');
        }

        $nodes = [];
        foreach ($collection as $node) {
            if ((int) $node->getData('level') === Enterprise_Cms_Model_Hierarchy_Node::NODE_LEVEL_FAKE) {
                continue;
            }

            $nodeData = $node->toArray();
            $nodeData['node_id'] = '_' . $nodeData['node_id'];
            $nodeData['parent_node_id'] = empty($nodeData['parent_node_id'])
                ? ''
                : ('_' . $nodeData['parent_node_id']);
            if (empty($nodeData['identifier'])) {
                $nodeData['identifier'] = $nodeData['page_identifier'] ?? null;
            }
            $nodes[] = $nodeData;
        }

        $this->beginTransaction();
        try {
            $nodesModel->collectTree($nodes, []);
            $this->addEmptyNode($scope, $scopeId);
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }

        return $this;
    }

    public function deleteByScope(string $scope, int $scopeId): static
    {
        $this->beginTransaction();
        try {
            $write = $this->_getWriteAdapter();
            if (!$write) {
                throw new Mage_Core_Exception('Database connection is unavailable.');
            }
            $nodeIdsSelect = $write->select()
                ->from($this->getMainTable(), ['node_id'])
                ->where('scope = ?', $scope)
                ->where('scope_id = ?', $scopeId);
            $write->delete($this->getTable('enterprise_cms/hierarchy_metadata'), [
                'node_id IN (?)' => $nodeIdsSelect,
            ]);
            $write->delete($this->getMainTable(), [
                'scope = ?' => $scope,
                'scope_id = ?' => $scopeId,
            ]);
            $this->commit();
        } catch (\Throwable) {
            $this->rollBack();
        }
        return $this;
    }

    public function getIsInherited(string $scope, int $scopeId): bool
    {
        $read = $this->_getReadAdapter();
        if (!$read) {
            return true;
        }
        $select = $read->select()
            ->from($this->getMainTable())
            ->where('scope = ?', $scope)
            ->where('scope_id = ?', $scopeId)
            ->where('level = ?', Enterprise_Cms_Model_Hierarchy_Node::NODE_LEVEL_FAKE)
            ->limit(1);
        return !$read->fetchRow($select);
    }

    public function addEmptyNode(string $scope, int $scopeId): static
    {
        $write = $this->_getWriteAdapter();
        if ($write
            && $scope !== Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_DEFAULT
            && $this->getIsInherited($scope, $scopeId)
        ) {
            $write->insert($this->getMainTable(), [
                'sort_order' => 0,
                'scope' => $scope,
                'scope_id' => $scopeId,
            ]);
        }
        return $this;
    }
}
