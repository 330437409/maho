<?php

/**
 * Dynamic block placeholders, tokens and client side replacement.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PageCache
 */

declare(strict_types=1);

class Enterprise_PageCache_Service_Dynamic
{
    public const HEADER_REQUEST = 'X-Maho-Page-Cache';
    public const HEADER_BLOCKS = 'X-Maho-Page-Cache-Blocks';
    public const PARAM_ESI = '_page_cache_dynamic';
    public const TOKEN_TTL = 3600;
    public const MAX_NESTING_DEPTH = 20;
    public const PLACEHOLDER_PREFIX = 'page-cache-dynamic:';
    public const SERVER_PLACEHOLDER = 'PC_DYNAMIC_SERVER:';

    public function isRequest(): bool
    {
        $request = Mage::app()->getRequest();
        if (strtolower((string) $request->getHeader(self::HEADER_REQUEST)) === 'dynamic') {
            return true;
        }
        return $request->getParam(self::PARAM_ESI) !== null;
    }

    public function isEsi(): bool
    {
        return Mage::app()->getRequest()->getParam(self::PARAM_ESI) !== null;
    }

    /**
     * @return list<string>
     */
    public function getTokens(): array
    {
        if ($this->isEsi()) {
            $token = (string) Mage::app()->getRequest()->getParam(self::PARAM_ESI);
            return $token !== '' ? [$token] : [];
        }

        $header = (string) Mage::app()->getRequest()->getHeader(self::HEADER_BLOCKS);
        $tokens = array_map(trim(...), explode(',', $header));
        return array_values(array_filter($tokens, static fn(string $item): bool => $item !== ''));
    }

    /**
     * @return list<string>
     */
    public function getRequestedBlocks(Enterprise_PageCache_Model_Context $context): array
    {
        return array_keys($this->getRequestedBlockPayloads($context));
    }

    /**
     * @return array<string, array{block: string, token: string, meta: array<string, mixed>}>
     */
    public function getRequestedBlockPayloads(Enterprise_PageCache_Model_Context $context): array
    {
        $tokens = $this->getTokens();
        if ($this->isEsi() && count($tokens) !== 1) {
            throw new \InvalidArgumentException('Invalid page cache block token.');
        }

        $blocks = [];
        foreach ($tokens as $token) {
            $payload = $this->verifyToken($token);
            if ($payload === null
                || (string) ($payload['url'] ?? '') !== $context->getCanonicalUrl()
                || (int) ($payload['store'] ?? 0) !== $context->getStoreId()
                || (string) ($payload['context'] ?? '') !== $context->getHash()
            ) {
                throw new \InvalidArgumentException('Invalid page cache block token.');
            }
            $block = (string) ($payload['block'] ?? '');
            if ($block === '') {
                throw new \InvalidArgumentException('Invalid page cache block token.');
            }
            $meta = [];
            if (isset($payload['meta']) && is_array($payload['meta'])) {
                $meta = $this->normalizeMetadata($payload['meta']);
            }
            $blocks[$block] = ['block' => $block, 'token' => $token, 'meta' => $meta];
        }

        return $blocks;
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function getPlaceholder(
        string $block,
        Enterprise_PageCache_Model_Context $context,
        ?int $ttl = null,
        array $metadata = [],
    ): string {
        $meta = $this->normalizeMetadata($metadata);
        $effectiveTtl = max(
            (int) ($ttl ?? 0),
            $meta['ttl'] ?? 0,
        );
        $expires = time() + max(self::TOKEN_TTL, max(0, $effectiveTtl) + 300);
        $token = $this->createToken($block, $context, $expires, $metadata);

        if ($this->helper()->getDynamicInjection() === 'esi'
            && $context->getMode() !== Enterprise_PageCache_Helper_Data::MODE_LOCAL
        ) {
            $params = $context->getParams();
            $params[self::PARAM_ESI] = $token;
            $url = $context->getCanonicalUrl() . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            return '<esi:include src="' . $this->escape($url) . '" />';
        }

        return '<!--' . self::PLACEHOLDER_PREFIX
            . bin2hex($token) . ':' . bin2hex($block) . '-->';
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function createToken(
        string $block,
        Enterprise_PageCache_Model_Context $context,
        ?int $expires = null,
        array $metadata = [],
    ): string {
        $payload = [
            'v' => 1,
            'block' => $block,
            'url' => $context->getCanonicalUrl(),
            'store' => $context->getStoreId(),
            'context' => $context->getHash(),
            'exp' => $expires ?? time() + self::TOKEN_TTL,
        ];
        $meta = $this->normalizeMetadata($metadata);
        if ($meta !== []) {
            $payload['meta'] = $meta;
        }
        $encoded = $this->base64UrlEncode(
            (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
        $signature = hash_hmac('sha256', $encoded, Mage::getEncryptionKeyAsHex(), true);
        return $encoded . '.' . $this->base64UrlEncode($signature);
    }

    /**
     * @return array{html: string, id: string, definition: array<string, mixed>}|null
     */
    public function createServerMarker(
        Mage_Core_Block_Abstract $block,
        string $html,
        Enterprise_PageCache_Model_Context $context,
        int $ttl,
    ): ?array {
        $helper = $this->helper();
        $metadata = $this->blockMetadata($block);
        if (!$helper->getDynamicServerSide() || !$metadata['dynamic'] || !$metadata['server_side']) {
            return null;
        }

        $type = (string) $block->getType();
        $name = (string) $block->getNameInLayout();
        $template = (string) $block->getTemplate();
        if ($type === '' || $name === '' || !in_array($type, $helper->getDynamicServerTypes(), true)) {
            return null;
        }

        $id = substr(hash('sha256', $name . '|' . $type . '|' . $template), 0, 16);
        $effectiveTtl = max(0, $metadata['ttl'] > 0 ? $metadata['ttl'] : $ttl);
        $token = $this->createServerToken($id, $context, time() + max(60, $effectiveTtl) + 300);
        $html = '<!--' . self::SERVER_PLACEHOLDER . $token . '-->'
            . $html
            . '<!--/' . self::SERVER_PLACEHOLDER . $id . '-->';

        return [
            'html' => $html,
            'id' => $id,
            'definition' => [
                'id' => $id,
                'type' => $type,
                'name' => $name,
                'template' => $template,
                'data' => $this->scalarData($block->getData()),
                'metadata' => [
                    'cacheable' => $metadata['cacheable'],
                    'reuse' => $metadata['reuse'],
                    'ttl' => $metadata['ttl'],
                    'key' => $metadata['key'],
                    'tags' => $metadata['tags'],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $entry
     */
    public function renderServerBlocks(
        string $html,
        array $entry,
        Enterprise_PageCache_Model_Context $context,
    ): string {
        $blocks = $entry['dynamic_blocks'] ?? [];
        if (!Mage::helper('page_cache')->getDynamicServerSide()
            || !is_array($blocks)
            || $blocks === []
            || !str_contains($html, self::SERVER_PLACEHOLDER)
        ) {
            return $html;
        }

        try {
            $proxy = Mage::getService('page_cache/proxy');
            $pageContext = $entry['proxy_entities'] ?? [];
            $proxy->restorePageContext(is_array($pageContext) ? $pageContext : []);

            $references = [];
            foreach ($blocks as $definition) {
                $data = is_array($definition) ? ($definition['data'] ?? null) : null;
                if (is_array($data)
                    && isset($data['page_cache_proxies'])
                    && is_string($data['page_cache_proxies'])
                ) {
                    $references[] = $data['page_cache_proxies'];
                }
            }
            if ($references !== []) {
                $proxy->preload(implode(',', $references));
            }
        } catch (\Throwable $e) {
            Mage::logException($e);
        }

        $rendered = 0;
        $failed = 0;
        $pendingSaves = [];
        $result = $html;

        // Process innermost markers first. Nested server-side dynamic blocks then become
        // plain rendered HTML inside the outer block's anonymous fallback.
        for ($depth = 0; $depth < self::MAX_NESTING_DEPTH; $depth++) {
            $changed = false;
            $next = preg_replace_callback(
                $this->innermostServerPattern(),
                function (array $matches) use ($blocks, $context, &$rendered, &$failed, &$changed, &$pendingSaves): string {
                    $changed = true;
                    $anonymous = $matches[2];
                    $id = $matches[3];
                    $payload = $this->verifyServerToken($matches[1]);
                    if ($payload === null
                        || (string) ($payload['server'] ?? '') !== $id
                        || (string) ($payload['url'] ?? '') !== $context->getCanonicalUrl()
                        || (int) ($payload['store'] ?? 0) !== $context->getStoreId()
                        || (string) ($payload['context'] ?? '') !== $context->getHash()
                        || !isset($blocks[$id])
                        || !is_array($blocks[$id])
                    ) {
                        $failed++;
                        return $anonymous;
                    }

                    try {
                        $definition = $blocks[$id];
                        $type = (string) ($definition['type'] ?? '');
                        $template = (string) ($definition['template'] ?? '');
                        $name = (string) ($definition['name'] ?? '');
                        if ($name === ''
                            || !in_array($type, $this->helper()->getDynamicServerTypes(), true)
                            || ($template !== ''
                                && (str_contains($template, '..')
                                    || preg_match('#^[A-Za-z0-9_./-]+$#', $template) !== 1))
                        ) {
                            $failed++;
                            return $anonymous;
                        }

                        $data = isset($definition['data']) && is_array($definition['data'])
                            ? $definition['data']
                            : [];
                        $metadata = $this->metadataFromDefinition($definition);
                        $cached = $this->loadBlockCache($name, $metadata, $context, $type);
                        if ($cached !== null) {
                            $rendered++;
                            return $cached;
                        }

                        $block = Mage::app()->getLayout()->createBlock($type, $name, $data);
                        if (!$block instanceof Mage_Core_Block_Abstract) {
                            $failed++;
                            return $anonymous;
                        }
                        if ($template !== '') {
                            $block->setTemplate($template);
                        }

                        Mage::register('page_cache_rendering_server_blocks', true);
                        try {
                            $live = (string) $block->toHtml();
                        } finally {
                            Mage::unregister('page_cache_rendering_server_blocks');
                        }
                        if ($live === '') {
                            $failed++;
                            return $anonymous;
                        }
                        if ($metadata['reuse']) {
                            $pendingSaves[] = [
                                'name' => $name,
                                'type' => $type,
                                'metadata' => $metadata,
                                'context' => $context,
                                'html' => $live,
                                'tags' => $block->getCacheTags(),
                            ];
                        }
                        $rendered++;
                        return $live;
                    } catch (\Throwable $e) {
                        Mage::logException($e);
                        $failed++;
                        return $anonymous;
                    }
                },
                $result,
            );
            if (!is_string($next) || !$changed) {
                break;
            }
            $result = $next;
        }

        if (str_contains($result, self::SERVER_PLACEHOLDER)) {
            Mage::log(
                'Page cache server-side dynamic block nesting limit reached.',
                Mage::LOG_WARNING,
            );
            $result = $this->stripServerBlockMarkers($result);
        }

        if ($this->hasSetCookie()) {
            $this->clearSetCookie();
            Mage::log(
                'Page cache server-side dynamic block started a session; falling back to anonymous HTML.',
                Mage::LOG_WARNING,
            );
            return $html;
        }

        foreach ($pendingSaves as $save) {
            $this->saveBlockCache(
                (string) $save['name'],
                $save['metadata'],
                $context,
                (string) $save['html'],
                $save['tags'],
                (string) $save['type'],
            );
        }

        if ($this->helper()->isDebugHeaders()) {
            Mage::app()->getResponse()->setHeader(
                'X-Maho-Cache-Dynamic',
                sprintf('server; rendered=%d; failed=%d', $rendered, $failed),
                true,
            );
        }

        return $result;
    }

    public function stripServerBlockMarkers(string $html): string
    {
        if (!str_contains($html, self::SERVER_PLACEHOLDER)) {
            return $html;
        }

        $result = $html;
        for ($depth = 0; $depth < self::MAX_NESTING_DEPTH; $depth++) {
            $next = preg_replace_callback(
                $this->innermostServerPattern(),
                static fn(array $matches): string => $matches[2],
                $result,
                -1,
                $count,
            );
            if (!is_string($next) || $count === 0) {
                break;
            }
            $result = $next;
        }
        if (str_contains($result, self::SERVER_PLACEHOLDER)) {
            $result = (string) preg_replace(
                '/<!--\/?' . preg_quote(self::SERVER_PLACEHOLDER, '/') . '[^>]*-->/',
                '',
                $result,
            );
        }
        return $result;
    }

    private function innermostServerPattern(): string
    {
        $prefix = preg_quote(self::SERVER_PLACEHOLDER, '#');
        return '#<!--' . $prefix . '([A-Za-z0-9._-]+)-->((?:(?!<!--' . $prefix . ').)*?)<!--/' . $prefix . '([a-f0-9]{16})-->#s';
    }

    private function createServerToken(string $id, Enterprise_PageCache_Model_Context $context, int $expires): string
    {
        $payload = [
            'v' => 2,
            'server' => $id,
            'url' => $context->getCanonicalUrl(),
            'store' => $context->getStoreId(),
            'context' => $context->getHash(),
            'exp' => $expires,
        ];
        $encoded = $this->base64UrlEncode(
            (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
        $signature = hash_hmac('sha256', $encoded, Mage::getEncryptionKeyAsHex(), true);
        return $encoded . '.' . $this->base64UrlEncode($signature);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function verifyServerToken(string $value): ?array
    {
        $parts = explode('.', $value);
        if (count($parts) !== 2) {
            return null;
        }

        [$encoded, $signature] = $parts;
        $expected = $this->base64UrlEncode(
            hash_hmac('sha256', $encoded, Mage::getEncryptionKeyAsHex(), true),
        );
        if (!hash_equals($expected, $signature)) {
            return null;
        }

        $json = $this->base64UrlDecode($encoded);
        if ($json === null) {
            return null;
        }

        try {
            $payload = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($payload)
            || (int) ($payload['v'] ?? 0) !== 2
            || !is_string($payload['server'] ?? null)
            || (int) ($payload['exp'] ?? 0) <= time()
        ) {
            return null;
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function scalarData(array $data): array
    {
        $exclude = [
            'layout',
            'type',
            'name_in_layout',
            'template',
            'page_cache_dynamic',
            'page_cache_dynamic_server',
            'page_cache_dynamic_cacheable',
            'page_cache_dynamic_ttl',
            'page_cache_dynamic_key',
            'page_cache_dynamic_reuse',
            'page_cache_dynamic_tags',
        ];
        $result = [];
        foreach ($data as $key => $value) {
            if (!is_string($key) || in_array($key, $exclude, true)) {
                continue;
            }
            if (is_scalar($value) || $value === null) {
                $result[$key] = $value;
                continue;
            }
            if (is_array($value) && $this->isScalarArray($value)) {
                $result[$key] = $value;
            }
        }

        return $result;
    }

    /**
     * @param array<mixed> $value
     */
    private function isScalarArray(array $value): bool
    {
        return array_all($value, static fn(mixed $item): bool => is_scalar($item) || $item === null);
    }

    private function hasSetCookie(): bool
    {
        return array_any(
            Mage::app()->getResponse()->getHeaders(),
            static fn(array $header): bool => strcasecmp((string) ($header['name'] ?? ''), 'Set-Cookie') === 0,
        );
    }

    private function clearSetCookie(): void
    {
        Mage::app()->getResponse()->clearHeader('Set-Cookie');
    }

    public function sanitizeHtml(string $html): string
    {
        $sid = $this->getSid();
        if ($sid !== '') {
            $html = str_replace($sid, '{{PAGE_CACHE_SID}}', $html);
        }

        $formKey = $this->getFormKey();
        if ($formKey !== '') {
            $html = str_replace($formKey, '{{PAGE_CACHE_FORM_KEY}}', $html);
        }

        return $html;
    }

    public function injectClientScript(string $html): string
    {
        $hasFormToken = str_contains($html, '{{PAGE_CACHE_FORM_KEY}}')
            || str_contains($html, '{{PAGE_CACHE_SID}}');
        $local = $this->helper()->getMode() === Enterprise_PageCache_Helper_Data::MODE_LOCAL;

        if ($local) {
            if (!$hasFormToken) {
                return $html;
            }
            $script = '<script>' . $this->getLazyFormScript() . '</script>';
        } else {
            if (!$hasFormToken && !str_contains($html, self::PLACEHOLDER_PREFIX)) {
                return $html;
            }
            $script = '<script>' . $this->getClientScript() . '</script>';
        }

        $position = strripos($html, '</body>');
        if ($position === false) {
            return $html . $script;
        }
        return substr($html, 0, $position) . $script . substr($html, $position);
    }

    /**
     * @param list<string> $blocks
     * @return array<string, string>|null
     */
    public function loadResponse(Enterprise_PageCache_Model_Context $context, array $blocks): ?array
    {
        if ($blocks === [] || !$this->hasMeta($context)) {
            return null;
        }

        $entry = Mage::app()->getCache()->load($this->getResponseCacheKey($context, $blocks));
        if (!is_array($entry) || !isset($entry['blocks']) || !is_array($entry['blocks'])) {
            return null;
        }

        $result = [];
        foreach ($blocks as $block) {
            if (!isset($entry['blocks'][$block]) || !is_string($entry['blocks'][$block])) {
                return null;
            }
            $result[$block] = $entry['blocks'][$block];
        }
        return $result;
    }

    /**
     * @param list<string> $blocks
     * @param array<string, string> $blockHtml
     */
    public function saveResponse(Enterprise_PageCache_Model_Context $context, array $blocks, array $blockHtml, int $ttl): void
    {
        if ($ttl <= 0 || $blocks === [] || !$this->hasMeta($context)) {
            return;
        }

        $stored = [];
        foreach ($blocks as $block) {
            if (!isset($blockHtml[$block])) {
                return;
            }
            $stored[$block] = $this->sanitizeHtml($blockHtml[$block]);
        }

        Mage::app()->getCache()->save(
            ['blocks' => $stored],
            $this->getResponseCacheKey($context, $blocks),
            ['PAGE_CACHE', 'PAGE_CACHE_DYNAMIC'],
            $ttl,
        );
    }

    /**
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    private function normalizeMetadata(array $metadata): array
    {
        $result = [];
        $type = isset($metadata['type']) && is_scalar($metadata['type']) ? trim((string) $metadata['type']) : '';
        if ($type !== '') {
            $result['type'] = substr($type, 0, 128);
        }
        if (!empty($metadata['reuse'])) {
            $result['reuse'] = true;
        }
        if (!empty($metadata['cacheable'])) {
            $result['cacheable'] = true;
        }
        if (!empty($metadata['server_side'])) {
            $result['server_side'] = true;
        }
        $ttl = isset($metadata['ttl']) && is_numeric($metadata['ttl']) ? (int) $metadata['ttl'] : 0;
        if ($ttl > 0) {
            $result['ttl'] = $ttl;
        }
        $key = isset($metadata['key']) && is_scalar($metadata['key']) ? trim((string) $metadata['key']) : '';
        if ($key !== '' && !empty($result['reuse'])) {
            $result['key'] = substr($key, 0, 255);
        }
        $tags = [];
        if (isset($metadata['tags']) && is_array($metadata['tags'])) {
            foreach ($metadata['tags'] as $tag) {
                if (is_scalar($tag) && trim((string) $tag) !== '') {
                    $tags[] = substr(trim((string) $tag), 0, 128);
                }
            }
        }
        if ($tags !== []) {
            $result['tags'] = array_values(array_unique($tags));
        }
        return $result;
    }

    /**
     * @return array{
     *     type: string,
     *     name: string,
     *     dynamic: bool,
     *     server_side: bool,
     *     cacheable: bool,
     *     reuse: bool,
     *     ttl: int,
     *     key: string,
     *     tags: list<string>
     * }
     */
    public function getBlockMetadata(Mage_Core_Block_Abstract $block): array
    {
        $metadata = Mage::getSingleton('page_cache/dynamic_block_metadata');
        if (!$metadata instanceof Enterprise_PageCache_Model_Dynamic_Block_Metadata) {
            $metadata = new Enterprise_PageCache_Model_Dynamic_Block_Metadata();
        }
        return $metadata->get($block);
    }

    /**
     * @return array{
     *     type: string,
     *     name: string,
     *     dynamic: bool,
     *     server_side: bool,
     *     cacheable: bool,
     *     reuse: bool,
     *     ttl: int,
     *     key: string,
     *     tags: list<string>
     * }
     */
    private function blockMetadata(Mage_Core_Block_Abstract $block): array
    {
        return $this->getBlockMetadata($block);
    }

    /**
     * @param array<string, mixed> $definition
     * @return array{
     *     type: string,
     *     name: string,
     *     dynamic: bool,
     *     server_side: bool,
     *     cacheable: bool,
     *     reuse: bool,
     *     ttl: int,
     *     key: string,
     *     tags: list<string>
     * }
     */
    private function metadataFromDefinition(array $definition): array
    {
        $stored = is_array($definition['metadata'] ?? null) ? $definition['metadata'] : [];
        $tags = [];
        if (is_array($stored['tags'] ?? null)) {
            foreach ($stored['tags'] as $tag) {
                if (is_scalar($tag) && trim((string) $tag) !== '') {
                    $tags[] = trim((string) $tag);
                }
            }
        }
        return [
            'type' => (string) ($definition['type'] ?? ''),
            'name' => (string) ($definition['name'] ?? ''),
            'dynamic' => true,
            'server_side' => true,
            'cacheable' => !empty($stored['cacheable']),
            'reuse' => !empty($stored['reuse']),
            'ttl' => max(0, (int) ($stored['ttl'] ?? 0)),
            'key' => is_scalar($stored['key'] ?? null) ? substr(trim((string) $stored['key']), 0, 255) : '',
            'tags' => array_values(array_unique($tags)),
        ];
    }

    /**
     * @param array<string, array{block: string, token: string, meta: array<string, mixed>}> $payloads
     * @return array<string, string>|null
     */
    public function loadReusableBlocks(Enterprise_PageCache_Model_Context $context, array $payloads): ?array
    {
        if ($payloads === []) {
            return null;
        }

        $result = [];
        foreach ($payloads as $name => $payload) {
            $meta = $payload['meta'];
            if (empty($meta['reuse']) || trim((string) ($meta['key'] ?? '')) === '') {
                return null;
            }
            $html = $this->loadBlockCache((string) $name, $meta, $context, (string) ($meta['type'] ?? ''));
            if ($html === null) {
                return null;
            }
            $result[(string) $name] = $html;
        }
        return $result;
    }

    /**
     * @param list<string> $blocks
     * @param array<string, array<string, mixed>> $metadataMap
     */
    public function resolveResponseTtl(array $blocks, array $metadataMap, int $defaultTtl): int
    {
        $ttl = max(0, $defaultTtl);
        foreach ($blocks as $block) {
            $meta = $metadataMap[$block] ?? null;
            if (!is_array($meta)) {
                continue;
            }
            $blockTtl = max(0, (int) ($meta['ttl'] ?? 0));
            if ($blockTtl > 0) {
                $ttl = $ttl > 0 ? min($ttl, $blockTtl) : $blockTtl;
            }
        }
        return $ttl;
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function loadBlockCache(
        string $name,
        array $metadata,
        Enterprise_PageCache_Model_Context $context,
        string $type = '',
    ): ?string {
        $key = $this->getBlockCacheKey($name, $metadata, $context, $type);
        if ($key === null) {
            return null;
        }
        $entry = Mage::app()->getCache()->load($key);
        if (!is_array($entry)
            || !is_string($entry['html'] ?? null)
            || $entry['html'] === ''
            || (int) ($entry['global_version'] ?? 0) !== Mage::getSingleton('page_cache/version')->getGlobal()
        ) {
            return null;
        }
        return $entry['html'];
    }

    /**
     * @param array<string, mixed> $metadata
     * @param list<string> $tags
     */
    public function saveBlockCache(
        string $name,
        array $metadata,
        Enterprise_PageCache_Model_Context $context,
        string $html,
        array $tags = [],
        string $type = '',
    ): void {
        if ($html === '' || !$this->helper()->isEnabled() || strlen($html) > $this->helper()->getHtmlMaxSize()) {
            return;
        }
        $key = $this->getBlockCacheKey($name, $metadata, $context, $type);
        if ($key === null) {
            return;
        }
        $html = $this->sanitizeHtml($html);
        $ttl = max(0, (int) ($metadata['ttl'] ?? 0));
        if ($ttl <= 0) {
            $ttl = $this->helper()->getDynamicTtl();
        }
        if ($ttl <= 0) {
            $ttl = $this->helper()->getTtl();
        }
        if ($ttl <= 0) {
            return;
        }
        foreach (is_array($metadata['tags'] ?? null) ? $metadata['tags'] : [] as $tag) {
            if (is_scalar($tag) && trim((string) $tag) !== '') {
                $tags[] = trim((string) $tag);
            }
        }
        $cacheTags = array_merge(
            ['PAGE_CACHE', 'PAGE_CACHE_DYNAMIC'],
            Mage::getSingleton('page_cache/key')->getCacheTags(array_values(array_unique($tags))),
        );
        Mage::app()->getCache()->save(
            [
                'html' => $html,
                'created_at' => time(),
                'global_version' => Mage::getSingleton('page_cache/version')->getGlobal(),
            ],
            $key,
            $cacheTags,
            $ttl,
        );
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function getBlockCacheKey(
        string $name,
        array $metadata,
        Enterprise_PageCache_Model_Context $context,
        string $type = '',
    ): ?string {
        $type = $type !== '' ? $type : (string) ($metadata['type'] ?? '');
        if (!$this->isReuseAllowed($name, $type, $metadata)) {
            return null;
        }
        $partitionKey = trim((string) ($metadata['key'] ?? ''));
        if ($partitionKey === '') {
            return null;
        }
        $fingerprint = [
            'store_id' => $context->getStoreId(),
            'currency' => $context->getCurrencyCode(),
            'customer_group' => $this->getCustomerGroupId($context),
            'tax_country' => $context->getTaxCountry(),
            'tax_rate' => $context->getTaxRate(),
            'design' => $context->getDesign(),
            'variant' => $context->getVariant(),
            'mode' => $context->getMode(),
            'global_version' => Mage::getSingleton('page_cache/version')->getGlobal(),
        ];
        return 'PC_BLOCK_' . hash(
            'sha256',
            $name . '|' . $type . '|' . $partitionKey . '|'
            . (string) json_encode($fingerprint, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function isReuseAllowed(string $name, string $type, array $metadata): bool
    {
        if (empty($metadata['reuse']) || trim((string) ($metadata['key'] ?? '')) === '') {
            return false;
        }
        $identifier = strtolower($name . ' ' . $type);
        if (preg_match('/(?:^|[^a-z0-9])(cart|checkout|wishlist|customer|compare|session)(?:[^a-z0-9]|$)/', $identifier)) {
            return false;
        }
        return !$this->hasSessionState();
    }

    private function hasSessionState(): bool
    {
        $request = Mage::app()->getRequest();
        $sessionNames = array_merge(
            [Mage_Core_Controller_Front_Action::SESSION_NAMESPACE],
            Mage_Core_Controller_Front_Action::SESSION_LEGACY_NAMESPACES,
        );
        foreach ($sessionNames as $sessionName) {
            if ($request->getCookie($sessionName) || $request->getCookie($sessionName . '_cid')) {
                return true;
            }
        }
        return array_any(
            Mage::app()->getResponse()->getHeaders(),
            static fn(array $header): bool => strcasecmp((string) ($header['name'] ?? ''), 'Set-Cookie') === 0,
        );
    }

    public function getFormKey(): string
    {
        return (string) Mage::getSingleton('core/session')->getFormKey();
    }

    public function getSid(): string
    {
        $sid = Mage::getSingleton('core/session')->getSessionId();
        return is_string($sid) ? $sid : '';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function verifyToken(string $value): ?array
    {
        $parts = explode('.', $value);
        if (count($parts) !== 2) {
            return null;
        }

        [$encoded, $signature] = $parts;
        $expected = $this->base64UrlEncode(
            hash_hmac('sha256', $encoded, Mage::getEncryptionKeyAsHex(), true),
        );
        if (!hash_equals($expected, $signature)) {
            return null;
        }

        $json = $this->base64UrlDecode($encoded);
        if ($json === null) {
            return null;
        }

        try {
            $payload = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($payload)
            || (int) ($payload['v'] ?? 0) !== 1
            || (int) ($payload['exp'] ?? 0) <= time()
        ) {
            return null;
        }
        return $payload;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): ?string
    {
        $value = strtr($value, '-_', '+/');
        $padding = strlen($value) % 4;
        if ($padding !== 0) {
            $value .= str_repeat('=', 4 - $padding);
        }
        $decoded = base64_decode($value, true);
        return $decoded === false ? null : $decoded;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function getLazyFormScript(): string
    {
        return <<<'JS'
        (function () {
            'use strict';
            var formToken = '{{PAGE_CACHE_FORM_KEY}}';
            var sidToken = '{{PAGE_CACHE_SID}}';
            var request = null;
            var submitting = false;
            function needsToken() {
                var inputs = document.querySelectorAll('input[name="form_key"]');
                for (var i = 0; i < inputs.length; i++) {
                    if ((inputs[i].value || '').indexOf(formToken) !== -1) {
                        return true;
                    }
                }
                var elements = document.querySelectorAll('[href], [action]');
                for (var j = 0; j < elements.length; j++) {
                    var attributes = elements[j].attributes;
                    for (var k = 0; k < attributes.length; k++) {
                        if (attributes[k].value.indexOf(formToken) !== -1
                            || attributes[k].value.indexOf(sidToken) !== -1) {
                            return true;
                        }
                    }
                }
                return false;
            }
            function replaceValue(token, value) {
                if (!value) {
                    return;
                }
                var elements = document.querySelectorAll('*');
                for (var i = 0; i < elements.length; i++) {
                    var attributes = elements[i].attributes;
                    for (var j = 0; j < attributes.length; j++) {
                        if (attributes[j].value.indexOf(token) !== -1) {
                            attributes[j].value = attributes[j].value.split(token).join(value);
                        }
                    }
                }
                var walker = document.createTreeWalker(document.documentElement, NodeFilter.SHOW_TEXT);
                var nodes = [];
                while (walker.nextNode()) {
                    nodes.push(walker.currentNode);
                }
                nodes.forEach(function (node) {
                    if (node.nodeValue.indexOf(token) !== -1) {
                        node.nodeValue = node.nodeValue.split(token).join(value);
                    }
                });
            }
            function load() {
                if (request) {
                    return request;
                }
                request = mahoFetch(window.location.href, {
                    headers: {'X-Maho-Page-Cache': 'dynamic'},
                    loaderArea: false
                }).then(function (data) {
                    replaceValue(formToken, data.form_key);
                    replaceValue(sidToken, data.sid);
                    if (typeof window.FORM_KEY !== 'undefined' && data.form_key) {
                        window.FORM_KEY = data.form_key;
                    }
                    if (window.minicart && data.form_key) {
                        window.minicart.formKey = data.form_key;
                    }
                    return data;
                }).catch(function (error) {
                    request = null;
                    console.error('Page cache form key request failed', error);
                    throw error;
                });
                return request;
            }
            document.addEventListener('focusin', function (event) {
                var form = event.target && event.target.closest ? event.target.closest('form') : null;
                if (form && form.method && form.method.toLowerCase() === 'post') {
                    load().catch(function () {});
                }
            }, true);
            document.addEventListener('click', function (event) {
                var target = event.target;
                var control = target && target.closest
                    ? target.closest('button, input[type="submit"], input[type="image"]')
                    : null;
                var form = control && control.form ? control.form : null;
                if (!control || !form || !needsToken()) {
                    return;
                }
                event.preventDefault();
                event.stopImmediatePropagation();
                if (control.getAttribute('data-page-cache-retry') === '1') {
                    control.removeAttribute('data-page-cache-retry');
                    return;
                }
                control.setAttribute('data-page-cache-retry', '1');
                load().then(function () {
                    control.removeAttribute('data-page-cache-retry');
                    if (!needsToken()) {
                        control.click();
                    }
                }).catch(function () {
                    control.removeAttribute('data-page-cache-retry');
                });
            }, true);
            document.addEventListener('submit', function (event) {
                var form = event.target;
                if (!needsToken() || !form || !form.method || form.method.toLowerCase() !== 'post') {
                    return;
                }
                event.preventDefault();
                if (submitting) {
                    return;
                }
                submitting = true;
                load().then(function () {
                    submitting = false;
                    if (needsToken()) {
                        return;
                    }
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                }).catch(function () {
                    submitting = false;
                });
            }, true);
        })();
        JS;
    }

    private function getClientScript(): string
    {
        return <<<'JS'
        (function () {
            'use strict';
            function fromHex(hex) {
                var value = '';
                for (var i = 0; i + 1 < hex.length; i += 2) {
                    value += String.fromCharCode(parseInt(hex.substr(i, 2), 16));
                }
                return value;
            }
            function findPlaceholders(root) {
                var walker = document.createTreeWalker(root, NodeFilter.SHOW_COMMENT);
                var found = [];
                while (walker.nextNode()) {
                    var node = walker.currentNode;
                    var value = node.nodeValue || '';
                    if (value.indexOf('page-cache-dynamic:') !== 0) {
                        continue;
                    }
                    var parts = value.split(':');
                    if (parts.length !== 3) {
                        continue;
                    }
                    var token = fromHex(parts[1]);
                    var name = fromHex(parts[2]);
                    if (token && name) {
                        found.push({node: node, token: token, name: name});
                    }
                }
                return found;
            }
            var placeholders = findPlaceholders(document.body || document.documentElement);
            var hasFormKey = document.documentElement.innerHTML.indexOf('{{PAGE_CACHE_FORM_KEY}}') !== -1;
            var hasSid = document.documentElement.innerHTML.indexOf('{{PAGE_CACHE_SID}}') !== -1;
            if (!placeholders.length && !hasFormKey && !hasSid) {
                return;
            }
            var tokens = [];
            placeholders.forEach(function (placeholder) {
                if (tokens.indexOf(placeholder.token) === -1) {
                    tokens.push(placeholder.token);
                }
            });
            var ready = false;
            function guard(event) {
                if (!ready) {
                    event.preventDefault();
                }
            }
            document.addEventListener('submit', guard, true);
            function replaceValue(root, token, value) {
                if (!value) {
                    return;
                }
                var elements = root.querySelectorAll('*');
                for (var i = 0; i < elements.length; i++) {
                    var attributes = elements[i].attributes;
                    for (var j = 0; j < attributes.length; j++) {
                        if (attributes[j].value.indexOf(token) !== -1) {
                            attributes[j].value = attributes[j].value.split(token).join(value);
                        }
                    }
                }
                var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
                var nodes = [];
                while (walker.nextNode()) {
                    nodes.push(walker.currentNode);
                }
                nodes.forEach(function (node) {
                    if (node.nodeValue.indexOf(token) !== -1) {
                        node.nodeValue = node.nodeValue.split(token).join(value);
                    }
                });
            }
            var headers = {'X-Maho-Page-Cache': 'dynamic'};
            if (tokens.length) {
                headers['X-Maho-Page-Cache-Blocks'] = tokens.join(',');
            }
            mahoFetch(window.location.href, {headers: headers, loaderArea: false})
                .then(function (data) {
                    placeholders.forEach(function (placeholder) {
                        var html = data.blocks && data.blocks[placeholder.name]
                            ? data.blocks[placeholder.name]
                            : '';
                        var template = document.createElement('template');
                        template.innerHTML = html;
                        if (placeholder.node.parentNode) {
                            placeholder.node.parentNode.replaceChild(template.content, placeholder.node);
                        }
                    });
                    if (data.form_key) {
                        replaceValue(document, '{{PAGE_CACHE_FORM_KEY}}', data.form_key);
                        if (typeof window.FORM_KEY !== 'undefined') {
                            window.FORM_KEY = data.form_key;
                        }
                        if (window.minicart) {
                            window.minicart.formKey = data.form_key;
                        }
                    }
                    if (data.sid) {
                        replaceValue(document, '{{PAGE_CACHE_SID}}', data.sid);
                    }
                })
                .catch(function (error) {
                    console.error('Page cache dynamic block request failed', error);
                })
                .finally(function () {
                    ready = true;
                    document.removeEventListener('submit', guard, true);
                });
        })();
        JS;
    }

    /**
     * @param list<string> $blocks
     */
    private function getResponseCacheKey(Enterprise_PageCache_Model_Context $context, array $blocks): string
    {
        $blocks = array_values(array_unique($blocks));
        sort($blocks);
        $versions = Mage::getSingleton('page_cache/htmlCache')->getVersions($context);

        return 'PC_DYNAMIC_' . hash(
            'sha256',
            implode(',', $blocks)
            . '|' . $context->getUrl()
            . '|' . $context->getHash()
            . '|' . $this->getCustomerGroupId($context)
            . '|' . $context->getStoreId()
            . '|' . $versions['url']
            . '|' . $versions['global'],
        );
    }

    private function getCustomerGroupId(Enterprise_PageCache_Model_Context $context): int
    {
        try {
            $groupId = (int) Mage::getSingleton('customer/session')->getCustomerGroupId();
        } catch (\Throwable) {
            $groupId = 0;
        }
        return $groupId > 0 ? $groupId : $context->getCustomerGroupId();
    }

    private function hasMeta(Enterprise_PageCache_Model_Context $context): bool
    {
        $meta = Mage::app()->getCache()->load(
            Mage::getSingleton('page_cache/key')->getMetaKey($context->getUrlHash()),
        );
        return is_array($meta) && isset($meta['version']);
    }

    private function helper(): Enterprise_PageCache_Helper_Data
    {
        /** @var Enterprise_PageCache_Helper_Data $helper */
        $helper = Mage::helper('page_cache');
        return $helper;
    }
}
