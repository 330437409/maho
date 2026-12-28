<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Admin GWS helper
 */
class Enterprise_AdminGws_Helper_Data extends Mage_Core_Helper_Abstract
{
    /**
     * Transform comma-separated ids string into array
     *
     * @return array<int|string, mixed>
     */
    public function explodeIds(mixed $ids, string $separator = ','): array
    {
        if (empty($ids) && $ids !== 0 && $ids !== '0') {
            return [];
        }
        if (!is_array($ids)) {
            return explode($separator, (string) $ids);
        }
        return $ids;
    }

    /**
     * Resolve the store view IDs of a target entity of Maho_ContentVersion.
     *
     * @return list<int>|null null when the entity type is unknown or the entity does not exist
     */
    public function getContentVersionEntityStoreIds(string $entityType, int $entityId): ?array
    {
        if ($entityId <= 0) {
            return null;
        }

        switch ($entityType) {
            case 'cms_page':
                $page = Mage::getModel('cms/page');
                if (!$page instanceof Mage_Cms_Model_Page) {
                    return null;
                }
                $page->load($entityId);
                if (!$page->getId()) {
                    return null;
                }
                $resource = $page->getResource();
                if (!$resource instanceof Mage_Cms_Model_Resource_Page) {
                    return null;
                }
                return array_map(intval(...), $resource->lookupStoreIds($entityId));

            case 'cms_block':
                $block = Mage::getModel('cms/block');
                if (!$block instanceof Mage_Cms_Model_Block) {
                    return null;
                }
                $block->load($entityId);
                if (!$block->getId()) {
                    return null;
                }
                $resource = $block->getResource();
                if (!$resource instanceof Mage_Cms_Model_Resource_Block) {
                    return null;
                }
                return array_map(intval(...), $resource->lookupStoreIds($entityId));

            case 'blog_post':
                if (!Mage::helper('core')->isModuleEnabled('Maho_Blog')) {
                    return null;
                }
                $post = Mage::getModel('blog/post');
                if (!$post instanceof Maho_Blog_Model_Post) {
                    return null;
                }
                $post->load($entityId);
                if (!$post->getId()) {
                    return null;
                }
                return array_map(intval(...), $post->getStores());

            default:
                return null;
        }
    }
}
