<?php

/**
 * Page cache event observers.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PageCache
 */

declare(strict_types=1);

class Enterprise_PageCache_Model_Observer
{
    #[\Maho\Config\Observer('controller_action_predispatch_session_start')]
    public function skipSession(Maho\Event\Observer $observer): void
    {
        $controller = $observer->getControllerAction();
        if (!$controller instanceof Mage_Core_Controller_Varien_Action) {
            return;
        }

        try {
            Mage::unregister('page_cache_dynamic_request');
            Mage::unregister('page_cache_dynamic_blocks');
            Mage::unregister('page_cache_dynamic_seen');
            Mage::unregister('page_cache_dynamic_output');
            Mage::unregister('page_cache_dynamic_cacheable');
            Mage::unregister('page_cache_dynamic_hit');
            Mage::unregister('page_cache_dynamic_tags');
            Mage::unregister('page_cache_rendering_server_blocks');
            Mage::unregister('page_cache_bypass_reason');
            Mage::unregister('page_cache_request_cacheable');
            Mage::unregister('page_cache_session_skipped');
            Mage::unregister('page_cache_local_hit');
            Mage::unregister('page_cache_local_bypass_reason');
            Mage::unregister('page_cache_not_modified');
            Mage::unregister('page_cache_tags');
            Mage::unregister('page_cache_server_blocks');
            Mage::unregister('page_cache_stock_pending');
            Mage::unregister('page_cache_tag_products_before');
            Mage::getService('page_cache/proxy')->reset();
            $service = Mage::getService('page_cache/request');
            $input = $service->getInput($controller);
            $dynamic = Mage::getService('page_cache/dynamic');
            if ($dynamic->isRequest()) {
                $reason = $service->evaluateDynamic($input);
                if ($reason !== null) {
                    Mage::register('page_cache_bypass_reason', $reason);
                    return;
                }

                $helper = Mage::helper('page_cache');
                $limit = $helper->getDynamicRateLimit();
                if ($limit > 0) {
                    $window = $helper->getDynamicRateLimitWindow();
                    $limiter = Mage::helper('core')->rateLimiter('page_cache_dynamic', $limit, $window);
                    if (!$limiter->attempt()) {
                        Mage::register('page_cache_bypass_reason', 'rate_limit');
                        $response = Mage::app()->getResponse();
                        $response->setHttpResponseCode(429);
                        $response->setHeader('Retry-After', (string) $window, true);
                        $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
                        return;
                    }
                }

                Mage::register('page_cache_dynamic_request', true);
                try {
                    Mage::register(
                        'page_cache_dynamic_blocks',
                        $dynamic->getRequestedBlocks(Mage::getModel('page_cache/context')),
                    );
                } catch (\InvalidArgumentException) {
                    Mage::register('page_cache_dynamic_blocks', []);
                }
                return;
            }

            $reason = $service->evaluate($input);

            if ($reason !== null) {
                Mage::register('page_cache_bypass_reason', $reason);
                return;
            }

            Mage::register('page_cache_request_cacheable', true);
            $canSkip = $service->canSkipSession($input);
            if ($canSkip) {
                $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_START_SESSION, true);
                Mage::register('page_cache_session_skipped', true);
            }
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    #[\Maho\Config\Observer('controller_action_predispatch')]
    public function checkNotModified(Maho\Event\Observer $observer): void
    {
        if (!Mage::registry('page_cache_request_cacheable')) {
            return;
        }

        $helper = Mage::helper('page_cache');
        if (!$helper->isEnabled() || $helper->getMode() !== Enterprise_PageCache_Helper_Data::MODE_REVALIDATING) {
            return;
        }

        $controller = $observer->getControllerAction();
        if (!$controller instanceof Mage_Core_Controller_Varien_Action) {
            return;
        }

        $request = $controller->getRequest();
        $ifNoneMatch = (string) $request->getHeader('If-None-Match');
        if ($ifNoneMatch === '') {
            return;
        }

        try {
            $context = Mage::getModel('page_cache/context');
            $service = Mage::getService('page_cache/response');
            $ttl = $helper->getTtl();
            if (!$service->isNotModified($context, $ttl, $ifNoneMatch)) {
                return;
            }

            $urlVersion = $service->getMetaVersion($context);
            if ($urlVersion === null) {
                return;
            }
            $service->applyNotModified(
                $context,
                $service->getEtag($context, $ttl, $urlVersion),
                $service->getLastModified($context),
                $helper->isDebugHeaders(),
            );
            $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
            Mage::register('page_cache_not_modified', true);
            Mage::getModel('page_cache/counter')->increment(Enterprise_PageCache_Model_Counter::RESULT_REVALIDATED);
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    #[\Maho\Config\Observer('controller_action_predispatch')]
    public function serveLocalHit(Maho\Event\Observer $observer): void
    {
        if (!Mage::registry('page_cache_request_cacheable')) {
            return;
        }

        $helper = Mage::helper('page_cache');
        if (!$helper->isEnabled() || $helper->getMode() !== Enterprise_PageCache_Helper_Data::MODE_LOCAL) {
            return;
        }

        $controller = $observer->getControllerAction();
        if (!$controller instanceof Mage_Core_Controller_Varien_Action) {
            return;
        }

        if (Mage::registry('page_cache_local_lock_name')) {
            return;
        }

        $lockName = null;
        try {
            $context = Mage::getModel('page_cache/context');
            $cache = Mage::getSingleton('page_cache/htmlCache');
            $result = $cache->loadEnvelope($context);
            if ($result['entry'] !== null) {
                $this->serveLocalEntry($controller, $context, $result['entry'], $helper);
                return;
            }

            $lockName = $cache->getLockName($context);
            $lock = Mage::getSingleton('core/lock');
            if (!$lock->acquire($lockName) && !$lock->acquireWithin($lockName, $this->getLockWaitSeconds())) {
                Mage::register('page_cache_local_bypass_reason', 'lock_timeout');
                return;
            }

            $result = $cache->loadEnvelope($context);
            if ($result['entry'] !== null) {
                $lock->release($lockName);
                $lockName = null;
                $this->serveLocalEntry($controller, $context, $result['entry'], $helper);
                return;
            }

            Mage::register('page_cache_local_lock_name', $lockName);
            Mage::register('page_cache_local_versions', $result['versions']);
            $lockName = null;
        } catch (\Throwable $e) {
            Mage::logException($e);
        } finally {
            if (is_string($lockName) && $lockName !== '') {
                Mage::getSingleton('core/lock')->release($lockName);
            }
        }
    }

    #[\Maho\Config\Observer('core_block_abstract_to_html_after')]
    public function collectBlockTags(Maho\Event\Observer $observer): void
    {
        if (!Mage::registry('page_cache_request_cacheable')) {
            return;
        }

        $block = $observer->getBlock();
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return;
        }

        try {
            $metadata = Mage::getService('page_cache/dynamic')->getBlockMetadata($block);
            if ($metadata['dynamic'] && Mage::helper('page_cache')->getMode() !== Enterprise_PageCache_Helper_Data::MODE_LOCAL) {
                return;
            }
            $tags = $block->getCacheTags();
        } catch (\Throwable $e) {
            Mage::logException($e);
            return;
        }
        if ($block instanceof Mage_Page_Block_Html_Topmenu || $block instanceof Mage_Catalog_Block_Navigation) {
            $tags[] = 'catalog_navigation';
        }

        $current = Mage::registry('page_cache_tags');
        if (!is_array($current)) {
            $current = [];
        }
        foreach ($tags as $tag) {
            if (is_string($tag) && $tag !== '') {
                $current[$tag] = true;
            }
        }
        Mage::unregister('page_cache_tags');
        Mage::register('page_cache_tags', $current);
    }

    #[\Maho\Config\Observer('controller_action_predispatch')]
    public function serveDynamicHit(Maho\Event\Observer $observer): void
    {
        if (!Mage::registry('page_cache_dynamic_request')) {
            return;
        }

        $controller = $observer->getControllerAction();
        if (!$controller instanceof Mage_Core_Controller_Varien_Action) {
            return;
        }

        $blocks = Mage::registry('page_cache_dynamic_blocks');
        if (!is_array($blocks) || $blocks === []) {
            return;
        }

        $helper = Mage::helper('page_cache');
        if (!$helper->isEnabled()) {
            return;
        }

        try {
            $context = Mage::getModel('page_cache/context');
            $dynamic = Mage::getService('page_cache/dynamic');
            $cached = $dynamic->loadResponse($context, $blocks);
            if ($cached === null) {
                try {
                    $payloads = $dynamic->getRequestedBlockPayloads($context);
                    if ($payloads !== []) {
                        $cached = $dynamic->loadReusableBlocks($context, $payloads);
                    }
                } catch (\InvalidArgumentException) {
                    // Invalid tokens fall through to the normal dynamic rendering path.
                }
            }
            if ($cached === null) {
                return;
            }

            $this->writeDynamicResponse($helper, $cached);
            $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
            Mage::register('page_cache_dynamic_hit', true);
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    #[\Maho\Config\Observer('core_block_abstract_to_html_after')]
    public function handleDynamicBlock(Maho\Event\Observer $observer): void
    {
        if (Mage::registry('page_cache_rendering_server_blocks')) {
            return;
        }

        $block = $observer->getBlock();
        $transport = $observer->getTransport();
        if (!$block instanceof Mage_Core_Block_Abstract
            || !$transport instanceof \Maho\DataObject
        ) {
            return;
        }

        try {
            $dynamic = Mage::getService('page_cache/dynamic');
            $metadata = $dynamic->getBlockMetadata($block);
        } catch (\Throwable $e) {
            Mage::logException($e);
            return;
        }
        if (!$metadata['dynamic']) {
            return;
        }

        $name = (string) $block->getNameInLayout();
        if (Mage::registry('page_cache_dynamic_request')) {
            if ($name === '') {
                return;
            }

            $seen = Mage::registry('page_cache_dynamic_seen');
            $seen = is_array($seen) ? $seen : [];
            $seen[$name] = true;
            Mage::unregister('page_cache_dynamic_seen');
            Mage::register('page_cache_dynamic_seen', $seen);

            $cacheable = Mage::registry('page_cache_dynamic_cacheable');
            $cacheable = is_array($cacheable) ? $cacheable : [];
            $cacheable[$name] = $metadata['cacheable'];
            Mage::unregister('page_cache_dynamic_cacheable');
            Mage::register('page_cache_dynamic_cacheable', $cacheable);

            try {
                $tags = $block->getCacheTags();
            } catch (\Throwable $e) {
                Mage::logException($e);
                $tags = [];
            }
            $dynamicTags = Mage::registry('page_cache_dynamic_tags');
            $dynamicTags = is_array($dynamicTags) ? $dynamicTags : [];
            $dynamicTags[$name] = array_values(array_unique(array_filter(
                $tags,
                static fn(mixed $tag): bool => is_string($tag) && $tag !== '',
            )));
            Mage::unregister('page_cache_dynamic_tags');
            Mage::register('page_cache_dynamic_tags', $dynamicTags);

            $requested = Mage::registry('page_cache_dynamic_blocks');
            if (is_array($requested) && in_array($name, $requested, true)) {
                $output = Mage::registry('page_cache_dynamic_output');
                $output = is_array($output) ? $output : [];
                $output[$name] = (string) $transport->getHtml();
                Mage::unregister('page_cache_dynamic_output');
                Mage::register('page_cache_dynamic_output', $output);
            }
            return;
        }

        if (!Mage::registry('page_cache_request_cacheable')) {
            return;
        }

        if (Mage::helper('page_cache')->getMode() === Enterprise_PageCache_Helper_Data::MODE_LOCAL) {
            if (!Mage::helper('page_cache')->getDynamicServerSide()
                || !$metadata['server_side']
            ) {
                return;
            }

            try {
                $marker = $dynamic->createServerMarker(
                    $block,
                    (string) $transport->getHtml(),
                    Mage::getModel('page_cache/context'),
                    Mage::helper('page_cache')->getTtl(),
                );
                if ($marker !== null) {
                    $transport->setHtml($marker['html']);
                    $blocks = Mage::registry('page_cache_server_blocks');
                    $blocks = is_array($blocks) ? $blocks : [];
                    $blocks[$marker['id']] = $marker['definition'];
                    Mage::unregister('page_cache_server_blocks');
                    Mage::register('page_cache_server_blocks', $blocks);
                }
            } catch (\Throwable $e) {
                Mage::logException($e);
            }
            return;
        }

        if ($name === '') {
            $transport->setHtml('');
            Mage::unregister('page_cache_request_cacheable');
            Mage::register('page_cache_bypass_reason', 'dynamic_block_unnamed');
            return;
        }

        try {
            $ttl = $metadata['ttl'] > 0 ? $metadata['ttl'] : Mage::helper('page_cache')->getTtl();
            $transport->setHtml(
                $dynamic->getPlaceholder(
                    $name,
                    Mage::getModel('page_cache/context'),
                    $ttl,
                    $metadata,
                ),
            );
        } catch (\Throwable $e) {
            Mage::logException($e);
            $transport->setHtml('');
            Mage::unregister('page_cache_request_cacheable');
            Mage::register('page_cache_bypass_reason', 'dynamic_token');
        }
    }

    #[\Maho\Config\Observer('controller_front_send_response_before')]
    public function sendResponse(Maho\Event\Observer $observer): void
    {
        /** @var Enterprise_PageCache_Helper_Data $helper */
        $helper = Mage::helper('page_cache');

        try {
            if (!$helper->isEnabled()) {
                return;
            }

            if (Mage::registry('page_cache_dynamic_hit')) {
                return;
            }

            if (Mage::registry('page_cache_dynamic_request')) {
                $this->sendDynamicResponse($helper);
                return;
            }

            if (Mage::registry('page_cache_local_hit') || Mage::registry('page_cache_not_modified')) {
                return;
            }

            $service = Mage::getService('page_cache/response');
            if (!Mage::registry('page_cache_request_cacheable')) {
                $reason = (string) (Mage::registry('page_cache_bypass_reason')
                    ?: (Mage::app()->getRequest()->getMethod() !== 'GET' ? 'method' : 'unknown'));
                $service->applyBypass($reason, $helper->isDebugHeaders());
                Mage::getModel('page_cache/counter')->increment(
                    Enterprise_PageCache_Model_Counter::RESULT_BYPASS,
                    $reason,
                );
                return;
            }

            $front = $observer->getFront();
            if (!$front instanceof Mage_Core_Controller_Varien_Front) {
                return;
            }
            $response = $front->getResponse();
            $body = (string) $response->getBody();
            if ($response->getHttpResponseCode() !== 200 || $response->hasHeader('Set-Cookie')) {
                $service->applyBypass('response', $helper->isDebugHeaders());
                Mage::getModel('page_cache/counter')->increment(
                    Enterprise_PageCache_Model_Counter::RESULT_BYPASS,
                    'response',
                );
                return;
            }

            if ($body === '') {
                $service->applyBypass('empty_body', $helper->isDebugHeaders());
                Mage::getModel('page_cache/counter')->increment(
                    Enterprise_PageCache_Model_Counter::RESULT_BYPASS,
                    'empty_body',
                );
                return;
            }

            $dynamic = Mage::getService('page_cache/dynamic');
            $sanitized = $dynamic->sanitizeHtml($body);
            if ($sanitized !== $body) {
                $body = $sanitized;
                $response->setBody($body);
            }
            $withScript = $dynamic->injectClientScript($body);
            if ($withScript !== $body) {
                $body = $withScript;
                $response->setBody($body);
            }

            $context = Mage::getModel('page_cache/context');
            $tags = array_keys(Mage::registry('page_cache_tags') ?: []);
            $tags = array_merge($tags, Mage::getService('page_cache/proxy')->getTags());
            $tags[] = Enterprise_PageCache_Helper_Data::getPathTag($context->getPublicPath());
            $tags[] = Enterprise_PageCache_Helper_Data::getPathTag($context->getPath());
            $tags[] = 'PAGE_CACHE';
            $tags = array_values(array_unique($tags));
            $ttl = $helper->getTtl();

            if ($helper->getMode() === Enterprise_PageCache_Helper_Data::MODE_LOCAL) {
                $this->saveLocalResponse($context, $body, $tags, $ttl, $helper, $service);
                return;
            }

            $urlHash = $context->getUrlHash();
            $key = Mage::getModel('page_cache/key');
            $version = Mage::getSingleton('page_cache/version');
            $existingMeta = Mage::app()->getCache()->load($key->getMetaKey($urlHash));
            $urlVersion = max(
                is_array($existingMeta) && isset($existingMeta['version']) ? (int) $existingMeta['version'] : 1,
                $version->getUrl($urlHash),
            );
            Mage::app()->getCache()->save(
                [
                    'url' => $context->getPurgeUrl(),
                    'tags' => $tags,
                    'created_at' => time(),
                    'mode' => $context->getMode(),
                    'ttl' => $ttl,
                    'version' => $urlVersion,
                    'store_id' => $context->getStoreId(),
                ],
                $key->getMetaKey($urlHash),
                array_merge(['PAGE_CACHE'], $key->getCacheTags($tags)),
                $ttl + 3600,
            );
            if (!Mage::getSingleton('page_cache/urlIndex')->add($context, $tags, $urlVersion)) {
                Mage::app()->getCache()->remove($key->getMetaKey($urlHash));
                $service->applyBypass('url_index_failure', $helper->isDebugHeaders());
                Mage::getModel('page_cache/counter')->increment(
                    Enterprise_PageCache_Model_Counter::RESULT_BYPASS,
                    'url_index_failure',
                );
                return;
            }
            $service->apply($context, $ttl, $tags, $helper->isDebugHeaders(), $urlVersion);
            Mage::getModel('page_cache/counter')->increment(Enterprise_PageCache_Model_Counter::RESULT_MISS);
        } catch (\Throwable $e) {
            Mage::logException($e);
        } finally {
            $this->releaseLocalLock();
        }
    }

    private function sendDynamicResponse(Enterprise_PageCache_Helper_Data $helper): void
    {
        $response = Mage::app()->getResponse();
        $dynamic = Mage::getService('page_cache/dynamic');
        $esi = $dynamic->isEsi();

        try {
            $context = Mage::getModel('page_cache/context');
            $payloads = $dynamic->getRequestedBlockPayloads($context);
            $blocks = array_keys($payloads);
            $seen = Mage::registry('page_cache_dynamic_seen');
            $seen = is_array($seen) ? $seen : [];
            $output = Mage::registry('page_cache_dynamic_output');
            $output = is_array($output) ? $output : [];
            $seen += array_fill_keys(array_keys($output), true);

            foreach ($blocks as $block) {
                if (!isset($seen[$block])) {
                    throw new \InvalidArgumentException('Invalid page cache block token.');
                }
            }

            $renderedCacheable = Mage::registry('page_cache_dynamic_cacheable');
            $renderedCacheable = is_array($renderedCacheable) ? $renderedCacheable : [];
            $blockTags = Mage::registry('page_cache_dynamic_tags');
            $blockTags = is_array($blockTags) ? $blockTags : [];
            $blockHtml = [];
            $metadataMap = [];
            $renderedBlocks = [];
            foreach ($blocks as $block) {
                $meta = $payloads[$block]['meta'];
                $metadataMap[$block] = $meta;
                $cached = $dynamic->loadBlockCache(
                    $block,
                    $meta,
                    $context,
                    (string) ($meta['type'] ?? ''),
                );
                if ($cached !== null) {
                    $blockHtml[$block] = $cached;
                    continue;
                }

                $html = (string) ($output[$block] ?? '');
                $blockHtml[$block] = $html;
                $renderedBlocks[] = $block;
            }

            if ($helper->getDynamicTtl() > 0 && $blockHtml !== []) {
                $canCache = true;
                foreach ($blocks as $block) {
                    $meta = $metadataMap[$block];
                    $isCacheable = !empty($meta['cacheable'])
                        || ($meta === [] && !empty($renderedCacheable[$block]));
                    $canCache = $canCache && $isCacheable;
                }
                if ($canCache) {
                    $ttl = $dynamic->resolveResponseTtl($blocks, $metadataMap, $helper->getDynamicTtl());
                    if ($ttl > 0) {
                        $dynamic->saveResponse($context, $blocks, $blockHtml, $ttl);
                    }
                }
            }

            foreach ($renderedBlocks as $block) {
                $meta = $metadataMap[$block];
                if (empty($meta['reuse'])) {
                    continue;
                }
                $tags = is_array($blockTags[$block] ?? null) ? $blockTags[$block] : [];
                $dynamic->saveBlockCache(
                    $block,
                    $meta,
                    $context,
                    $blockHtml[$block],
                    $tags,
                    (string) ($meta['type'] ?? ''),
                );
            }

            $this->writeDynamicResponse($helper, $blockHtml);
        } catch (\InvalidArgumentException) {
            $response->setHttpResponseCode(400);
            $response->setHeader('Cache-Control', 'private, no-store', true);
            $response->setHeader('X-Maho-Cache', 'DYNAMIC', true);
            $response->setHeader('X-Maho-Cache-Mode', $helper->getMode() ?: 'disabled', true);
            $response->setHeader(
                'Content-Type',
                $esi ? 'text/plain; charset=UTF-8' : 'application/json; charset=UTF-8',
                true,
            );
            $response->setBody(
                $esi
                    ? 'Invalid page cache block token.'
                    : (string) json_encode(['error' => true, 'message' => 'Invalid page cache block token.']),
            );
        } catch (\Throwable $e) {
            Mage::logException($e);
            $response->setHttpResponseCode(500);
            $response->setHeader('Cache-Control', 'private, no-store', true);
            $response->setHeader('X-Maho-Cache', 'DYNAMIC', true);
            $response->setHeader('X-Maho-Cache-Mode', $helper->getMode() ?: 'disabled', true);
            $response->setHeader(
                'Content-Type',
                $esi ? 'text/plain; charset=UTF-8' : 'application/json; charset=UTF-8',
                true,
            );
            $response->setBody(
                $esi
                    ? 'Page cache dynamic block request failed.'
                    : (string) json_encode(['error' => true, 'message' => 'Page cache dynamic block request failed.']),
            );
        }
    }

    /**
     * @param array<string, string> $blockHtml
     */
    private function writeDynamicResponse(Enterprise_PageCache_Helper_Data $helper, array $blockHtml): void
    {
        $response = Mage::app()->getResponse();
        $dynamic = Mage::getService('page_cache/dynamic');
        $esi = $dynamic->isEsi();
        $response->setHttpResponseCode(200);
        $response->setHeader('Cache-Control', 'private, no-store', true);
        $response->setHeader('X-Maho-Cache', 'DYNAMIC', true);
        $response->setHeader('X-Maho-Cache-Mode', $helper->getMode() ?: 'disabled', true);
        Mage::getSingleton('page_cache/stat')->record(Enterprise_PageCache_Model_Stat::EVENT_DYNAMIC);

        if ($esi) {
            $block = array_key_first($blockHtml);
            $response->setHeader('Content-Type', 'text/html; charset=UTF-8', true);
            $response->setBody($block === null ? '' : $blockHtml[$block]);
            return;
        }

        $payload = ['blocks' => (object) $blockHtml];
        $formKey = $dynamic->getFormKey();
        if ($formKey !== '') {
            $payload['form_key'] = $formKey;
        }
        $sid = $dynamic->getSid();
        if ($sid !== '') {
            $payload['sid'] = $sid;
        }

        $response->setHeader('Content-Type', 'application/json; charset=UTF-8', true);
        $response->setBody((string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param list<string> $tags
     */
    private function saveLocalResponse(
        Enterprise_PageCache_Model_Context $context,
        string $body,
        array $tags,
        int $ttl,
        Enterprise_PageCache_Helper_Data $helper,
        Enterprise_PageCache_Service_Response $service,
    ): void {
        $counter = Mage::getModel('page_cache/counter');
        $debug = $helper->isDebugHeaders();
        $reason = Mage::registry('page_cache_local_bypass_reason');
        if (is_string($reason) && $reason !== '') {
            $service->applyBypass($reason, $debug);
            $counter->increment(Enterprise_PageCache_Model_Counter::RESULT_BYPASS, $reason);
            return;
        }

        $cache = Mage::getSingleton('page_cache/htmlCache');
        $versions = Mage::registry('page_cache_local_versions');
        if (!is_array($versions) || !isset($versions['global'], $versions['url'])) {
            $versions = $cache->getVersions($context);
        }
        $versions = ['global' => (int) $versions['global'], 'url' => (int) $versions['url']];

        $current = $cache->getVersions($context);
        if ($current !== $versions) {
            $service->applyBypass('version_changed', $debug);
            $counter->increment(Enterprise_PageCache_Model_Counter::RESULT_BYPASS, 'version_changed');
            return;
        }

        if ($cache->isTooLarge($body)) {
            $service->applyBypass('html_too_large', $debug);
            $counter->increment(Enterprise_PageCache_Model_Counter::RESULT_BYPASS, 'html_too_large');
            return;
        }

        $dynamicBlocks = Mage::registry('page_cache_server_blocks');
        $entry = $cache->save(
            $context,
            $body,
            $tags,
            $ttl,
            $cache->collectHeaders(Mage::app()->getResponse()),
            $versions,
            is_array($dynamicBlocks) ? $dynamicBlocks : [],
            Mage::getService('page_cache/proxy')->capturePageContext(),
        );
        if ($entry === null) {
            $service->applyBypass('cache_write', $debug);
            $counter->increment(Enterprise_PageCache_Model_Counter::RESULT_BYPASS, 'cache_write');
            return;
        }

        Mage::getSingleton('page_cache/staticCache')->save($context, $body);

        if ($cache->getVersions($context) !== $versions) {
            $cache->remove($context, $versions);
            $service->applyBypass('version_changed', $debug);
            $counter->increment(Enterprise_PageCache_Model_Counter::RESULT_BYPASS, 'version_changed');
            return;
        }

        $service->applyLocalMiss($context, $ttl, $tags, $debug, $entry, $versions['url']);
        $counter->increment(Enterprise_PageCache_Model_Counter::RESULT_MISS);
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function serveLocalEntry(
        Mage_Core_Controller_Varien_Action $controller,
        Enterprise_PageCache_Model_Context $context,
        array $entry,
        Enterprise_PageCache_Helper_Data $helper,
    ): void {
        $service = Mage::getService('page_cache/response');
        $request = $controller->getRequest();
        $debug = $helper->isDebugHeaders();
        $counter = Mage::getModel('page_cache/counter');

        if ($service->isLocalNotModified(
            $context,
            $entry,
            (string) $request->getHeader('If-None-Match'),
        )) {
            $service->applyLocalHitNotModified($context, $entry, $debug);
            $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
            Mage::register('page_cache_not_modified', true);
            Mage::register('page_cache_local_hit', true);
            $counter->increment(Enterprise_PageCache_Model_Counter::RESULT_REVALIDATED);
            return;
        }

        $service->applyLocalHit($context, $entry, $debug);
        $controller->setFlag('', Mage_Core_Controller_Varien_Action::FLAG_NO_DISPATCH, true);
        Mage::register('page_cache_local_hit', true);
        $counter->increment(Enterprise_PageCache_Model_Counter::RESULT_HIT);
    }

    private function releaseLocalLock(): void
    {
        $lockName = Mage::registry('page_cache_local_lock_name');
        if (is_string($lockName) && $lockName !== '') {
            Mage::getSingleton('core/lock')->release($lockName);
            Mage::unregister('page_cache_local_lock_name');
        }
    }

    protected function getLockWaitSeconds(): int
    {
        return 5;
    }

    #[\Maho\Config\Observer('tag_save_before', id: 'page_cache_capture_tag_before')]
    public function captureTagBeforeSave(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('page_cache')->isEnabled()) {
            return;
        }
        $tag = $observer->getObject() ?? $observer->getDataObject();
        if (!$tag instanceof Mage_Tag_Model_Tag || (int) $tag->getId() <= 0) {
            return;
        }

        try {
            $productIds = Mage::getService('page_cache/invalidator')->getTaggedProductIds($tag);
        } catch (\Throwable $e) {
            Mage::logException($e);
            return;
        }

        $snapshots = Mage::registry('page_cache_tag_products_before');
        $snapshots = is_array($snapshots) ? $snapshots : [];
        $snapshots[(int) $tag->getId()] = $productIds;
        Mage::unregister('page_cache_tag_products_before');
        Mage::register('page_cache_tag_products_before', $snapshots);
    }

    #[\Maho\Config\Observer('model_save_commit_after', id: 'page_cache_invalidate_save')]
    public function invalidateOnSave(Maho\Event\Observer $observer): void
    {
        $object = $observer->getObject();
        $extraProductIds = [];
        if ($object instanceof Mage_Tag_Model_Tag) {
            $snapshots = Mage::registry('page_cache_tag_products_before');
            if (is_array($snapshots)) {
                $tagId = (int) $object->getId();
                if (isset($snapshots[$tagId]) && is_array($snapshots[$tagId])) {
                    $extraProductIds = $snapshots[$tagId];
                }
                unset($snapshots[$tagId]);
                Mage::unregister('page_cache_tag_products_before');
                if ($snapshots !== []) {
                    Mage::register('page_cache_tag_products_before', $snapshots);
                }
            }
        }
        $this->invalidateObject($object, 'save', $extraProductIds);
    }

    #[\Maho\Config\Observer('cataloginventory_stock_item_save_after', id: 'page_cache_invalidate_stock')]
    public function invalidateOnStockSave(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('page_cache')->isEnabled()) {
            return;
        }

        $item = $observer->getItem();
        if (!$item instanceof Mage_CatalogInventory_Model_Stock_Item) {
            return;
        }

        $productId = (int) $item->getProductId();
        if ($productId <= 0
            || (!$item->getStockStatusChangedAuto() && !$item->dataHasChangedFor('is_in_stock'))
        ) {
            return;
        }

        try {
            Mage::getService('page_cache/invalidator')->invalidateStockItem($item);
            $this->markPendingStockInvalidation($productId);
        } catch (\Throwable $e) {
            Mage::logException($e);
            $this->invalidateAll();
        }
    }

    #[\Maho\Config\Observer('end_process_event_cataloginventory_stock_item_save')]
    #[\Maho\Config\Observer('end_index_events_cataloginventory_stock_item_save')]
    #[\Maho\Config\Observer('after_reindex_process_cataloginventory_stock')]
    #[\Maho\Config\Observer('end_index_events_catalog_product_mass_action')]
    public function flushPendingStockInvalidation(Maho\Event\Observer $observer): void
    {
        $productIds = Mage::registry('page_cache_stock_pending');
        Mage::unregister('page_cache_stock_pending');
        $productIds = is_array($productIds) ? $productIds : [];
        $snapshot = gmdate('Y-m-d H:i:s');

        try {
            $read = Mage::getSingleton('core/resource')->getConnection('core_read');
            $rows = $read->fetchCol(
                $read->select()->from($this->stockPendingTable(), ['product_id']),
            );
            $productIds = array_merge($productIds, is_array($rows) ? $rows : []);
        } catch (\Throwable $e) {
            Mage::logException($e);
        }

        $productIds = array_values(array_unique(array_filter(
            array_map(intval(...), $productIds),
            static fn(int $productId): bool => $productId > 0,
        )));
        if ($productIds === []) {
            return;
        }

        try {
            Mage::getService('page_cache/invalidator')->invalidateProductIds($productIds, 'stock');
            $write = Mage::getSingleton('core/resource')->getConnection('core_write');
            $write->delete(
                $this->stockPendingTable(),
                $write->quoteInto('product_id IN (?)', $productIds)
                    . ' AND created_at <= ' . $write->quote($snapshot),
            );
        } catch (\Throwable $e) {
            Mage::logException($e);
            $this->invalidateAll('stock_index');
        }
    }

    #[\Maho\Config\Observer('catalog_product_attribute_update_after', id: 'page_cache_invalidate_attribute_update')]
    public function invalidateOnAttributeUpdate(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('page_cache')->isEnabled()) {
            return;
        }

        $productIds = $observer->getProductIds();
        if (!is_array($productIds) || $productIds === []) {
            return;
        }

        try {
            Mage::getService('page_cache/invalidator')->invalidateProductIds($productIds, 'product');
        } catch (\Throwable $e) {
            Mage::logException($e);
            $this->invalidateAll();
        }
    }

    #[\Maho\Config\Observer('catalogrule_after_apply')]
    public function invalidateAfterCatalogRuleApply(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('page_cache')->isEnabled()) {
            return;
        }

        try {
            $product = $observer->getProduct();
            if (is_numeric($product)) {
                Mage::getService('page_cache/invalidator')->invalidateProductIds([(int) $product], 'catalog_rule');
                return;
            }
            if ($product instanceof Mage_Catalog_Model_Product) {
                Mage::getService('page_cache/invalidator')->invalidateProductIds([(int) $product->getId()], 'catalog_rule');
                return;
            }

            $condition = $observer->getProductCondition();
            if (!$condition instanceof Mage_Catalog_Model_Product_Condition_Interface) {
                return;
            }
            $read = Mage::getSingleton('core/resource')->getConnection('core_read');
            $select = $condition->getIdsSelect($read);
            if (!$select instanceof Maho\Db\Select) {
                return;
            }
            $productIds = $read->fetchCol($select);
            if (is_array($productIds) && $productIds !== []) {
                Mage::getService('page_cache/invalidator')->invalidateProductIds($productIds, 'catalog_rule');
            }
        } catch (\Throwable $e) {
            Mage::logException($e);
            $this->invalidateAll('catalog_rule_apply');
        }
    }

    #[\Maho\Config\Observer('catalog_product_import_finish_before')]
    public function invalidateImportedProducts(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('page_cache')->isEnabled()) {
            return;
        }

        $adapter = $observer->getAdapter();
        if (!is_object($adapter) || !method_exists($adapter, 'getAffectedEntityIds')) {
            return;
        }

        try {
            $productIds = $adapter->getAffectedEntityIds();
            if ((!is_array($productIds) || $productIds === [])
                && method_exists($adapter, 'getBehavior')
                && method_exists($adapter, 'getOldSku')
                && $adapter->getBehavior() === Mage_ImportExport_Model_Import::BEHAVIOR_DELETE
            ) {
                $productIds = array_map(
                    static fn(array $row): int => (int) ($row['entity_id'] ?? 0),
                    $adapter->getOldSku(),
                );
            }
            if (is_array($productIds) && $productIds !== []) {
                Mage::getService('page_cache/invalidator')->invalidateProductIds($productIds, 'import');
            }
        } catch (\Throwable $e) {
            Mage::logException($e);
            $this->invalidateAll('import');
        }
    }

    #[\Maho\Config\Observer('model_delete_commit_after', id: 'page_cache_invalidate_delete')]
    public function invalidateOnDelete(Maho\Event\Observer $observer): void
    {
        $object = $observer->getObject();
        if ($object instanceof Mage_Tag_Model_Tag) {
            // tag_delete_before already invalidated the tagged products while relations still existed.
            return;
        }
        $this->invalidateObject($object, 'delete');
    }

    #[\Maho\Config\Observer('tag_delete_before', id: 'page_cache_invalidate_tag_delete')]
    public function invalidateOnTagDeleteBefore(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('page_cache')->isEnabled()) {
            return;
        }
        $tag = $observer->getObject() ?? $observer->getDataObject();
        if ($tag instanceof Mage_Tag_Model_Tag) {
            try {
                Mage::getService('page_cache/invalidator')->invalidateTag($tag, 'delete_before');
            } catch (\Throwable $e) {
                Mage::logException($e);
                $this->invalidateAll('tag');
            }
        }
    }

    #[\Maho\Config\Observer('controller_action_predispatch_tag_customer_remove', id: 'page_cache_invalidate_tag_customer_remove')]
    public function invalidateTagCustomerRemove(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('page_cache')->isEnabled()) {
            return;
        }
        try {
            $request = Mage::app()->getRequest();
            $tagId = (int) $request->getParam('tagId');
            $customerId = (int) Mage::getSingleton('customer/session')->getCustomerId();
            if ($tagId <= 0 || $customerId <= 0) {
                return;
            }
            Mage::getService('page_cache/invalidator')->invalidateCustomerTagRelations($tagId, $customerId);
        } catch (\Throwable $e) {
            Mage::logException($e);
            $this->invalidateAll('tag');
        }
    }

    #[\Maho\Config\Observer('core_config_backend_design_exception_save_after', id: 'page_cache_invalidate_design_exception')]
    public function invalidateOnDesignExceptionSave(Maho\Event\Observer $observer): void
    {
        $this->invalidateAll('design_change');
    }

    #[\Maho\Config\Observer('category_move', id: 'page_cache_invalidate_category_move')]
    public function invalidateOnCategoryMove(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('page_cache')->isEnabled()) {
            return;
        }
        $category = $observer->getCategory() ?? $observer->getObject() ?? $observer->getDataObject();
        if (!$category instanceof Mage_Catalog_Model_Category || (int) $category->getId() <= 0) {
            return;
        }

        try {
            Mage::getService('page_cache/invalidator')->invalidateTags(
                ['catalog_category_' . (int) $category->getId(), 'catalog_navigation'],
                'category',
            );
        } catch (\Throwable $e) {
            Mage::logException($e);
            $this->invalidateAll('category');
        }
    }

    #[\Maho\Config\Observer('core_clean_cache', id: 'page_cache_clean_cache')]
    #[\Maho\Config\Observer('adminhtml_cache_flush_all', id: 'page_cache_flush_all')]
    public function flushAll(Maho\Event\Observer $observer): void
    {
        $this->invalidateAll('cache_clean');
    }

    #[\Maho\Config\Observer('admin_system_config_section_save_after', id: 'page_cache_config_save')]
    public function invalidateOnConfigSave(Maho\Event\Observer $observer): void
    {
        $this->invalidateAll('config');
    }

    #[\Maho\Config\Observer('adminhtml_cache_refresh_type', id: 'page_cache_refresh_type')]
    public function flushOnTypeRefresh(Maho\Event\Observer $observer): void
    {
        if ((string) $observer->getType() !== 'page_cache') {
            return;
        }

        $this->invalidateAll('cache_type_refresh');
    }

    #[\Maho\Config\Observer('controller_front_send_response_after', id: 'page_cache_stats_flush')]
    public function flushStats(): void
    {
        try {
            Mage::getSingleton('page_cache/stat')->flush();
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    #[\Maho\Config\CronJob('page_cache_static_cleanup', schedule: '*/5 * * * *')]
    public function cleanupStaticCache(): void
    {
        try {
            Mage::getSingleton('page_cache/staticCache')->cleanup(
                Mage::helper('page_cache')->getTtl() + 300,
            );
            Mage::getSingleton('page_cache/urlIndex')->cleanup(
                Mage::helper('page_cache')->getTtl() + 3600,
            );
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    #[\Maho\Config\CronJob('page_cache_stock_pending_alert', schedule: '20 * * * *')]
    public function alertStockPending(): void
    {
        try {
            $maxAge = Mage::helper('page_cache')->getStockPendingWarnAge();
            if ($maxAge > 0) {
                Mage::getService('page_cache/stockPending')->logIfStale($maxAge);
            }
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    #[\Maho\Config\CronJob('page_cache_stats_rollup', schedule: '5 * * * *')]
    public function rollupStats(): void
    {
        try {
            Mage::getSingleton('page_cache/stat')->rollup();
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    #[\Maho\Config\CronJob('page_cache_stats_cleanup', schedule: '15 3 * * *')]
    public function cleanupStats(): void
    {
        try {
            Mage::getSingleton('page_cache/stat')->cleanup();
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    #[\Maho\Config\CronJob('page_cache_purge_stale_alert', schedule: '10 * * * *')]
    public function alertStalePurges(): void
    {
        try {
            $status = Mage::getModel('page_cache/purgeQueue')->getAggregateStatus();
            $staleAfter = Mage::helper('page_cache')->getPurgeStaleAfter();
            if ($status['oldest_pending'] !== null && time() - $status['oldest_pending'] > $staleAfter) {
                Mage::log(
                    sprintf(
                        'Page cache purge outbox has a pending row older than %d seconds (targets %d, pending %d, failed %d).',
                        $staleAfter,
                        count($status['targets']),
                        $status['pending'],
                        $status['failed'],
                    ),
                    Mage::LOG_WARNING,
                    'page-cache-purge.log',
                );
            }
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    #[\Maho\Config\CronJob('page_cache_purge_cleanup', schedule: '25 3 * * *')]
    public function cleanupPurgeOutbox(): void
    {
        try {
            Mage::getModel('page_cache/purgeQueue')->cleanup(
                Mage::helper('page_cache')->getPurgeRetentionDays(),
            );
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    #[\Maho\Config\CronJob('page_cache_audit_cleanup', schedule: '35 3 * * *')]
    public function cleanupInvalidationLog(): void
    {
        try {
            Mage::getSingleton('page_cache/invalidationLog')->cleanup(
                Mage::helper('page_cache')->getAuditRetentionDays(),
            );
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    #[\Maho\Config\CronJob('page_cache_warmup', schedule: '* * * * *')]
    public function warmQueue(): void
    {
        try {
            Mage::getService('page_cache/warm')->consumeQueue();
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }

    private function markPendingStockInvalidation(int $productId): void
    {
        if ($productId <= 0) {
            return;
        }

        try {
            $write = Mage::getSingleton('core/resource')->getConnection('core_write');
            $write->insertOnDuplicate($this->stockPendingTable(), [
                'product_id' => $productId,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ], ['created_at']);
        } catch (\Throwable $e) {
            Mage::logException($e);
            $productIds = Mage::registry('page_cache_stock_pending');
            $productIds = is_array($productIds) ? $productIds : [];
            $productIds[$productId] = $productId;
            Mage::register('page_cache_stock_pending', array_values($productIds));
        }
    }

    private function stockPendingTable(): string
    {
        return Mage::getSingleton('core/resource')->getTableName('page_cache/stock_pending');
    }

    /**
     * @param list<int|string> $extraProductIds
     */
    private function invalidateObject(mixed $object, string $event = 'save', array $extraProductIds = []): void
    {
        if (!$object instanceof Mage_Core_Model_Abstract || !Mage::helper('page_cache')->isEnabled()) {
            return;
        }

        try {
            Mage::getService('page_cache/invalidator')->invalidateEntity($object, $event, $extraProductIds);
        } catch (\Throwable $e) {
            Mage::logException($e);
            try {
                Mage::getService('page_cache/invalidator')->invalidateAll('error');
            } catch (\Throwable $inner) {
                Mage::logException($inner);
            }
        }
    }

    private function invalidateAll(string $reason = 'full'): void
    {
        try {
            Mage::getService('page_cache/invalidator')->invalidateAll($reason);
        } catch (\Throwable $e) {
            Mage::logException($e);
        }
    }
}
