<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Collections limiter model
 */
class Enterprise_AdminGws_Model_Collections extends Enterprise_AdminGws_Model_Observer_Abstract
{
    /**
     * Limit store views collection. Adding limitation depending
     * on allowed group ids for user.
     */
    public function limitStores(Mage_Core_Model_Resource_Store_Collection $collection): void
    {
        if ($this->_role->getIsStoreViewLevel()) {
            $storeIds = array_map(intval(...), $this->_role->getStoreIds());
            $collection->addIdFilter(array_values(array_unique(array_merge($storeIds, [Mage_Core_Model_App::ADMIN_STORE_ID]))));
            return;
        }
        // Changed from filter by store id bc of case when
        // user creating new store view for allowed store group
        $groupIds = array_map(intval(...), $this->_role->getStoreGroupIds());
        $collection->addGroupFilter(array_values(array_unique(array_merge($groupIds, [0]))));
    }

    /**
     * Limit websites collection
     */
    public function limitWebsites(Mage_Core_Model_Resource_Website_Collection $collection): void
    {
        $collection->addIdFilter(array_merge(
            array_map(intval(...), $this->_role->getRelevantWebsiteIds()),
            [0],
        ));
        $collection->addFilterByGroupIds(array_merge(
            array_map(intval(...), $this->_role->getStoreGroupIds()),
            [0],
        ));
    }

    /**
     * Limit store groups collection
     */
    public function limitStoreGroups(Mage_Core_Model_Resource_Store_Group_Collection $collection): void
    {
        $collection->addFieldToFilter(
            'group_id',
            ['in' => array_merge(array_map(intval(...), $this->_role->getStoreGroupIds()), [0])],
        );
    }

    /**
     * Limit a collection by allowed stores without admin
     */
    public function addStoreFilterNoAdmin(Maho\Data\Collection\Db $collection): void
    {
        $this->invokeMethod($collection, 'addStoreFilter', $this->_role->getStoreIds(), false);
    }

    /**
     * Add filter by store views to a collection
     */
    public function addStoreFilter(Maho\Data\Collection\Db $collection): void
    {
        if ($collection instanceof Mage_Sales_Model_Resource_Order_Payment_Transaction_Collection
            && !$this->_role->getLimitInvoices()
        ) {
            return;
        }
        $storeIds = $this->_role->getStoreIds();

        if ($collection instanceof Mage_Tag_Model_Resource_Product_Collection) {
            $collection->getSelect()?->where('relation.store_id IN (?)', $storeIds);
            return;
        }
        if ($collection instanceof Mage_Tag_Model_Resource_Customer_Collection) {
            $collection->getSelect()?->where('tr.store_id IN (?)', $storeIds);
            return;
        }
        if ($collection instanceof Mage_Dataflow_Model_Resource_Profile_Collection) {
            $collection->getSelect()?->where('main_table.store_id IN (?)', array_merge([0], $storeIds));
            return;
        }
        if ($collection instanceof Mage_Checkout_Model_Resource_Agreement_Collection) {
            $this->limitCheckoutAgreements($collection);
            return;
        }
        if ($collection instanceof Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection) {
            $this->limitCmsHierarchyNodes($collection);
            return;
        }

        $this->invokeMethod($collection, 'addStoreFilter', $storeIds);
    }

    /**
     * Filter CMS hierarchy nodes by the allowed stores without using the broken
     * HAVING/GROUP_CONCAT implementation in Enterprise_Cms.
     */
    protected function limitCmsHierarchyNodes(Enterprise_Cms_Model_Resource_Hierarchy_Node_Collection $collection): void
    {
        $select = $collection->getSelect();
        $adapter = $collection->getConnection();
        if (!$select || !$adapter) {
            return;
        }
        $storeIds = array_values(array_unique(array_merge(
            array_map(intval(...), $this->_role->getStoreIds()),
            [Mage_Core_Model_App::ADMIN_STORE_ID],
        )));
        $pageStoreTable = $collection->getTable('cms/page_store');
        $storeCondition = $adapter->quoteInto('hierarchy_store.store_id IN (?)', $storeIds);
        $select->where(
            'main_table.page_id IS NULL OR EXISTS ('
            . 'SELECT 1 FROM ' . $pageStoreTable . ' AS hierarchy_store'
            . ' WHERE hierarchy_store.page_id = main_table.page_id AND ' . $storeCondition
            . ')',
        );
    }

    /**
     * Limit products collection
     */
    public function limitProducts(Mage_Catalog_Model_Resource_Product_Collection $collection): void
    {
        if (!$this->_role->getIsAll()) {
            $relevantWebsiteIds = $this->_role->getRelevantWebsiteIds();
            $websiteIds = [];
            $filters = $collection->getLimitationFilters();

            if (isset($filters['website_ids'])) {
                $websiteIds = (array) $filters['website_ids'];
            }
            if (isset($filters['store_id'])) {
                $websiteIds[] = Mage::app()->getStore((int) $filters['store_id'])->getWebsiteId();
            }

            if (count($websiteIds)) {
                $collection->addWebsiteFilter(array_intersect($websiteIds, $relevantWebsiteIds));
            } else {
                $collection->addWebsiteFilter($relevantWebsiteIds);
            }
        }

        $ownerCode = Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE;
        $helper = Mage::helper('enterprise_admingws');
        $hasOwnerAttribute = $helper instanceof Enterprise_AdminGws_Helper_Data
            && $helper->getProductAttributeIdByCode($ownerCode) !== null;
        if ($hasOwnerAttribute) {
            $collection->addAttributeToSelect($ownerCode);
        }

        if ($this->_role->getCategoryMode() === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED) {
            $categoryIds = $this->_role->getEditableCategoryIds();
            $select = $collection->getSelect();
            if (!$select) {
                return;
            }
            if ($categoryIds === []) {
                $select->where('1 = 0');
                return;
            }
            $resource = Mage::getSingleton('core/resource');
            if (!$resource instanceof Mage_Core_Model_Resource) {
                $select->where('1 = 0');
                return;
            }
            $select->where(
                'e.entity_id IN (SELECT product_id FROM ' . $resource->getTableName('catalog/category_product')
                . ' WHERE category_id IN (?))',
                $categoryIds,
            );
        }

        $productMode = $this->_role->getProductMode();
        if ($productMode === Enterprise_AdminGws_Model_Role::PRODUCT_MODE_SELECTED) {
            $productIds = $this->_role->getSelectedProductIds();
            $select = $collection->getSelect();
            if ($select) {
                if ($productIds === []) {
                    $select->where('1 = 0');
                } else {
                    $select->where('e.entity_id IN (?)', $productIds);
                }
            }
        } elseif ($productMode === Enterprise_AdminGws_Model_Role::PRODUCT_MODE_OWN) {
            $userId = $this->_role->getCurrentAdminUserId();
            if (!$hasOwnerAttribute || $userId <= 0) {
                $collection->getSelect()?->where('1 = 0');
            } else {
                $collection->addAttributeToFilter($ownerCode, ['eq' => $userId]);
            }
        } elseif ($productMode === Enterprise_AdminGws_Model_Role::PRODUCT_MODE_ROLE) {
            $userIds = $this->_role->getCurrentRoleUserIds();
            if (!$hasOwnerAttribute || $userIds === []) {
                $collection->getSelect()?->where('1 = 0');
            } else {
                $collection->addAttributeToFilter($ownerCode, ['in' => $userIds]);
            }
        }
    }

    /**
     * Limit customers collection
     */
    public function limitCustomers(Mage_Customer_Model_Resource_Customer_Collection $collection): void
    {
        $collection->addAttributeToFilter(
            'website_id',
            ['website_id' => ['in' => $this->_role->getRelevantWebsiteIds()]],
        );
    }

    /**
     * Limit reviews collection
     */
    public function limitReviews(Mage_Review_Model_Resource_Review_Collection $collection): void
    {
        $collection->addStoreFilter($this->_role->getStoreIds());
    }

    /**
     * Limit product reviews collection
     */
    public function limitProductReviews(Mage_Review_Model_Resource_Review_Product_Collection $collection): void
    {
        $collection->setStoreFilter($this->_role->getStoreIds());
    }

    /**
     * Limit online visitor log collection
     */
    public function limitOnlineCustomers(Mage_Log_Model_Resource_Visitor_Online_Collection $collection): void
    {
        $collection->addWebsiteFilter($this->_role->getRelevantWebsiteIds());
    }

    /**
     * Limit GCA collection
     */
    public function limitGiftCardAccounts(object $collection): void
    {
        $this->invokeMethod($collection, 'addWebsiteFilter', $this->_role->getRelevantWebsiteIds());
    }

    /**
     * Limit Maho gift cards collection by allowed websites
     */
    public function limitGiftCards(Maho\Data\Collection\Db $collection): void
    {
        $websiteIds = array_map(intval(...), $this->_role->getRelevantWebsiteIds());
        if ($websiteIds === []) {
            $collection->getSelect()?->where('1 = 0');
            return;
        }
        if ($this->_role->getIsStoreViewLevel()) {
            $select = $collection->getSelect();
            if (!$select) {
                return;
            }
            $resource = Mage::getSingleton('core/resource');
            if (!$resource instanceof Mage_Core_Model_Resource) {
                $select->where('1 = 0');
                return;
            }
            $websiteTable = $resource->getTableName('giftcard/website');
            $select->where('main_table.giftcard_id IN (SELECT giftcard_id FROM ' . $websiteTable . ')');
            $select->where(
                'main_table.giftcard_id NOT IN (SELECT giftcard_id FROM ' . $websiteTable
                . ' WHERE website_id NOT IN (?))',
                $websiteIds,
            );
            return;
        }
        if (is_callable([$collection, 'addWebsiteIdsFilter'])) {
            $this->invokeMethod($collection, 'addWebsiteIdsFilter', $websiteIds);
            return;
        }
        $this->invokeMethod($collection, 'addWebsiteFilter', $websiteIds);
    }

    /**
     * Limit Maho gift card history collection by allowed websites
     */
    public function limitGiftCardHistory(Maho\Data\Collection\Db $collection): void
    {
        $select = $collection->getSelect();
        if (!$select) {
            return;
        }

        $websiteIds = array_map(intval(...), $this->_role->getRelevantWebsiteIds());
        if ($websiteIds === []) {
            $select->where('1 = 0');
            return;
        }

        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            $select->where('1 = 0');
            return;
        }

        $websiteTable = $resource->getTableName('giftcard/website');
        if ($this->_role->getIsStoreViewLevel()) {
            $select->where('main_table.giftcard_id IN (SELECT giftcard_id FROM ' . $websiteTable . ')');
            $select->where(
                'main_table.giftcard_id NOT IN (SELECT giftcard_id FROM ' . $websiteTable
                . ' WHERE website_id NOT IN (?))',
                $websiteIds,
            );
            return;
        }

        $select->where(
            'main_table.giftcard_id IN (SELECT giftcard_id FROM '
            . $websiteTable
            . ' WHERE website_id IN (?))',
            $websiteIds,
        );
    }

    /**
     * Limit Reward Points history collection
     */
    public function limitRewardHistoryWebsites(object $collection): void
    {
        $this->invokeMethod($collection, 'addWebsiteFilter', $this->_role->getRelevantWebsiteIds());
    }

    /**
     * Limit Reward Points balance collection
     */
    public function limitRewardBalanceWebsites(object $collection): void
    {
        $this->invokeMethod($collection, 'addWebsiteFilter', $this->_role->getRelevantWebsiteIds());
    }

    /**
     * Limit store credit collection
     */
    public function limitStoreCredits(object $collection): void
    {
        $this->invokeMethod($collection, 'addWebsitesFilter', $this->_role->getRelevantWebsiteIds());
    }

    /**
     * Limit store credit history collection
     */
    public function limitStoreCreditsHistory(object $collection): void
    {
        $this->invokeMethod($collection, 'addWebsitesFilter', $this->_role->getRelevantWebsiteIds());
    }

    /**
     * Limit Catalog events collection
     */
    public function limitCatalogEvents(Enterprise_CatalogEvent_Model_Resource_Event_Collection $collection): void
    {
        $collection->capByCategoryPaths($this->_role->getAllowedRootCategories());
    }

    /**
     * Limit catalog categories collection
     */
    public function limitCatalogCategories(Mage_Catalog_Model_Resource_Category_Collection $collection): void
    {
        if (!$this->_role->getIsAll()) {
            $collection->addPathsFilter($this->_role->getAllowedRootCategories());
        }
        if ($this->_role->getCategoryMode() === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED) {
            $categoryIds = $this->_role->getAllowedCategoryIds();
            $select = $collection->getSelect();
            if (!$select) {
                return;
            }
            if ($categoryIds === []) {
                $select->where('1 = 0');
                return;
            }
            $select->where('e.entity_id IN (?)', $categoryIds);
        }
    }

    /**
     * Limit product attribute collection to explicitly allowed attributes.
     */
    public function limitProductAttributes(Mage_Catalog_Model_Resource_Product_Attribute_Collection $collection): void
    {
        if ($this->_role->getAttributeMode() !== Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED) {
            return;
        }
        $select = $collection->getSelect();
        if (!$select) {
            return;
        }
        $attributeIds = $this->_role->getSelectedAttributeIds();
        if ($attributeIds === []) {
            $select->where('1 = 0');
            return;
        }
        $select->where('main_table.attribute_id IN (?)', $attributeIds);
    }

    /**
     * Limit product attribute set collection to sets without restricted product attributes.
     */
    public function limitProductAttributeSets(Mage_Eav_Model_Resource_Entity_Attribute_Set_Collection $collection): void
    {
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data) {
            return;
        }
        $restrictedSetIds = $helper->getRestrictedProductAttributeSetIds();
        if ($restrictedSetIds === []) {
            return;
        }
        $collection->addFieldToFilter('attribute_set_id', ['nin' => $restrictedSetIds]);
    }

    /**
     * Limit core URL rewrites
     */
    public function limitCoreUrlRewrites(Mage_Core_Model_Resource_Url_Rewrite_Collection $collection): void
    {
        $collection->addStoreFilter($this->_role->getStoreIds(), false);
    }

    /**
     * Limit ratings collection
     */
    public function limitRatings(Mage_Rating_Model_Resource_Rating_Collection $collection): void
    {
        $collection->setStoreFilter($this->_role->getStoreIds());
    }

    /**
     * Add store_id attribute to filter of EAV-collection
     */
    public function addStoreAttributeToFilter(Maho\Data\Collection\Db $collection): void
    {
        if ($collection instanceof Mage_Sales_Model_Resource_Order_Collection && !$this->_role->getLimitOrders()) {
            return;
        }
        if ($collection instanceof Mage_Sales_Model_Resource_Order_Invoice_Collection && !$this->_role->getLimitInvoices()) {
            return;
        }
        if ($collection instanceof Mage_Sales_Model_Resource_Order_Shipment_Collection && !$this->_role->getLimitShipments()) {
            return;
        }
        if ($collection instanceof Mage_Sales_Model_Resource_Order_Creditmemo_Collection && !$this->_role->getLimitMemos()) {
            return;
        }
        $condition = ['in' => $this->_role->getStoreIds()];
        if ($collection instanceof Mage_Eav_Model_Entity_Collection_Abstract
            || $collection instanceof Mage_Sales_Model_Resource_Collection_Abstract
        ) {
            $collection->addAttributeToFilter('store_id', $condition);
            return;
        }
        $this->invokeMethod($collection, 'addAttributeToFilter', 'store_id', $condition);
    }

    /**
     * Filter checkout agreements collection by allowed stores
     */
    public function limitCheckoutAgreements(Mage_Checkout_Model_Resource_Agreement_Collection $collection): void
    {
        $storeIds = $this->_role->getStoreIds();
        $collection->setIsStoreFilterWithAdmin(false);

        if (count($storeIds) === 1) {
            $collection->addStoreFilter((int) reset($storeIds));
            return;
        }

        $alias = 'store_table_' . implode('_', $storeIds);
        if ($collection->getFlag($alias)) {
            return;
        }

        $select = $collection->getSelect();
        if ($select) {
            $select->join(
                [$alias => $collection->getTable('checkout/agreement_store')],
                'main_table.agreement_id = ' . $alias . '.agreement_id',
                [],
            )->group('main_table.agreement_id');
            if ($storeIds) {
                $select->where($alias . '.store_id IN (?)', $storeIds);
            } else {
                $select->where('1 = 0');
            }
        }
        $collection->setFlag($alias, true);
    }

    /**
     * Filter admin roles collection by allowed stores and allowed admin roles
     */
    public function limitAdminPermissionRoles(Mage_Core_Model_Resource_Db_Collection_Abstract $collection): void
    {
        $resource = Mage::getResourceModel('enterprise_admingws/collections');
        if ($resource instanceof Enterprise_AdminGws_Model_Resource_Collections) {
            $limited = $resource->getRolesOutsideLimitedScope(
                $this->_role->getIsAll(),
                $this->_role->getWebsiteIds(),
                $this->_role->getStoreGroupIds(),
            );
            if ($limited !== []) {
                $collection->addFieldToFilter('role_id', ['nin' => $limited]);
            }
        }
        if ($this->_role->hasAdminRoleRestrictions()) {
            $allowedRoleIds = $this->_role->getAllowedRoleIds();
            if ($allowedRoleIds === []) {
                $collection->getSelect()?->where('1 = 0');
                return;
            }
            $collection->addFieldToFilter('role_id', ['in' => $allowedRoleIds]);
        }
    }

    /**
     * Filter admin users collection by allowed stores and allowed admin roles
     */
    public function limitAdminPermissionUsers(Mage_Core_Model_Resource_Db_Collection_Abstract $collection): void
    {
        $resource = Mage::getResourceModel('enterprise_admingws/collections');
        if ($resource instanceof Enterprise_AdminGws_Model_Resource_Collections) {
            $limited = $resource->getUsersOutsideLimitedScope(
                $this->_role->getIsAll(),
                $this->_role->getWebsiteIds(),
                $this->_role->getStoreGroupIds(),
            );
            if ($limited !== []) {
                $collection->addFieldToFilter('user_id', ['nin' => $limited]);
            }
        }
        if ($this->_role->hasAdminRoleRestrictions()) {
            $allowedUserIds = $this->_role->getAllowedAdminUserIds();
            if ($allowedUserIds === []) {
                $collection->getSelect()?->where('1 = 0');
                return;
            }
            $collection->addFieldToFilter('user_id', ['in' => $allowedUserIds]);
        }
    }

    /**
     * Filter sales collection by allowed stores
     */
    #[Maho\Config\Observer(
        'sales_sale_collection_query_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_filter_sales_sale_collection',
    )]
    public function addSalesSaleCollectionStoreFilter(Maho\Event\Observer $observer): void
    {
        $collection = $observer->getEvent()?->getCollection();
        if ($collection instanceof Maho\Data\Collection\Db) {
            $this->addStoreFilter($collection);
        }
    }

    /**
     * Apply store filter on collection used in new order's rss
     */
    #[Maho\Config\Observer(
        'rss_order_new_collection_select',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_rss_order_new_collection',
    )]
    public function rssOrderNewCollectionSelect(Maho\Event\Observer $observer): static
    {
        $collection = $observer->getEvent()?->getCollection();
        if ($collection instanceof Maho\Data\Collection\Db) {
            $this->addStoreAttributeToFilter($collection);
        }
        return $this;
    }

    /**
     * Sets admin role. This is vital for limitProducts(), otherwise getRelevantWebsiteIds() returns an empty array.
     */
    protected function _initRssAdminRole(): static
    {
        /** @var Mage_Rss_Model_Session $rssSession */
        $rssSession = Mage::getSingleton('rss/session');
        $adminUser = $rssSession->getAdmin();
        if ($adminUser) {
            $this->_role->setAdminRole($adminUser->getRole());
        }
        return $this;
    }

    /**
     * Apply websites filter on collection used in notify stock rss
     */
    #[Maho\Config\Observer(
        'rss_catalog_notify_stock_collection_select',
        type: 'singleton',
        id: 'enterprise_admingws_rss_catalog_notify_stock',
    )]
    public function rssCatalogNotifyStockCollectionSelect(Maho\Event\Observer $observer): static
    {
        $collection = $observer->getEvent()?->getCollection();
        if ($collection instanceof Mage_Catalog_Model_Resource_Product_Collection) {
            $this->_initRssAdminRole()->limitProducts($collection);
        }
        return $this;
    }

    /**
     * Apply websites filter on collection used in review rss
     */
    #[Maho\Config\Observer(
        'rss_catalog_review_collection_select',
        type: 'singleton',
        id: 'enterprise_admingws_rss_catalog_review',
    )]
    public function rssCatalogReviewCollectionSelect(Maho\Event\Observer $observer): static
    {
        $collection = $observer->getEvent()?->getCollection();
        if ($collection instanceof Mage_Catalog_Model_Resource_Product_Collection) {
            $this->_initRssAdminRole()->limitProducts($collection);
        }
        return $this;
    }

    /**
     * Limit product reports
     */
    public function limitProductReports(Mage_Reports_Model_Resource_Product_Collection $collection): void
    {
        $collection->addStoreRestrictions($this->_role->getStoreIds(), $this->_role->getRelevantWebsiteIds());
    }

    /**
     * Limit GiftRegistry Entity collection
     */
    public function limitGiftRegistryEntityWebsites(object $collection): void
    {
        $this->invokeMethod($collection, 'addWebsiteFilter', $this->_role->getRelevantWebsiteIds());
    }

    /**
     * Limit bestsellers collection
     */
    public function limitBestsellersCollection(Mage_Sales_Model_Resource_Report_Bestsellers_Collection $collection): void
    {
        $collection->addStoreRestrictions($this->_role->getStoreIds());
    }

    /**
     * Limit most viewed collection
     */
    public function limitMostViewedCollection(Mage_Reports_Model_Resource_Report_Product_Viewed_Collection $collection): void
    {
        $collection->addStoreRestrictions($this->_role->getStoreIds());
    }

    /**
     * Limit Automated Email Marketing Reminder Rules collection
     */
    public function limitRuleEntityCollection(Maho\Data\Collection\Db $collection): void
    {
        $websiteIds = array_map(intval(...), $this->_role->getRelevantWebsiteIds());
        if ($websiteIds === []) {
            $collection->getSelect()?->where('1 = 0');
            return;
        }
        if ($collection instanceof Mage_Rule_Model_Resource_Rule_Collection_Abstract) {
            $collection->addWebsiteFilter($websiteIds);
            return;
        }
        $this->invokeMethod($collection, 'addWebsiteFilter', $websiteIds);
    }

    /**
     * Limit customer segment collection
     *
     * @deprecated after 1.12.0.0 use $this->limitRuleEntityCollection() for any rule based collection
     */
    public function limitCustomerSegments(Maho\Data\Collection\Db $collection): void
    {
        $this->limitRuleEntityCollection($collection);
    }

    /**
     * Limit price rules collection
     *
     * @deprecated after 1.12.0.0 use $this->limitRuleEntityCollection() for any rule based collection
     */
    public function limitPriceRules(Maho\Data\Collection\Db $collection): void
    {
        $this->limitRuleEntityCollection($collection);
    }
}
