<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogPermissions
 */

declare(strict_types=1);

/**
 * Permission observer
 */
class Enterprise_CatalogPermissions_Model_Observer
{
    public const string XML_PATH_GRANT_CATALOG_CATEGORY_VIEW = 'catalog/enterprise_catalogpermissions/grant_catalog_category_view';
    public const string XML_PATH_GRANT_CATALOG_PRODUCT_PRICE = 'catalog/enterprise_catalogpermissions/grant_catalog_product_price';
    public const string XML_PATH_GRANT_CHECKOUT_ITEMS = 'catalog/enterprise_catalogpermissions/grant_checkout_items';

    /**
     * Is in product queue flag
     */
    protected bool $_isProductQueue = false;

    /**
     * Is in category queue flag
     */
    protected bool $_isCategoryQueue = false;

    /**
     * Models queue for permission apling
     *
     * @var array<int, mixed>
     */
    protected array $_queue = [];

    /**
     * Permissions cache for products in cart
     *
     * @var array<int, array<string, mixed>|false>
     */
    protected array $_permissionsQuoteCache = [];

    /**
     * Catalog permission helper
     */
    protected Enterprise_CatalogPermissions_Helper_Data $_helper;

    public function __construct()
    {
        $helper = Mage::helper('enterprise_catalogpermissions');
        if (!$helper instanceof Enterprise_CatalogPermissions_Helper_Data) {
            Mage::throwException('Unable to load catalog permissions helper.');
        }
        $this->_helper = $helper;
    }

    /**
     * Apply category permissions for category collection
     */
    #[Maho\Config\Observer(
        'catalog_category_collection_add_is_active_filter',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_filter_category_collection',
    )]
    public function applyCategoryPermissionOnIsActiveFilterToCollection(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $categoryCollection = $observer->getEvent()?->getCategoryCollection();
        if (!$categoryCollection instanceof Mage_Catalog_Model_Resource_Category_Collection) {
            return $this;
        }

        $this->_getIndexModel()->addIndexToCategoryCollection(
            $categoryCollection,
            $this->_getCustomerGroupId(),
            $this->_getWebsiteId(),
        );

        return $this;
    }

    /**
     * Apply category permissions for category collection
     */
    #[Maho\Config\Observer(
        'catalog_category_collection_load_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_load_category_collection',
    )]
    public function applyCategoryPermissionOnLoadCollection(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $permissions = [];
        $categoryCollection = $observer->getEvent()?->getCategoryCollection();
        if (!$categoryCollection instanceof Mage_Catalog_Model_Resource_Category_Collection) {
            return $this;
        }
        $categoryIds = $categoryCollection->getColumnValues('entity_id');

        if ($categoryIds) {
            $permissions = $this->_getIndexModel()->getIndexForCategory(
                $categoryIds,
                $this->_getCustomerGroupId(),
                $this->_getWebsiteId(),
            );
        }

        foreach ($permissions as $categoryId => $permission) {
            $category = $categoryCollection->getItemById($categoryId);
            if ($category !== null) {
                $category->setPermissions($permission);
            }
        }

        foreach ($categoryCollection as $category) {
            $this->_applyPermissionsOnCategory($category);
        }

        return $this;
    }

    /**
     * Apply category view for tree
     */
    #[Maho\Config\Observer(
        'enterprise_catalog_category_tree_init_inactive_category_ids',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_enterprise_tree_inactive_ids',
    )]
    #[Maho\Config\Observer(
        'catalog_category_tree_init_inactive_category_ids',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_tree_inactive_ids',
    )]
    public function applyCategoryInactiveIds(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $tree = $observer->getEvent()?->getTree();
        if (!$tree instanceof Mage_Catalog_Model_Resource_Category_Tree) {
            return $this;
        }

        $categoryIds = $this->_getIndexModel()->getRestrictedCategoryIds(
            $this->_getCustomerGroupId(),
            $this->_getWebsiteId(),
        );

        $tree->addInactiveCategoryIds($categoryIds);

        return $this;
    }

    /**
     * Apply category view for tree
     *
     * @deprecated after 1.12.0.2
     */
    public function applyPriceGrantOnPriceIndex(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $event = $observer->getEvent();
        if (!$event instanceof Maho\Event) {
            return $this;
        }

        $this->_getIndexModel()->applyPriceGrantToPriceIndex(
            $event,
            $this->_getCustomerGroupId(),
        );

        return $this;
    }

    /**
     * Applies permissions on product count for categories
     *
     * @deprecated after 1.12.0.2
     */
    public function applyCategoryPermissionOnProductCount(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $collection = $observer->getEvent()?->getCollection();
        if (!$collection instanceof Mage_Catalog_Model_Resource_Product_Collection) {
            return $this;
        }
        $this->_getIndexModel()->addIndexToProductCount($collection, $this->_getCustomerGroupId());
        return $this;
    }

    /**
     * Applies category permission on model afterload
     */
    #[Maho\Config\Observer(
        'catalog_controller_category_init_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_category_init_after',
    )]
    public function applyCategoryPermission(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $event = $observer->getEvent();
        $category = $event?->getCategory();
        if (!$category instanceof Mage_Catalog_Model_Category) {
            return $this;
        }

        $categoryId = (int) $category->getId();
        $permissions = $this->_getIndexModel()->getIndexForCategory(
            $categoryId,
            $this->_getCustomerGroupId(),
            $this->_getWebsiteId(),
        );

        if (isset($permissions[$categoryId])) {
            $category->setPermissions($permissions[$categoryId]);
        }

        $this->_applyPermissionsOnCategory($category);
        if ($category->getIsHidden()) {
            $controllerAction = $event?->getControllerAction();
            if ($controllerAction instanceof Mage_Core_Controller_Varien_Action) {
                $controllerAction->getResponse()?->setRedirect($this->_helper->getLandingPageUrl());
            }

            Mage::throwException($this->_helper->__('You have no permissions to access this category'));
        }
        return $this;
    }

    /**
     * Set collection limitation condition
     */
    #[Maho\Config\Observer(
        'catalog_product_collection_apply_limitations_before',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_collection_limitation_before',
    )]
    public function setCollectionLimitationCondition(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $event = $observer->getEvent();
        if (!$event instanceof Maho\Event) {
            return $this;
        }
        $collection = $event->getCollection();
        if (!$collection instanceof Maho\Data\Collection) {
            return $this;
        }
        if ($event->getCategoryId() === null) {
            $this->_getIndexModel()->setCollectionLimitationCondition($collection);
        }
        return $this;
    }

    /**
     * Apply product permissions for collection
     */
    #[Maho\Config\Observer(
        'catalog_product_collection_apply_limitations_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_collection_limitation_after',
    )]
    public function applyProductPermissionOnCollection(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $collection = $observer->getEvent()?->getCollection();
        if (!$collection instanceof Mage_Catalog_Model_Resource_Product_Collection) {
            return $this;
        }
        $this->_getIndexModel()->addIndexToProductCollection($collection, $this->_getCustomerGroupId());
        return $this;
    }

    /**
     * Apply category permissions for collection on after load
     */
    #[Maho\Config\Observer(
        'catalog_product_collection_load_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_product_collection_load_after',
    )]
    public function applyProductPermissionOnCollectionAfterLoad(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $collection = $observer->getEvent()?->getCollection();
        if (!$collection instanceof Mage_Catalog_Model_Resource_Product_Collection) {
            return $this;
        }
        foreach ($collection as $product) {
            if ($collection->hasFlag('product_children')) {
                $product->addData([
                    'grant_catalog_category_view' => -1,
                    'grant_catalog_product_price' => -1,
                    'grant_checkout_items' => -1,
                ]);
            }
            $this->_applyPermissionsOnProduct($product);
        }
        return $this;
    }

    /**
     * Checks permissions for all quote items
     */
    #[Maho\Config\Observer(
        'checkout_cart_save_before',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_check_quote_permissions',
    )]
    public function checkQuotePermissions(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $cart = $observer->getEvent()?->getCart();
        if (!$cart instanceof Mage_Checkout_Model_Cart) {
            return $this;
        }
        $quote = $cart->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return $this;
        }
        $this->_initPermissionsOnQuoteItems($quote);

        foreach ($quote->getAllItems() as $quoteItem) {
            $parentItem = $quoteItem->getParentItem();
            if ($quoteItem->getDisableAddToCart() && !$quoteItem->isDeleted()) {
                $itemId = $quoteItem->getId();
                $quote->removeItem(is_numeric($itemId) ? (int) $itemId : null);
                $name = $parentItem !== null ? $parentItem->getName() : $quoteItem->getName();
                $quote->setHasError(true)
                    ->addMessage(
                        $this->_helper->__('The product "%s" cannot be added to cart.', $name),
                    );
            }
        }

        return $this;
    }

    /**
     * Checks quote item for product permissions
     *
     * @deprecated after 1.11.0.0
     */
    public function checkQuoteItem(Maho\Event\Observer $observer): static
    {
        return $this;
    }

    /**
     * Checks quote item for product permissions
     */
    #[Maho\Config\Observer(
        'checkout_cart_product_add_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_check_quote_item_set_product',
    )]
    public function checkQuoteItemSetProduct(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $event = $observer->getEvent();
        $quoteItem = $event?->getQuoteItem();
        $product = $event?->getProduct();
        if (!$quoteItem instanceof Mage_Sales_Model_Quote_Item
            || !$product instanceof Mage_Catalog_Model_Product
        ) {
            return $this;
        }

        if ($quoteItem->getId()) {
            return $this;
        }

        $parentItem = $quoteItem->getParentItem();

        if ($product->getDisableAddToCart() && !$quoteItem->isDeleted()) {
            $itemId = $quoteItem->getId();
            $quoteItem->getQuote()->removeItem(is_numeric($itemId) ? (int) $itemId : null);
            $name = $parentItem !== null ? $parentItem->getName() : $quoteItem->getName();
            Mage::throwException(
                $this->_helper->__('The product "%s" cannot be added to cart.', $name),
            );
        }

        return $this;
    }

    /**
     * Initialize permissions for quote items
     */
    protected function _initPermissionsOnQuoteItems(Mage_Sales_Model_Quote $quote): static
    {
        $productIds = [];

        foreach ($quote->getAllItems() as $item) {
            $itemProductId = $item->getProductId();
            if ($itemProductId && !isset($this->_permissionsQuoteCache[$itemProductId])) {
                $itemProduct = $item->getProduct();
                $productTypeCustomOption = $itemProduct?->getCustomOption('product_type');
                if ($productTypeCustomOption !== null
                    && $productTypeCustomOption->getValue() == Mage_Catalog_Model_Product_Type_Grouped::TYPE_CODE
                ) {
                    $productIds[] = (int) $productTypeCustomOption->getProductId();
                } else {
                    $productIds[] = $itemProductId;
                }
            }
        }

        $customerGroupId = $this->_getCustomerGroupId();
        $quoteStoreId = $quote->getStoreId() ?? (int) Mage::app()->getStore()->getId();

        if (!empty($productIds)) {
            $index = $this->_getIndexModel()->getIndexForProduct(
                $productIds,
                $customerGroupId,
                $quoteStoreId,
            );
            foreach ($index as $productId => $permission) {
                $productId = (int) $productId;
                $this->_permissionsQuoteCache[$productId] ??= $permission;
            }

            foreach ($productIds as $productId) {
                $this->_permissionsQuoteCache[$productId] ??= false;
            }
        }

        $defaultGrants = [
            'grant_catalog_category_view' => $this->_helper->isAllowedCategoryView($quoteStoreId, $customerGroupId),
            'grant_catalog_product_price' => $this->_helper->isAllowedProductPrice($quoteStoreId, $customerGroupId),
            'grant_checkout_items' => $this->_helper->isAllowedCheckoutItems($quoteStoreId, $customerGroupId),
        ];

        foreach ($quote->getAllItems() as $item) {
            $itemProductId = $item->getProductId();
            if (!$itemProductId) {
                continue;
            }
            $permission = $this->_permissionsQuoteCache[$itemProductId] ?? false;

            // If no permission, or at least one of item grant is disallowed,
            // try to inherit permissions from parent item if it is possible
            if (!$permission || $this->_isDisabledByGrants($defaultGrants, $permission)) {
                $parentItem = $item->getParentItem();
                if ($parentItem && isset($this->_permissionsQuoteCache[(int) $parentItem->getProductId()])) {
                    $permission = $this->_permissionsQuoteCache[(int) $parentItem->getProductId()];
                } else {
                    $itemProduct = $item->getProduct();
                    $productTypeCustomOption = $itemProduct?->getCustomOption('product_type');
                    if ($productTypeCustomOption !== null
                        && $productTypeCustomOption->getValue() == Mage_Catalog_Model_Product_Type_Grouped::TYPE_CODE
                    ) {
                        $permission = $this->_permissionsQuoteCache[(int) $productTypeCustomOption->getProductId()] ?? false;
                    }
                }
            }

            // If no permission and at least one of default grant is disallowed,
            // or at least one of item grant is disallowed, then disable add to cart
            if ((!$permission && in_array(false, $defaultGrants, true))
                || $this->_isDisabledByGrants($defaultGrants, $permission)
            ) {
                $item->setDisableAddToCart(true);
            }
        }
        return $this;
    }

    /**
     * Apply product permissions on model after load
     */
    #[Maho\Config\Observer(
        'catalog_controller_product_init_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_product_init_after',
    )]
    #[Maho\Config\Observer(
        'review_controller_product_init_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_review_product_init_after',
    )]
    public function applyProductPermission(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $event = $observer->getEvent();
        $product = $event?->getProduct();
        if (!$product instanceof Mage_Catalog_Model_Product) {
            return $this;
        }
        $this->_getIndexModel()->addIndexToProduct($product, $this->_getCustomerGroupId());
        $this->_applyPermissionsOnProduct($product);
        if ($product->getIsHidden()) {
            $controllerAction = $event?->getControllerAction();
            if ($controllerAction instanceof Mage_Core_Controller_Varien_Action) {
                $controllerAction->getResponse()?->setRedirect($this->_helper->getLandingPageUrl());
            }

            Mage::throwException(
                $this->_helper->__('You have no permissions to access this product'),
            );
        }

        return $this;
    }

    /**
     * Apply category related permissions on category
     */
    protected function _applyPermissionsOnCategory(Maho\DataObject $category): static
    {
        $permission = $category->getData('permissions/grant_catalog_category_view');
        if ($permission == -2 || ($permission != -1 && !$this->_helper->isAllowedCategoryView())) {
            $category->setIsActive(0);
            $category->setIsHidden(true);
        }

        return $this;
    }

    /**
     * Apply category related permissions on product
     */
    protected function _applyPermissionsOnProduct(Mage_Catalog_Model_Product $product): static
    {
        $categoryView = $product->getData('grant_catalog_category_view');
        if ($categoryView == -2 || ($categoryView != -1 && !$this->_helper->isAllowedCategoryView())) {
            $product->setIsHidden(true);
        }

        $productPrice = $product->getData('grant_catalog_product_price');
        if ($productPrice == -2 || ($productPrice != -1 && !$this->_helper->isAllowedProductPrice())) {
            $product->setCanShowPrice(false);
            $product->setDisableAddToCart(true);
        }

        $checkoutItems = $product->getData('grant_checkout_items');
        if ($checkoutItems == -2 || ($checkoutItems != -1 && !$this->_helper->isAllowedCheckoutItems())) {
            $product->setDisableAddToCart(true);
        }

        return $this;
    }

    /**
     * Apply is salable to product
     */
    #[Maho\Config\Observer(
        'catalog_product_is_salable_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_is_salable_after',
    )]
    public function applyIsSalableToProduct(Maho\Event\Observer $observer): static
    {
        $event = $observer->getEvent();
        $product = $event?->getProduct();
        $salable = $event?->getSalable();
        if ($product instanceof Mage_Catalog_Model_Product
            && $salable instanceof Maho\DataObject
            && $product->getDisableAddToCart()
        ) {
            $salable->setIsSalable(false);
        }
        return $this;
    }

    /**
     * Check catalog search availability on load layout
     */
    #[Maho\Config\Observer(
        'controller_action_layout_load_before',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_check_catalog_search_layout',
    )]
    public function checkCatalogSearchLayout(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $layout = $observer->getEvent()?->getLayout();
        if (!$layout instanceof Mage_Core_Model_Layout) {
            return $this;
        }

        if (!$this->_helper->isAllowedCatalogSearch()) {
            $layout->getUpdate()?->addHandle(
                'CATALOGPERMISSIONS_DISABLED_CATALOG_SEARCH',
            );
        }

        return $this;
    }

    /**
     * Check catalog search availability on predispatch
     */
    #[Maho\Config\Observer(
        'controller_action_predispatch_catalogsearch',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_check_catalog_search_predispatch',
    )]
    public function checkCatalogSearchPreDispatch(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $action = $observer->getEvent()?->getControllerAction();
        if (!$action instanceof Mage_Core_Controller_Varien_Action) {
            return $this;
        }
        $request = $action->getRequest();
        if (!$this->_helper->isAllowedCatalogSearch()
            && !$action->getFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH)
            && $request !== null
            && $request->isDispatched()
        ) {
            $action->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
            $action->getResponse()?->setRedirect($this->_helper->getLandingPageUrl());
        }

        return $this;
    }

    /**
     * Retrieve current customer group id
     */
    protected function _getCustomerGroupId(): int
    {
        $session = Mage::getSingleton('customer/session');
        return $session instanceof Mage_Customer_Model_Session
            ? (int) $session->getCustomerGroupId()
            : 0;
    }

    /**
     * Retrieve permission index model
     */
    protected function _getIndexModel(): Enterprise_CatalogPermissions_Model_Permission_Index
    {
        $model = Mage::getSingleton('enterprise_catalogpermissions/permission_index');
        if (!$model instanceof Enterprise_CatalogPermissions_Model_Permission_Index) {
            Mage::throwException('Unable to load catalog permissions index model.');
        }
        return $model;
    }

    /**
     * Retrieve current website id
     */
    protected function _getWebsiteId(): int
    {
        return (int) Mage::app()->getStore()->getWebsiteId();
    }

    /**
     * Apply catalog permissions on product RSS feeds
     */
    #[Maho\Config\Observer(
        'rss_catalog_new_xml_callback',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_rss_new_xml_callback',
    )]
    #[Maho\Config\Observer(
        'rss_catalog_special_xml_callback',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_rss_special_xml_callback',
    )]
    #[Maho\Config\Observer(
        'rss_catalog_tagged_item_xml_callback',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_rss_tagged_item_xml_callback',
    )]
    #[Maho\Config\Observer(
        'rss_catalog_category_xml_callback',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogpermissions_rss_category_xml_callback',
    )]
    public function checkIfProductAllowedInRss(Maho\Event\Observer $observer): static
    {
        if (!$this->_helper->isEnabled()) {
            return $this;
        }

        $event = $observer->getEvent();
        if (!$event instanceof Maho\Event) {
            return $this;
        }
        $product = $event->getProduct();
        if (!$product instanceof Maho\DataObject) {
            return $this;
        }
        $row = $event->getRow();
        if (!$row) {
            $row = $product->getData();
        }
        if (!is_array($row)) {
            $row = [];
        }

        $product->setAllowedInRss(
            $this->_checkPermission(
                $row,
                'grant_catalog_category_view',
                'isAllowedCategoryView',
            ),
        );

        $product->setAllowedPriceInRss(
            $this->_checkPermission(
                $row,
                'grant_catalog_product_price',
                'isAllowedProductPrice',
            ),
        );

        return $this;
    }

    /**
     * Checks permission in passed product data.
     * For retrieving default configuration value used
     * $method from helper enterprise_catalogpermissions.
     *
     * @param array<string, mixed> $data
     */
    protected function _checkPermission(array $data, string $permission, string $method): bool
    {
        /*
         * If there is no permissions for this
         * product then we will use configuration default
         */
        if (!array_key_exists($permission, $data)) {
            $data[$permission] = null;
        }

        $defaultAllowed = match ($method) {
            'isAllowedCategoryView' => $this->_helper->isAllowedCategoryView(),
            'isAllowedProductPrice' => $this->_helper->isAllowedProductPrice(),
            default => false,
        };

        if (!$defaultAllowed) {
            return $data[$permission] == Enterprise_CatalogPermissions_Model_Permission::PERMISSION_ALLOW;
        }

        return $data[$permission] != Enterprise_CatalogPermissions_Model_Permission::PERMISSION_DENY;
    }

    /**
     * Check whether the product is disabled by grants
     *
     * @param array<string, bool> $defaultGrants
     * @param array<string, mixed>|false $permission
     */
    protected function _isDisabledByGrants(array $defaultGrants, array|false $permission): bool
    {
        if (!is_array($permission)) {
            return false;
        }

        $isDisabled = false;
        foreach ($defaultGrants as $grant => $defaultPermission) {
            $value = $permission[$grant] ?? null;
            if ($value == -2 || ($value != -1 && !$defaultPermission)) {
                $isDisabled = true;
                break;
            }
        }

        return $isDisabled;
    }
}
