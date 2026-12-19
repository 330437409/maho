<?php

/**
 * Reverse proxy and CDN page cache backend.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PageCache
 */

declare(strict_types=1);

class Enterprise_PageCache_Model_Backend_Proxy extends Enterprise_PageCache_Model_Backend_Abstract
{
    #[\Override]
    public function getMode(): string
    {
        return Enterprise_PageCache_Helper_Data::MODE_PROXY;
    }

    #[\Override]
    public function getCacheControl(int $ttl): string
    {
        $cacheControl = 'public, s-maxage=' . max(1, $ttl) . ', max-age=0';
        $swr = Mage::helper('page_cache')->getProxySwr();
        return $swr > 0 ? $cacheControl . ', stale-while-revalidate=' . $swr : $cacheControl;
    }

    #[\Override]
    protected function applyModeHeaders(
        Enterprise_PageCache_Model_Context $context,
        int $ttl,
        array $tags,
        bool $debug,
        ?int $urlVersion = null,
    ): void {
        $this->response()->setHeader('X-Cache-Tags', $this->getTagHeader($tags), true);
    }
}
