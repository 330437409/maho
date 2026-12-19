<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Websites fieldset for admin roles edit tab
 */
class Enterprise_AdminGws_Block_Adminhtml_Permissions_Tab_Rolesedit_Gws extends Mage_Core_Block_Template
{
    /**
     * Check whether role assumes all websites permissions
     */
    public function getGwsIsAll(): bool
    {
        if (!$this->canAssignGwsAll()) {
            return false;
        }

        $role = $this->getRole();
        if (!$role || !$role->getId()) {
            return true;
        }

        return (bool) $role->getData('gws_is_all');
    }

    /**
     * Get the role object
     */
    public function getRole(): ?Mage_Admin_Model_Roles
    {
        $role = Mage::registry('current_role');
        return $role instanceof Mage_Admin_Model_Roles ? $role : null;
    }

    /**
     * Check an ability to create 'no website restriction' roles
     */
    public function canAssignGwsAll(): bool
    {
        $role = Mage::getSingleton('enterprise_admingws/role');
        return $role instanceof Enterprise_AdminGws_Model_Role && $role->getIsAll();
    }

    /**
     * Gather disallowed store group ids and return them as Json
     */
    public function getDisallowedStoreGroupsJson(): string
    {
        $result = [];
        foreach ($this->_getWebsites() as $website) {
            $groups = $website->getGroups();
            if (!is_array($groups)) {
                continue;
            }
            foreach ($groups as $group) {
                $groupId = $group->getId();
                if (!$this->canAssignGwsAll() && $groupId !== null && !$this->_hasStoreGroupAccess($groupId)) {
                    $result[(int) $groupId] = (int) $groupId;
                }
            }
        }
        return $this->_jsonEncode($result);
    }

    /**
     * Returns the websites
     *
     * @return array<int|string, Mage_Core_Model_Website>
     */
    protected function _getWebsites(): array
    {
        return Mage::app()->getWebsites();
    }

    /**
     * Checks whether the specified store group ID is allowed
     */
    protected function _hasStoreGroupAccess(int|string $groupId): bool
    {
        $role = Mage::getSingleton('enterprise_admingws/role');
        return $role instanceof Enterprise_AdminGws_Model_Role && $role->hasStoreGroupAccess($groupId);
    }

    /**
     * Encodes the $result into the JSON format
     *
     * @param array<int|string, mixed> $result
     */
    protected function _jsonEncode(array $result): string
    {
        return Mage::helper('core')->jsonEncode($result);
    }
}
