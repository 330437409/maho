<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Collections limiter resource model
 */
class Enterprise_AdminGws_Model_Resource_Collections extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Class construction & resource initialization
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('admin/role', 'role_id');
    }

    /**
     * Retrieve role ids that have higher/other gws roles
     *
     * @param array<int|string> $allowedWebsites
     * @param array<int|string> $allowedStoreGroups
     * @return list<int>
     */
    public function getRolesOutsideLimitedScope(
        bool $isAll,
        array $allowedWebsites,
        array $allowedStoreGroups,
    ): array {
        $result = [];
        if (!$isAll) {
            $adapter = $this->_getReadAdapter();
            if (!$adapter) {
                return $result;
            }
            $select = $adapter->select();
            $select->from(
                $this->getTable('admin/role'),
                ['role_id', 'gws_is_all', 'gws_websites', 'gws_store_groups'],
            );
            $select->where('parent_id = ?', 0);
            $roles = $adapter->fetchAll($select);

            foreach ($roles as $role) {
                $roleStoreGroups = Mage::helper('enterprise_admingws')->explodeIds($role['gws_store_groups']);
                $roleWebsites = Mage::helper('enterprise_admingws')->explodeIds($role['gws_websites']);

                $hasAllPermissions = ((int) $role['gws_is_all'] === 1);
                if ($hasAllPermissions) {
                    $result[] = (int) $role['role_id'];
                    continue;
                }

                if ($allowedWebsites) {
                    foreach ($roleWebsites as $website) {
                        if (!in_array($website, $allowedWebsites)) {
                            $result[] = (int) $role['role_id'];
                            continue 2;
                        }
                    }
                } elseif ($roleWebsites) {
                    $result[] = (int) $role['role_id'];
                    continue;
                }

                if ($allowedStoreGroups) {
                    foreach ($roleStoreGroups as $group) {
                        if (!in_array($group, $allowedStoreGroups)) {
                            $result[] = (int) $role['role_id'];
                            continue 2;
                        }
                    }
                } elseif ($roleStoreGroups) {
                    $result[] = (int) $role['role_id'];
                    continue;
                }
            }
        }

        return $result;
    }

    /**
     * Retrieve user ids that have higher/other gws roles
     *
     * @param array<int|string> $allowedWebsites
     * @param array<int|string> $allowedStoreGroups
     * @return list<int>
     */
    public function getUsersOutsideLimitedScope(
        bool $isAll,
        array $allowedWebsites,
        array $allowedStoreGroups,
    ): array {
        $result = [];

        $limitedRoles = $this->getRolesOutsideLimitedScope($isAll, $allowedWebsites, $allowedStoreGroups);
        if ($limitedRoles) {
            $adapter = $this->_getReadAdapter();
            if (!$adapter) {
                return $result;
            }
            $select = $adapter->select();
            $select->from($this->getTable('admin/role'), ['user_id'])
                ->where('parent_id IN (?)', $limitedRoles);

            $users = $adapter->fetchCol($select);
            if ($users) {
                $result = array_map(intval(...), $users);
            }
        }

        return $result;
    }
}
