<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogPermissions
 */

declare(strict_types=1);

/**
 * Adminhtml observer
 */
class Enterprise_CatalogPermissions_Model_Adminhtml_Observer
{
    /**
     * Value when all websites or customer groups selected
     */
    public const int FORM_SELECT_ALL_VALUES = -1;

    /**
     * Category index queue
     *
     * @var list<string|int>
     */
    protected array $_indexQueue = [];

    /**
     * Product index queue
     *
     * @deprecated after 1.12.0.2
     *
     * @var list<mixed>
     */
    protected array $_indexProductQueue = [];

    /**
     * Save category permissions on category after save event
     */
    #[Maho\Config\Observer(
        'catalog_category_save_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_save_category_permissions',
    )]
    public function saveCategoryPermissions(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_catalogpermissions')->isEnabled()) {
            return $this;
        }

        $category = $observer->getEvent()?->getCategory();
        if (!$category instanceof Mage_Catalog_Model_Category) {
            return $this;
        }
        if ($category->hasData('permissions') && is_array($category->getData('permissions'))
            && Mage::getSingleton('admin/session')->isAllowed('catalog/enterprise_catalogpermissions')) {
            foreach ($category->getData('permissions') as $data) {
                if (!is_array($data)) {
                    continue;
                }
                $permission = Mage::getModel('enterprise_catalogpermissions/permission');
                if (!$permission instanceof Enterprise_CatalogPermissions_Model_Permission) {
                    continue;
                }
                if (!empty($data['id'])) {
                    $permission->load((int) $data['id']);
                }

                if (!empty($data['_deleted'])) {
                    if ($permission->getId()) {
                        $permission->delete();
                    }
                    continue;
                }

                if (($data['website_id'] ?? null) == self::FORM_SELECT_ALL_VALUES) {
                    $data['website_id'] = null;
                }

                if (($data['customer_group_id'] ?? null) == self::FORM_SELECT_ALL_VALUES) {
                    $data['customer_group_id'] = null;
                }

                $permission->addData($data);
                $categoryViewPermission = $permission->getGrantCatalogCategoryView();
                if (Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY == $categoryViewPermission) {
                    $permission->setGrantCatalogProductPrice(
                        Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY,
                    );
                }

                $productPricePermission = $permission->getGrantCatalogProductPrice();
                if (Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY == $productPricePermission) {
                    $permission->setGrantCheckoutItems(Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY);
                }
                $permission->setCategoryId($category->getId());
                $permission->save();
            }
            $this->_indexQueue[] = (string) $category->getPath();
        }
        return $this;
    }

    /**
     * Reindex category permissions on category move event
     */
    #[Maho\Config\Observer(
        'category_move',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_reindex_category_on_move',
    )]
    public function reindexCategoryPermissionOnMove(Maho\Event\Observer $observer): static
    {
        $category = Mage::getModel('catalog/category');
        if (!$category instanceof Mage_Catalog_Model_Category) {
            return $this;
        }
        $categoryId = $observer->getEvent()?->getCategoryId();
        $category->load(is_scalar($categoryId) ? (int) $categoryId : null);
        $this->_indexQueue[] = (string) $category->getPath();
        return $this;
    }

    /**
     * Reindex permissions in queue on postdispatch
     */
    #[Maho\Config\Observer(
        'controller_action_postdispatch',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_reindex_permissions',
    )]
    public function reindexPermissions(Maho\Event\Observer $observer): static
    {
        if (!empty($this->_indexQueue)) {
            $indexer = Mage::getModel('enterprise_catalogpermissions/permission_index');
            if ($indexer instanceof Enterprise_CatalogPermissions_Model_Permission_Index) {
                foreach ($this->_indexQueue as $item) {
                    $indexer->reindex((string) $item);
                }
            }
            $this->_indexQueue = [];

            Mage::dispatchEvent('clean_cache_by_tags', ['tags' => [
                Mage_Catalog_Model_Category::CACHE_TAG,
            ]]);
        }

        return $this;
    }

    /**
     * Refresh category related cache on catalog permissions config save
     *
     * @deprecated after 1.13.0.0
     */
    public function cleanCacheOnConfigChange(Maho\Event\Observer $observer): static
    {
        Mage::dispatchEvent('clean_cache_by_tags', ['tags' => [
            Mage_Catalog_Model_Category::CACHE_TAG,
        ]]);
        $indexer = Mage::getModel('enterprise_catalogpermissions/permission_index');
        if ($indexer instanceof Enterprise_CatalogPermissions_Model_Permission_Index) {
            $indexer->reindex();
        }
        return $this;
    }

    /**
     * Rebuild index
     */
    #[Maho\Config\Observer(
        'customer_group_save_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_reindex_customer_group',
    )]
    public function reindex(Maho\Event\Observer $observer): static
    {
        $this->_indexQueue[] = '1';
        return $this;
    }

    /**
     * Add permission tab on category edit page
     */
    #[Maho\Config\Observer(
        'adminhtml_catalog_category_tabs',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_add_category_tab',
    )]
    public function addCategoryPermissionTab(Maho\Event\Observer $observer): static
    {
        if (!Mage::helper('enterprise_catalogpermissions')->isEnabled()) {
            return $this;
        }
        if (!Mage::getSingleton('admin/session')->isAllowed('catalog/enterprise_catalogpermissions')) {
            return $this;
        }

        $tabs = $observer->getEvent()?->getTabs();
        if (!$tabs instanceof Mage_Adminhtml_Block_Catalog_Category_Tabs) {
            return $this;
        }

        $tabs->addTab(
            'permissions',
            'enterprise_catalogpermissions/adminhtml_catalog_category_tab_permissions',
        );

        return $this;
    }

    /**
     * Apply categories and products permissions after reindex category products
     */
    #[Maho\Config\Observer(
        'enterprise_after_reindex_process_catalog_category_product',
        area: 'global',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_apply_after_reindex',
    )]
    #[Maho\Config\Observer(
        'admin_system_config_changed_section_catalog',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_apply_after_config_change',
    )]
    public function applyPermissionsAfterReindex(Maho\Event\Observer $observer): void
    {
        $indexer = Mage::getModel('enterprise_catalogpermissions/permission_index');
        if ($indexer instanceof Enterprise_CatalogPermissions_Model_Permission_Index) {
            $indexer->reindex();
        }
    }

    /**
     * Check permissions availability for current category
     *
     * @deprecated after 1.12.0.2
     */
    public function checkCategoryPermissions(Maho\Event\Observer $observer): static
    {
        $category = $observer->getEvent()?->getCategory();
        if (!$category instanceof Mage_Catalog_Model_Category) {
            return $this;
        }
        if (!Mage::helper('enterprise_catalogpermissions')->isAllowedCategory($category)
            && $category->hasData('permissions')
        ) {
            $category->unsetData('permissions');
        }

        return $this;
    }

    /**
     * Rebuild index for products
     *
     * @deprecated after 1.12.0.2
     */
    public function reindexProducts(): static
    {
        $this->_indexProductQueue[] = null;
        return $this;
    }

    /**
     * Rebuild index after product assigned websites
     *
     * @deprecated after 1.12.0.2
     */
    public function reindexAfterProductAssignedWebsite(Maho\Event\Observer $observer): static
    {
        $productIds = $observer->getEvent()?->getProducts();
        if (is_array($productIds)) {
            $this->_indexProductQueue = array_merge($this->_indexProductQueue, $productIds);
        }
        return $this;
    }

    /**
     * Save product permission index
     *
     * @deprecated after 1.12.0.2
     */
    public function saveProductPermissionIndex(Maho\Event\Observer $observer): static
    {
        $product = $observer->getEvent()?->getProduct();
        if ($product instanceof Maho\DataObject) {
            $this->_indexProductQueue[] = $product->getId();
        }
        return $this;
    }
}
