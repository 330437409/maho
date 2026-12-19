<?php

/**
 * CMS page edit hierarchy tab block.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Adminhtml_Cms_Page_Edit_Tab_Hierarchy extends Mage_Adminhtml_Block_Template implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    /**
     * @var list<array<string, mixed>>|null
     */
    protected ?array $_nodes = null;

    public function getPage(): ?Mage_Cms_Model_Page
    {
        $page = Mage::registry('cms_page');
        return $page instanceof Mage_Cms_Model_Page ? $page : null;
    }

    public function getNodesJson(): string
    {
        return json_encode(
            $this->getNodes(),
            JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getNodes(): array
    {
        if ($this->_nodes === null) {
            $this->_nodes = [];
            $page = $this->getPage();
            if (!$page) {
                return $this->_nodes;
            }
            try {
                $data = Mage::helper('core')->jsonDecode((string) $page->getData('nodes_data'));
            } catch (\JsonException) {
                $data = null;
            }

            $nodeModel = Mage::getModel('enterprise_cms/hierarchy_node');
            $collection = $nodeModel instanceof Enterprise_Cms_Model_Hierarchy_Node ? $nodeModel->getCollection() : null;
            if (!$collection instanceof Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection) {
                return $this->_nodes;
            }
            $collection = $collection
                ->joinCmsPage()
                ->setOrderByLevel()
                ->joinPageExistsNodeInfo($page);

            if (is_array($data)) {
                foreach ($data as $v) {
                    if (!is_array($v)) {
                        continue;
                    }
                    $nodeId = $v['node_id'] ?? '';
                    $pageExists = isset($v['page_exists']) && (bool) $v['page_exists'];
                    $node = [
                        'node_id' => $nodeId,
                        'parent_node_id' => $v['parent_node_id'] ?? null,
                        'label' => (string) $this->escapeHtml((string) ($v['label'] ?? '')),
                        'page_exists' => $pageExists,
                        'page_id' => $v['page_id'] ?? null,
                        'current_page' => (bool) ($v['current_page'] ?? false),
                    ];
                    $item = $collection->getItemById($nodeId);
                    if ($item instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                        $node['assigned_to_stores'] = $this->getPageStoreIds($item);
                    } else {
                        $node['assigned_to_stores'] = [];
                    }

                    $this->_nodes[] = $node;
                }
            } else {
                foreach ($collection as $item) {
                    if (!$item instanceof Enterprise_Cms_Model_Hierarchy_Node) {
                        continue;
                    }
                    if ((int) $item->getData('level') === Enterprise_Cms_Model_Hierarchy_Node::NODE_LEVEL_FAKE) {
                        continue;
                    }
                    $node = [
                        'node_id' => $item->getId(),
                        'parent_node_id' => $item->getData('parent_node_id'),
                        'label' => (string) $this->escapeHtml((string) $item->getLabel()),
                        'page_exists' => (bool) $item->getData('page_exists'),
                        'page_id' => $item->getData('page_id'),
                        'current_page' => (bool) $item->getData('current_page'),
                        'assigned_to_stores' => $this->getPageStoreIds($item),
                    ];
                    $this->_nodes[] = $node;
                }
            }
        }
        return $this->_nodes;
    }

    /**
     * @return list<string>
     */
    public function getPageStoreIds(Enterprise_Cms_Model_Hierarchy_Node $node): array
    {
        $pageInStores = (string) $node->getData('page_in_stores');
        if (!$node->getData('page_id') || $pageInStores === '') {
            return [];
        }
        return explode(',', $pageInStores);
    }

    /**
     * @param array<string, mixed> $nodes
     */
    public function setNodes(array $nodes): static
    {
        $this->_nodes = array_values($nodes);
        return $this;
    }

    public function getSelectedNodeIds(): string
    {
        $page = $this->getPage();
        if (!$page) {
            return '';
        }
        if (!$page->hasData('node_ids')) {
            $ids = [];
            foreach ($this->getNodes() as $node) {
                if (!empty($node['page_exists'])) {
                    $ids[] = (string) $node['node_id'];
                }
            }
            return implode(',', $ids);
        }

        return (string) $page->getData('node_ids');
    }

    public function getCurrentPageJson(): string
    {
        $page = $this->getPage();
        if (!$page) {
            return '{}';
        }
        $data = [
            'label' => (string) ($page->getTitle() ?? ''),
            'id' => $page->getId(),
        ];

        return json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
        );
    }

    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_cms')->__('Hierarchy');
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return Mage::helper('enterprise_cms')->__('Hierarchy');
    }

    #[\Override]
    public function canShowTab(): bool
    {
        $page = $this->getPage();
        $helper = Mage::helper('enterprise_cms/hierarchy');
        if (!$page
            || !$page->getId()
            || !$helper instanceof Enterprise_Cms_Helper_Hierarchy
            || !$helper->isEnabled()
            || !Mage::getSingleton('admin/session')->isAllowed('cms/hierarchy')
        ) {
            return false;
        }
        return true;
    }

    #[\Override]
    public function isHidden(): bool
    {
        return false;
    }
}
