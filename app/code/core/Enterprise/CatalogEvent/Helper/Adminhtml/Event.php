<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Event adminhtml data helper
 */
class Enterprise_CatalogEvent_Helper_Adminhtml_Event extends Mage_Core_Helper_Abstract
{
    /**
     * Categories first and second level for admin
     */
    protected ?Maho\Data\Tree\Node\Collection $_categories = null;

    /**
     * List of category ids that already in events
     *
     * @var list<mixed>|null
     */
    protected ?array $_inEventCategoryIds = null;

    /**
     * Return first and second level categories
     */
    public function getCategories(): ?Maho\Data\Tree\Node\Collection
    {
        if ($this->_categories === null) {
            /** @var Mage_Catalog_Model_Resource_Category_Tree $tree */
            $tree = Mage::getModel('catalog/category')->getTreeModel();
            $tree->load(null, 2);
            $tree->addCollectionData(null, 'position');
            $root = $tree->getNodeById(Mage_Catalog_Model_Category::TREE_ROOT_ID);
            $this->_categories = $root?->getChildren();
        }
        return $this->_categories;
    }

    /**
     * Return first and second level categories for dropdown options
     *
     * @param array<int, int|string> $without
     * @return list<array<string, mixed>>
     */
    public function getCategoriesOptions(array $without = [], bool $emptyOption = false): array
    {
        $result = [];
        $categories = $this->getCategories();
        if ($categories !== null) {
            foreach ($categories as $category) {
                if (!in_array($category->getId(), $without)) {
                    $result[] = $this->_treeNodeToOption($category, $without);
                }
            }
        }

        if ($emptyOption) {
            array_unshift($result, [
                'label' => '',
                'value' => '',
            ]);
        }
        return $result;
    }

    /**
     * Convert tree node to dropdown option
     *
     * @param array<int, int|string> $without
     * @return array<string, mixed>
     */
    protected function _treeNodeToOption(Maho\Data\Tree\Node $node, array $without): array
    {
        $option = [];
        $option['label'] = $node->getData('name');
        if ((int) $node->getData('level') < 2) {
            $option['value'] = [];
            $children = $node->getChildren();
            if ($children !== null) {
                foreach ($children as $childNode) {
                    if (!in_array($childNode->getId(), $without)) {
                        $option['value'][] = $this->_treeNodeToOption($childNode, $without);
                    }
                }
            }
        } else {
            $option['value'] = $node->getId();
        }
        return $option;
    }

    /**
     * Search category in categories tree
     *
     * @param iterable<int, Maho\Data\Tree\Node> $categories
     */
    public function searchInCategories(
        iterable $categories,
        int|string $categoryId,
    ): Maho\Data\Tree\Node|false {
        foreach ($categories as $category) {
            if ($category->getId() == $categoryId) {
                return $category;
            }
            if ($category->hasChildren()) {
                $children = $category->getChildren();
                if ($children !== null) {
                    $foundCategory = $this->searchInCategories($children, $categoryId);
                    if ($foundCategory !== false) {
                        return $foundCategory;
                    }
                }
            }
        }
        return false;
    }

    /**
     * Return list of category ids that already in events
     *
     * @return list<mixed>
     */
    public function getInEventCategoryIds(): array
    {
        if ($this->_inEventCategoryIds === null) {
            /** @var Enterprise_CatalogEvent_Model_Resource_Event_Collection $collection */
            $collection = Mage::getResourceModel('enterprise_catalogevent/event_collection');
            $this->_inEventCategoryIds = $collection->getColumnValues('category_id');
        }
        return $this->_inEventCategoryIds;
    }
}
