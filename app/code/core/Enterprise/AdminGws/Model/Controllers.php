<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Controllers AdminGws validator
 */
class Enterprise_AdminGws_Model_Controllers extends Enterprise_AdminGws_Model_Observer_Abstract
{
    protected Mage_Core_Controller_Request_Http $_request;

    protected bool $_isForwarded = false;

    /**
     * Initialize helper
     */
    public function __construct()
    {
        parent::__construct();
        $request = Mage::app()->getRequest();
        if (!$request instanceof Mage_Core_Controller_Request_Http) {
            Mage::throwException('Unable to load request object.');
        }
        $this->_request = $request;
    }

    /**
     * Make sure the System Configuration pages are used in proper scopes
     */
    public function validateSystemConfig(Mage_Core_Controller_Varien_Action $controller): void
    {
        // allow specific store view scope
        $storeCode = $this->getParamString('store');
        if ($storeCode) {
            $store = Mage::app()->getStore($storeCode);
            if ($this->_role->hasStoreAccess($store->getId())) {
                return;
            }
        } elseif (($websiteCode = $this->getParamString('website')) !== null && $websiteCode !== '') {
            try {
                $website = Mage::app()->getWebsite($websiteCode);
                if ($website && $this->_role->hasWebsiteAccess($website->getId(), true)) {
                    return;
                }
            } catch (Mage_Core_Exception) {
                // redirect later from non-existing website
            }
        }

        $anyStore = Mage::app()->getAnyStoreView();
        if (!$anyStore) {
            return;
        }
        $website = $anyStore->getWebsite();
        if (!$website) {
            return;
        }

        $urlModel = Mage::getSingleton('adminhtml/url');
        if (!$urlModel instanceof Mage_Adminhtml_Model_Url) {
            return;
        }

        // redirect to first allowed website or store scope
        if ($this->_role->getWebsiteIds()) {
            $this->_redirect($controller, $urlModel->getUrl(
                'adminhtml/system_config/edit',
                ['website' => $website->getCode()],
            ));
            return;
        }
        $this->_redirect($controller, $urlModel->getUrl(
            'adminhtml/system_config/edit',
            ['website' => $website->getCode(), 'store' => $anyStore->getCode()],
        ));
    }

    /**
     * Validate misc catalog product requests
     */
    public function validateCatalogProduct(Mage_Core_Controller_Varien_Action $controller): void
    {
        $this->validateNoWebsiteGeneric($controller, ['new', 'delete', 'duplicate']);
    }

    /**
     * Validate catalog product edit page
     */
    public function validateCatalogProductEdit(Mage_Core_Controller_Varien_Action $controller): void
    {
        // redirect from disallowed scope
        if ($this->_isDisallowedStoreInRequest()) {
            $this->_redirect($controller, ['*/*/*', 'id' => $this->_request->getParam('id')]);
        }
    }

    /**
     * Validate catalog product review save, edit action
     */
    public function validateCatalogProductReview(Mage_Core_Controller_Varien_Action $controller): void
    {
        $review = Mage::getModel('review/review');
        if (!$review instanceof Mage_Review_Model_Review) {
            return;
        }
        $id = $this->getParamId('id');
        $review->load($id);
        $reviewStores = $review->getStores() ?? [];

        $storeIds = $this->_role->getStoreIds();

        $allowedIds = array_intersect($reviewStores, $storeIds);
        if (empty($allowedIds)) {
            $this->_redirect($controller);
        }
    }

    /**
     * Validate catalog product massStatus
     */
    public function validateCatalogProductMassActions(Mage_Core_Controller_Varien_Action $controller): void
    {
        if ($this->_role->getIsAll()) {
            return;
        }

        $storeParam = $this->_request->getParam('store', Mage_Core_Model_App::ADMIN_STORE_ID);
        $storeKey = is_scalar($storeParam) ? $storeParam : Mage_Core_Model_App::ADMIN_STORE_ID;
        $store = Mage::app()->getStore($storeKey);
        if (!$this->_role->hasStoreAccess($store->getId())) {
            $this->_forward();
        }
    }

    /**
     * Avoid viewing disallowed customer
     */
    public function validateCustomerEdit(Mage_Core_Controller_Varien_Action $controller): void
    {
        $customer = Mage::getModel('customer/customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            return;
        }
        $customer->load($this->getParamId('id'));
        if ($customer->getId()
            && !in_array($customer->getWebsiteId(), $this->_role->getRelevantWebsiteIds())
        ) {
            $this->_forward();
        }
    }

    /**
     * Avoid viewing disallowed customer balance
     */
    public function validateCustomerbalance(?Mage_Core_Controller_Varien_Action $controller = null): void
    {
        $id = $this->getParamId('id');
        if (!$id) {
            $this->_forward();
            return;
        }
        $customer = Mage::getModel('customer/customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            $this->_forward();
            return;
        }
        $customer->load($id);
        if (!$customer->getId()
            || !in_array($customer->getWebsiteId(), $this->_role->getRelevantWebsiteIds())
        ) {
            $this->_forward();
        }
    }

    /**
     * Disallow submitting gift cards without website-level permissions
     */
    public function validateGiftCardAccount(Mage_Core_Controller_Varien_Action $controller): void
    {
        $this->invokeMethod($controller, 'setShowCodePoolStatusMessage', false);
        if (!$this->_role->getIsWebsiteLevel()) {
            $request = $controller->getRequest();
            $actionName = strtolower((string) $request?->getActionName());
            if (in_array($actionName, ['new', 'generate'])
                || ($actionName == 'edit' && $request && !$request->getParam('id'))
            ) {
                $this->_forward();
            }
        }
    }

    /**
     * Validate Maho gift card actions
     */
    public function validateGiftCard(Mage_Core_Controller_Varien_Action $controller): void
    {
        $request = $controller->getRequest();
        if (!$request) {
            return;
        }
        $actionName = strtolower((string) $request->getActionName());
        if (!$this->_role->getIsWebsiteLevel()
            && ($actionName === 'new' || ($actionName === 'edit' && !$request->getParam('id')))
        ) {
            $this->_forward();
            return;
        }

        if ($actionName === 'checkbalance') {
            $code = $request->getParam('code');
            if (is_string($code) && $code !== '') {
                $giftcard = Mage::getModel('giftcard/giftcard');
                if ($giftcard instanceof Maho_Giftcard_Model_Giftcard) {
                    $giftcard->loadByCode($code);
                    if ($giftcard->getId() && !$this->_role->hasWebsiteAccess($giftcard->getWebsiteIds())) {
                        $this->_forward();
                    }
                }
            }
        }
    }

    /**
     * Prevent viewing wrong categories and creation pages
     */
    public function validateCatalogCategories(Mage_Core_Controller_Varien_Action $controller): void
    {
        $forward = false;
        $request = $controller->getRequest();
        $actionName = strtolower((string) $request?->getActionName());
        switch ($actionName) {
            case 'add':
                /**
                 * adding is not allowed from beginning if user has scope specified permissions
                 */
                $forward = true;
                $parentId = $request ? $request->getParam('parent') : null;
                if ($parentId) {
                    $forward = !$this->_validateCatalogSubCategoryAddPermission((int) $parentId);
                }
                break;
            case 'edit':
                if (!$request) {
                    break;
                }
                $id = $this->getParamId('id');
                if (!$id) {
                    $parentId = $request->getParam('parent');
                    if ($parentId) {
                        $forward = !$this->_validateCatalogSubCategoryAddPermission((int) $parentId);
                    } else {
                        $forward = true; // no adding root categories
                    }
                } else {
                    $category = Mage::getModel('catalog/category');
                    if (!$category instanceof Mage_Catalog_Model_Category) {
                        break;
                    }
                    $category->load($id);
                    if (!$category->getId() || !$this->_isCategoryAllowed($category)) {
                        $forward = true; // no viewing wrong categories
                    }
                }
                break;
        }

        // forward to first allowed root category
        if ($forward) {
            $allowedRootCategories = $this->_role->getAllowedRootCategories();
            $firstRootId = $allowedRootCategories ? array_key_first($allowedRootCategories) : null;
            if ($firstRootId) {
                $this->_request->setParam('id', $firstRootId);
                $this->_request->setParam('clear', 1);
                $this->_forward('edit');
                return;
            }
            $this->_forward();
        }
    }

    /**
     * Disallow viewing categories in disallowed scopes
     */
    public function validateCatalogCategoryView(Mage_Core_Controller_Varien_Action $controller): void {}

    /**
     * Disallow submitting catalog event in wrong scope
     */
    public function validateCatalogEvents(Mage_Core_Controller_Varien_Action $controller): void
    {
        // instead of generic (we are capped by allowed store groups root categories)
        // check whether attempting to create event for wrong category
        $actionName = strtolower((string) $this->_request->getActionName());
        if ('new' === $actionName) {
            $category = Mage::getModel('catalog/category');
            $categoryId = $this->getParamId('category_id');
            if (!$category instanceof Mage_Catalog_Model_Category) {
                return;
            }
            $category->load($categoryId);
            if (($categoryId && !$this->_isCategoryAllowed($category))
                || !$this->_role->getIsWebsiteLevel()
            ) {
                $this->_forward();
            }
        }
    }

    /**
     * Disallow viewing wrong catalog events or viewing them in disallowed scope
     */
    public function validateCatalogEventEdit(Mage_Core_Controller_Varien_Action $controller): void
    {
        $id = $this->getParamId('id');
        if (!$id && $this->_role->getIsWebsiteLevel()) {
            return;
        }

        // avoid viewing disallowed events
        $catalogEvent = Mage::getModel('enterprise_catalogevent/event');
        if (!$catalogEvent instanceof Enterprise_CatalogEvent_Model_Event) {
            return;
        }
        $catalogEvent->load($id);
        $category = Mage::getModel('catalog/category');
        if (!$category instanceof Mage_Catalog_Model_Category) {
            return;
        }
        $category->load((int) $catalogEvent->getData('category_id'));
        if (!$this->_isCategoryAllowed($category)) {
            $this->_forward();
            return;
        }

        // redirect from disallowed store scope
        if ($this->_isDisallowedStoreInRequest()) {
            $anyStore = Mage::app()->getAnyStoreView();
            $this->_redirect(
                $controller,
                ['*/*/*', 'store' => $anyStore?->getId(), 'id' => $catalogEvent->getId()],
            );
        }
    }

    /**
     * Disallow any creation order activity, if there is no website-level access
     */
    public function validateSalesOrderCreation(Mage_Core_Controller_Varien_Action $controller): void
    {
        if (!$this->_role->getWebsiteIds()) {
            $this->_forward();
        }
    }

    /**
     * Don't allow to create or delete entity, if there is no website permissions
     *
     * Returns false if disallowed
     *
     * @param array<int, string>|string $denyActions
     */
    public function validateNoWebsiteGeneric(
        ?Mage_Core_Controller_Varien_Action $controller = null,
        array|string $denyActions = ['new', 'delete'],
        string $saveAction = 'save',
        string $idFieldName = 'id',
    ): bool {
        if (!is_array($denyActions)) {
            $denyActions = [$denyActions];
        }
        $actionName = strtolower((string) $this->_request->getActionName());
        if ((!$this->_role->getWebsiteIds()) && (in_array($actionName, $denyActions)
            || ($saveAction === $actionName && !$this->_request->getParam($idFieldName)))
        ) {
            $this->_forward();
            return false;
        }
        return true;
    }

    /**
     * Validate Manage Stores pages actions
     */
    public function validateSystemStore(Mage_Core_Controller_Varien_Action $controller): void
    {
        $actionName = strtolower((string) $this->_request->getActionName());
        // due to design of the original controller, need to run this check only once, on the first dispatch
        if (Mage::registry('enterprise_admingws_system_store_matched')) {
            return;
        }
        if (in_array($actionName, [
            'save', 'newwebsite', 'newgroup', 'newstore',
            'editwebsite', 'editgroup', 'editstore', 'deletewebsite', 'deletewebsitepost', 'deletegroup',
            'deletegrouppost', 'deletestore', 'deletestorepost',
        ])) {
            Mage::register('enterprise_admingws_system_store_matched', true, true);
        }

        switch ($actionName) {
            case 'save':
                $params = $this->_request->getParams();
                if (isset($params['website'])) {
                    $this->_forward();
                    return;
                }
                if (isset($params['store']) || isset($params['group'])) {
                    if (!$this->_role->getWebsiteIds()) {
                        $this->_forward();
                        return;
                    }
                    // preventing saving stores/groups for wrong website is handled by their models
                }
                break;
            case 'newwebsite':
                $this->_forward();
                return;
            case 'newgroup': // break intentionally omitted
            case 'newstore':
                if (!$this->_role->getWebsiteIds()) {
                    $this->_forward();
                }
                break;
            case 'editwebsite':
                $websiteId = $this->getParamString('website_id');
                if (!$this->_role->hasWebsiteAccess($websiteId)) {
                    $this->_forward();
                }
                break;
            case 'editgroup':
                $groupId = $this->getParamString('group_id');
                if (!$this->_role->hasStoreGroupAccess($groupId)) {
                    $this->_forward();
                }
                break;
            case 'editstore':
                $storeId = $this->getParamString('store_id');
                if (!$this->_role->hasStoreAccess($storeId)) {
                    $this->_forward();
                }
                break;
            case 'deletewebsite': // break intentionally omitted
            case 'deletewebsitepost':
                $this->_forward();
                return;
            case 'deletegroup': // break intentionally omitted
            case 'deletegrouppost':
                $itemId = $this->getParamString('item_id');
                if ($itemId !== null
                    && ($group = $this->_role->getGroup($itemId))
                    && $this->_role->hasWebsiteAccess($group->getWebsiteId(), true)
                ) {
                    return;
                }
                $this->_forward();
                return;
            case 'deletestore': // break intentionally omitted
            case 'deletestorepost':
                $itemId = $this->getParamString('item_id');
                if ($itemId !== null) {
                    $store = Mage::app()->getStore($itemId);
                    if ($this->_role->hasWebsiteAccess($store->getWebsiteId(), true)) {
                        return;
                    }
                }
                $this->_forward();
                return;
        }
    }

    /**
     * Redirect to a specific page
     *
     * @param string|array<int|string, mixed>|null $url
     */
    protected function _redirect(Mage_Core_Controller_Varien_Action $controller, string|array|null $url = null): void
    {
        $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
        $urlModel = Mage::getSingleton('adminhtml/url');
        if (!$urlModel instanceof Mage_Adminhtml_Model_Url) {
            return;
        }
        if (null === $url) {
            $url = $urlModel->getUrl('*/*/denied');
        } elseif (is_array($url)) {
            $route = array_shift($url);
            $url = $urlModel->getUrl(is_string($route) ? $route : null, $url);
        } elseif (!str_starts_with($url, 'http')) {
            $url = $urlModel->getUrl($url);
        }
        Mage::app()->getResponse()->setRedirect($url);
    }

    /**
     * Forward current request
     */
    protected function _forward(string $action = 'denied', ?string $module = null, ?string $controller = null): void
    {
        $actionName = strtolower((string) $this->_request->getActionName());
        // avoid cycling
        if ($actionName === $action
            && (null === $module || $this->_request->getModuleName() === $module)
            && (null === $controller || $this->_request->getControllerName() === $controller)
        ) {
            return;
        }

        $this->_request->initForward();

        if ($module) {
            $this->_request->setModuleName($module);
        }
        if ($controller) {
            $this->_request->setControllerName($controller);
        }
        $this->_request->setActionName($action)->setDispatched(false);
        $this->_isForwarded = true;
    }

    /**
     * Check whether a disallowed store is in request
     */
    protected function _isDisallowedStoreInRequest(string $idFieldName = 'store'): bool
    {
        $storeCode = $this->getParamString($idFieldName);
        $store = Mage::app()->getStore($storeCode ?? 0);
        return $store->isAdmin() ? false : !$this->_role->hasStoreAccess($store->getId());
    }

    /**
     * Check whether specified category is allowed
     */
    protected function _isCategoryAllowed(?Mage_Catalog_Model_Category $category): bool
    {
        if (!$category || !$category->getId()) {
            return false;
        }
        $categoryPath = (string) $category->getPath();
        return array_any($this->_role->getAllowedRootCategories(), fn($rootPath) => $categoryPath === $rootPath || str_starts_with($categoryPath, "{$rootPath}/"));
    }

    /**
     * Validate Order view actions
     */
    public function validateSalesOrderViewAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        return $this->validateSalesEntityStore('sales/order', $this->_request->getParam('order_id'));
    }

    /**
     * Validate Creditmemo view actions
     */
    public function validateSalesOrderCreditmemoViewAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $id = $this->_request->getParam('creditmemo_id');
        if (!$id) {
            $id = $this->_request->getParam('id');
        }
        return $this->validateSalesEntityStore('sales/order_creditmemo', $id);
    }

    /**
     * Validate Invoice view actions
     */
    public function validateSalesOrderInvoiceViewAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $id = $this->_request->getParam('invoice_id');
        if (!$id) {
            $id = $this->_request->getParam('id');
        }
        return $this->validateSalesEntityStore('sales/order_invoice', $id);
    }

    /**
     * Validate Shipment view actions
     */
    public function validateSalesOrderShipmentViewAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $id = $this->_request->getParam('shipment_id');
        if (!$id) {
            $id = $this->_request->getParam('id');
        }
        return $this->validateSalesEntityStore('sales/order_shipment', $id);
    }

    /**
     * Validate Creditmemo creation actions
     */
    public function validateSalesOrderCreditmemoCreateAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        if ($id = $this->_request->getParam('order_id')) {
            $className = 'sales/order';
        } elseif ($id = $this->_request->getParam('invoice_id')) {
            $className = 'sales/order_invoice';
        } elseif ($id = $this->_request->getParam('creditmemo_id')) {
            $className = 'sales/order_creditmemo';
        } else {
            return true;
        }

        return $this->validateSalesEntityStore($className, $id);
    }

    /**
     * Validate Invoice creation actions
     */
    public function validateSalesOrderInvoiceCreateAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        if ($id = $this->_request->getParam('order_id')) {
            $className = 'sales/order';
        } elseif ($id = $this->_request->getParam('invoice_id')) {
            $className = 'sales/order_invoice';
        } else {
            return true;
        }

        return $this->validateSalesEntityStore($className, $id);
    }

    /**
     * Validate Shipment creation actions
     */
    public function validateSalesOrderShipmentCreateAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        if ($id = $this->_request->getParam('order_id')) {
            $className = 'sales/order';
        } elseif ($id = $this->_request->getParam('shipment_id')) {
            $className = 'sales/order_shipment';
        } else {
            return true;
        }

        return $this->validateSalesEntityStore($className, $id);
    }

    private function validateSalesEntityStore(string $modelAlias, mixed $id): bool
    {
        $normalizedId = $this->normalizeId($id);
        if ($normalizedId === null || $normalizedId === '' || $normalizedId === []) {
            return true;
        }
        $model = Mage::getModel($modelAlias);
        if (!$model instanceof Mage_Core_Model_Abstract) {
            return true;
        }
        $model->load($normalizedId);
        if ($model->getId()) {
            $storeId = $this->normalizeId($model->getStoreId());
            if (!$this->_role->hasStoreAccess($storeId)) {
                $this->_forward();
                return false;
            }
        }
        return true;
    }

    /**
     * Validate Order mass actions
     */
    public function validateSalesOrderMassAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $ids = $this->_request->getParam('order_ids', []);
        if ($ids && is_array($ids)) {
            foreach ($ids as $id) {
                if (!$this->validateSalesEntityStore('sales/order', $id)) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Validate Order edit action
     */
    public function validateSalesOrderEditStartAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        return $this->validateSalesEntityStore('sales/order', $this->_request->getParam('order_id'));
    }

    /**
     * Validate Shipment tracking actions
     */
    public function validateSalesOrderShipmentTrackAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $id = $this->_request->getParam('track_id');
        if ($id && !$this->validateSalesEntityStore('sales/order_shipment_track', $id)) {
            return false;
        }
        return $this->validateSalesOrderShipmentCreateAction($controller);
    }

    /**
     * Validate Terms and Conditions management edit action
     */
    public function validateCheckoutAgreementEditAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $id = $this->getParamId('id');
        if ($id) {
            $object = Mage::getModel('checkout/agreement');
            if (!$object instanceof Mage_Checkout_Model_Agreement) {
                return true;
            }
            $object->load($id);
            if ($object->getId()) {
                $stores = $object->getStoreId();
                if (!is_array($stores)) {
                    $stores = $stores === null ? [] : [$stores];
                }
                foreach ($stores as $store) {
                    $storeId = $this->normalizeId($store);
                    if ((int) $storeId === 0 || !$this->_role->hasStoreAccess($storeId)) {
                        $this->_forward();
                        return false;
                    }
                }
            }
        }
        return true;
    }

    /**
     * Validate URL Rewrite Management edit action
     */
    public function validateUrlRewriteEditAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $id = $this->getParamId('id');
        if ($id) {
            $factory = Mage::getSingleton('core/factory');
            if (!$factory instanceof Mage_Core_Model_Factory) {
                return true;
            }
            $object = $factory->getUrlRewriteInstance();
            $object->load($id);
            if ($object->getId() && !$this->_role->hasStoreAccess($object->getStoreId())) {
                $this->_forward();
                return false;
            }
        }
        return true;
    }

    /**
     * Validate Admin User management actions
     */
    public function validateAdminUserAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $id = $this->getParamString('user_id');
        if ($id) {
            $resource = Mage::getResourceModel('enterprise_admingws/collections');
            if (!$resource instanceof Enterprise_AdminGws_Model_Resource_Collections) {
                return true;
            }
            $limited = $resource->getUsersOutsideLimitedScope(
                $this->_role->getIsAll(),
                $this->_role->getWebsiteIds(),
                $this->_role->getStoreGroupIds(),
            );

            if (in_array($id, $limited)) {
                $this->_forward();
                return false;
            }
        }
        return true;
    }

    /**
     * Validate Admin Role management actions
     */
    public function validateAdminRoleAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $id = $this->getParamString('rid');
        if ($id === null || $id === '') {
            $id = $this->getParamString('role_id');
        }
        if ($id) {
            $resource = Mage::getResourceModel('enterprise_admingws/collections');
            if (!$resource instanceof Enterprise_AdminGws_Model_Resource_Collections) {
                return true;
            }
            $limited = $resource->getRolesOutsideLimitedScope(
                $this->_role->getIsAll(),
                $this->_role->getWebsiteIds(),
                $this->_role->getStoreGroupIds(),
            );
            if (in_array($id, $limited)) {
                $this->_forward();
                return false;
            }
        }
        return true;
    }

    /**
     * Validate Attribute management actions
     */
    public function validateCatalogProductAttributeActions(Mage_Core_Controller_Varien_Action $controller): bool
    {
        if (!$this->_role->getIsAll()) {
            $this->_forward();
            return false;
        }
        return true;
    }

    /**
     * Validate Attribute creation action
     */
    public function validateCatalogProductAttributeCreateAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        if (!$this->_role->getIsAll() && !$this->_request->getParam('attribute_id')) {
            $this->_forward();
            return false;
        }

        return true;
    }

    /**
     * Validate Products in Catalog Product MassDelete Action
     */
    public function catalogProductMassDeleteAction(Mage_Core_Controller_Varien_Action $controller): void
    {
        $rawProductIds = $this->_request->getParam('product');
        if (!is_array($rawProductIds)) {
            $rawProductIds = ($rawProductIds === null || $rawProductIds === '') ? [] : [$rawProductIds];
        }
        $productIds = [];
        foreach ($rawProductIds as $rawProductId) {
            if (is_scalar($rawProductId)) {
                $productIds[] = (int) $rawProductId;
            }
        }

        $productNotExclusiveIds = [];
        $productExclusiveIds = [];
        if ($productIds) {
            $resource = Mage::getResourceModel('catalog/product');
            if (!$resource instanceof Mage_Catalog_Model_Resource_Product) {
                return;
            }
            $productsWebsites = $resource->getWebsiteIdsByProductIds($productIds);

            foreach ($productsWebsites as $productId => $productWebsiteIds) {
                if (!$this->_role->hasExclusiveAccess($productWebsiteIds)) {
                    $productNotExclusiveIds[] = $productId;
                } else {
                    $productExclusiveIds[] = $productId;
                }
            }
        }

        if (!empty($productNotExclusiveIds)) {
            $message = Mage::helper('enterprise_admingws')->__(
                'Not enough permissions to delete this item(s): %s.',
                implode(', ', $productNotExclusiveIds),
            );
            $session = Mage::getSingleton('adminhtml/session');
            if ($session instanceof Mage_Core_Model_Session_Abstract) {
                $session->addError($message);
            }
        }

        $this->_request->setParam('product', $productExclusiveIds);
    }

    /**
     * Validate Attribute set creation, deletion and saving actions
     */
    public function validateAttributeSetActions(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $this->_forward();
        return false;
    }

    /**
     * Validate permission for adding new sub category to specified parent id
     */
    protected function _validateCatalogSubCategoryAddPermission(int $categoryId): bool
    {
        $category = Mage::getModel('catalog/category');
        if (!$category instanceof Mage_Catalog_Model_Category) {
            return false;
        }
        $category->load($categoryId);
        if ($category->getId()) {
            /**
             * viewing for parent category allowed and
             * user has exclusive access to root category
             * so we can allow user to add sub category
             */
            if ($this->_isCategoryAllowed($category)
                && $this->_role->hasExclusiveCategoryAccess((string) $category->getPath())
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Block actions for all GWS limited users.
     */
    public function blockStagingAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $this->_forward();
        return false;
    }

    /**
     * Block index actions for all GWS limited users.
     */
    public function blockIndexAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $this->_forward();
        return false;
    }

    /**
     * Validate misc Manage Currency Rates requests
     */
    public function validateManageCurrencyRates(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $actionName = strtolower((string) $controller->getRequest()?->getActionName());
        if (in_array($actionName, ['fetchrates', 'saverates'])) {
            $this->_forward();
            return false;
        }

        return true;
    }

    /**
     * Validate misc Transactional Emails
     */
    public function validateTransactionalEmails(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $actionName = strtolower((string) $controller->getRequest()?->getActionName());
        if (in_array($actionName, ['delete', 'save', 'new'])) {
            $this->_forward();
            return false;
        }

        return true;
    }

    /**
     * Block save action for all GWS limited users
     */
    public function blockCustomerGroupSave(?Mage_Core_Controller_Varien_Action $controller = null): bool
    {
        $this->_forward();
        return false;
    }

    /**
     * Block save and delete action for all GWS limited users
     */
    public function blockTaxChange(?Mage_Core_Controller_Varien_Action $controller = null): bool
    {
        $this->_forward();
        return false;
    }

    /**
     * Validate Giftregistry actions : edit, add, share, delete
     */
    public function validateGiftregistryEntityAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $id = $this->getParamString('id');
        if ($id === null || $id === '') {
            $id = $this->getParamString('entity_id');
        }
        if ($id) {
            $entity = $this->getModelByAlias('enterprise_giftregistry/entity');
            if (!$entity) {
                $this->_forward();
                return false;
            }
            $resource = $entity->getResource();
            $websiteId = $resource ? $this->invokeMethod($resource, 'getWebsiteIdByEntityId', $id) : null;
            if (!in_array($websiteId, $this->_role->getWebsiteIds())) {
                $this->_forward();
                return false;
            }
        } else {
            $this->_forward();
            return false;
        }
        return true;
    }

    /**
     * Validate customer attribute actions
     */
    public function validateCustomerAttributeActions(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $actionName = strtolower((string) $this->_request->getActionName());
        $attributeId = $this->_request->getParam('attribute_id');
        $websiteId = $this->_request->getParam('website');
        $websiteAccess = true;
        if ($websiteId) {
            $websiteAccess = $this->_role->hasWebsiteAccess($this->normalizeId($websiteId), true);
        }
        if (in_array($actionName, ['new', 'delete'])
            || (in_array($actionName, ['edit', 'save']) && !$attributeId)
            || !$websiteAccess
        ) {
            $this->_forward();
            return false;
        }
        return true;
    }

    /**
     * Deny certain actions at rule entity in disallowed scopes
     */
    public function validateRuleEntityAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $request = $controller->getRequest();
        if (!$request) {
            return true;
        }
        $denyActions = ['edit', 'new', 'delete', 'save', 'run', 'match'];
        $denyChangeDataActions = ['delete', 'save', 'run', 'match'];
        $denyCreateDataActions = ['save'];
        $actionName = strtolower((string) $request->getActionName());

        // Deny access if role has no allowed website ids and there are considering actions to deny
        if (!$this->_role->getWebsiteIds() && in_array($actionName, $denyActions)) {
            $this->_forward();
            return false;
        }

        // Stop further validating if role has any allowed website ids and
        // there are considering any action which is not in deny list
        if (!in_array($actionName, $denyActions)) {
            return true;
        }

        // Stop further validating if there is no an appropriate entity id in request params
        $ruleId = $request->getParam('rule_id', $request->getParam('segment_id', $request->getParam('id')));
        if (!$ruleId && !in_array($actionName, $denyCreateDataActions)) {
            return true;
        }

        $controllerName = (string) $request->getControllerName();

        // Determine entity model class name
        $entityModelClassName = match ($controllerName) {
            'promo_catalog' => 'catalogrule/rule',
            'promo_quote' => 'salesrule/rule',
            'reminder' => 'enterprise_reminder/rule',
            'customersegment' => 'enterprise_customersegment/segment',
            default => null,
        };

        if (is_null($entityModelClassName)) {
            return true;
        }

        $entityObject = $this->getModelByAlias($entityModelClassName);
        if (!$entityObject) {
            return true;
        }

        $rawRuleWebsiteIds = $request->getParam('website_ids', []);
        $ruleWebsiteIds = is_array($rawRuleWebsiteIds) ? $rawRuleWebsiteIds : ($rawRuleWebsiteIds ? [$rawRuleWebsiteIds] : []);
        if ($ruleId) {
            // Deny action if specified rule entity doesn't exist
            $entityObject->load($this->normalizeId($ruleId));
            if (!$entityObject->getId()) {
                $this->_forward();
                return false;
            }
            $ruleWebsiteIds = array_unique(array_merge(
                $ruleWebsiteIds,
                (array) $entityObject->getOrigData('website_ids'),
            ));
        }

        // Deny actions what lead to changing data if role has no exclusive access to assigned to rule entity websites
        if (!$this->_role->hasExclusiveAccess($ruleWebsiteIds) && in_array($actionName, $denyChangeDataActions)) {
            $this->_forward();
            return false;
        }

        // Deny action if role has no access to assigned to rule entity websites
        if (!$this->_role->hasWebsiteAccess($ruleWebsiteIds)) {
            $this->_forward();
            return false;
        }

        return true;
    }

    /**
     * Validate Maho_CustomerSegmentation actions against website scope
     */
    public function validateCustomerSegmentationAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $request = $controller->getRequest();
        if (!$request) {
            return true;
        }

        $actionName = strtolower((string) $request->getActionName());
        $segmentReadActions = [
            'edit',
            'customerstab',
            'customersgrid',
            'sequencesgrid',
            'sequencesgridenter',
            'sequencesgridexit',
        ];
        $segmentWriteActions = ['new', 'delete', 'save', 'refresh', 'massdelete', 'massstatus'];
        $sequenceActions = ['newsequence', 'editsequence', 'savesequence', 'deletesequence'];

        if (!in_array($actionName, [...$segmentReadActions, ...$segmentWriteActions, ...$sequenceActions], true)) {
            return true;
        }

        if (!$this->_role->getWebsiteIds()) {
            $this->_forward();
            return false;
        }

        if (in_array($actionName, $segmentReadActions, true)) {
            $rawSegmentId = $request->getParam('id');
            $segmentId = is_numeric($rawSegmentId) ? (int) $rawSegmentId : null;
            if (!$segmentId) {
                return true;
            }
            $segment = $this->_loadCustomerSegment($segmentId);
            if (!$segment) {
                return true;
            }
            $websiteIds = array_map(intval(...), $segment->getWebsiteIds());
            if ($websiteIds === [] || !$this->_role->hasWebsiteAccess($websiteIds)) {
                $this->_forward();
                return false;
            }
            return true;
        }

        if ($actionName === 'new') {
            return true;
        }

        if (in_array($actionName, ['massdelete', 'massstatus'], true)) {
            $segmentIds = $request->getParam('segment');
            if (!is_array($segmentIds)) {
                return true;
            }
            foreach ($segmentIds as $segmentId) {
                if (!is_numeric($segmentId)) {
                    $this->_forward();
                    return false;
                }
                $segment = $this->_loadCustomerSegment((int) $segmentId);
                if (!$segment) {
                    $this->_forward();
                    return false;
                }
                if (!$this->_canChangeCustomerSegment($segment)) {
                    $this->_forward();
                    return false;
                }
            }
            return true;
        }

        if (in_array($actionName, $sequenceActions, true)) {
            $segmentIds = [];
            $rawSequenceId = $request->getParam('id');
            if (is_numeric($rawSequenceId)) {
                $sequence = Mage::getModel('customersegmentation/emailSequence');
                if ($sequence instanceof Maho_CustomerSegmentation_Model_EmailSequence) {
                    $sequence->load((int) $rawSequenceId);
                    if ($sequence->getId()) {
                        $segmentIds[] = (int) $sequence->getSegmentId();
                    }
                }
            }
            $postedSegmentId = $request->getParam('segment_id');
            if (is_numeric($postedSegmentId)) {
                $segmentIds[] = (int) $postedSegmentId;
            }
            $segmentIds = array_values(array_unique(array_filter(
                $segmentIds,
                static fn(int $segmentId): bool => $segmentId > 0,
            )));
            if ($segmentIds === []) {
                $this->_forward();
                return false;
            }
            foreach ($segmentIds as $segmentId) {
                $segment = $this->_loadCustomerSegment($segmentId);
                if (!$segment || !$this->_canChangeCustomerSegment($segment)) {
                    $this->_forward();
                    return false;
                }
            }
            return true;
        }

        $rawSegmentId = $request->getParam('id');
        if (!is_numeric($rawSegmentId)) {
            $rawSegmentId = $request->getParam('segment_id');
        }
        $segmentId = is_numeric($rawSegmentId) ? (int) $rawSegmentId : null;
        $postedWebsiteIds = $this->_getCustomerSegmentWebsiteIdsFromRequest($request);

        if ($actionName === 'save') {
            if ($segmentId) {
                $segment = $this->_loadCustomerSegment($segmentId);
                if (!$segment) {
                    $this->_forward();
                    return false;
                }
                $websiteIds = array_values(array_unique(array_merge(
                    array_map(intval(...), $segment->getWebsiteIds()),
                    $postedWebsiteIds,
                )));
            } else {
                $websiteIds = $postedWebsiteIds;
            }
            if ($websiteIds === []
                || !$this->_role->hasExclusiveAccess($websiteIds)
                || !$this->_role->hasWebsiteAccess($websiteIds)
            ) {
                $this->_forward();
                return false;
            }
            return true;
        }

        if (!$segmentId) {
            return true;
        }
        $segment = $this->_loadCustomerSegment($segmentId);
        if (!$segment) {
            $this->_forward();
            return false;
        }
        $websiteIds = array_map(intval(...), $segment->getWebsiteIds());
        if ($websiteIds === [] || !$this->_role->hasWebsiteAccess($websiteIds)) {
            $this->_forward();
            return false;
        }
        if (!$this->_role->hasExclusiveAccess($websiteIds)) {
            $this->_forward();
            return false;
        }
        return true;
    }

    /**
     * Validate Maho_ContentVersion preview and restore actions
     */
    public function validateContentVersionAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $request = $controller->getRequest();
        if (!$request) {
            return true;
        }
        $actionName = strtolower((string) $request->getActionName());
        if (!in_array($actionName, ['restore', 'preview'], true)) {
            return true;
        }

        $rawVersionId = $request->getParam('version_id');
        if (!is_numeric($rawVersionId)) {
            return true;
        }

        $version = Mage::getModel('contentversion/version');
        if (!$version instanceof Maho_ContentVersion_Model_Version) {
            $this->_forward();
            return false;
        }
        $version->load((int) $rawVersionId);
        if (!$version->getId()) {
            $this->_forward();
            return false;
        }

        $helper = Mage::helper('enterprise_admingws');
        $storeIds = $helper instanceof Enterprise_AdminGws_Helper_Data
            ? $helper->getContentVersionEntityStoreIds(
                (string) $version->getData('entity_type'),
                (int) $version->getData('entity_id'),
            )
            : null;
        if ($storeIds === null) {
            $this->_forward();
            return false;
        }

        $allowed = $actionName === 'restore'
            ? $this->_role->hasExclusiveStoreAccess($storeIds)
            : $this->_role->hasStoreAccess($storeIds);
        if (!$allowed) {
            $this->_forward();
            return false;
        }
        return true;
    }

    /**
     * Validate applying catalog rules action
     */
    public function validatePromoCatalogApplyRules(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $this->_forward();
        return false;
    }

    /**
     * Disallow saving catalog rules in disallowed scopes
     *
     * @deprecated after 1.11.2.0 use $this->validateRuleEntityAction() instead
     */
    public function validatePromoCatalog(Mage_Core_Controller_Varien_Action $controller): bool
    {
        return $this->validateRuleEntityAction($controller);
    }

    /**
     * Disallow saving quote rules in disallowed scopes
     *
     * @deprecated after 1.11.2.0 use $this->validateRuleEntityAction() instead
     */
    public function validatePromoQuote(Mage_Core_Controller_Varien_Action $controller, mixed $model = null): bool
    {
        return $this->validateRuleEntityAction($controller);
    }

    /**
     * Promo catalog index action
     */
    public function promoCatalogIndexAction(Mage_Core_Controller_Varien_Action $controller): static
    {
        if ($controller instanceof Mage_Adminhtml_Promo_CatalogController) {
            $controller->setDirtyRulesNoticeMessage(
                Mage::helper('catalogrule')->__(
                    'There are rules that have been changed but were not applied. Only users with exclusive access can apply rules.',
                ),
            );
        }
        return $this;
    }

    /**
     * Block editing of RMA attributes on disallowed websites
     */
    public function validateRmaAttributeEditAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $websiteCode = $controller->getRequest()?->getParam('website');

        if (!$websiteCode) {
            $allowedWebsitesIds = $this->_role->getWebsiteIds();

            if (!count($allowedWebsitesIds)) {
                $this->_forward();
                return false;
            }

            $urlModel = Mage::getSingleton('adminhtml/url');
            if ($urlModel instanceof Mage_Adminhtml_Model_Url) {
                $this->_redirect($controller, $urlModel->getUrl(
                    'adminhtml/rma_item_attribute/edit',
                    ['website' => $allowedWebsitesIds[0], '_current' => true],
                ));
            }
            return true;
        }

        if (!is_string($websiteCode) && !is_int($websiteCode)) {
            $this->_forward();
            return false;
        }

        try {
            $website = Mage::app()->getWebsite($websiteCode);

            if (!$website || !$this->_role->hasWebsiteAccess($website->getId(), true)) {
                $this->_forward();
                return false;
            }
        } catch (Mage_Core_Exception) {
            $this->_forward();
            return false;
        }

        return true;
    }

    /**
     * Block RMA attributes deleting for all GWS enabled users
     */
    public function validateRmaAttributeDeleteAction(?Mage_Core_Controller_Varien_Action $controller = null): bool
    {
        $this->_forward();
        return false;
    }

    /**
     * Block deleting of options of attributes for all GWS enabled users
     */
    public function validateRmaAttributeSaveAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $request = $controller->getRequest();
        $option = $request?->getPost('option');
        if (is_array($option) && !empty($option['delete'])) {
            unset($option['delete']);
            $request?->setPost('option', $option);
        }

        return $this->validateRmaAttributeEditAction($controller);
    }

    /**
     * Block editing of RMA on disallowed stores
     */
    public function validateRmaEditAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        $id = $this->getParamString('id');
        if (!$id) {
            $this->_forward();
            return false;
        }

        try {
            $store = $this->_getEnterpriseRMA($id)->getStoreId();
            $storeId = $this->normalizeId($store);
            if (empty($storeId) || !$this->_role->hasStoreAccess($storeId)) {
                $this->_forward();
                return false;
            }
        } catch (Mage_Core_Exception) {
            $this->_forward();
            return false;
        }

        return true;
    }

    /**
     * Loads the Enterprise RMA
     */
    protected function _getEnterpriseRMA(string $id): Maho\DataObject
    {
        $model = $this->getModelByAlias('enterprise_rma/rma');
        if (!$model) {
            Mage::throwException('Unable to load RMA model.');
        }
        $model->load($id);
        return $model;
    }

    /**
     * Block editing of Hierarchy if GWS permissions are applicable
     */
    public function validateCmsHierarchyAction(Mage_Core_Controller_Varien_Action $controller): bool
    {
        if (!$this->_role->getIsAll()) {
            $requestAction = strtolower((string) $this->_request->getActionName());
            if ($requestAction == 'delete' || $requestAction == 'copy') {
                $scopesParam = $this->_request->getParam('scopes');
                $scopesParamIsArray = true;
                if (!is_array($scopesParam)) {
                    $scopesParam = [$scopesParam];
                    $scopesParamIsArray = false;
                }
                $validatedScopes = [];
                foreach (array_unique($scopesParam) as $value) {
                    if (!is_string($value)) {
                        continue;
                    }
                    if (str_starts_with($value, 'website_')) {
                        $scopeId = (int) str_replace('website_', '', $value);
                        if ($this->_role->hasExclusiveAccess([$scopeId])) {
                            $validatedScopes[] = $value;
                        }
                    } elseif (str_starts_with($value, 'store_')) {
                        $scopeId = (int) str_replace('store_', '', $value);
                        if ($this->_role->hasExclusiveStoreAccess([$scopeId])) {
                            $validatedScopes[] = $value;
                        }
                    }
                }

                if (count($validatedScopes) > 0) {
                    if ($requestAction == 'delete' && !$scopesParamIsArray
                        && count($validatedScopes) == 1
                    ) {
                        $validatedScopes = $validatedScopes[0];
                    }
                    $this->_request->setParam('scopes', $validatedScopes);
                } else {
                    $this->_forward();
                    return false;
                }
            } else {
                $request = $controller->getRequest();
                $websiteCode = $request?->getParam('website');
                if (!is_string($websiteCode) && !is_int($websiteCode)) {
                    $websiteCode = null;
                }
                $website = Mage::app()->getWebsite($websiteCode);
                $websiteId = $website?->getId();
                if (!$websiteId || !$this->_role->hasExclusiveAccess([(int) $websiteId])) {
                    $storeCode = $request?->getParam('store');
                    if (!is_string($storeCode) && !is_int($storeCode)) {
                        $storeCode = null;
                    }
                    $store = Mage::app()->getStore($storeCode);
                    $storeId = $store->getId();
                    if (!$this->_role->hasExclusiveStoreAccess([(int) $storeId])) {
                        $this->_forward();
                        return false;
                    }
                }
            }
        }

        return true;
    }

    private function _loadCustomerSegment(int $segmentId): ?Maho_CustomerSegmentation_Model_Segment
    {
        if ($segmentId <= 0) {
            return null;
        }
        $segment = Mage::getModel('customersegmentation/segment');
        if (!$segment instanceof Maho_CustomerSegmentation_Model_Segment) {
            return null;
        }
        $segment->load($segmentId);
        return $segment->getId() ? $segment : null;
    }

    private function _canChangeCustomerSegment(Maho_CustomerSegmentation_Model_Segment $segment): bool
    {
        $websiteIds = array_map(intval(...), $segment->getWebsiteIds());
        return $websiteIds !== []
            && $this->_role->hasExclusiveAccess($websiteIds)
            && $this->_role->hasWebsiteAccess($websiteIds);
    }

    /**
     * Read the website IDs posted by the Maho customer segment form.
     *
     * @return list<int>
     */
    private function _getCustomerSegmentWebsiteIdsFromRequest(Mage_Core_Controller_Request_Http $request): array
    {
        $raw = [];
        $topLevel = $request->getParam('website_ids');
        if (is_array($topLevel)) {
            $raw = array_merge($raw, $topLevel);
        } elseif (is_string($topLevel) || is_int($topLevel)) {
            $raw[] = $topLevel;
        }

        $segment = $request->getParam('segment');
        if (is_array($segment) && array_key_exists('website_ids', $segment)) {
            $nested = $segment['website_ids'];
            if (is_array($nested)) {
                $raw = array_merge($raw, $nested);
            } elseif (is_string($nested) || is_int($nested)) {
                $raw[] = $nested;
            }
        }

        $websiteIds = [];
        foreach ($raw as $value) {
            $parts = is_string($value) ? explode(',', $value) : [$value];
            foreach ($parts as $part) {
                if (is_numeric($part) && (int) $part > 0) {
                    $websiteIds[] = (int) $part;
                }
            }
        }
        return array_values(array_unique($websiteIds));
    }

    private function getParamString(string $key): ?string
    {
        $value = $this->_request->getParam($key);
        if (is_string($value) || is_int($value) || is_float($value)) {
            return (string) $value;
        }
        return null;
    }

    private function getParamId(string $key): ?int
    {
        $value = $this->_request->getParam($key);
        return is_numeric($value) ? (int) $value : null;
    }

    private function getModelByAlias(string $alias): ?Mage_Core_Model_Abstract
    {
        $model = Mage::getModel($alias);
        return $model instanceof Mage_Core_Model_Abstract ? $model : null;
    }

    /**
     * @return int|string|list<int|string>|null
     */
    private function normalizeId(mixed $value): int|string|array|null
    {
        if (is_array($value)) {
            $result = [];
            foreach ($value as $item) {
                if (is_int($item) || is_string($item)) {
                    $result[] = $item;
                }
            }
            return $result;
        }
        if (is_int($value) || is_string($value)) {
            return $value;
        }
        return null;
    }
}
