<?php

/**
 * CMS Page Hierarchy tree nodes collection.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    protected ?Maho\Db\Select $_pageInStoresSelect = null;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_cms/hierarchy_node');
    }

    public function joinCmsPage(): static
    {
        if (!$this->getFlag('cms_page_data_joined')) {
            $select = $this->getSelect();
            if ($select) {
                $select->joinLeft(
                    ['page_table' => $this->getTable('cms/page')],
                    'main_table.page_id = page_table.page_id',
                    [
                        'page_title' => 'title',
                        'page_identifier' => 'identifier',
                    ],
                );
            }
            $this->setFlag('cms_page_data_joined', true);
        }
        return $this;
    }

    /**
     * @param Mage_Core_Model_Store|array<int, int>|int|null $store
     */
    public function addStoreFilter(Mage_Core_Model_Store|array|int|null $store, bool $withAdmin = true): static
    {
        if ($store instanceof Mage_Core_Model_Store) {
            $store = (int) $store->getId();
        }

        if ($withAdmin) {
            $storeIds = [Mage_Core_Model_App::ADMIN_STORE_ID, $store];
        } else {
            $storeIds = [$store];
        }

        $this->addCmsPageInStoresColumn();
        if ($this->_pageInStoresSelect) {
            $this->_pageInStoresSelect->where('store.store_id IN (?)', $storeIds);
        }
        $mainSelect = $this->getSelect();
        if ($mainSelect) {
            $mainSelect->having('main_table.page_id IS NULL OR page_in_stores IS NOT NULL');
        }
        return $this;
    }

    public function addCmsPageInStoresColumn(): static
    {
        if (!$this->getFlag('cms_page_in_stores_data_joined')) {
            $connection = $this->getConnection();
            $mainSelect = $this->getSelect();
            if (!$connection || !$mainSelect) {
                return $this;
            }
            $subSelect = $connection->select();
            $subSelect->from(['store' => $this->getTable('cms/page_store')], [])
                ->where('store.page_id = main_table.page_id');
            $helper = Mage::getResourceHelper('core');
            if ($helper instanceof Mage_Core_Model_Resource_Helper_Abstract
                && method_exists($helper, 'addGroupConcatColumn')
            ) {
                $subSelect = $helper->addGroupConcatColumn($subSelect, 'store_id', 'store_id');
            } else {
                $subSelect->columns(['store_id' => new Maho\Db\Expr('GROUP_CONCAT(store_id)')]);
            }
            $mainSelect->columns(['page_in_stores' => new Maho\Db\Expr('(' . $subSelect->assemble() . ')')]);

            $this->_pageInStoresSelect = $subSelect;
            $this->setFlag('cms_page_in_stores_data_joined', true);
        }
        return $this;
    }

    public function setTreeOrder(): static
    {
        if (!$this->getFlag('tree_order_added')) {
            $select = $this->getSelect();
            if ($select) {
                $select->order(['parent_node_id', 'level', 'main_table.sort_order']);
            }
            $this->setFlag('tree_order_added', true);
        }
        return $this;
    }

    public function setOrderByLevel(): static
    {
        $select = $this->getSelect();
        if ($select) {
            $select->order(['main_table.level', 'main_table.sort_order']);
        }
        return $this;
    }

    public function joinMetaData(): static
    {
        if (!$this->getFlag('meta_data_joined')) {
            $select = $this->getSelect();
            if ($select) {
                $select->joinLeft(
                    ['metadata_table' => $this->getTable('enterprise_cms/hierarchy_metadata')],
                    'main_table.node_id = metadata_table.node_id',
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
            }
            $this->setFlag('meta_data_joined', true);
        }
        return $this;
    }

    public function joinPageExistsNodeInfo(Mage_Cms_Model_Page|int|null $page): static
    {
        if (!$this->getFlag('page_exists_joined')) {
            if ($page instanceof Mage_Cms_Model_Page) {
                $page = (int) $page->getId();
            }

            $connection = $this->getConnection();
            $mainSelect = $this->getSelect();
            if (!$connection || !$mainSelect) {
                return $this;
            }

            $onClause = 'main_table.node_id = clone.parent_node_id AND clone.page_id = ?';
            $ifPageExistExpr = $connection->getCheckSql('clone.node_id IS NULL', '0', '1');
            $ifCurrentPageExpr = $connection->getCheckSql(
                $connection->quoteInto('main_table.page_id = ?', (int) $page),
                '1',
                '0',
            );
            $mainSelect->joinLeft(
                ['clone' => $this->getResource()->getMainTable()],
                $connection->quoteInto($onClause, (int) $page),
                ['page_exists' => $ifPageExistExpr, 'current_page' => $ifCurrentPageExpr],
            );

            $this->setFlag('page_exists_joined', true);
        }
        return $this;
    }

    /**
     * @param array<int|string> $nodeIds
     */
    public function applyPageExistsOrNodeIdFilter(array $nodeIds, Mage_Cms_Model_Page|int|null $page = null): static
    {
        if (!$this->getFlag('page_exists_or_node_id_filter_applied')) {
            if (!$this->getFlag('page_exists_joined')) {
                $this->joinPageExistsNodeInfo($page);
            }
            if (count($nodeIds) === 0) {
                $nodeIds = [0];
            }

            $select = $this->getSelect();
            if ($select) {
                $select->where('clone.node_id IS NOT NULL OR main_table.node_id IN (?)', $nodeIds);
            }
            $this->setFlag('page_exists_or_node_id_filter_applied', true);
        }

        return $this;
    }

    public function addLastChildSortOrderColumn(): static
    {
        if (!$this->getFlag('last_child_sort_order_column_added')) {
            $connection = $this->getConnection();
            $mainSelect = $this->getSelect();
            if ($connection && $mainSelect) {
                $subSelect = $connection->select();
                $subSelect->from($this->getResource()->getMainTable(), new Maho\Db\Expr('MAX(sort_order)'))
                    ->where('parent_node_id = main_table.node_id');
                $mainSelect->columns(['last_child_sort_order' => new Maho\Db\Expr('(' . $subSelect->assemble() . ')')]);
            }
            $this->setFlag('last_child_sort_order_column_added', true);
        }

        return $this;
    }

    public function applyRootNodeFilter(): static
    {
        $this->addFieldToFilter('parent_node_id', ['null' => true]);
        return $this;
    }

    public function applyScope(string $scope): static
    {
        $select = $this->getSelect();
        if ($select) {
            $select->where('main_table.scope = ?', $scope);
        }
        return $this;
    }

    public function applyScopeId(int $codeId): static
    {
        $select = $this->getSelect();
        if ($select) {
            $select->where('main_table.scope_id = ?', $codeId);
        }
        return $this;
    }
}
