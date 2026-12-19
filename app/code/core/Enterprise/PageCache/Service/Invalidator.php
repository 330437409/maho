<?php

/**
 * Entity, rule and configuration invalidation for the page cache.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PageCache
 */

declare(strict_types=1);

class Enterprise_PageCache_Service_Invalidator
{
    public const MAX_TAGGED_ENTITIES = 30;

    /**
     * @param list<int|string> $extraProductIds product ids known before the model changed
     */
    public function invalidateEntity(
        Mage_Core_Model_Abstract $model,
        string $event = 'save',
        array $extraProductIds = [],
    ): void {
        if ($model instanceof Mage_CatalogInventory_Model_Stock_Item) {
            return;
        }

        if ($model instanceof Mage_Core_Model_Design) {
            $this->invalidateAll('design_change');
            return;
        }

        if ($model instanceof Mage_Core_Model_Url_Rewrite) {
            $this->invalidateUrlRewrite($model);
            return;
        }

        if ($model instanceof Mage_Review_Model_Review) {
            $this->invalidateReview($model, $event);
            return;
        }

        if ($model instanceof Mage_Tag_Model_Tag_Relation) {
            $this->invalidateTagRelation($model);
            return;
        }

        if ($model instanceof Mage_Tag_Model_Tag) {
            $this->invalidateTag($model, $event, $extraProductIds);
            return;
        }

        if ($model instanceof Mage_Widget_Model_Widget_Instance) {
            $this->invalidateAll('widget');
            return;
        }

        if ($model instanceof Mage_SalesRule_Model_Rule) {
            $this->invalidateAll('sales_rule');
            return;
        }

        if ($model instanceof Mage_CatalogRule_Model_Rule) {
            $this->invalidateCatalogRule($model);
            return;
        }

        if ($model instanceof Mage_Catalog_Model_Category) {
            $this->invalidateCategory($model, $event);
            return;
        }

        if ($model instanceof Mage_Catalog_Model_Product) {
            $tags = $model->getCacheIdTagsWithCategories();
        } else {
            $tags = $model->getCacheIdTags();
        }

        if (is_array($tags) && $tags !== []) {
            $this->invalidateTags($tags);
        }
    }

    public function invalidateReview(Mage_Review_Model_Review $review, string $event = 'save'): void
    {
        $approved = Mage_Review_Model_Review::STATUS_APPROVED;
        $oldStatus = $review->getOrigData('status_id');
        $newStatus = $event === 'delete' ? null : $review->getData('status_id');
        $wasApproved = $oldStatus !== null && (int) $oldStatus === $approved;
        $isApproved = $newStatus !== null && (int) $newStatus === $approved;
        if (!$wasApproved && !$isApproved) {
            return;
        }

        $oldProductId = (int) $review->getOrigData('entity_pk_value');
        $newProductId = $event === 'delete' ? 0 : (int) $review->getData('entity_pk_value');
        $productIds = [];
        if ($wasApproved && $oldProductId > 0) {
            $productIds[] = $oldProductId;
        }
        if ($isApproved && $newProductId > 0) {
            $productIds[] = $newProductId;
        }
        if ($productIds !== []) {
            $this->invalidateProductIds($productIds, 'review');
        }
    }

    public function invalidateTagRelation(Mage_Tag_Model_Tag_Relation $relation): void
    {
        $productId = $relation->getProductId();
        $productIds = is_array($productId) ? $productId : [$productId];
        $origProductId = $relation->getOrigData('product_id');
        if (is_array($origProductId)) {
            $productIds = array_merge($productIds, $origProductId);
        } elseif ($origProductId !== null) {
            $productIds[] = $origProductId;
        }
        $productIds = array_values(array_filter(
            array_map(intval(...), $productIds),
            static fn(int $id): bool => $id > 0,
        ));
        if ($productIds === []) {
            $this->invalidateAll('tag');
            return;
        }
        $this->invalidateProductIds($productIds, 'tag');
    }

    /**
     * @return list<int>
     */
    public function getTaggedProductIds(Mage_Tag_Model_Tag $tag): array
    {
        $tagId = (int) $tag->getId();
        if ($tagId <= 0) {
            return [];
        }

        $productIds = [];
        $collection = $tag->getEntityCollection()->addTagFilter($tagId);
        foreach ($collection as $product) {
            $productId = (int) $product->getId();
            if ($productId > 0) {
                $productIds[] = $productId;
                if (count($productIds) > self::MAX_TAGGED_ENTITIES) {
                    break;
                }
            }
        }

        return array_values(array_unique($productIds));
    }

    /**
     * @param list<int|string> $extraProductIds
     */
    public function invalidateTag(
        Mage_Tag_Model_Tag $tag,
        string $event = 'save',
        array $extraProductIds = [],
    ): void {
        $tagId = (int) $tag->getId();
        if ($tagId <= 0) {
            $this->invalidateAll('tag');
            return;
        }

        try {
            $productIds = array_merge($extraProductIds, $this->getTaggedProductIds($tag));
        } catch (\Throwable $e) {
            Mage::logException($e);
            $this->invalidateAll('tag');
            return;
        }

        $productIds = array_values(array_unique(array_filter(
            array_map(intval(...), $productIds),
            static fn(int $productId): bool => $productId > 0,
        )));
        if ($productIds === []) {
            $this->invalidateAll('tag');
            return;
        }
        $this->invalidateProductIds($productIds, 'tag');
    }

    public function invalidateUrlRewrite(Mage_Core_Model_Url_Rewrite $rewrite): void
    {
        $paths = [];
        foreach (['request_path', 'target_path'] as $field) {
            foreach ([$rewrite->getData($field), $rewrite->getOrigData($field)] as $path) {
                if (is_string($path) && trim($path) !== '') {
                    $paths[] = $path;
                }
            }
        }
        $paths = array_values(array_unique($paths));
        if ($paths === []) {
            $this->invalidateAll('url_rewrite');
            return;
        }
        $this->invalidateTags(
            array_map(Enterprise_PageCache_Helper_Data::getPathTag(...), $paths),
            'url_rewrite',
        );
    }

    public function invalidateCategory(Mage_Catalog_Model_Category $category, string $event = 'save'): void
    {
        $tags = $category->getCacheIdTags();
        $tags = is_array($tags) ? array_values($tags) : [];
        if ($event === 'delete'
            || $category->isObjectNew()
            || $category->dataHasChangedFor('is_active')
            || $category->dataHasChangedFor('include_in_menu')
            || $category->dataHasChangedFor('name')
            || $category->dataHasChangedFor('parent_id')
        ) {
            $tags[] = 'catalog_navigation';
        }
        if ($tags !== []) {
            $this->invalidateTags($tags, 'category');
        }
    }

    public function invalidateCustomerTagRelations(int $tagId, int $customerId): void
    {
        if ($tagId <= 0 || $customerId <= 0) {
            return;
        }
        try {
            $read = Mage::getSingleton('core/resource')->getConnection('core_read');
            $productIds = $read->fetchCol(
                $read->select()
                    ->from(Mage::getSingleton('core/resource')->getTableName('tag/relation'), ['product_id'])
                    ->where('tag_id = ?', $tagId)
                    ->where('customer_id = ?', $customerId),
            );
        } catch (\Throwable $e) {
            Mage::logException($e);
            $this->invalidateAll('tag');
            return;
        }

        $productIds = array_values(array_filter(
            array_map(intval(...), is_array($productIds) ? $productIds : []),
            static fn(int $productId): bool => $productId > 0,
        ));
        if ($productIds !== []) {
            $this->invalidateProductIds($productIds, 'tag');
        }
    }

    public function invalidateStockItem(Mage_CatalogInventory_Model_Stock_Item $item): void
    {
        $productId = (int) $item->getProductId();
        if ($productId <= 0) {
            return;
        }
        if (!$item->getStockStatusChangedAuto() && !$item->dataHasChangedFor('is_in_stock')) {
            return;
        }

        $productIds = [$productId];
        try {
            $parentIds = Mage::getResourceSingleton('catalog/product_type_configurable')
                ->getParentIdsByChild($productId);
            $productIds = array_merge($productIds, array_map(intval(...), (array) $parentIds));
        } catch (\Throwable $e) {
            Mage::logException($e);
        }

        $this->invalidateProductIds($productIds, 'stock');
    }

    /**
     * @param list<int|string> $productIds
     */
    public function invalidateProductIds(array $productIds, string $type = 'product'): void
    {
        $productIds = array_values(array_unique(array_filter(
            array_map(intval(...), $productIds),
            static fn(int $productId): bool => $productId > 0,
        )));
        if ($productIds === []) {
            return;
        }
        if (count($productIds) > self::MAX_TAGGED_ENTITIES) {
            $this->invalidateAll('mass_update');
            return;
        }

        $this->invalidateTags(array_map(
            static fn(int $productId): string => 'catalog_product_' . $productId,
            $productIds,
        ), $type);
    }

    /**
     * @param list<string> $tags
     */
    public function invalidateTags(array $tags, string $type = ''): void
    {
        $tags = array_values(array_unique(array_filter($tags, static fn(mixed $tag): bool => is_string($tag) && $tag !== '')));
        if ($tags === []) {
            return;
        }

        $cacheTags = $this->key()->getCacheTags($tags);
        if ($cacheTags !== [] && !Mage::app()->getCache()->clean($cacheTags)) {
            $this->invalidateAll('tag_fallback');
            return;
        }

        $urls = [];
        $warmUrls = [];
        $variantsTruncated = false;
        $seenUrlIds = [];
        $seenStatic = [];
        $seenUrls = [];
        $seenWarm = [];
        foreach ($tags as $tag) {
            $rows = $this->urlIndex()->getByTag($tag);
            if ($rows === null) {
                $this->invalidateAll('tag_fallback');
                return;
            }

            foreach ($rows as $row) {
                $urlHash = (string) ($row['url_hash'] ?? '');
                if ($urlHash === '') {
                    continue;
                }

                $urlId = (int) ($row['url_id'] ?? 0);
                $versionKey = $urlId > 0 ? (string) $urlId : $urlHash;
                if (!isset($seenUrlIds[$versionKey])) {
                    $newVersion = max(
                        (int) ($row['version'] ?? 1) + 1,
                        $this->version()->getUrl($urlHash) + 1,
                    );
                    $this->version()->setUrl($urlHash, $newVersion);
                    if ($urlId > 0) {
                        $this->urlIndex()->setVersion($urlId, $newVersion);
                    }
                    Mage::app()->getCache()->remove($this->key()->getEtagKey($urlHash));
                    $seenUrlIds[$versionKey] = true;
                }

                $publicPath = (string) ($row['public_path'] ?? '');
                $storeCode = (string) ($row['store_code'] ?? '');
                $staticKey = $publicPath . '|' . $storeCode;
                if (!isset($seenStatic[$staticKey])) {
                    $this->staticCache()->removeByUrl($publicPath, $storeCode);
                    $seenStatic[$staticKey] = true;
                }

                $variantUrls = is_array($row['urls'] ?? null) ? $row['urls'] : [];
                if ($variantUrls === []) {
                    $variantUrls = [(string) ($row['url'] ?? '')];
                }
                $variantUrls = array_values(array_unique(array_filter(
                    $variantUrls,
                    static fn(mixed $url): bool => is_string($url) && $url !== '',
                )));
                $variantsTruncated = $variantsTruncated || !empty($row['variants_truncated']);
                foreach ($variantUrls as $variantUrl) {
                    if (!isset($seenUrls[$variantUrl])) {
                        $urls[] = $variantUrl;
                        $seenUrls[$variantUrl] = true;
                    }
                }

                $storeId = (int) ($row['store_id'] ?? 0);
                $contextUrl = (string) ($row['context_url'] ?? '');
                $warmCandidates = $contextUrl !== '' ? [$contextUrl] : $variantUrls;
                foreach ($warmCandidates as $warmUrl) {
                    $warmKey = $storeId . '|' . $warmUrl;
                    if (!isset($seenWarm[$warmKey])) {
                        $warmUrls[$storeId][] = $warmUrl;
                        $seenWarm[$warmKey] = true;
                    }
                }
            }

            $this->urlIndex()->removeTag($tag);
        }

        if ($urls !== [] && $this->helper()->getMode() === Enterprise_PageCache_Helper_Data::MODE_PROXY) {
            if ($variantsTruncated) {
                $this->queue()->enqueueFullPurge();
            } else {
                $this->queue()->enqueue($urls, Enterprise_PageCache_Model_TagBudget::withOverflow($tags), Enterprise_PageCache_Helper_Data::MODE_PROXY);
            }
        }

        if ($warmUrls !== [] && $this->helper()->getWarmupEnabled()) {
            $reason = implode(',', array_slice($tags, 0, 3));
            foreach ($warmUrls as $storeId => $storeUrls) {
                $this->warmQueue()->enqueue($storeUrls, (int) $storeId, $reason);
            }
        }

        $this->recordAudit([
            'type' => $type !== '' ? $type : $this->inferType($tags),
            'reason' => implode(',', array_slice($tags, 0, 3)),
            'tags' => $tags,
            'affected_urls' => count($urls),
            'purge_queued' => $urls !== [] && $this->helper()->getMode() === Enterprise_PageCache_Helper_Data::MODE_PROXY,
            'warm_queued' => $warmUrls !== [] && $this->helper()->getWarmupEnabled(),
            'mode' => $this->helper()->getMode(),
        ]);
    }

    public function invalidateCatalogRule(Mage_CatalogRule_Model_Rule $rule): void
    {
        try {
            $productIds = $rule->getMatchingProductIds();
        } catch (\Throwable $e) {
            Mage::logException($e);
            $this->invalidateAll('catalog_rule_fallback');
            return;
        }

        if ($productIds === []) {
            $this->invalidateAll('catalog_rule_empty');
            return;
        }

        $productIds = array_values(array_filter(
            array_map(intval(...), array_keys($productIds)),
            static fn(int $productId): bool => $productId > 0,
        ));
        if ($productIds === []) {
            $this->invalidateAll('catalog_rule_empty');
            return;
        }
        if (count($productIds) > self::MAX_TAGGED_ENTITIES) {
            $this->invalidateAll('catalog_rule_mass');
            return;
        }

        $tags = [];
        foreach ($productIds as $productId) {
            $tags[] = 'catalog_product_' . $productId;
        }
        foreach ($this->getCategoryIdsForProducts($productIds) as $categoryId) {
            $tags[] = 'catalog_category_' . $categoryId;
        }
        if (count($tags) > self::MAX_TAGGED_ENTITIES) {
            $this->invalidateAll('catalog_rule_mass');
            return;
        }
        $this->invalidateTags($tags, 'catalog_rule');
    }

    public function invalidateAll(string $reason = 'full'): void
    {
        $affectedUrls = $this->urlIndex()->countUrls();
        $nextGlobalVersion = max($this->version()->getGlobal() + 1, time());
        try {
            $this->urlIndex()->clear();
            $this->staticCache()->flush();
        } finally {
            $this->version()->setGlobal($nextGlobalVersion);
        }
        $this->queue()->clear();
        $this->warmQueue()->clear();

        if ($this->helper()->getMode() === Enterprise_PageCache_Helper_Data::MODE_PROXY) {
            $this->queue()->enqueueFullPurge();
        }

        Mage::getSingleton('page_cache/stat')->record(
            Enterprise_PageCache_Model_Stat::EVENT_FLUSH,
            null,
            null,
            null,
            $reason,
        );
        Mage::getSingleton('page_cache/stat')->flush();

        $this->recordAudit([
            'type' => $this->fullType($reason),
            'reason' => $reason,
            'tags' => [],
            'tag_count' => 0,
            'affected_urls' => $affectedUrls,
            'purge_queued' => $this->helper()->getMode() === Enterprise_PageCache_Helper_Data::MODE_PROXY,
            'warm_queued' => false,
            'mode' => $this->helper()->getMode(),
        ]);
    }

    /**
     * @param array{
     *     area?: string,
     *     cron_job?: string|null,
     *     type?: string,
     *     reason?: string|null,
     *     tags?: list<string>,
     *     tag_count?: int,
     *     affected_urls?: int,
     *     purge_queued?: bool,
     *     warm_queued?: bool,
     *     store_id?: int,
     *     mode?: string|null
     * } $data
     */
    private function recordAudit(array $data): void
    {
        try {
            Mage::getSingleton('page_cache/invalidationLog')->record($data);
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    /**
     * @param list<string> $tags
     */
    private function inferType(array $tags): string
    {
        $types = [];
        foreach ($tags as $tag) {
            if (str_starts_with($tag, 'catalog_product_')) {
                $types['product'] = true;
            } elseif (str_starts_with($tag, 'catalog_category_')) {
                $types['category'] = true;
            } elseif (str_starts_with($tag, 'cms_')) {
                $types['cms'] = true;
            } else {
                $types['tag'] = true;
            }
        }

        foreach (['product', 'category', 'cms'] as $type) {
            if (isset($types[$type])) {
                return $type;
            }
        }

        return 'tag';
    }

    private function fullType(string $reason): string
    {
        return match (true) {
            str_starts_with($reason, 'catalog_rule') => 'catalog_rule',
            $reason === 'stock_index' => 'stock',
            $reason === 'import' => 'import',
            $reason === 'config' => 'config',
            $reason === 'sales_rule' => 'sales_rule',
            $reason === 'mass_update' => 'mass_update',
            $reason === 'design_change' => 'design_change',
            $reason === 'url_rewrite' => 'url_rewrite',
            $reason === 'widget' => 'widget',
            $reason === 'tag' => 'tag',
            $reason === 'review' => 'review',
            $reason === 'category' => 'category',
            default => 'full',
        };
    }

    /**
     * @param list<int> $productIds
     * @return list<int>
     */
    protected function getCategoryIdsForProducts(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $resource = Mage::getSingleton('core/resource');
        $read = $resource->getConnection('core_read');
        $select = $read->select()
            ->distinct()
            ->from($resource->getTableName('catalog/category_product'), ['category_id'])
            ->where('product_id IN (?)', $productIds);

        return array_values(array_map(intval(...), $read->fetchCol($select)));
    }

    private function urlIndex(): Enterprise_PageCache_Model_UrlIndex
    {
        return Mage::getSingleton('page_cache/urlIndex');
    }

    private function version(): Enterprise_PageCache_Model_Version
    {
        return Mage::getSingleton('page_cache/version');
    }

    private function queue(): Enterprise_PageCache_Model_PurgeQueue
    {
        return Mage::getSingleton('page_cache/purgeQueue');
    }

    private function staticCache(): Enterprise_PageCache_Model_StaticCache
    {
        return Mage::getSingleton('page_cache/staticCache');
    }

    private function warmQueue(): Enterprise_PageCache_Model_WarmQueue
    {
        return Mage::getSingleton('page_cache/warmQueue');
    }

    private function key(): Enterprise_PageCache_Model_Key
    {
        return Mage::getSingleton('page_cache/key');
    }

    private function helper(): Enterprise_PageCache_Helper_Data
    {
        /** @var Enterprise_PageCache_Helper_Data $helper */
        $helper = Mage::helper('page_cache');
        return $helper;
    }
}
