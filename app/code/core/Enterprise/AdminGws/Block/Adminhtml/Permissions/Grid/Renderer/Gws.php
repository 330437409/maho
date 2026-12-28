<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Website permissions column grid
 */
class Enterprise_AdminGws_Block_Adminhtml_Permissions_Grid_Renderer_Gws extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    /**
     * @var array<string, array<int|string, string>>
     */
    public static array $websites = [];

    /**
     * @var array<int, string>
     */
    private static array $_storeNames = [];

    /**
     * Render cell contents
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        if ($row->getData('gws_is_all')) {
            return $this->__('All');
        }

        // lookup websites and store groups in system
        if (!self::$websites) {
            $collection = Mage::getResourceSingleton('core/store_group_collection');
            if ($collection instanceof Mage_Core_Model_Resource_Store_Group_Collection) {
                foreach ($collection as $storeGroup) {
                    $website = $storeGroup->getWebsite();
                    if (!$website) {
                        continue;
                    }
                    $websiteId = (string) $storeGroup->getWebsiteId();
                    self::$websites[$websiteId]['name'] = (string) $website->getName();
                    self::$websites[$websiteId][(int) $storeGroup->getId()] = (string) $storeGroup->getName();
                }
            }
        }

        $scopeMode = (string) $row->getData('gws_scope_mode');
        $roleId = (int) $row->getData('role_id');
        if ($scopeMode === Enterprise_AdminGws_Model_Role::SCOPE_STORE_VIEW && $roleId > 0) {
            $storeViewIds = $this->_getRoleStoreViews($roleId);
            if ($storeViewIds !== []) {
                return $this->_renderStoreViews($storeViewIds);
            }
        }

        // analyze current row values
        $storeGroupIds = [];
        $websiteIds = [];
        $rawWebsiteIds = $row->getData('gws_websites');
        if (is_string($rawWebsiteIds) && $rawWebsiteIds !== '') {
            $websiteIds = explode(',', $rawWebsiteIds);
            foreach (self::$websites as $websiteId => $website) {
                if (in_array($websiteId, $websiteIds)) {
                    unset($website['name']);
                    $storeGroupIds = array_merge($storeGroupIds, array_keys($website));
                }
            }
        } else {
            $rawStoreGroupIds = $row->getData('gws_store_groups');
            if (is_string($rawStoreGroupIds) && $rawStoreGroupIds !== '') {
                $storeGroupIds = explode(',', $rawStoreGroupIds);
            } elseif (is_array($rawStoreGroupIds)) {
                $storeGroupIds = array_map('strval', $rawStoreGroupIds);
            }
        }

        // walk through all websites and store groups and draw them
        $output = [];
        foreach (self::$websites as $websiteId => $website) {
            $isWebsite = in_array($websiteId, $websiteIds);
            // show only if something from this website is relevant
            if ($isWebsite || count(array_intersect(array_keys($website), $storeGroupIds))) {
                $output[] = $this->_formatName((string) ($website['name'] ?? ''), false, $isWebsite);
                foreach ($website as $storeGroupId => $storeGroupName) {
                    if (is_numeric($storeGroupId) && in_array((string) $storeGroupId, array_map('strval', $storeGroupIds), true)) {
                        $output[] = $this->_formatName((string) $storeGroupName, true);
                    }
                }
            }
        }
        return $output ? implode('<br />', $output) : $this->__('None');
    }

    /**
     * @return list<int>
     */
    private function _getRoleStoreViews(int $roleId): array
    {
        $resource = Mage::getSingleton('core/resource');
        if (!$resource instanceof Mage_Core_Model_Resource) {
            return [];
        }
        $adapter = $resource->getConnection('core_read');
        $ids = $adapter->fetchCol(
            $adapter->select()
                ->from($resource->getTableName('enterprise_admingws/role_storeview'), ['store_id'])
                ->where('role_id = ?', $roleId)
                ->order('store_id'),
        );
        return array_values(array_map(intval(...), $ids));
    }

    /**
     * @param list<int> $storeIds
     */
    private function _renderStoreViews(array $storeIds): string
    {
        if (!self::$_storeNames) {
            $resource = Mage::getSingleton('core/resource');
            if ($resource instanceof Mage_Core_Model_Resource) {
                $adapter = $resource->getConnection('core_read');
                $rows = $adapter->fetchAll(
                    $adapter->select()->from(
                        $resource->getTableName('core/store'),
                        ['store_id', 'name'],
                    ),
                );
                foreach ($rows as $row) {
                    self::$_storeNames[(int) $row['store_id']] = (string) $row['name'];
                }
            }
        }
        $output = [];
        foreach ($storeIds as $storeId) {
            $name = self::$_storeNames[$storeId] ?? ('#' . $storeId);
            $output[] = $this->_formatName($name, true);
        }
        return $output ? implode('<br />', $output) : $this->__('None');
    }

    /**
     * Format a name in cell
     */
    protected function _formatName(string $name, bool $isStoreGroup = false, bool $isActive = true): string
    {
        return '<span style="' . (!$isActive ? 'color:#999;text-decoration:line-through;' : '')
            . ($isStoreGroup ? 'padding-left:2em;' : '')
            . '">' . str_replace(' ', '&nbsp;', $name) . '</span>';
    }
}
