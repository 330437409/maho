<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Events edit form category selector
 */
class Enterprise_CatalogEvent_Block_Adminhtml_Event_Edit_Category extends Mage_Adminhtml_Block_Catalog_Category_Abstract
{
    /**
     * Set custom template for the block
     */
    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('enterprise/catalogevent/categories.phtml');
    }

    /**
     * Get categories tree as recursive array
     *
     * @return ($asJson is true ? string : array<array-key, mixed>)
     */
    public function getTreeArray(
        int|string|null $parentId = null,
        bool $asJson = false,
        int $recursionLevel = 3,
    ): string|array {
        $result = [];
        if ($parentId) {
            /** @var Mage_Catalog_Model_Category $category */
            $category = Mage::getModel('catalog/category')->load((int) $parentId);
            if ($category && $category->getId()) {
                $node = $this->getNode($category, $recursionLevel);
                $tree = $node ? $this->_getNodesArray($node) : [];
                if (!empty($tree['children'])) {
                    $result = $tree['children'];
                }
            }
        } else {
            $root = $this->getRoot(null, $recursionLevel);
            if ($root) {
                $result = $this->_getNodesArray($root);
            }
        }
        if ($asJson) {
            return Mage::helper('core')->jsonEncode($result);
        }
        return $result;
    }

    /**
     * Convert categories tree node to array recursively
     *
     * @return array<string, mixed>
     */
    protected function _getNodesArray(Maho\Data\Tree\Node $node): array
    {
        $nodeId = (int) $node->getId();
        $name = (string) $node->getData('name');
        $level = (int) $node->getData('level');
        $productCount = (int) $node->getData('product_count');
        $childrenCount = (int) $node->getData('children_count');
        $isActive = (bool) $node->getData('is_active');
        $inEventCategoryIds = [];
        $helper = Mage::helper('enterprise_catalogevent/adminhtml_event');
        if ($helper instanceof Enterprise_CatalogEvent_Helper_Adminhtml_Event) {
            $inEventCategoryIds = array_map(intval(...), $helper->getInEventCategoryIds());
        }
        $disabled = $level <= 1 || in_array($nodeId, $inEventCategoryIds, true);

        $result = [
            'id' => $nodeId,
            'parent_id' => (int) $node->getData('parent_id'),
            'children_count' => $childrenCount,
            'is_active' => $isActive,
            'disabled' => $disabled,
            'name' => $this->escapeHtml($name),
            'text' => $this->escapeHtml($name) . ' (' . $productCount . ')',
            'title' => $this->escapeHtml($name),
            'level' => $level,
            'product_count' => $productCount,
            'type' => 'folder',
            'cls' => ($isActive ? '' : 'no-') . 'active-category' . ($disabled ? ' em' : ''),
            'expanded' => false,
        ];
        if ($childrenCount === 0 || $node->hasChildren()) {
            $children = [];
            $nodeChildren = $node->getChildren();
            if ($node->hasChildren() && $nodeChildren !== null) {
                foreach ($nodeChildren as $childNode) {
                    $children[] = $this->_getNodesArray($childNode);
                }
            }
            $result['children'] = $children;
            $result['expanded'] = !empty($children);
        }
        return $result;
    }

    /**
     * Get URL for categories tree ajax loader
     */
    #[\Override]
    public function getLoadTreeUrl(?bool $expanded = null): string
    {
        return $this->getUrl('*/*/categoriesJson');
    }

    /**
     * Get current URL for category click navigation
     *
     * @param array<string, mixed> $params
     */
    public function getCurrentUrl(array $params = []): string
    {
        $params['_current'] ??= true;
        return $this->getUrl('*/*/*', $params);
    }
}
