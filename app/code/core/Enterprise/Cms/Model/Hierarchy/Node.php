<?php

/**
 * CMS Hierarchy pages node model.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Hierarchy_Node extends Mage_Core_Model_Abstract
{
    public const string NODE_SCOPE_DEFAULT = 'default';
    public const string NODE_SCOPE_WEBSITE = 'website';
    public const string NODE_SCOPE_STORE = 'store';
    public const int NODE_SCOPE_DEFAULT_ID = 0;

    public const int NODE_LEVEL_FAKE = 0;

    public const string META_NODE_TYPE_CHAPTER = 'chapter';
    public const string META_NODE_TYPE_SECTION = 'section';
    public const string META_NODE_TYPE_FIRST = 'start';
    public const string META_NODE_TYPE_NEXT = 'next';
    public const string META_NODE_TYPE_PREVIOUS = 'prev';

    protected ?bool $_isInherited = null;

    protected ?Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection $_copyCollection = null;

    /**
     * @var array<string, Enterprise_Cms_Model_Hierarchy_Node>
     */
    protected array $_metaNodes = [];

    protected string $_scope = self::NODE_SCOPE_DEFAULT;

    protected int $_scopeId = self::NODE_SCOPE_DEFAULT_ID;

    /**
     * @var array<string, mixed>|false|null
     */
    protected array|false|null $_treeMetaData = null;

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(array $options = [])
    {
        parent::__construct();

        $scope = $options['scope'] ?? null;
        $scopeId = $options['scope_id'] ?? null;

        $this->setScope(is_string($scope) ? $scope : null);
        $this->setScopeId(is_int($scopeId) || is_string($scopeId) ? $scopeId : null);
    }

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_cms/hierarchy_node');
    }

    #[\Override]
    protected function _getResource(): Enterprise_Cms_Model_Resource_Hierarchy_Node
    {
        $resource = parent::_getResource();
        if (!$resource instanceof Enterprise_Cms_Model_Resource_Hierarchy_Node) {
            throw new Mage_Core_Exception('Hierarchy node resource is unavailable.');
        }
        return $resource;
    }

    #[\Override]
    public function getResource(): ?Enterprise_Cms_Model_Resource_Hierarchy_Node
    {
        $resource = parent::getResource();
        return $resource instanceof Enterprise_Cms_Model_Resource_Hierarchy_Node ? $resource : null;
    }

    public function setScope(?string $scope): static
    {
        if ($scope === self::NODE_SCOPE_STORE || $scope === self::NODE_SCOPE_WEBSITE) {
            $this->_scope = $scope;
        } else {
            $this->_scope = self::NODE_SCOPE_DEFAULT;
        }
        $this->_isInherited = null;
        return $this;
    }

    public function setScopeId(int|string|null $scopeId): static
    {
        $storeModel = Mage::getSingleton('adminhtml/system_store');
        $collection = [];
        if ($storeModel instanceof Mage_Adminhtml_Model_System_Store) {
            if ($this->_scope === self::NODE_SCOPE_STORE) {
                $collection = $storeModel->getStoreCollection();
            } elseif ($this->_scope === self::NODE_SCOPE_WEBSITE) {
                $collection = $storeModel->getWebsiteCollection();
            }
        }

        $isSet = false;
        foreach ($collection as $scope) {
            if ((string) $scope->getCode() === (string) $scopeId || (int) $scope->getId() === (int) $scopeId) {
                $isSet = true;
                $this->_scopeId = (int) $scope->getId();
            }
        }

        if (!$isSet) {
            $this->_scope = self::NODE_SCOPE_DEFAULT;
            $this->_scopeId = self::NODE_SCOPE_DEFAULT_ID;
        }
        $this->_isInherited = null;
        return $this;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getNodesData(): array
    {
        $nodes = [];
        $collection = $this->_getNodesCollection();

        $this->_isInherited = $this->getIsInherited(true);
        foreach ($collection as $item) {
            $this->_isInherited = false;
            if ((int) $item->getData('level') === self::NODE_LEVEL_FAKE) {
                continue;
            }
            $node = [
                'node_id' => $item->getId(),
                'parent_node_id' => $item->getData('parent_node_id'),
                'label' => $item->getData('label') ?? $item->getData('page_title'),
                'identifier' => $item->getData('identifier') ?? $item->getData('page_identifier'),
                'page_id' => $item->getData('page_id'),
            ];
            $nodes[] = Mage::helper('enterprise_cms/hierarchy')->copyMetaData($item->getData(), $node);
        }

        return $nodes;
    }

    public function getNodesCollection(): Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection
    {
        return $this->_getNodesCollection();
    }

    protected function _getNodesCollection(): Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection
    {
        $collection = $this->getCollection();
        if (!$collection instanceof Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection) {
            $collection = Mage::getResourceModel('enterprise_cms/hierarchy_node_collection');
        }
        if (!$collection instanceof Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection) {
            throw new Mage_Core_Exception('Hierarchy node collection is unavailable.');
        }

        return $collection
            ->joinCmsPage()
            ->addCmsPageInStoresColumn()
            ->joinMetaData()
            ->applyScope($this->_scope)
            ->applyScopeId($this->_scopeId)
            ->setOrderByLevel();
    }

    /**
     * @param array<int|string, mixed> $data
     * @param array<int, int|string> $remove
     */
    public function collectTree(array $data, array $remove): static
    {
        if ($data === []) {
            $nodes = [];
        } else {
            $nodes = [];
            foreach ($data as $v) {
                if (!is_array($v)) {
                    Mage::throwException(Mage::helper('enterprise_cms')->__('Invalid node data.'));
                }
                $required = [
                    'node_id', 'parent_node_id', 'page_id', 'label', 'identifier', 'level', 'sort_order',
                ];
                foreach ($required as $field) {
                    if (!array_key_exists($field, $v)) {
                        Mage::throwException(
                            Mage::helper('enterprise_cms')->__('Invalid node data.'),
                        );
                    }
                }
                $parentNodeId = empty($v['parent_node_id']) ? 0 : $v['parent_node_id'];
                $pageId = empty($v['page_id']) ? null : (int) $v['page_id'];
                $nodeId = (string) $v['node_id'];
                $identifier = (string) ($v['identifier'] ?? '');

                $_node = [
                    'node_id' => str_starts_with($nodeId, '_') ? null : (int) $nodeId,
                    'page_id' => $pageId,
                    'label' => $pageId ? null : $v['label'],
                    'identifier' => $pageId ? null : ($v['identifier'] !== null ? $identifier : null),
                    'level' => (int) $v['level'],
                    'sort_order' => (int) $v['sort_order'],
                    'request_url' => $identifier,
                    'scope' => $this->_scope,
                    'scope_id' => $this->_scopeId,
                ];

                $nodes[$parentNodeId][$nodeId] = Mage::helper('enterprise_cms/hierarchy')
                    ->copyMetaData($v, $_node);
            }
        }

        $resource = $this->_getResource();
        $resource->beginTransaction();
        try {
            if (!empty($remove)) {
                $resource->dropNodes($remove);
            }
            $this->_collectTree($nodes, $this->getId(), $this->getData('request_url'), $this->getId(), 0);
            $resource->addEmptyNode($this->_scope, $this->_scopeId);
            $resource->commit();
        } catch (\Throwable $e) {
            $resource->rollBack();
            throw $e;
        }

        return $this;
    }

    public function deleteByScope(string $scope, int $scopeId): static
    {
        $this->_getResource()->deleteByScope($scope, $scopeId);
        return $this;
    }

    /**
     * @param array<int|string, array<int|string, array<string, mixed>>> $nodes
     */
    protected function _collectTree(
        array $nodes,
        int|string|null $parentNodeId,
        int|string|null $path = '',
        int|string|null $xpath = '',
        int|string $level = 0,
    ): static {
        if (!isset($nodes[$level])) {
            return $this;
        }
        foreach ($nodes[$level] as $k => $v) {
            $v['parent_node_id'] = $parentNodeId;
            $path = (string) $path;
            $requestUrl = (string) ($v['request_url'] ?? '');
            if ($path !== '') {
                $v['request_url'] = $path . '/' . $requestUrl;
            } else {
                $v['request_url'] = $requestUrl;
            }

            $xpathString = (string) $xpath;
            if ($xpathString !== '') {
                $v['xpath'] = $xpathString . '/';
            } else {
                $v['xpath'] = '';
            }

            $object = clone $this;
            $object->setData($v)->save();

            if (isset($nodes[$k])) {
                $this->_collectTree($nodes, $object->getId(), $object->getData('request_url'), $object->getData('xpath'), $k);
            }
        }
        return $this;
    }

    public function setCollectActivePagesOnly(bool $flag): static
    {
        $flag = (bool) $flag;
        $this->setData('collect_active_pages_only', $flag);
        $this->_getResource()->setAppendActivePagesOnly($flag);
        return $this;
    }

    public function setCollectIncludedPagesOnly(bool $flag): static
    {
        $flag = (bool) $flag;
        $this->setData('collect_included_pages_only', $flag);
        $this->_getResource()->setAppendIncludedPagesOnly($flag);
        return $this;
    }

    public function getIdentifier(): ?string
    {
        $identifier = $this->_getData('identifier');
        $identifier ??= $this->_getData('page_identifier');
        return $identifier === null ? null : (string) $identifier;
    }

    public function isUseDefaultIdentifier(): bool
    {
        return $this->_getData('identifier') === null;
    }

    public function getLabel(): ?string
    {
        $label = $this->_getData('label');
        $label ??= $this->_getData('page_title');
        return $label === null ? null : (string) $label;
    }

    public function isUseDefaultLabel(): bool
    {
        return $this->_getData('label') === null;
    }

    public function loadByRequestUrl(?string $url): static
    {
        $this->_getResource()->loadByRequestUrl($this, $url);
        $this->_afterLoad();
        $this->setOrigData();
        return $this;
    }

    public function loadFirstChildByParent(int|string|null $parentNodeId): static
    {
        $this->_getResource()->loadFirstChildByParent($this, $parentNodeId);
        $this->_afterLoad();
        $this->setOrigData();
        return $this;
    }

    public function updateRewriteUrls(Mage_Cms_Model_Page $page): static
    {
        $resource = $this->_getResource();
        $xpaths = $resource->getTreeXpathsByPage((int) $page->getId());
        foreach ($xpaths as $xpath) {
            $resource->updateRequestUrlsForTreeByXpath($xpath);
        }
        return $this;
    }

    public function checkIdentifier(?string $identifier, Mage_Core_Model_Store|int|string|null $storeId = null): bool
    {
        $storeId = (int) Mage::app()->getStore($storeId)->getId();
        return $this->_getResource()->checkIdentifier($identifier, $storeId);
    }

    public function getMetaNodeByType(string $type): Enterprise_Cms_Model_Hierarchy_Node
    {
        if (!isset($this->_metaNodes[$type])) {
            $model = Mage::getModel('enterprise_cms/hierarchy_node');
            if (!$model instanceof self) {
                throw new Mage_Core_Exception('Hierarchy node model is unavailable.');
            }
            $data = $this->_getResource()->getMetaNodeDataByType($this, $type);
            if (is_array($data)) {
                $model->setData($data);
            }
            $this->_metaNodes[$type] = $model;
        }

        return $this->_metaNodes[$type];
    }

    public function getUrl(Mage_Core_Model_Store|int|string|null $store = null): string
    {
        return Mage::app()->getStore($store)->getUrl('', [
            '_direct' => trim((string) $this->getData('request_url')),
        ]);
    }

    public function setTreeMaxDepth(int $depth): static
    {
        $this->setData('tree_max_depth', (int) $depth);
        return $this;
    }

    public function setTreeIsBrief(bool $brief): static
    {
        $this->setData('tree_is_brief', (bool) $brief);
        return $this;
    }

    /**
     * @return array<int|string, array<int|string, Enterprise_Cms_Model_Hierarchy_Node>>
     */
    public function getTreeSlice(int $up = 0, int $down = 0): array
    {
        $maxDepth = $this->getData('tree_max_depth');
        $isBrief = $this->getData('tree_is_brief');
        $data = $this->_getResource()
            ->setTreeMaxDepth((int) $maxDepth)
            ->setTreeIsBrief((bool) $isBrief)
            ->getTreeSlice($this, $up, $down);

        $blankModel = Mage::getModel('enterprise_cms/hierarchy_node');
        if (!$blankModel instanceof self) {
            throw new Mage_Core_Exception('Hierarchy node model is unavailable.');
        }
        foreach ($data as $parentId => $children) {
            foreach ($children as $childId => $child) {
                $newModel = clone $blankModel;
                $data[$parentId][$childId] = $newModel->setData($child);
            }
        }
        return $data;
    }

    /**
     * @return array<int|string, Enterprise_Cms_Model_Hierarchy_Node>
     */
    public function getParentNodeChildren(): array
    {
        $children = $this->_getResource()->getParentNodeChildren($this);
        $blankModel = Mage::getModel('enterprise_cms/hierarchy_node');
        if (!$blankModel instanceof self) {
            throw new Mage_Core_Exception('Hierarchy node model is unavailable.');
        }
        foreach ($children as $childId => $child) {
            $newModel = clone $blankModel;
            $children[$childId] = $newModel->setData($child);
        }
        return $children;
    }

    public function loadPageData(): static
    {
        if ($this->getData('page_id') && !$this->getData('page_identifier')) {
            $this->_getResource()->loadPageData($this);
        }

        return $this;
    }

    /**
     * @param array<int|string, int|string> $nodes
     */
    public function appendPageToNodes(Mage_Cms_Model_Page $page, array $nodes): static
    {
        $collection = $this->getCollection();
        if (!$collection instanceof Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection) {
            $collection = Mage::getResourceModel('enterprise_cms/hierarchy_node_collection');
        }
        if (!$collection instanceof Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection) {
            throw new Mage_Core_Exception('Hierarchy node collection is unavailable.');
        }
        $parentNodes = $collection
            ->joinPageExistsNodeInfo($page)
            ->applyPageExistsOrNodeIdFilter(array_keys($nodes), $page);

        $pageData = [
            'page_id' => $page->getId(),
            'identifier' => null,
            'label' => null,
        ];

        $removeFromNodes = [];

        foreach ($parentNodes as $node) {
            $nodeId = $node->getId();
            if (isset($nodes[$nodeId])) {
                $sortOrder = $nodes[$nodeId];
                if ($node->getData('page_exists')) {
                    continue;
                }
                $parentId = (int) $nodeId;
                $node->addData($pageData)
                    ->setData('parent_node_id', $parentId)
                    ->unsetData((string) $this->getIdFieldName())
                    ->setData('level', (int) $node->getData('level') + 1)
                    ->setData('sort_order', (int) $sortOrder)
                    ->setData('request_url', (string) $node->getData('request_url') . '/' . $page->getIdentifier())
                    ->setData('xpath', (string) $node->getData('xpath') . '/')
                    ->save();
            } elseif ($nodeId !== null) {
                $removeFromNodes[] = $nodeId;
            }
        }

        if (!empty($removeFromNodes)) {
            $this->_getResource()->removePageFromNodes((int) $page->getId(), $removeFromNodes);
        }

        return $this;
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getTreeMetaData(): array|false
    {
        $this->_treeMetaData ??= $this->_getResource()->getTreeMetaData($this);

        return $this->_treeMetaData;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMetadataPagerParams(): ?array
    {
        $values = [
            Enterprise_Cms_Helper_Hierarchy::METADATA_VISIBILITY_YES,
            Enterprise_Cms_Helper_Hierarchy::METADATA_VISIBILITY_NO,
        ];

        return $this->_getResource()->getParentMetadataParams($this, 'pager_visibility', $values);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMetadataContextMenuParams(): ?array
    {
        if ($this->getData('menu_excluded') == 1) {
            return null;
        }

        $params = $this->_getResource()->getParentMetadataParams($this, 'menu_excluded', [1]);
        if ($params !== null && (int) ($params['level'] ?? 0) > 1) {
            return null;
        }

        $params = $this->_getResource()->getTreeMetaData($this);
        if (isset($params['menu_visibility']) && $params['menu_visibility'] == 1) {
            return $params;
        }

        return null;
    }

    public function getMenuLayout(): ?Maho\DataObject
    {
        $rootParams = $this->_getResource()->getTreeMetaData($this);
        if (!is_array($rootParams) || !array_key_exists('menu_layout', $rootParams)) {
            return null;
        }
        $layoutCode = (string) $rootParams['menu_layout'];
        if (!$layoutCode) {
            $layoutCode = (string) Mage::getStoreConfig('cms/hierarchy/menu_layout');
        }
        if (!$layoutCode) {
            return null;
        }
        $config = Mage::getSingleton('enterprise_cms/hierarchy_config');
        if (!$config instanceof Enterprise_Cms_Model_Hierarchy_Config) {
            return null;
        }
        $layout = $config->getContextMenuLayout($layoutCode);
        return $layout !== false ? $layout : null;
    }

    #[\Override]
    protected function _afterSave(): static
    {
        parent::_afterSave();
        $this->_getResource()->saveMetaData($this);

        return $this;
    }

    public function copyTo(string $scope, int $scopeId): static
    {
        if ($this->_scope == $scope && $this->_scopeId == $scopeId) {
            return $this;
        }

        $resource = $this->_getResource();
        $resource->deleteByScope($scope, $scopeId);

        if (!$this->_copyCollection) {
            $collection = $this->getCollection();
            if (!$collection instanceof Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection) {
                $collection = Mage::getResourceModel('enterprise_cms/hierarchy_node_collection');
            }
            if (!$collection instanceof Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection) {
                throw new Mage_Core_Exception('Hierarchy node collection is unavailable.');
            }
            $this->_copyCollection = $collection
                ->applyScope($this->_scope)
                ->applyScopeId($this->_scopeId)
                ->joinCmsPage()
                ->joinMetaData();
        }
        $resource->copyTo($scope, $scopeId, $this->_copyCollection);
        return $this;
    }

    public function getIsInherited(bool $soft = false): bool
    {
        if ($this->_isInherited === null) {
            if ($this->getScope() === self::NODE_SCOPE_DEFAULT) {
                $this->_isInherited = false;
            } elseif (!$soft) {
                $this->_isInherited = $this->_getResource()->getIsInherited($this->_scope, $this->_scopeId);
            } else {
                return true;
            }
        }

        return $this->_isInherited;
    }

    public function getHeritage(): Enterprise_Cms_Model_Hierarchy_Node
    {
        if ($this->getIsInherited()) {
            $helper = Mage::helper('enterprise_cms/hierarchy');
            if (!$helper instanceof Enterprise_Cms_Helper_Hierarchy) {
                return $this;
            }
            $parentScope = $helper->getParentScope($this->_scope, $this->_scopeId);
            if ($parentScope === null) {
                return $this;
            }
            $parentScopeNode = Mage::getModel('enterprise_cms/hierarchy_node', [
                'scope' => $parentScope[0],
                'scope_id' => $parentScope[1],
            ]);
            if (!$parentScopeNode instanceof self) {
                return $this;
            }
            if ($parentScopeNode->getIsInherited()) {
                $parentScope = $helper->getParentScope($parentScope[0], $parentScope[1]);
                if ($parentScope === null) {
                    return $parentScopeNode;
                }
                $parentScopeNode = Mage::getModel('enterprise_cms/hierarchy_node', [
                    'scope' => $parentScope[0],
                    'scope_id' => $parentScope[1],
                ]);
                if (!$parentScopeNode instanceof self) {
                    return $this;
                }
            }
            return $parentScopeNode;
        }

        return $this;
    }

    public function getScope(): string
    {
        return $this->_scope;
    }

    public function getScopeId(): int
    {
        return $this->_scopeId;
    }
}
