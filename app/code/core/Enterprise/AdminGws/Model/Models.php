<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Models limiter
 */
class Enterprise_AdminGws_Model_Models extends Enterprise_AdminGws_Model_Observer_Abstract
{
    /**
     * Limit CMS page save
     */
    public function cmsPageSaveBefore(Mage_Cms_Model_Page $model): void
    {
        $this->_sanitizeEntityAttributeData($model, Enterprise_AdminGws_Helper_Data::ENTITY_TYPE_CMS_PAGE);
        if ($this->_role->getIsAll()) {
            return;
        }
        $resource = $model->getResource();
        $id = $model->getId();
        $originalStoreIds = [];
        if ($resource instanceof Mage_Cms_Model_Resource_Page && $id) {
            $originalStoreIds = $resource->lookupStoreIds((int) $id);
        }
        if ($model->getId() && !$this->_role->hasStoreAccess($originalStoreIds)) {
            $this->_throwSave();
        }

        if (!$this->_role->hasExclusiveStoreAccess($originalStoreIds)) {
            $this->_throwSave();
        }
        $model->setData('stores', $this->_forceAssignToStore($this->_updateSavingStoreIds(
            (array) $model->getData('stores'),
            $originalStoreIds,
        )));
    }

    /**
     * Limit CMS block save
     */
    public function cmsBlockSaveBefore(Mage_Cms_Model_Block $model): void
    {
        $resource = $model->getResource();
        $id = $model->getId();
        $originalStoreIds = [];
        if ($resource instanceof Mage_Cms_Model_Resource_Block && $id) {
            $originalStoreIds = $resource->lookupStoreIds((int) $id);
        }
        if ($model->getId() && !$this->_role->hasStoreAccess($originalStoreIds)) {
            $this->_throwSave();
        }

        if (!$this->_role->hasExclusiveStoreAccess($originalStoreIds)) {
            $this->_throwSave();
        }

        $model->setData('stores', $this->_forceAssignToStore($this->_updateSavingStoreIds(
            (array) $model->getData('stores'),
            $originalStoreIds,
        )));
    }

    /**
     * Limit CMS Poll save
     */
    public function pollSaveBefore(Mage_Core_Model_Abstract $model): void
    {
        $resource = $model->getResource();
        $id = $model->getId();
        $originalStoreIds = [];
        if ($resource && $id) {
            $result = $this->invokeMethod($resource, 'lookupStoreIds', (int) $id);
            $originalStoreIds = is_array($result) ? $result : [];
        }

        if ($model->getId() && !$this->_role->hasStoreAccess($originalStoreIds)) {
            $this->_throwSave();
        }

        if (!$this->_role->getIsWebsiteLevel()) {
            $this->_throwSave();
        }

        $model->setData('store_ids', $this->_forceAssignToStore($this->_updateSavingStoreIds(
            (array) $model->getData('store_ids'),
            $originalStoreIds,
        )));
    }

    /**
     * Limit Rule entity saving
     */
    public function ruleSaveBefore(Mage_Rule_Model_Abstract $model): void
    {
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data
            && $helper->getRuleRestrictedAttributeCodes($model) !== []
        ) {
            $this->_throwSave();
        }
        // Deny creating new rule entity if role has no allowed website ids
        if (!$model->getId() && !$this->_role->getIsWebsiteLevel()) {
            $this->_throwSave();
        }

        $websiteIds = array_map(
            intval(...),
            Mage::helper('enterprise_admingws')->explodeIds($model->getOrigData('website_ids')),
        );
        // Deny saving rule entity if role has no exclusive access to assigned to rule entity websites
        // Check if original websites list is empty implemented to deny saving target rules for all GWS limited users
        if ($model->getId() && (!$this->_role->hasExclusiveAccess($websiteIds) || empty($websiteIds))) {
            $this->_throwSave();
        }
    }

    /**
     * Limit Reward Exchange Rate entity saving
     */
    public function rewardRateSaveBefore(Maho\DataObject $model): void
    {
        // Deny creating new Reward Exchange Rate entity if role has no allowed website ids
        if (!$model->getId() && !$this->_role->getIsWebsiteLevel()) {
            $this->_throwSave();
        }

        // Deny saving Reward Rate entity if role has no exclusive access to assigned to Rate entity website
        // Check if original websites list is empty implemented to deny saving target Rate for all GWS limited users
        if (!$this->_role->hasExclusiveAccess((array) $model->getData('website_id'))
            || ($model->getId() && !$this->_role->hasExclusiveAccess((array) $model->getOrigData('website_id')))
        ) {
            $this->_throwSave();
        }
    }

    /**
     * Limit Reward Exchange Rate entity delete
     */
    public function rewardRateDeleteBefore(Maho\DataObject $model): void
    {
        if (!$this->_role->getIsWebsiteLevel()) {
            $this->_throwDelete();
        }

        $websiteIds = (array) $model->getData('website_id');
        if (!$this->_role->hasExclusiveAccess($websiteIds)) {
            $this->_throwDelete();
        }
    }

    /**
     * Validate rule before delete
     */
    public function ruleDeleteBefore(Mage_Rule_Model_Abstract $model): void
    {
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data
            && $helper->getRuleRestrictedAttributeCodes($model) !== []
        ) {
            $this->_throwDelete();
        }
        $originalWebsiteIds = array_map(
            intval(...),
            Mage::helper('enterprise_admingws')->explodeIds($model->getOrigData('website_ids')),
        );

        // Deny deleting rule entity if role has no exclusive access to assigned to rule entity websites
        // Check if original websites list is empty implemented to deny deleting target rules for all GWS limited users
        if (!$this->_role->hasExclusiveAccess($originalWebsiteIds) || empty($originalWebsiteIds)) {
            $this->_throwDelete();
        }
    }

    /**
     * Limit rule entity model on after load
     */
    public function ruleLoadAfter(Mage_Rule_Model_Abstract $model): void
    {
        $websiteIds = array_map(
            intval(...),
            Mage::helper('enterprise_admingws')->explodeIds($model->getData('website_ids')),
        );

        // Set rule entity model as non-deletable if role has no exclusive access to assigned to rule entity websites
        if (!$this->_role->hasExclusiveAccess($websiteIds)) {
            $model->setIsDeleteable(false);
        }

        // Set rule entity model as readonly if role has no allowed website ids
        if (!$this->_role->getIsWebsiteLevel()) {
            $model->setIsReadonly(true);
        }

        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data && !$helper->isRuleAllowedForRole($model)) {
            $model->setIsReadonly(true);
            $model->setIsDeleteable(false);
        }
    }

    /**
     * Limit newsletter queue save
     */
    public function newsletterQueueSaveBefore(Mage_Newsletter_Model_Queue $model): void
    {
        // force to assign to SV
        $storeIds = $model->getStores();
        if (!$storeIds || !$this->_role->hasStoreAccess($storeIds)) {
            Mage::throwException(Mage::helper('enterprise_admingws')->__('Please assign this entity to a store view.'));
        }

        // make sure disallowed store ids won't be modified
        $resource = $model->getResource();
        $originalStores = [];
        if ($resource instanceof Mage_Newsletter_Model_Resource_Queue) {
            $originalStores = $resource->getStores($model);
        }
        $model->setStores($this->_updateSavingStoreIds($storeIds, $originalStores));
    }

    /**
     * Prevent loading disallowed queue
     */
    public function newsletterQueueLoadAfter(Mage_Newsletter_Model_Queue $model): void
    {
        if (!$this->_role->hasStoreAccess($model->getStores())) {
            $this->_throwLoad();
        }
    }

    /**
     * Catalog product initialize after loading
     */
    public function catalogProductLoadAfter(Mage_Catalog_Model_Product $model): void
    {
        if (!$model->getId()) {
            return;
        }

        if (!$this->_role->canAccessProduct($model)) {
            $this->_throwLoad();
        }

        if (!$this->_role->getIsAll() && !$this->_role->hasWebsiteAccess($model->getWebsiteIds())) {
            $this->_throwLoad();
        }

        $store = $model->getStore();
        $storeId = $store?->getId();

        if (!$this->_role->getIsAll() && !$this->_role->hasExclusiveAccess($model->getWebsiteIds())) {
            $model->unlockAttributes();

            $attributes = $model->getAttributes();
            foreach ($attributes as $attribute) {
                if ((string) $attribute->getAttributeCode() === Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE) {
                    continue;
                }
                if ($attribute->isScopeGlobal()
                    || ($attribute->isScopeWebsite() && count($this->_role->getWebsiteIds()) == 0)
                    || !in_array($storeId, $this->_role->getStoreIds())) {
                    $model->lockAttribute((string) $attribute->getAttributeCode());
                }
            }

            $model->setInventoryReadonly(true);
            $model->setRelatedReadonly(true);
            $model->setCrosssellReadonly(true);
            $model->setUpsellReadonly(true);
            $model->setWebsitesReadonly(true);
            $model->lockAttribute('website_ids');
            $model->setOptionsReadonly(true);
            $model->setCompositeReadonly(true);
            if (!in_array($storeId, $this->_role->getStoreIds())) {
                $model->setAttributesConfigurationReadonly(true);
            }
            $model->setDownloadableReadonly(true);
            $model->setGiftCardReadonly(true);
            $model->setIsDeleteable(false);
            $model->setIsDuplicable(false);
            $model->unlockAttribute('category_ids');

            foreach ($model->getCategoryCollection() as $category) {
                $path = implode('/', array_reverse($category->getPathIds()));
                if (!$this->_role->hasExclusiveCategoryAccess($path)) {
                    $model->setCategoriesReadonly(true);
                    $model->lockAttribute('category_ids');
                    break;
                }
            }

            if (!$this->_role->hasStoreAccess($model->getStoreIds())) {
                $model->setIsReadonly(true);
            }
        } elseif (!$this->_role->getIsAll()) {
            /*
             * We should check here amount of websites to which admin user assigned
             * and not to those product itself. So if admin user assigned
             * only to one website we will disable ability to unassign product
             * from this one website
             */
            if (count($this->_role->getWebsiteIds()) == 1) {
                $model->setWebsitesReadonly(true);
                $model->lockAttribute('website_ids');
            }
        }
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data) {
            if (!$helper->canDeleteProducts()) {
                $model->setIsDeleteable(false);
            }
            if (!$helper->canSaveProducts()) {
                $model->setIsDuplicable(false);
            }
        }
        $this->_lockRestrictedProductAttributes($model);
    }

    /**
     * Catalog product validate before saving
     */
    public function catalogProductSaveBefore(Mage_Catalog_Model_Product $model): void
    {
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data && !$helper->canSaveProducts()) {
            $this->_throwSave();
        }
        $this->_prepareProductOwnerOnSave($model);
        $this->_sanitizeRestrictedProductAttributes($model);

        if ($helper instanceof Enterprise_AdminGws_Helper_Data
            && $this->_role->getAttributeMode() === Enterprise_AdminGws_Model_Role::ATTRIBUTE_MODE_SELECTED
        ) {
            $setId = (int) $model->getAttributeSetId();
            $origSetId = (int) $model->getOrigData('attribute_set_id');
            if ($setId > 0
                && (!$model->getId() || ($model->hasData('attribute_set_id') && $setId !== $origSetId))
                && !$helper->isProductAttributeSetAllowed($setId)
            ) {
                $this->_throwSave();
            }
        }

        if ($model->getId() && !$this->_role->canAccessProduct($model)) {
            $this->_throwSave();
        }

        if (!$this->_role->getIsAll()) {
            // no creating products
            if (!$model->getId() && !$this->_role->getIsWebsiteLevel()) {
                $this->_throwSave();
            }

            // Disallow saving in scope of wrong store.
            // Checking store_ids bc we should check exclusive product rights on
            // all assigned stores not only on current one.
            if (($model->getId() || !$this->_role->getIsWebsiteLevel())
                && !$this->_role->hasStoreAccess($model->getStoreIds())) {
                $this->_throwSave();
            }

            $websiteIds = Mage::helper('enterprise_admingws')->explodeIds($model->getWebsiteIds());
            $resource = $model->getResource();
            $origWebsiteIds = [];
            if ($resource instanceof Mage_Catalog_Model_Resource_Product) {
                $origWebsiteIds = $resource->getWebsiteIds($model);
            }

            if ($this->_role->getIsWebsiteLevel()) {
                // must assign to website
                $model->setWebsiteIds($this->_forceAssignToWebsite(
                    $this->_updateSavingWebsiteIds($websiteIds, $origWebsiteIds),
                ));
            }

            // must not assign to wrong website
            if ($model->getId() && !$this->_role->hasWebsiteAccess($model->getWebsiteIds())) {
                $this->_throwSave();
            }
        }

        $this->_filterProductCategoryIds($model);
    }

    private function _prepareProductOwnerOnSave(Mage_Catalog_Model_Product $model): void
    {
        $ownerCode = Enterprise_AdminGws_Helper_Data::OWNER_ATTRIBUTE_CODE;
        $helper = Mage::helper('enterprise_admingws');
        if (!$helper instanceof Enterprise_AdminGws_Helper_Data
            || $helper->getProductAttributeIdByCode($ownerCode) === null
        ) {
            return;
        }
        $request = Mage::app()->getRequest();
        if ($request && in_array((string) $request->getModuleName(), ['api', 'api_rest', 'rest'], true)) {
            return;
        }
        if (!$helper->isProductOwnerAllowed()) {
            if ($model->getId()) {
                $origData = $model->getOrigData();
                if (is_array($origData) && array_key_exists($ownerCode, $origData)) {
                    $model->setData($ownerCode, $origData[$ownerCode]);
                } else {
                    $model->unsetData($ownerCode);
                }
            } else {
                $model->unsetData($ownerCode);
            }
        }
        if (!$model->getId() && !$model->getData($ownerCode)) {
            $userId = $this->_role->getCurrentAdminUserId();
            if ($userId > 0) {
                $model->setData($ownerCode, $userId);
            }
        }
    }

    private function _lockRestrictedProductAttributes(Mage_Catalog_Model_Product $model): void
    {
        foreach ($this->_role->getRestrictedProductAttributeCodes() as $code) {
            $model->unsetData($code);
            $model->lockAttribute($code);
        }
    }

    private function _sanitizeRestrictedProductAttributes(Mage_Catalog_Model_Product $model): void
    {
        foreach ($this->_role->getRestrictedProductAttributeCodes() as $code) {
            $model->unsetData($code);
            $model->lockAttribute($code);
        }
    }

    private function _filterProductCategoryIds(Mage_Catalog_Model_Product $model): void
    {
        if ($this->_role->getCategoryMode() !== Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED) {
            return;
        }
        if (!$model->hasData('category_ids')) {
            return;
        }
        $editable = $this->_role->getEditableCategoryIds();
        $posted = $model->getData('category_ids');
        if (!is_array($posted)) {
            $posted = $posted === null || $posted === '' ? [] : explode(',', (string) $posted);
        }
        $posted = array_values(array_unique(array_filter(
            array_map(intval(...), $posted),
            static fn(int $categoryId): bool => $categoryId > 0,
        )));
        $orig = $model->getOrigData('category_ids');
        if (!is_array($orig) && $model->getId()) {
            $resource = $model->getResource();
            if ($resource instanceof Mage_Catalog_Model_Resource_Product) {
                $orig = $resource->getCategoryIds($model);
            }
        }
        if (!is_array($orig)) {
            $orig = [];
        }
        $orig = array_map(intval(...), $orig);
        $filtered = array_values(array_unique(array_merge(
            array_intersect($posted, $editable),
            array_diff($orig, $editable),
        )));
        $model->setData('category_ids', $filtered);
    }

    /**
     * Catalog product validate after add|remove to|from websites on mass update attributes
     */
    #[Maho\Config\Observer(
        'catalog_product_website_update_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_catalog_product_website_update',
    )]
    public function catalogProductActionWithWebsitesAfter(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }
        $action = $observer->getEvent()?->getAction();
        if (in_array($action, ['remove', 'add'])) {
            if (!$this->_role->getIsWebsiteLevel()) {
                $this->_throwSave();
            }
            $websiteIds = $observer->getWebsiteIds();
            if (!is_array($websiteIds)) {
                $websiteIds = (array) $websiteIds;
            }
            if (!$this->_role->hasWebsiteAccess($websiteIds, true)) {
                $this->_throwSave();
            }
        }
    }

    /**
     * Catalog product validate after
     */
    #[Maho\Config\Observer(
        'catalog_product_validate_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_catalog_product_validate_after',
    )]
    public function catalogProductValidateAfter(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }

        $product = $observer->getEvent()?->getProduct();
        if ($product instanceof Mage_Catalog_Model_Product) {
            $this->_forceAssignToWebsite($product->getWebsiteIds());
        }
    }

    /**
     * Catalog product validate before delete
     */
    public function catalogProductDeleteBefore(Mage_Catalog_Model_Product $model): void
    {
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data && !$helper->canDeleteProducts()) {
            $this->_throwDelete();
        }
        if (!$this->_role->canAccessProduct($model)) {
            $this->_throwDelete();
        }
        // deleting only in exclusive mode
        if (!$this->_role->getIsAll() && !$this->_role->hasExclusiveAccess($model->getWebsiteIds())) {
            $this->_throwDelete();
        }
    }

    /**
     * Catalog Product Review before save
     */
    public function catalogProductReviewSaveBefore(Mage_Review_Model_Review $model): void
    {
        $reviewStores = $model->getStores() ?? [];
        $storeIds = $this->_role->getStoreIds();

        $allowedIds = array_intersect($reviewStores, $storeIds);

        if (empty($allowedIds)) {
            $this->_throwSave();
        }
    }

    /**
     * Catalog Product Review before delete
     */
    public function catalogProductReviewDeleteBefore(Mage_Review_Model_Review $model): void
    {
        $reviewStores = $model->getStores() ?? [];
        $storeIds = $this->_role->getStoreIds();

        $allowedIds = array_intersect($reviewStores, $storeIds);

        if (empty($allowedIds)) {
            $this->_throwDelete();
        }
    }

    /**
     * Catalog category validate before delete
     */
    public function catalogCategoryDeleteBefore(Mage_Catalog_Model_Category $model): void
    {
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data && !$helper->canDeleteCategories()) {
            $this->_throwDelete();
        }
        if ($this->_role->getCategoryMode() === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED
            && !in_array((int) $model->getId(), $this->_role->getEditableCategoryIds(), true)
        ) {
            $this->_throwDelete();
        }
        // no deleting in store group level mode
        if (!$this->_role->getIsAll() && $this->_role->getIsStoreLevel()) {
            $this->_throwDelete();
        }

        // no deleting category from disallowed path (no deleting root categories at all)
        if (!$this->_role->hasExclusiveCategoryAccess((string) $model->getPath())) {
            $this->_throwDelete();
        }
    }

    /**
     * Validate customer before delete
     */
    public function customerDeleteBefore(Mage_Customer_Model_Customer $model): void
    {
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data && !$helper->canDeleteCustomers()) {
            $this->_throwDelete();
        }
        if (!in_array($model->getWebsiteId(), $this->_role->getWebsiteIds())) {
            $this->_throwDelete();
        }
    }

    /**
     * Save correct website list in giftwrapping
     */
    public function giftWrappingSaveBefore(Mage_Core_Model_Abstract $model): void
    {
        if (!$model->isObjectNew()) {
            $roleWebsiteIds = $this->_role->getRelevantWebsiteIds();
            // Website list that was assigned to current giftwrapping previously
            $resource = $model->getResource();
            $origWebsiteIds = [];
            if ($resource) {
                $result = $this->invokeMethod($resource, 'getWebsiteIds', $model->getId());
                $origWebsiteIds = (array) $result;
            }
            // Website list that admin is currently trying to assign to current giftwrapping
            $postWebsiteIds = array_intersect((array) $model->getWebsiteIds(), $roleWebsiteIds);

            $websiteIds = array_merge(array_diff($origWebsiteIds, $roleWebsiteIds), $postWebsiteIds);

            $model->setWebsiteIds($websiteIds);
        }
    }

    /**
     * Save correct store list in rating (while Managing Ratings)
     */
    public function ratingSaveBefore(Mage_Rating_Model_Rating $model): void
    {
        if (!$model->isObjectNew()) {
            $roleStoreIds = $this->_role->getStoreIds();
            // Store list that was assigned to current rating previously
            $resource = $model->getResource();
            $origStoreIds = [];
            if ($resource instanceof Mage_Rating_Model_Resource_Rating) {
                $origStoreIds = $resource->getStores((int) $model->getId());
            }
            // Store list that admin is currently trying to assign to current rating
            $postStoreIds = array_intersect((array) $model->getStores(), $roleStoreIds);

            $storeIds = array_merge(array_diff($origStoreIds, $roleStoreIds), $postStoreIds);

            $model->setStores($storeIds);
        }
    }

    /**
     * Validate cms page before delete
     */
    public function cmsPageDeleteBefore(Mage_Cms_Model_Page $model): void
    {
        $resource = $model->getResource();
        $id = $model->getId();
        $originalStoreIds = [];
        if ($resource instanceof Mage_Cms_Model_Resource_Page && $id) {
            $originalStoreIds = $resource->lookupStoreIds((int) $id);
        }
        if (!$this->_role->hasExclusiveStoreAccess($originalStoreIds)) {
            $this->_throwDelete();
        }
    }

    /**
     * Validate cms block before delete
     */
    public function cmsBlockDeleteBefore(Mage_Cms_Model_Block $model): void
    {
        $resource = $model->getResource();
        $id = $model->getId();
        $originalStoreIds = [];
        if ($resource instanceof Mage_Cms_Model_Resource_Block && $id) {
            $originalStoreIds = $resource->lookupStoreIds((int) $id);
        }
        if (!$this->_role->hasExclusiveStoreAccess($originalStoreIds)) {
            $this->_throwDelete();
        }
    }

    /**
     * Validate CMS page load against the allowed store views.
     */
    public function cmsPageLoadAfter(Mage_Cms_Model_Page $model): void
    {
        if (!$model->getId()) {
            return;
        }
        $resource = $model->getResource();
        $storeIds = $resource instanceof Mage_Cms_Model_Resource_Page
            ? array_map(intval(...), $resource->lookupStoreIds((int) $model->getId()))
            : [];
        if (!$this->_hasStoreViewAccess($storeIds)) {
            $this->_throwLoad();
        }
    }

    /**
     * Validate CMS block load against the allowed store views.
     */
    public function cmsBlockLoadAfter(Mage_Cms_Model_Block $model): void
    {
        if (!$model->getId()) {
            return;
        }
        $resource = $model->getResource();
        $storeIds = $resource instanceof Mage_Cms_Model_Resource_Block
            ? array_map(intval(...), $resource->lookupStoreIds((int) $model->getId()))
            : [];
        if (!$this->_hasStoreViewAccess($storeIds)) {
            $this->_throwLoad();
        }
    }

    /**
     * Content assigned to the admin store (0) is shared across all store views and may be viewed
     * read-only by restricted roles when it is listed in their grid.
     *
     * @param array<int|string> $storeIds
     */
    private function _hasStoreViewAccess(array $storeIds): bool
    {
        return in_array(Mage_Core_Model_App::ADMIN_STORE_ID, array_map(intval(...), $storeIds), true)
            || $this->_role->hasStoreAccess($storeIds);
    }

    /**
     * Customer validate after load
     */
    public function customerLoadAfter(Mage_Customer_Model_Customer $model): void
    {
        if (!$this->_role->getIsAll() && !$this->_role->hasWebsiteAccess($model->getWebsiteId(), true)) {
            $model->setIsReadonly(true);
            $model->setIsDeleteable(false);
        }
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data && !$helper->canDeleteCustomers()) {
            $model->setIsDeleteable(false);
        }
    }

    /**
     * Customer validate before save
     */
    public function customerSaveBefore(Mage_Customer_Model_Customer $model): void
    {
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data && !$helper->canSaveCustomers()) {
            $this->_throwSave();
        }
        if ($model->getId() && !$this->_role->hasWebsiteAccess($model->getWebsiteId(), true)) {
            $this->_throwSave();
        } elseif (!$model->getId() && !$this->_role->getIsWebsiteLevel()) {
            $this->_throwSave();
        }
    }

    /**
     * Validate admin user save against allowed admin roles.
     */
    public function adminUserSaveBefore(Mage_Admin_Model_User $model): void
    {
        if ($model->getId() && !$this->_role->canManageAdminUser((int) $model->getId())) {
            $this->_throwSave();
        }
        $roleIds = [];
        $rawRoles = $model->getData('roles');
        if (is_array($rawRoles)) {
            foreach ($rawRoles as $roleId) {
                if (is_int($roleId) || (is_string($roleId) && ctype_digit(trim($roleId)))) {
                    $roleIds[] = (int) $roleId;
                }
            }
        } elseif (is_string($rawRoles) && ctype_digit(trim($rawRoles))) {
            $roleIds[] = (int) $rawRoles;
        }
        $rawRoleIds = $model->getData('role_ids');
        if (is_array($rawRoleIds)) {
            foreach ($rawRoleIds as $roleId) {
                if (is_int($roleId) || (is_string($roleId) && ctype_digit(trim($roleId)))) {
                    $roleIds[] = (int) $roleId;
                }
            }
        }
        $roleId = $model->getData('role_id');
        if (is_int($roleId) || (is_string($roleId) && ctype_digit(trim($roleId)))) {
            $roleIds[] = (int) $roleId;
        }
        foreach (array_values(array_unique(array_filter($roleIds, static fn(int $id): bool => $id > 0))) as $roleId) {
            if (!$this->_role->canAssignAdminRole($roleId)) {
                $this->_throwSave();
            }
        }
    }

    /**
     * Validate admin user delete against allowed admin roles.
     */
    public function adminUserDeleteBefore(Mage_Admin_Model_User $model): void
    {
        if (!$model->getId() || !$this->_role->canManageAdminUser((int) $model->getId())) {
            $this->_throwDelete();
        }
    }

    /**
     * Customer attribute validate before save
     */
    public function customerAttributeSaveBefore(Mage_Customer_Model_Attribute $model): void
    {
        foreach (array_keys($model->getData()) as $key) {
            $keyString = (string) $key;
            $isScopeKey = (str_starts_with($keyString, 'scope_'));
            if (!$isScopeKey && $keyString != $model->getIdFieldName()) {
                $model->unsetData($keyString);
            }
        }
        $modelWebsiteId = $model->getWebsite()->getId();
        if (!$modelWebsiteId || !$this->_role->hasWebsiteAccess($modelWebsiteId, true)) {
            $this->_throwSave();
        }
    }

    /**
     * Customer attribute validate before delete
     */
    public function customerAttributeDeleteBefore(Mage_Customer_Model_Attribute $model): void
    {
        $this->_throwDelete();
    }

    /**
     * Order validate after load
     */
    public function salesOrderLoadAfter(Mage_Sales_Model_Order $model): void
    {
        $allProductsAvailable = $this->_ifProductsAvailable($model);
        $hasWebsiteAccess = !$this->_role->getLimitOrders()
            || in_array($model->getStore()->getWebsiteId(), $this->_role->getWebsiteIds());

        if (!$hasWebsiteAccess || !$allProductsAvailable) {
            $model->setActionFlag(Mage_Sales_Model_Order::ACTION_FLAG_CANCEL, false)
                ->setActionFlag(Mage_Sales_Model_Order::ACTION_FLAG_CREDITMEMO, false)
                ->setActionFlag(Mage_Sales_Model_Order::ACTION_FLAG_EDIT, false)
                ->setActionFlag(Mage_Sales_Model_Order::ACTION_FLAG_HOLD, false)
                ->setActionFlag(Mage_Sales_Model_Order::ACTION_FLAG_INVOICE, false)
                ->setActionFlag(Mage_Sales_Model_Order::ACTION_FLAG_REORDER, false)
                ->setActionFlag(Mage_Sales_Model_Order::ACTION_FLAG_SHIP, false)
                ->setActionFlag(Mage_Sales_Model_Order::ACTION_FLAG_UNHOLD, false)
                ->setActionFlag(Mage_Sales_Model_Order::ACTION_FLAG_COMMENT, false);
        }
        if (!$allProductsAvailable) {
            $model->setActionFlag(Mage_Sales_Model_Order::ACTION_FLAG_PRODUCTS_PERMISSION_DENIED, true);
        }
    }

    /**
     * Return if products are available for current admin
     */
    protected function _ifProductsAvailable(Mage_Sales_Model_Order $model): bool
    {
        $products = $model->getAllItems();
        $allProductsAvailable = true;

        foreach ($products as $product) {
            if (!$product instanceof Mage_Sales_Model_Order_Item) {
                continue;
            }
            try {
                $productModel = $this->_factory->getModel('catalog/product');
                if (!$productModel instanceof Mage_Catalog_Model_Product) {
                    $allProductsAvailable = false;
                } else {
                    $productModel->load($product->getProductId());
                }
            } catch (Enterprise_AdminGws_Controller_Exception) {
                $allProductsAvailable = false;
            }
            if (!$allProductsAvailable) {
                break;
            }
        }
        return $allProductsAvailable;
    }

    /**
     * Order validate before save
     */
    public function salesOrderBeforeSave(Mage_Sales_Model_Order $model): void
    {
        if (!$this->_role->getLimitOrders()) {
            return;
        }
        if (!$this->_role->hasWebsiteAccess($model->getStore()->getWebsiteId(), true)) {
            Mage::throwException(
                Mage::helper('enterprise_admingws')->__('An order cannot be created in disallowed store.'),
            );
        }
    }

    /**
     * Catalog category initialize after loading
     */
    public function catalogCategoryLoadAfter(Mage_Catalog_Model_Category $model): void
    {
        if (!$model->getId()) {
            return;
        }
        $helper = Mage::helper('enterprise_admingws');
        if ($helper instanceof Enterprise_AdminGws_Helper_Data && !$helper->canDeleteCategories()) {
            $model->setIsDeleteable(false);
        }

        if (!$this->_role->hasExclusiveCategoryAccess((string) $model->getPath())) {
            $model->unlockAttributes();
            $attributes = $model->getAttributes();
            $hasWebsites = count($this->_role->getWebsiteIds()) > 0;
            $resource = $model->getResource();
            $storeId = $resource instanceof Mage_Catalog_Model_Resource_Category ? $resource->getStoreId() : 0;
            $hasStoreAccess = $this->_role->hasStoreAccess($storeId);
            $selectedReadonly = $this->_role->getCategoryMode() === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED
                && !in_array((int) $model->getId(), $this->_role->getEditableCategoryIds(), true);
            foreach ($attributes as $attribute) {
                if (!$attribute instanceof Mage_Catalog_Model_Resource_Eav_Attribute) {
                    continue;
                }
                if ($selectedReadonly
                    || $attribute->isScopeGlobal()
                    || ($attribute->isScopeWebsite() && !$hasWebsites)
                    || !$hasStoreAccess
                ) {
                    $model->lockAttribute((string) $attribute->getAttributeCode());
                }
            }
            $model->setProductsReadonly(true);
            $model->setPermissionsReadonly(true);
            $model->setOptimizationReadonly(true);
            $model->setIsDeleteable(false);
            if (!$hasStoreAccess || $selectedReadonly) {
                $model->setIsReadonly(true);
            }
        }
    }

    /**
     * Validate catalog category save
     */
    public function catalogCategorySaveBefore(Mage_Catalog_Model_Category $model): void
    {
        $this->_role->resetCategorySelectionCache();
        if (!$model->getId()) {
            $helper = Mage::helper('enterprise_admingws');
            if ($helper instanceof Enterprise_AdminGws_Helper_Data && !$helper->canCreateCategories()) {
                $this->_throwSave();
            }
            if ($this->_role->getCategoryMode() === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED) {
                $parentId = (int) $model->getParentId();
                if ($parentId <= 0
                    || !in_array($parentId, $this->_role->getEditableCategoryIds(), true)
                ) {
                    $this->_throwSave();
                }
            }
            $this->_role->resetCategorySelectionCache();
            return;
        }

        if ($this->_role->getCategoryMode() === Enterprise_AdminGws_Model_Role::CATEGORY_MODE_SELECTED
            && !in_array((int) $model->getId(), $this->_role->getEditableCategoryIds(), true)
        ) {
            $this->_throwSave();
        }
        if ($this->_role->getIsAll()) {
            $this->_role->resetCategorySelectionCache();
            return;
        }

        // No saving to wrong stores
        if (!$this->_role->hasStoreAccess($model->getStoreIds())) {
            $this->_throwSave();
        }

        // No saving under disallowed root categories
        $categoryPath = (string) $model->getPath();
        $allowed = false;
        foreach ($this->_role->getAllowedRootCategories() as $rootPath) {
            if ($categoryPath != $rootPath) {
                if (str_starts_with($categoryPath, "{$rootPath}/")) {
                    $allowed = true;
                }
            } elseif ($this->_role->hasExclusiveCategoryAccess($rootPath)) {
                $allowed = true;
            }

            if ($allowed) {
                break;
            }
        }

        if (!$allowed) {
            $this->_throwSave();
        }
        $this->_role->resetCategorySelectionCache();
    }

    /**
     * Load category by id
     */
    private function _loadCategory(int $categoryId): ?Mage_Catalog_Model_Category
    {
        $category = Mage::getModel('catalog/category');
        if (!$category instanceof Mage_Catalog_Model_Category) {
            return null;
        }
        $category->load($categoryId);
        return $category->getId() ? $category : null;
    }

    /**
     * Validate catalog event save
     */
    public function catalogEventSaveBefore(Enterprise_CatalogEvent_Model_Event $model): void
    {
        $category = $this->_loadCategory((int) $model->getCategoryId());
        if (!$category) {
            $this->_throwSave();
        }

        // save event only for exclusive categories
        $rootFound = false;
        $categoryPath = (string) $category->getPath();
        foreach ($this->_role->getAllowedRootCategories() as $rootPath) {
            if ($categoryPath === $rootPath || str_starts_with($categoryPath, "{$rootPath}/")) {
                $rootFound = true;
                break;
            }
        }
        if (!$rootFound) {
            $this->_throwSave();
        }

        // in non-exclusive mode allow to change the image only
        if ($model->getId()) {
            if (!$this->_role->hasExclusiveCategoryAccess($categoryPath)) {
                foreach (array_keys($model->getData()) as $key) {
                    if ($model->dataHasChangedFor($key) && $key !== 'image') {
                        $model->setData($key, $model->getOrigData($key));
                    }
                }
            }
        }
    }

    /**
     * Validate catalog event delete
     */
    public function catalogEventDeleteBefore(Enterprise_CatalogEvent_Model_Event $model): void
    {
        // delete only in exclusive mode
        $category = $this->_loadCategory((int) $model->getCategoryId());
        if (!$category) {
            $this->_throwDelete();
        }
        if (!$this->_role->hasExclusiveCategoryAccess((string) $category->getPath())) {
            $this->_throwDelete();
        }
    }

    /**
     * Validate catalog event load
     */
    public function catalogEventLoadAfter(Enterprise_CatalogEvent_Model_Event $model): void
    {
        $category = $this->_loadCategory((int) $model->getCategoryId());
        if (!$category || !$this->_role->hasExclusiveCategoryAccess((string) $category->getPath())) {
            $model->setIsReadonly(true);
            $model->setIsDeleteable(false);
            $model->setImageReadonly(true);
            if ($this->_role->hasStoreAccess($model->getStoreId())) {
                $model->setImageReadonly(false);
            }
        }
    }

    /**
     * Remove "All Store Views" information from CMS page or block model
     *
     * @deprecated after 1.3.2.3
     */
    public function cmsPageBlockLoadAfter(Maho\DataObject $model): void
    {
        $storeIds = $model->getData('store_id');
        if ($storeIds) {
            $model->setData('store_id', array_intersect($this->_role->getStoreIds(), (array) $storeIds));
        }
    }

    /**
     * Check whether category can be moved
     */
    #[Maho\Config\Observer(
        'catalog_category_tree_move_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_catalog_category_move_before',
    )]
    public function catalogCategoryMoveBefore(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }

        $parentCategory = $observer->getEvent()?->getParent();
        $currentCategory = $observer->getEvent()?->getCategory();

        foreach ([$parentCategory, $currentCategory] as $category) {
            if ($category instanceof Maho\DataObject
                && !$this->_role->hasExclusiveCategoryAccess((string) $category->getData('path'))
            ) {
                $this->_throwSave();
            }
        }
    }

    /**
     * Check whether catalog permissions can be edited per category
     */
    #[Maho\Config\Observer(
        'enterprise_catalog_permissions_is_allowed_category',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_catalog_category_is_allowed',
    )]
    public function catalogCategoryIsCatalogPermissionsAllowed(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }
        $options = $observer->getEvent()?->getOptions();
        if (!$options instanceof Maho\DataObject) {
            return;
        }
        $category = $options->getCategory();
        if (!$category instanceof Maho\DataObject) {
            return;
        }
        if (!$this->_role->hasExclusiveCategoryAccess((string) $category->getData('path'))) {
            $options->setData('is_allowed', false);
        }
    }

    /**
     * Make websites read-only
     */
    public function coreWebsiteLoadAfter(Mage_Core_Model_Website $model): void
    {
        $model->isReadOnly(true);
    }

    /**
     * Disallow saving websites
     */
    public function coreWebsiteSaveBefore(Mage_Core_Model_Website $model): void
    {
        $this->_throwSave();
    }

    /**
     * Disallow deleting websites
     */
    public function coreWebsiteDeleteBefore(Mage_Core_Model_Website $model): void
    {
        $this->_throwDelete();
    }

    /**
     * Set store group or store read-only
     */
    public function coreStoreGroupLoadAfter(Mage_Core_Model_Store|Mage_Core_Model_Store_Group $model): void
    {
        if ($this->_role->hasWebsiteAccess($model->getWebsiteId(), true)) {
            return;
        }
        $model->isReadOnly(true);
    }

    /**
     * Disallow saving store group or store
     */
    public function coreStoreGroupSaveBefore(Mage_Core_Model_Store|Mage_Core_Model_Store_Group $model): void
    {
        if ($this->_role->hasWebsiteAccess($model->getWebsiteId(), true)) {
            return;
        }
        $this->_throwSave();
    }

    /**
     * Update role store group ids in helper and role
     */
    #[Maho\Config\Observer(
        'store_group_save_after',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_admingws_core_store_group_save_after',
    )]
    public function coreStoreGroupSaveAfter(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }
        $model = $observer->getEvent()?->getStoreGroup();
        if ($model instanceof Mage_Core_Model_Store_Group
            && $model->getId()
            && !$this->_role->hasStoreGroupAccess((int) $model->getId())
        ) {
            $this->_role->setStoreGroupIds(array_unique(array_merge(
                $this->_role->getStoreGroupIds(),
                [(int) $model->getId()],
            )));
        }
    }

    /**
     * Update role store ids in helper and role
     */
    public function coreStoreSaveAfter(Maho\Event\Observer $observer): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }
        $model = $observer->getEvent()?->getStore();
        if ($model instanceof Mage_Core_Model_Store
            && $model->getId()
            && !$this->_role->hasStoreAccess((int) $model->getId())
        ) {
            $this->_role->setStoreIds(array_unique(array_merge(
                $this->_role->getStoreIds(),
                [(int) $model->getId()],
            )));
        }
    }

    /**
     * Disallow deleting store group or store
     */
    public function coreStoreGroupDeleteBefore(Mage_Core_Model_Store|Mage_Core_Model_Store_Group $model): void
    {
        if ($model->getId() && $this->_role->hasWebsiteAccess($model->getWebsiteId(), true)) {
            return;
        }
        $this->_throwDelete();
    }

    /**
     * Prevent loading disallowed urlrewrites
     */
    public function coreUrlRewriteLoadAfter(Mage_Core_Model_Url_Rewrite $model): void
    {
        if (!$model->getId()) {
            return;
        }
        if (!$this->_role->hasStoreAccess($model->getStoreId())) {
            $this->_throwLoad();
        }
    }

    /**
     * Check whether order may be saved
     */
    public function salesOrderSaveBefore(Mage_Sales_Model_Order $model): void
    {
        if (!$this->_role->getLimitOrders()) {
            return;
        }
        $this->_salesEntitySaveBefore(Mage::app()->getStore($model->getStoreId())->getWebsiteId());
    }

    /**
     * Check whether order entity may be saved
     */
    public function salesOrderEntitySaveBefore(
        Mage_Sales_Model_Order_Invoice|Mage_Sales_Model_Order_Shipment|Mage_Sales_Model_Order_Creditmemo $model,
    ): void {
        $limited = true;
        if ($model instanceof Mage_Sales_Model_Order_Invoice) {
            $limited = $this->_role->getLimitInvoices();
        } elseif ($model instanceof Mage_Sales_Model_Order_Shipment) {
            $limited = $this->_role->getLimitShipments();
        } elseif ($model instanceof Mage_Sales_Model_Order_Creditmemo) {
            $limited = $this->_role->getLimitMemos();
        }
        if (!$limited) {
            return;
        }
        $this->_salesEntitySaveBefore(
            Mage::app()->getStore($model->getOrder()->getStoreId())->getWebsiteId(),
        );
    }

    /**
     * Check whether order transaction may be saved
     */
    public function salesOrderTransactionSaveBefore(Mage_Sales_Model_Order_Payment_Transaction $model): void
    {
        if (!$this->_role->getLimitInvoices()) {
            return;
        }
        $websiteId = $model->getOrderWebsiteId();
        if (!$this->_role->hasWebsiteAccess($websiteId, true)) {
            $this->_throwSave();
        }
    }

    /**
     * Check whether order transaction can be loaded
     */
    public function salesOrderTransactionLoadAfter(Mage_Sales_Model_Order_Payment_Transaction $model): void
    {
        if (!$this->_role->getLimitInvoices()) {
            return;
        }
        if (!$this->_role->hasWebsiteAccess($model->getOrderWebsiteId())) {
            $this->_throwLoad();
        }
    }

    /**
     * Disallow attribute save method when role scope is not 'all'
     */
    public function catalogEntityAttributeSaveBefore(Mage_Catalog_Model_Entity_Attribute $model): void
    {
        $this->_throwSave();
    }

    /**
     * Disallow attribute delete method when role scope is not 'all'
     */
    public function catalogEntityAttributeDeleteBefore(Mage_Catalog_Model_Entity_Attribute $model): void
    {
        $this->_throwDelete();
    }

    /**
     * Disallow attribute set save method when role scope is not 'all'
     */
    public function eavEntityAttributeSetSaveBefore(Mage_Eav_Model_Entity_Attribute_Set $model): void
    {
        $this->_throwSave();
    }

    /**
     * Disallow attribute set delete method when role scope is not 'all'
     */
    public function eavEntityAttributeSetDeleteBefore(Mage_Eav_Model_Entity_Attribute_Set $model): void
    {
        $this->_throwDelete();
    }

    /**
     * Disallow attribute option delete method when role scope is not 'all'
     */
    public function eavEntityAttributeOptionDeleteBefore(Mage_Eav_Model_Entity_Attribute_Option $model): void
    {
        $this->_throwDelete();
    }

    /**
     * Disallow attribute group delete method when role scope is not 'all'
     */
    public function eavEntityAttributeGroupDeleteBefore(Mage_Eav_Model_Entity_Attribute_Group $model): void
    {
        $this->_throwDelete();
    }

    /**
     * Disallow attribute group save method when role scope is not 'all'
     */
    public function eavEntityAttributeGroupSaveBefore(Mage_Eav_Model_Entity_Attribute_Group $model): void
    {
        $this->_throwSave();
    }

    /**
     * Disallow attribute option save method when role scope is not 'all'
     */
    public function eavEntityAttributeOptionSaveBefore(Mage_Eav_Model_Entity_Attribute_Option $model): void
    {
        $this->_throwSave();
    }

    /**
     * Generic sales entity before save logic
     */
    protected function _salesEntitySaveBefore(int $websiteId): void
    {
        if ($this->_role->getIsStoreLevel()) {
            $this->_throwSave();
        }

        if (!$this->_role->hasWebsiteAccess($websiteId, true)) {
            $this->_throwSave();
        }
    }

    /**
     * Limit incoming store IDs to allowed and add disallowed original stores
     *
     * @param array<int|string> $newIds
     * @param array<int|string> $origIds
     * @return array<int|string>
     */
    protected function _updateSavingStoreIds(array $newIds, array $origIds): array
    {
        return array_unique(array_merge(
            array_intersect($newIds, $this->_role->getStoreIds()),
            array_intersect($origIds, $this->_role->getDisallowedStoreIds()),
        ));
    }

    /**
     * Limit incoming website IDs to allowed and add disallowed original websites
     *
     * @param array<int|string> $newIds
     * @param array<int|string> $origIds
     * @return array<int|string>
     */
    protected function _updateSavingWebsiteIds(array $newIds, array $origIds): array
    {
        return array_unique(array_merge(
            array_intersect($newIds, $this->_role->getWebsiteIds()),
            array_intersect($origIds, $this->_role->getDisallowedWebsiteIds()),
        ));
    }

    /**
     * Prevent loosing disallowed websites from model
     *
     * @param array<int|string> $websiteIds
     * @return array<int|string>
     */
    protected function _forceAssignToWebsite(array $websiteIds): array
    {
        if (count(array_intersect($websiteIds, $this->_role->getWebsiteIds())) === 0
            && count($this->_role->getWebsiteIds())) {
            Mage::throwException(Mage::helper('enterprise_admingws')->__('This item must be assigned to a website.'));
        }
        return $websiteIds;
    }

    /**
     * Prevent losing disallowed store views from model
     *
     * @param array<int|string> $storeIds
     * @return array<int|string>
     */
    protected function _forceAssignToStore(array $storeIds): array
    {
        if (count(array_intersect($storeIds, $this->_role->getStoreIds())) === 0
            && count($this->_role->getStoreIds())) {
            Mage::throwException(
                Mage::helper('enterprise_admingws')->__('This item must be assigned to a store view.'),
            );
        }
        return $storeIds;
    }

    /**
     * @throws Mage_Core_Exception
     */
    private function _throwSave(): void
    {
        Mage::throwException(Mage::helper('enterprise_admingws')->__('Not enough permissions to save this item.'));
    }

    /**
     * @throws Mage_Core_Exception
     */
    private function _throwDelete(): void
    {
        Mage::throwException(Mage::helper('enterprise_admingws')->__('Not enough permissions to delete this item.'));
    }

    /**
     * @throws Enterprise_AdminGws_Controller_Exception
     */
    private function _throwLoad(): void
    {
        throw Mage::exception(
            'Enterprise_AdminGws_Controller',
            Mage::helper('enterprise_admingws')->__('Not enough permissions to view this item.'),
        );
    }

    /**
     * Validate if user has exclusive access to tag
     */
    public function tagSaveBefore(Mage_Tag_Model_Tag $model): void
    {
        $storeIds = $model->getVisibleInStoreIds();
        // Remove admin store with id 0
        $storeIds = array_filter((array) $storeIds, static fn(mixed $value): bool => (bool) $value);
        if ($model->getId() && !$this->_role->hasExclusiveStoreAccess($storeIds)) {
            $this->_throwSave();
        }
    }

    /**
     * Disallow remove tag for user with limited access
     */
    public function tagDeleteBefore(Mage_Tag_Model_Tag $model): void
    {
        $this->_throwDelete();
    }

    /**
     * Validate widget instance availability after load
     */
    public function widgetInstanceLoadAfter(Mage_Widget_Model_Widget_Instance $model): void
    {
        $storeIds = $model->getStoreIds();
        if (in_array(0, $storeIds)) {
            return;
        }
        if (!$this->_role->hasStoreAccess($storeIds)) {
            $this->_throwLoad();
        }
    }

    /**
     * Validate widget instance before save
     */
    public function widgetInstanceSaveBefore(Mage_Widget_Model_Widget_Instance $model): void
    {
        $resource = $model->getResource();
        $id = $model->getId();
        $originalStoreIds = [];
        if ($resource instanceof Mage_Widget_Model_Resource_Widget_Instance && $id) {
            $originalStoreIds = $resource->lookupStoreIds((int) $id);
        }
        if ($model->getId() && !$this->_role->hasStoreAccess($originalStoreIds)) {
            $this->_throwSave();
        }
        if (!$this->_role->hasExclusiveStoreAccess($originalStoreIds)) {
            $this->_throwSave();
        }
        $model->setData('stores', $this->_forceAssignToStore(
            $this->_updateSavingStoreIds($model->getStoreIds(), $originalStoreIds),
        ));
    }

    /**
     * Validate widget instance before delete
     */
    public function widgetInstanceDeleteBefore(Mage_Widget_Model_Widget_Instance $model): void
    {
        $resource = $model->getResource();
        $id = $model->getId();
        $originalStoreIds = [];
        if ($resource instanceof Mage_Widget_Model_Resource_Widget_Instance && $id) {
            $originalStoreIds = $resource->lookupStoreIds((int) $id);
        }
        if (!$this->_role->hasExclusiveStoreAccess($originalStoreIds)) {
            $this->_throwDelete();
        }
    }

    /**
     * Validate banner before save
     */
    public function bannerSaveBefore(Enterprise_Banner_Model_Banner $model): void
    {
        if (!$this->_role->hasExclusiveStoreAccess((array) $model->getStoreIds())) {
            $this->_throwSave();
        }
    }

    /**
     * Validate banner before edit
     */
    public function bannerLoadAfter(Enterprise_Banner_Model_Banner $model): void
    {
        if ($model->getId()) {
            $bannerStoreIds = (array) $model->getStoreIds();
            $model->setData('can_save_all_store_views_content', false);
            if (!$this->_role->hasExclusiveStoreAccess($bannerStoreIds)) {
                //Set flag readonly for using in blocks to disable form elements
                $model->setData('is_readonly', true);
            }
            if (in_array(0, $bannerStoreIds)) {
                return;
            }
            if (!$this->_role->hasStoreAccess($bannerStoreIds)) {
                $this->_throwLoad();
            }
        }
    }

    /**
     * Validate banner before delete
     */
    public function bannerDeleteBefore(Enterprise_Banner_Model_Banner $model): void
    {
        if (!$this->_role->hasExclusiveStoreAccess((array) $model->getStoreIds())) {
            $this->_throwDelete();
        }
    }

    /**
     * Validate Maho gift card website scope before save
     */
    public function giftCardSaveBefore(Maho_Giftcard_Model_Giftcard $model): void
    {
        $websiteIds = array_map(intval(...), $model->getWebsiteIds());
        if ($model->getId()) {
            $resource = $model->getResource();
            $originalWebsiteIds = $resource instanceof Maho_Giftcard_Model_Resource_Giftcard
                ? $resource->getWebsiteIds((int) $model->getId())
                : [];
            if ($originalWebsiteIds === [] || !$this->_role->canManageGiftcardWebsites($originalWebsiteIds)) {
                $this->_throwSave();
            }
        }
        if ($websiteIds === [] || !$this->_role->canManageGiftcardWebsites($websiteIds)) {
            $this->_throwSave();
        }
    }

    /**
     * Validate Maho gift card website scope before delete
     */
    public function giftCardDeleteBefore(Maho_Giftcard_Model_Giftcard $model): void
    {
        $websiteIds = array_map(intval(...), $model->getWebsiteIds());
        if ($websiteIds === [] && $model->getId()) {
            $resource = $model->getResource();
            if ($resource instanceof Maho_Giftcard_Model_Resource_Giftcard) {
                $websiteIds = $resource->getWebsiteIds((int) $model->getId());
            }
        }
        if ($websiteIds === [] || !$this->_role->canManageGiftcardWebsites($websiteIds)) {
            $this->_throwDelete();
        }
    }

    /**
     * Validate Maho gift card website scope after load
     */
    public function giftCardLoadAfter(Maho_Giftcard_Model_Giftcard $model): void
    {
        if ($model->getId() && !$this->_role->canViewGiftcardWebsites($model->getWebsiteIds())) {
            $this->_throwLoad();
        }
    }

    /**
     * Validate Gift Card Account before save
     */
    public function giftCardAccountSaveBefore(Maho\DataObject $model): void
    {
        if (!$this->_role->hasWebsiteAccess($this->_normalizeId($model->getWebsiteId()), true)) {
            $this->_throwSave();
        }
    }

    /**
     * Validate Gift Card Account before delete
     */
    public function giftCardAccountDeleteBefore(Maho\DataObject $model): void
    {
        if (!$this->_role->hasWebsiteAccess($this->_normalizeId($model->getWebsiteId()), true)) {
            $this->_throwDelete();
        }
    }

    /**
     * Validate Gift Card Account after load
     */
    public function giftCardAccountLoadAfter(Maho\DataObject $model): void
    {
        if (!$this->_role->hasWebsiteAccess($this->_normalizeId($model->getWebsiteId()))) {
            $this->_throwLoad();
        }
    }

    /**
     * Validate Gift Registry Type before save
     */
    public function giftRegistryTypeSaveBefore(Mage_Core_Model_Abstract $model): void
    {
        // it's not allowed to create not form super user
        if (!$model->getId()) {
            $this->_throwSave();
        }

        $model->setData([
            'meta_xml' => $model->getOrigData('meta_xml'),
            'code' => $model->getOrigData('model'),
        ]);
    }

    /**
     * Validate Gift Registry Type before delete
     */
    public function giftRegistryTypeDeleteBefore(Mage_Core_Model_Abstract $model): void
    {
        $this->_throwDelete();
    }

    /**
     * Limit customer segment save
     *
     * @deprecated after 1.12.0.0 use $this->ruleSaveBefore() instead
     */
    public function customerSegmentSaveBefore(Mage_Rule_Model_Abstract $model): void
    {
        $this->ruleSaveBefore($model);

        $websiteIds = $this->invokeMethod($model, 'getWebsiteIds');
        if (!is_array($websiteIds)) {
            $websiteIds = Mage::helper('enterprise_admingws')->explodeIds($model->getData('website_ids'));
        }
        $websiteIds = array_map(intval(...), $websiteIds);
        if ($websiteIds === []
            || !$this->_role->hasExclusiveAccess($websiteIds)
            || !$this->_role->hasWebsiteAccess($websiteIds)
        ) {
            $this->_throwSave();
        }
    }

    /**
     * Validate customer segment before delete
     *
     * @deprecated after 1.12.0.0 use $this->ruleDeleteBefore() instead
     */
    public function customerSegmentDeleteBefore(Mage_Rule_Model_Abstract $model): void
    {
        $this->ruleDeleteBefore($model);
    }

    /**
     * Limit customer segment model on after load
     *
     * @deprecated after 1.12.0.0 use $this->ruleLoadAfter() instead
     */
    public function customerSegmentLoadAfter(Mage_Rule_Model_Abstract $model): void
    {
        $this->ruleLoadAfter($model);
    }

    /**
     * Validate blog post load against the allowed store views.
     */
    public function blogPostLoadAfter(Maho_Blog_Model_Post $model): void
    {
        if (!$model->getId()) {
            return;
        }
        if (!$this->_hasStoreViewAccess($model->getStores())) {
            $this->_throwLoad();
        }
    }

    /**
     * Validate blog post save against the allowed store views.
     */
    public function blogPostSaveBefore(Maho_Blog_Model_Post $model): void
    {
        $this->_sanitizeEntityAttributeData($model, Enterprise_AdminGws_Helper_Data::ENTITY_TYPE_BLOG_POST);
        if ($this->_role->getIsAll()) {
            return;
        }
        $this->_saveBlogEntityStores($model);
    }

    /**
     * Validate blog post delete against the allowed store views.
     */
    public function blogPostDeleteBefore(Maho_Blog_Model_Post $model): void
    {
        $storeIds = $this->_getBlogEntityStoreIds($model);
        if (!$model->getId() || !$this->_role->hasExclusiveStoreAccess($storeIds)) {
            $this->_throwDelete();
        }
    }

    /**
     * Validate blog category load against the allowed store views.
     */
    public function blogCategoryLoadAfter(Maho_Blog_Model_Category $model): void
    {
        if (!$model->getId()) {
            return;
        }
        if (!$this->_hasStoreViewAccess($model->getStores())) {
            $this->_throwLoad();
        }
    }

    /**
     * Validate blog category save against the allowed store views.
     */
    public function blogCategorySaveBefore(Maho_Blog_Model_Category $model): void
    {
        $this->_sanitizeEntityAttributeData($model, Enterprise_AdminGws_Helper_Data::ENTITY_TYPE_BLOG_CATEGORY);
        if ($this->_role->getIsAll()) {
            return;
        }
        $this->_saveBlogEntityStores($model);
    }

    /**
     * Validate blog category delete against the allowed store views.
     */
    public function blogCategoryDeleteBefore(Maho_Blog_Model_Category $model): void
    {
        $storeIds = $this->_getBlogEntityStoreIds($model);
        if (!$model->getId() || !$this->_role->hasExclusiveStoreAccess($storeIds)) {
            $this->_throwDelete();
        }
        $resource = $model->getResource();
        if ($resource instanceof Maho_Blog_Model_Resource_Category) {
            foreach ($resource->getDescendantIds((int) $model->getId()) as $descendantId) {
                $descendantStores = array_map(intval(...), $resource->lookupStoreIds($descendantId));
                if (!$this->_role->hasExclusiveStoreAccess($descendantStores)) {
                    $this->_throwDelete();
                }
            }
        }
    }

    /**
     * @return list<int>
     */
    private function _getBlogEntityStoreIds(Maho\DataObject $model): array
    {
        if (!$model->getId()) {
            return [];
        }
        $resource = $model->getResource();
        if ($resource && is_callable([$resource, 'lookupStoreIds'])) {
            $stores = $this->invokeMethod($resource, 'lookupStoreIds', (int) $model->getId());
            if (is_array($stores)) {
                return array_map(intval(...), $stores);
            }
        }
        if (is_callable([$model, 'getStores'])) {
            $stores = $model->getStores();
            if (is_array($stores)) {
                return array_map(intval(...), $stores);
            }
        }
        return [];
    }

    private function _saveBlogEntityStores(Maho\DataObject $model): void
    {
        $originalStoreIds = $this->_getBlogEntityStoreIds($model);
        if ($model->getId() && !$this->_role->hasStoreAccess($originalStoreIds)) {
            $this->_throwSave();
        }
        if (!$this->_role->hasExclusiveStoreAccess($originalStoreIds)) {
            $this->_throwSave();
        }

        $postedStores = $this->_normalizeStoreIds($model->getData('stores'));
        $storeIds = $this->_forceAssignToStore($this->_updateSavingStoreIds($postedStores, $originalStoreIds));
        $model->setData('stores', $storeIds);
    }

    private function _sanitizeEntityAttributeData(Maho\DataObject $model, string $entityType): void
    {
        $restrictedCodes = $this->_role->getRestrictedAttributeCodesForEntity($entityType);
        if ($restrictedCodes === []) {
            return;
        }
        $origData = $model->getOrigData();
        foreach ($restrictedCodes as $code) {
            if ($model->getId() && is_array($origData) && array_key_exists($code, $origData)) {
                $model->setData($code, $origData[$code]);
            } else {
                $model->unsetData($code);
            }
        }
    }

    /**
     * @return list<int>
     */
    private function _normalizeStoreIds(mixed $value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }
        if (!is_array($value)) {
            $value = [$value];
        }
        return array_values(array_unique(array_map(intval(...), array_filter($value, 'is_scalar'))));
    }

    /**
     * @return int|string|list<int|string>|null
     */
    private function _normalizeId(mixed $value): int|string|array|null
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_int($value) || is_string($value)) {
            return $value;
        }
        return null;
    }
}
