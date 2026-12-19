<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogPermissions
 */

declare(strict_types=1);

/**
 * Base helper
 */
class Enterprise_CatalogPermissions_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const string XML_PATH_ENABLED = 'catalog/enterprise_catalogpermissions/enabled';
    public const string XML_PATH_GRANT_CATALOG_CATEGORY_VIEW = 'catalog/enterprise_catalogpermissions/grant_catalog_category_view';
    public const string XML_PATH_GRANT_CATALOG_PRODUCT_PRICE = 'catalog/enterprise_catalogpermissions/grant_catalog_product_price';
    public const string XML_PATH_GRANT_CHECKOUT_ITEMS = 'catalog/enterprise_catalogpermissions/grant_checkout_items';
    public const string XML_PATH_DENY_CATALOG_SEARCH = 'catalog/enterprise_catalogpermissions/deny_catalog_search';
    public const string XML_PATH_LANDING_PAGE = 'catalog/enterprise_catalogpermissions/restricted_landing_page';

    public const int GRANT_ALL = 1;
    public const int GRANT_CUSTOMER_GROUP = 2;
    public const int GRANT_NONE = 0;

    /**
     * Retrieve config value for permission enabled
     */
    public function isEnabled(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ENABLED);
    }

    /**
     * Check category permission is allowed
     */
    public function isAllowedCategory(Mage_Catalog_Model_Category $category): bool
    {
        $options = new Maho\DataObject();
        $options->setCategory($category);
        $options->setIsAllowed(true);

        Mage::dispatchEvent('enterprise_catalog_permissions_is_allowed_category', ['options' => $options]);

        return (bool) $options->getIsAllowed();
    }

    /**
     * Retrieve config value for category access permission
     */
    public function isAllowedCategoryView(
        Mage_Core_Model_Store|bool|int|string|null $storeId = null,
        int|string|null $customerGroupId = null,
    ): bool {
        return $this->_getIsAllowedGrant(self::XML_PATH_GRANT_CATALOG_CATEGORY_VIEW, $storeId, $customerGroupId);
    }

    /**
     * Retrieve config value for product price permission
     */
    public function isAllowedProductPrice(
        Mage_Core_Model_Store|bool|int|string|null $storeId = null,
        int|string|null $customerGroupId = null,
    ): bool {
        return $this->_getIsAllowedGrant(self::XML_PATH_GRANT_CATALOG_PRODUCT_PRICE, $storeId, $customerGroupId);
    }

    /**
     * Retrieve config value for checkout items permission
     */
    public function isAllowedCheckoutItems(
        Mage_Core_Model_Store|bool|int|string|null $storeId = null,
        int|string|null $customerGroupId = null,
    ): bool {
        return $this->_getIsAllowedGrant(self::XML_PATH_GRANT_CHECKOUT_ITEMS, $storeId, $customerGroupId);
    }

    /**
     * Retrieve config value for catalog search availability
     */
    public function isAllowedCatalogSearch(): bool
    {
        $groups = trim((string) Mage::getStoreConfig(self::XML_PATH_DENY_CATALOG_SEARCH));

        if ($groups === '') {
            return true;
        }

        $groups = explode(',', $groups);
        $session = Mage::getSingleton('customer/session');
        if (!$session instanceof Mage_Customer_Model_Session) {
            return true;
        }

        return !in_array($session->getCustomerGroupId(), $groups);
    }

    /**
     * Retrieve landing page url
     */
    public function getLandingPageUrl(): string
    {
        return $this->_getUrl('', ['_direct' => Mage::getStoreConfig(self::XML_PATH_LANDING_PAGE)]);
    }

    /**
     * Retrieve is allowed grant from configuration
     */
    protected function _getIsAllowedGrant(
        string $configPath,
        Mage_Core_Model_Store|bool|int|string|null $storeId = null,
        int|string|null $customerGroupId = null,
    ): bool {
        if ((int) Mage::getStoreConfig($configPath, $storeId) === self::GRANT_CUSTOMER_GROUP) {
            $groups = trim((string) Mage::getStoreConfig($configPath . '_groups', $storeId));

            if ($groups === '') {
                return false;
            }

            $groups = explode(',', $groups);

            if ($customerGroupId === null) {
                $session = Mage::getSingleton('customer/session');
                if (!$session instanceof Mage_Customer_Model_Session) {
                    return false;
                }
                $customerGroupId = $session->getCustomerGroupId();
            }

            return in_array($customerGroupId, $groups);
        }

        return (int) Mage::getStoreConfig($configPath) === self::GRANT_ALL;
    }
}
