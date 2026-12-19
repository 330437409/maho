<?php

/**
 * CMS Hierarchy data helper.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Helper_Hierarchy extends Mage_Core_Helper_Abstract
{
    public const string XML_PATH_HIERARCHY_ENABLED = 'cms/hierarchy/enabled';
    public const string XML_PATH_METADATA_ENABLED = 'cms/hierarchy/metadata_enabled';

    public const string METADATA_VISIBILITY_PARENT = '0';
    public const string METADATA_VISIBILITY_YES = '1';
    public const string METADATA_VISIBILITY_NO = '2';

    public const string SCOPE_PREFIX_STORE = 'store_';
    public const string SCOPE_PREFIX_WEBSITE = 'website_';

    public function isEnabled(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_HIERARCHY_ENABLED);
    }

    public function isMetadataEnabled(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_METADATA_ENABLED);
    }

    /**
     * @return list<string>
     */
    public function getMetadataFields(): array
    {
        return [
            'meta_first_last',
            'meta_next_previous',
            'meta_chapter',
            'meta_section',
            'meta_cs_enabled',
            'pager_visibility',
            'pager_frame',
            'pager_jump',
            'menu_visibility',
            'menu_layout',
            'menu_brief',
            'menu_excluded',
            'menu_levels_down',
            'menu_ordered',
            'menu_list_type',
            'top_menu_visibility',
            'top_menu_excluded',
        ];
    }

    /**
     * @param array<string, mixed> $target
     * @return array<string, mixed>
     */
    public function copyMetaData(mixed $source, array $target): array
    {
        if (!is_array($source)) {
            return $target;
        }

        if (isset($source['pager_visibility'])) {
            $defaults = $this->_getDefaultMetadataValues('pager_visibility', $source['pager_visibility']);
            if (is_array($defaults)) {
                $source = array_merge($source, $defaults);
            }
        }

        if (isset($source['menu_visibility'])) {
            $defaults = $this->_getDefaultMetadataValues('menu_visibility', $source['menu_visibility']);
            if (is_array($defaults)) {
                $source = array_merge($source, $defaults);
            }
        }

        if ($this->isMetadataEnabled()) {
            foreach ($this->getMetadataFields() as $element) {
                if (array_key_exists($element, $source)) {
                    $target[$element] = $source[$element];
                }
            }
        } else {
            $target = $this->_forcedCopyMetaData($source, $target);
        }

        return $target;
    }

    /**
     * @param array<string, mixed> $target
     * @return array<string, mixed>
     */
    protected function _forcedCopyMetaData(mixed $source, array $target): array
    {
        if (!is_array($source)) {
            return $target;
        }
        $forced = [
            'pager_visibility',
            'pager_frame',
            'pager_jump',
            'menu_visibility',
            'menu_layout',
            'menu_brief',
            'menu_excluded',
            'menu_levels_down',
            'menu_ordered',
            'menu_list_type',
            'top_menu_visibility',
            'top_menu_excluded',
        ];
        foreach ($forced as $element) {
            if (array_key_exists($element, $source)) {
                $target[$element] = $source[$element];
            }
        }
        return $target;
    }

    /**
     * @return array<string, string>|null
     */
    protected function _getDefaultMetadataValues(string $field, mixed $value): ?array
    {
        $paginationDefault = [
            'pager_frame' => '0',
            'pager_jump' => '0',
        ];

        $menuDefault = [
            'menu_levels_down' => '0',
            'menu_brief' => '0',
            'menu_layout' => '',
            'menu_ordered' => '0',
            'menu_list_type' => '',
        ];

        $default = [
            'pager_visibility' => [
                self::METADATA_VISIBILITY_PARENT => $paginationDefault,
                self::METADATA_VISIBILITY_NO => $paginationDefault,
            ],
            'menu_visibility' => [
                '0' => $menuDefault,
            ],
        ];

        return $default[$field][(string) $value] ?? null;
    }

    /**
     * @return array{0: string, 1: int}|null
     */
    public function getParentScope(string $scope, int $scopeId): ?array
    {
        if ($scope === Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_STORE) {
            return [
                Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_WEBSITE,
                (int) Mage::app()->getStore($scopeId)->getWebsiteId(),
            ];
        }
        if ($scope === Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_WEBSITE) {
            return [
                Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_DEFAULT,
                Enterprise_Cms_Model_Hierarchy_Node::NODE_SCOPE_DEFAULT_ID,
            ];
        }

        return null;
    }
}
