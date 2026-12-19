<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Permissions checker
 */
class Enterprise_AdminGws_Model_Role extends Maho\DataObject
{
    /**
     * Store ACL role model instance
     */
    protected ?Mage_Admin_Model_Roles $_adminRole = null;

    /**
     * Storage for disallowed website ids
     *
     * @var array<int|string>
     */
    protected array $_disallowedWebsiteIds = [];

    /**
     * Storage for disallowed stores
     *
     * @var list<Mage_Core_Model_Store>
     */
    protected array $_disallowedStores = [];

    /**
     * Storage for disallowed store ids
     *
     * @var list<int|string>
     */
    protected array $_disallowedStoreIds = [];

    /**
     * Storage for disallowed store group ids
     *
     * @var list<int|string>
     */
    protected array $_disallowedStoreGroupIds = [];

    /**
     * Storage for disallowed store groups
     *
     * @var list<Mage_Core_Model_Store_Group>
     */
    protected array $_disallowedStoreGroups = [];

    /**
     * Storage for categories which are used in allowed store groups
     *
     * @var array<int|string, string>|null
     */
    protected ?array $_allowedRootCategories = null;

    /**
     * Storage for categories which are not used in disallowed store groups
     *
     * @var array<int|string, string>|null
     */
    protected ?array $_exclusiveRootCategories = null;

    /**
     * Storage for exclusive checked categories using category path as key
     *
     * @var array<string, bool>
     */
    protected array $_exclusiveAccessToCategory = [];

    /**
     * Set ACL role and determine its limitations
     */
    public function setAdminRole(?Mage_Admin_Model_Roles $role): void
    {
        if ($role) {
            $this->_adminRole = $role;

            foreach (Mage::app()->getWebsites(true) as $websiteId => $website) {
                if (!in_array($websiteId, $this->getRelevantWebsiteIds())) {
                    $this->_disallowedWebsiteIds[] = $websiteId;
                }
            }
            foreach (Mage::app()->getStores(true) as $storeId => $store) {
                if (!in_array($storeId, $this->getStoreIds())) {
                    $this->_disallowedStores[] = $store;
                    $this->_disallowedStoreIds[] = $storeId;
                }
            }
            foreach (Mage::app()->getGroups(true) as $groupId => $group) {
                if (!in_array($groupId, $this->getStoreGroupIds())) {
                    $this->_disallowedStoreGroups[] = $group;
                    $this->_disallowedStoreGroupIds[] = $groupId;
                }
            }
        }
    }

    /**
     * Retrieve a normalized array value stored on the admin role.
     *
     * @return list<mixed>
     */
    private function getRoleArray(string $key): array
    {
        if (!$this->_adminRole) {
            return [];
        }
        $value = $this->_adminRole->getData($key);
        if (is_array($value)) {
            return array_values($value);
        }
        if (is_string($value) && $value !== '') {
            return explode(',', $value);
        }
        return [];
    }

    /**
     * Check whether GWS permissions are applicable
     */
    public function getIsAll(): bool
    {
        if ($this->_adminRole) {
            return (bool) (int) $this->_adminRole->getData('gws_is_all');
        }

        return true;
    }

    /**
     * Checks whether GWS permissions on website level
     */
    public function getIsWebsiteLevel(): bool
    {
        return !empty($this->getWebsiteIds());
    }

    /**
     * Checks whether GWS permissions on store level
     */
    public function getIsStoreLevel(): bool
    {
        return empty($this->getWebsiteIds());
    }

    /**
     * Get allowed store ids from core admin role object
     *
     * @return list<int|string>
     */
    public function getStoreIds(): array
    {
        return $this->getRoleArray('gws_stores');
    }

    /**
     * Set allowed store ids for the core admin role object in session
     *
     * @param array<int|string> $value
     */
    public function setStoreIds(array $value): static
    {
        if ($this->_adminRole) {
            $this->_adminRole->setData('gws_stores', array_values($value));
        }

        return $this;
    }

    /**
     * Get allowed store group ids from core admin role object
     *
     * @return list<int|string>
     */
    public function getStoreGroupIds(): array
    {
        return $this->getRoleArray('gws_store_groups');
    }

    /**
     * Set allowed store group ids for the core admin role object in session
     *
     * @param array<int|string> $value
     */
    public function setStoreGroupIds(array $value): static
    {
        if ($this->_adminRole) {
            $this->_adminRole->setData('gws_store_groups', array_values($value));
        }

        return $this;
    }

    /**
     * Get allowed website ids from core admin role object
     *
     * @return list<int|string>
     */
    public function getWebsiteIds(): array
    {
        return $this->getRoleArray('gws_websites');
    }

    /**
     * Get website ids of allowed store groups
     *
     * @return list<int|string>
     */
    public function getRelevantWebsiteIds(): array
    {
        return $this->getRoleArray('gws_relevant_websites');
    }

    /**
     * Get website IDs that are not allowed
     *
     * @return array<int|string>
     */
    public function getDisallowedWebsiteIds(): array
    {
        return $this->_disallowedWebsiteIds;
    }

    /**
     * Get store IDs that are not allowed
     *
     * @return list<int|string>
     */
    public function getDisallowedStoreIds(): array
    {
        $result = [];

        foreach ($this->_disallowedStores as $store) {
            $result[] = $store->getId();
        }

        return $result;
    }

    /**
     * Get stores that are not allowed
     *
     * @return list<Mage_Core_Model_Store>
     */
    public function getDisallowedStores(): array
    {
        return $this->_disallowedStores;
    }

    /**
     * Get root categories that are allowed in current permissions scope
     *
     * @return array<int|string, string>
     */
    public function getAllowedRootCategories(): array
    {
        if (!$this->getIsAll() && $this->_allowedRootCategories === null) {
            $this->_allowedRootCategories = [];

            $categoryIds = [];
            foreach ($this->getStoreGroupIds() as $groupId) {
                $group = $this->getGroup($groupId);
                if ($group) {
                    $categoryIds[] = $group->getRootCategoryId();
                }
            }

            if ($categoryIds) {
                $collection = Mage::getResourceModel('catalog/category_collection');
                if ($collection instanceof Mage_Catalog_Model_Resource_Category_Collection) {
                    foreach ($collection->addIdFilter($categoryIds) as $category) {
                        $this->_allowedRootCategories[$category->getId()] = (string) $category->getPath();
                    }
                }
            }
        }

        return $this->_allowedRootCategories ?? [];
    }

    /**
     * Get root categories that are allowed in current permissions scope
     *
     * @return array<int|string, string>
     */
    public function getExclusiveRootCategories(): array
    {
        if (!$this->getIsAll() && $this->_exclusiveRootCategories === null) {
            $this->_exclusiveRootCategories = $this->getAllowedRootCategories();
            foreach ($this->_disallowedStoreGroups as $group) {
                $catId = $group->getRootCategoryId();

                $pos = array_search($catId, array_keys($this->_exclusiveRootCategories));
                if ($pos !== false) {
                    unset($this->_exclusiveRootCategories[$catId]);
                }
            }
        }

        return $this->_exclusiveRootCategories ?? [];
    }

    /**
     * Check if current user has exclusive access to specified category (by path)
     */
    public function hasExclusiveCategoryAccess(string $categoryPath): bool
    {
        if (!isset($this->_exclusiveAccessToCategory[$categoryPath])) {
            $result = true;

            if (!$this->getIsAll()) {
                $categoryPathArray = explode('/', $categoryPath);
                if (count($categoryPathArray) < 2) {
                    $result = false;
                } elseif (count(array_intersect(
                    $categoryPathArray,
                    array_keys($this->getExclusiveRootCategories()),
                )) === 0) {
                    $result = false;
                }
            }
            $this->_exclusiveAccessToCategory[$categoryPath] = $result;
        }

        return $this->_exclusiveAccessToCategory[$categoryPath];
    }

    /**
     * Check whether specified website ID is allowed
     *
     * @param int|string|array<int|string>|null $websiteId
     */
    public function hasWebsiteAccess(int|string|array|null $websiteId, bool $isExplicit = false): bool
    {
        $websitesToCompare = $this->getRelevantWebsiteIds();
        if ($isExplicit) {
            $websitesToCompare = $this->getWebsiteIds();
        }
        if (is_array($websiteId)) {
            return count(array_intersect($websiteId, $websitesToCompare)) > 0;
        }
        if ($websiteId === null) {
            return false;
        }
        return in_array($websiteId, $websitesToCompare);
    }

    /**
     * Check whether specified store ID is allowed
     *
     * @param int|string|array<int|string>|null $storeId
     */
    public function hasStoreAccess(int|string|array|null $storeId): bool
    {
        if (is_array($storeId)) {
            return count(array_intersect($storeId, $this->getStoreIds())) > 0;
        }
        if ($storeId === null) {
            return false;
        }
        return in_array($storeId, $this->getStoreIds());
    }

    /**
     * Check whether specified store group ID is allowed
     *
     * @param int|string|array<int|string>|null $storeGroupId
     */
    public function hasStoreGroupAccess(int|string|array|null $storeGroupId): bool
    {
        if (is_array($storeGroupId)) {
            return count(array_intersect($storeGroupId, $this->getStoreGroupIds())) > 0;
        }
        if ($storeGroupId === null) {
            return false;
        }
        return in_array($storeGroupId, $this->getStoreGroupIds());
    }

    /**
     * Check whether website access is exclusive
     *
     * @param array<int|string> $websiteIds
     */
    public function hasExclusiveAccess(array $websiteIds): bool
    {
        return $this->getIsAll()
            || (count(array_intersect($this->getWebsiteIds(), $websiteIds)) === count($websiteIds)
                && $this->getIsWebsiteLevel());
    }

    /**
     * Check whether store access is exclusive
     *
     * @param array<int|string> $storeIds
     */
    public function hasExclusiveStoreAccess(array $storeIds): bool
    {
        return $this->getIsAll()
            || (count(array_intersect($this->getStoreIds(), $storeIds)) === count($storeIds));
    }

    /**
     * Find a store group by id
     */
    public function getGroup(int|string $findGroupId): ?Mage_Core_Model_Store_Group
    {
        foreach (Mage::app()->getGroups() as $groupId => $group) {
            if ((string) $findGroupId === (string) $groupId && $group instanceof Mage_Core_Model_Store_Group) {
                return $group;
            }
        }
        return null;
    }
}
