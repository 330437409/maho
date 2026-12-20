<?php

/**
 * Enterprise CMS hierarchy observer.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Observer
{
    #[Maho\Config\Observer('cms_controller_router_match_before', id: 'enterprise_cms')]
    public function cmsControllerRouterMatchBefore(Maho\Event\Observer $observer): void
    {
        $helper = Mage::helper('enterprise_cms/hierarchy');
        if (!$helper instanceof Enterprise_Cms_Helper_Hierarchy || !$helper->isEnabled()) {
            return;
        }

        $event = $observer->getEvent();
        $condition = $event?->getData('condition');
        if (!$condition instanceof Maho\DataObject) {
            return;
        }

        $node = Mage::getModel('enterprise_cms/hierarchy_node', [
            'scope' => Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_STORE,
            'scope_id' => Mage::app()->getStore()->getId(),
        ]);
        if (!$node instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            return;
        }
        $node = $node->getHeritage();
        $requestUrl = (string) $condition->getData('identifier');
        $node->loadByRequestUrl($requestUrl);

        if ($node->checkIdentifier($requestUrl, Mage::app()->getStore())) {
            $condition->setContinue(false);
            if (!$node->getId()) {
                $collection = $node->getNodesCollection();
                foreach ($collection as $item) {
                    if ((string) $item->getData('page_identifier') === $requestUrl) {
                        $url = Mage::getUrl('', ['_direct' => (string) $item->getData('request_url')]);
                        $condition->setRedirectUrl($url);
                        break;
                    }
                }
            }
        }
        if (!$node->getId()) {
            return;
        }

        if (!$node->getData('page_id')) {
            $child = Mage::getModel('enterprise_cms/hierarchy_node', [
                'scope' => $node->getScope(),
                'scope_id' => $node->getScopeId(),
            ]);
            if (!$child instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                return;
            }
            $child->loadFirstChildByParent($node->getId());
            if (!$child->getId()) {
                return;
            }
            $url = Mage::getUrl('', ['_direct' => (string) $child->getData('request_url')]);
            $condition->setRedirectUrl($url);
        } else {
            if (!$node->getData('page_is_active')) {
                return;
            }

            Mage::register('current_cms_hierarchy_node', $node);

            $condition->setContinue(true);
            $condition->setIdentifier((string) $node->getData('page_identifier'));
        }
    }

    #[Maho\Config\Observer('cms_page_save_after', area: 'adminhtml', id: 'enterprise_cms_cms_page_save_after')]
    public function cmsPageSaveAfter(Maho\Event\Observer $observer): void
    {
        $page = $observer->getEvent()?->getData('object');
        if (!$page instanceof Mage_Cms_Model_Page) {
            return;
        }

        $helper = Mage::helper('enterprise_cms/hierarchy');
        if (!$helper instanceof Enterprise_Cms_Helper_Hierarchy || !$helper->isEnabled()) {
            return;
        }

        if ($page->dataHasChangedFor('identifier')) {
            $nodeModel = Mage::getSingleton('enterprise_cms/hierarchy_node');
            if ($nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                $nodeModel->updateRewriteUrls($page);
            }
        }

        $appendToNodes = $page->getData('append_to_nodes');
        $nodeModel = Mage::getSingleton('enterprise_cms/hierarchy_node');
        if ($nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            $nodeModel->appendPageToNodes($page, is_array($appendToNodes) ? $appendToNodes : []);
        }

        $nodesSortOrder = $page->getData('nodes_sort_order');
        if (is_array($nodesSortOrder)) {
            $resource = Mage::getResourceSingleton('enterprise_cms/hierarchy_node');
            if ($resource instanceof Enterprise_Cms_Model_Resource_Hierarchy_Node) {
                foreach ($nodesSortOrder as $nodeId => $value) {
                    $resource->updateSortOrder((int) $nodeId, (int) $value);
                }
            }
        }
    }

    #[Maho\Config\Observer('cms_page_save_before', area: 'adminhtml', id: 'enterprise_cms_cms_page_save_before')]
    public function cmsPageSaveBefore(Maho\Event\Observer $observer): void
    {
        $page = $observer->getEvent()?->getData('object');
        if (!$page instanceof Mage_Cms_Model_Page) {
            return;
        }

        if (!$page->getId()) {
            $page->setData('website_root', true);
        }

        $nodesDataRaw = $page->getData('nodes_data');
        $appendToNodes = [];
        $sortOrder = [];
        if ($nodesDataRaw) {
            try {
                $nodesData = Mage::helper('core')->jsonDecode((string) $nodesDataRaw);
                if (!is_array($nodesData)) {
                    $nodesData = null;
                }
            } catch (\JsonException) {
                $nodesData = null;
            }
            if (!empty($nodesData)) {
                foreach ($nodesData as $row) {
                    if (!is_array($row) || !isset($row['node_id'])) {
                        continue;
                    }
                    $nodeId = $row['node_id'];
                    if (!empty($row['page_exists'])) {
                        $appendToNodes[$nodeId] = 0;
                    }
                    $parentNodeId = $row['parent_node_id'] ?? null;
                    if ($parentNodeId !== null && isset($appendToNodes[$parentNodeId])) {
                        if (str_contains((string) $nodeId, '_')) {
                            $appendToNodes[$parentNodeId] = $row['sort_order'] ?? 0;
                        } else {
                            $sortOrder[$nodeId] = $row['sort_order'] ?? 0;
                        }
                    }
                }
            }
        }

        $page->setData('nodes_sort_order', $sortOrder);
        $page->setData('append_to_nodes', $appendToNodes);
    }

    #[Maho\Config\Observer('website_delete_after', area: 'adminhtml', id: 'enterprise_cms_delete_website')]
    public function deleteWebsite(Maho\Event\Observer $observer): void
    {
        $website = $observer->getEvent()?->getData('website');
        if (!$website instanceof Mage_Core_Model_Website) {
            return;
        }
        $nodeModel = Mage::getModel('enterprise_cms/hierarchy_node');
        if (!$nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            return;
        }
        $nodeModel->deleteByScope(Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_WEBSITE, (int) $website->getId());

        foreach ($website->getStoreIds() as $storeId) {
            $this->_cleanStoreFootprints((int) $storeId);
        }
    }

    #[Maho\Config\Observer('store_delete_after', area: 'adminhtml', id: 'enterprise_cms_delete_store')]
    public function deleteStore(Maho\Event\Observer $observer): void
    {
        $store = $observer->getEvent()?->getData('store');
        if (!$store instanceof Mage_Core_Model_Store || !$store->getId()) {
            return;
        }
        $this->_cleanStoreFootprints((int) $store->getId());
    }

    private function _cleanStoreFootprints(int $storeId): void
    {
        $nodeModel = Mage::getModel('enterprise_cms/hierarchy_node');
        if ($nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            $nodeModel->deleteByScope(Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_STORE, $storeId);
        }

        $widgetModel = Mage::getModel('widget/widget_instance');
        if (!$widgetModel instanceof Mage_Widget_Model_Widget_Instance) {
            return;
        }
        $widgets = $widgetModel->getResourceCollection();
        if (!$widgets instanceof Mage_Widget_Model_Resource_Widget_Instance_Collection) {
            return;
        }
        $widgets->addStoreFilter([$storeId], true)
            ->addFieldToFilter('instance_type', 'enterprise_cms/widget_node');

        foreach ($widgets as $widgetInstance) {
            if (!$widgetInstance instanceof Mage_Widget_Model_Widget_Instance) {
                continue;
            }
            $storeIds = array_values(array_filter(
                $widgetInstance->getStoreIds(),
                static fn(int $id): bool => $id !== $storeId,
            ));
            $widgetInstance->setStoreIds($storeIds);

            $widgetParams = $widgetInstance->getWidgetParameters();
            unset(
                $widgetParams['anchor_text_' . $storeId],
                $widgetParams['title_' . $storeId],
                $widgetParams['node_id_' . $storeId],
            );
            $widgetInstance->setWidgetParameters($widgetParams);

            $widgetInstance->save();
        }
    }

    /**
     * Handler for CMS hierarchy view logging.
     */
    public function postDispatchCmsHierachyView(mixed $config, mixed $eventModel): mixed
    {
        if ($eventModel instanceof Maho\DataObject) {
            $eventModel->setData('info', Mage::helper('enterprise_cms')->__('Tree Viewed'));
        }
        return $eventModel;
    }

    #[Maho\Config\Observer('cms_page_render', area: 'frontend', id: 'enterprise_cms_affect_page_render')]
    public function affectCmsPageRender(Maho\Event\Observer $observer): void
    {
        $helper = Mage::helper('enterprise_cms/hierarchy');
        $node = Mage::registry('current_cms_hierarchy_node');
        if (!$helper instanceof Enterprise_Cms_Helper_Hierarchy
            || !$helper->isEnabled()
            || !$node instanceof Enterprise_Cms_Model_Hierarchy_Node
        ) {
            return;
        }

        $action = $observer->getEvent()?->getData('controller_action');
        if (!$action instanceof Mage_Core_Controller_Varien_Action) {
            return;
        }
        $layout = $action->getLayout();
        $menuLayout = $node->getMenuLayout();
        if ($menuLayout === null) {
            return;
        }

        $loadedHandles = $layout->getUpdate()->getHandles();
        $allowedHandles = $menuLayout->getData('page_layout_handles');
        if (is_array($allowedHandles) && count($allowedHandles) > 0) {
            $allowedHandles = array_keys($allowedHandles);
            if (count(array_intersect($allowedHandles, $loadedHandles)) === 0) {
                return;
            }
        }

        $handle = $menuLayout->getData('layout_handle');
        if (is_string($handle) && $handle !== '') {
            $layout->getUpdate()->addHandle($handle);
        }
    }

    #[Maho\Config\Observer('page_block_html_topmenu_gethtml_before', id: 'enterprise_cms_add_topmenu_items')]
    public function addCmsToTopmenuItems(Maho\Event\Observer $observer): void
    {
        $topMenuRootNode = $observer->getEvent()?->getData('menu');
        if (!$topMenuRootNode instanceof Maho\Data\Tree\Node) {
            return;
        }

        $hierarchyModel = Mage::getModel('enterprise_cms/hierarchy_node', [
            'scope' => Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_STORE,
            'scope_id' => Mage::app()->getStore()->getId(),
        ]);
        if (!$hierarchyModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            return;
        }
        $hierarchyModel = $hierarchyModel->getHeritage();

        $nodes = $hierarchyModel->getNodesData();
        $tree = $topMenuRootNode->getTree();
        if (!$tree) {
            return;
        }

        $rootNodeId = (string) ($topMenuRootNode->getId() ?? '');
        $nodesFlatList = [
            $rootNodeId => $topMenuRootNode,
        ];

        $nodeModel = Mage::getModel('enterprise_cms/hierarchy_node');
        if (!$nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            return;
        }

        foreach ($nodes as $node) {
            $nodeData = Mage::getModel('enterprise_cms/hierarchy_node');
            if (!$nodeData instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                continue;
            }
            $nodeData->load($node['node_id']);

            $parentId = $nodeData->getData('parent_node_id');
            $topMenuVisibility = $nodeData->getData('top_menu_visibility');
            $topMenuExcluded = $nodeData->getData('top_menu_excluded');
            $pageId = $nodeData->getData('page_id');
            $pageIsActive = $nodeData->getData('page_is_active');
            if (!$nodeData->getId()
                || (!$parentId && !$topMenuVisibility)
                || ($parentId && $topMenuExcluded)
                || ($pageId && !$pageIsActive)
            ) {
                continue;
            }

            $menuNodeId = 'cms-hierarchy-node-' . $node['node_id'];
            $menuNodeData = [
                'name' => $nodeData->getLabel(),
                'id' => $menuNodeId,
                'url' => $nodeData->getUrl(),
                'is_active' => $this->_isCmsNodeActive($nodeData),
            ];

            $parentNodeId = !isset($node['parent_node_id']) ? $rootNodeId
                : 'cms-hierarchy-node-' . $node['parent_node_id'];
            $parentNode = $nodesFlatList[$parentNodeId] ?? null;
            if (!$parentNode) {
                continue;
            }

            $menuNode = new Maho\Data\Tree\Node($menuNodeData, 'id', $tree, $parentNode);
            $parentNode->addChild($menuNode);

            $nodesFlatList[$menuNodeId] = $menuNode;
        }
    }

    protected function _isCmsNodeActive(Enterprise_Cms_Model_Hierarchy_Node $cmsNode): bool
    {
        $currentNode = Mage::registry('current_cms_hierarchy_node');
        if (!$currentNode instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            return false;
        }

        $nodePathIds = explode('/', (string) $currentNode->getData('xpath'));

        return in_array((string) $cmsNode->getId(), $nodePathIds, true);
    }

    #[Maho\Config\Observer('cms_generate_breadcrumbs', id: 'enterprise_cms_generate_breadcrumbs')]
    public function cmsGenerateBreadcrumbs(Maho\Event\Observer $observer): void
    {
        $breadcrumbs = $observer->getEvent()?->getData('breadcrumbs');
        if (!$breadcrumbs instanceof Maho\DataObject) {
            return;
        }
        $crumbs = $breadcrumbs->getData('crumbs');
        if (!is_array($crumbs)) {
            $crumbs = [];
        }
        $breadcrumbsPage = null;
        if (isset($crumbs[1])) {
            $breadcrumbsPage = $crumbs[1];
            unset($crumbs[1]);
        }
        $currentNode = Mage::registry('current_cms_hierarchy_node');
        if ($currentNode instanceof Enterprise_Cms_Model_Hierarchy_Node) {
            $nodePathIds = explode('/', (string) $currentNode->getData('xpath'));
            foreach ($nodePathIds as $nodeId) {
                if ((string) $currentNode->getId() !== $nodeId) {
                    $node = Mage::getModel('enterprise_cms/hierarchy_node');
                    if ($node instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                        $node->load($nodeId);
                        if ($node->getId()) {
                            $crumbs[] = [
                                'crumbName' => 'cms_node_' . $node->getId(),
                                'crumbInfo' => [
                                    'label' => $node->getLabel(),
                                    'link' => $node->getUrl(),
                                    'title' => $node->getLabel(),
                                ],
                            ];
                        }
                    }
                }
            }
        }

        if ($breadcrumbsPage !== null) {
            $crumbs[] = $breadcrumbsPage;
        }

        $breadcrumbs->setData('crumbs', $crumbs);
    }
}
