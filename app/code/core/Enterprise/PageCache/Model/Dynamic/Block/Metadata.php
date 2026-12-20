<?php

/**
 * Declarative and per-block metadata for dynamic page cache blocks.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PageCache
 */

declare(strict_types=1);

class Enterprise_PageCache_Model_Dynamic_Block_Metadata
{
    private const array CONFIG_FIELDS = [
        'type',
        'name',
        'dynamic',
        'server_side',
        'cacheable',
        'reuse',
        'ttl',
        'key',
        'key_fields',
        'tags',
    ];

    /**
     * @var list<array<string, mixed>>|null
     */
    private ?array $_config = null;

    /**
     * Optional metadata list, used by tests or programmatic registrations.
     *
     * @param array<int|string, mixed>|null $config
     */
    public function __construct(?array $config = null)
    {
        if ($config !== null) {
            $this->_config = $this->normalizeConfig($config);
        }
    }

    /**
     * Resolve effective metadata for a block.
     *
     * Per-block data attributes override declarative configuration. A block
     * listed in global/page_cache/dynamic_blocks is dynamic by default unless
     * it, or the block itself, explicitly turns that off.
     *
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
    public function get(Mage_Core_Block_Abstract $block): array
    {
        $blockType = $block->getData('type');
        $type = is_scalar($blockType) || $blockType instanceof \Stringable ? trim((string) $blockType) : '';
        $name = (string) $block->getNameInLayout();
        $config = $this->findConfig($type, $name);
        $declared = $config !== [];

        $dynamic = $this->boolValue(
            $block,
            'page_cache_dynamic',
            $declared && $this->flag($config['dynamic'] ?? true),
        );
        $serverSide = $this->boolValue(
            $block,
            'page_cache_dynamic_server',
            $declared && $this->flag($config['server_side'] ?? false),
        );
        $cacheable = $this->boolValue(
            $block,
            'page_cache_dynamic_cacheable',
            $declared && $this->flag($config['cacheable'] ?? false),
        );
        $reuse = $this->boolValue(
            $block,
            'page_cache_dynamic_reuse',
            $declared && $this->flag($config['reuse'] ?? false),
        );

        $ttl = $block->hasData('page_cache_dynamic_ttl')
            ? max(0, (int) $block->getData('page_cache_dynamic_ttl'))
            : max(0, (int) ($config['ttl'] ?? 0));

        $key = '';
        $blockKey = $block->getData('page_cache_dynamic_key');
        if (is_scalar($blockKey) || $blockKey instanceof \Stringable) {
            $key = trim((string) $blockKey);
        } elseif (isset($config['key_fields']) && is_string($config['key_fields'])
            && trim($config['key_fields']) !== ''
        ) {
            $parts = [];
            foreach (preg_split('/[\s,]+/', trim($config['key_fields']), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $field) {
                $value = $block->getData($field);
                if (is_scalar($value) || $value === null) {
                    $parts[] = $field . '=' . (string) $value;
                }
            }
            $key = implode('|', $parts);
        } elseif (isset($config['key']) && (is_scalar($config['key']) || $config['key'] instanceof \Stringable)) {
            $key = trim((string) $config['key']);
        }

        if ($key === '' && $reuse) {
            $cacheKey = $block->getCacheKey();
            $key = is_string($cacheKey) && $cacheKey !== '' ? 'auto:' . $cacheKey : 'name:' . $name;
        }

        $tags = [];
        $blockTags = $block->getData('page_cache_dynamic_tags');
        if (is_string($blockTags)) {
            $blockTags = preg_split('/[\s,]+/', $blockTags, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        if (is_array($blockTags)) {
            foreach ($blockTags as $tag) {
                if (is_scalar($tag) && trim((string) $tag) !== '') {
                    $tags[] = trim((string) $tag);
                }
            }
        }
        $configTags = $config['tags'] ?? [];
        if (is_string($configTags)) {
            $configTags = preg_split('/[\s,]+/', $configTags, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        if (is_array($configTags)) {
            foreach ($configTags as $tag) {
                if (is_scalar($tag) && trim((string) $tag) !== '') {
                    $tags[] = trim((string) $tag);
                }
            }
        }

        return [
            'type' => $type,
            'name' => $name,
            'dynamic' => $dynamic,
            'server_side' => $serverSide,
            'cacheable' => $cacheable,
            'reuse' => $reuse,
            'ttl' => $ttl,
            'key' => substr($key, 0, 255),
            'tags' => array_values(array_unique($tags)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function findConfig(string $type, string $name): array
    {
        $base = [];
        $specific = [];
        foreach ($this->getConfig() as $entry) {
            $entryType = trim((string) ($entry['type'] ?? ''));
            $entryName = trim((string) ($entry['name'] ?? ''));
            if ($entryType !== '' && $entryType !== $type) {
                continue;
            }
            if ($entryName === '') {
                if ($entryType !== '') {
                    $base = $entry;
                }
                continue;
            }
            if ($entryName === $name) {
                $specific = $entry;
            }
        }
        return array_merge($base, $specific);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getConfig(): array
    {
        if ($this->_config !== null) {
            return $this->_config;
        }
        $this->_config = [];
        $node = Mage::getConfig()->getNode('global/page_cache/dynamic_blocks');
        if (!$node) {
            return $this->_config;
        }
        $entries = [];
        foreach ($node->children() as $entryNode) {
            $entry = [];
            foreach (self::CONFIG_FIELDS as $field) {
                if (isset($entryNode->{$field})) {
                    $entry[$field] = trim((string) $entryNode->{$field});
                }
            }
            if ($entry !== []) {
                $entries[] = $entry;
            }
        }
        $this->_config = $this->normalizeConfig($entries);
        return $this->_config;
    }

    /**
     * @param array<int|string, mixed> $config
     * @return list<array<string, mixed>>
     */
    private function normalizeConfig(array $config): array
    {
        if ($config === []) {
            return [];
        }
        if (array_key_exists('type', $config) || array_key_exists('name', $config)) {
            return [$config];
        }
        $result = [];
        foreach ($config as $entry) {
            if (is_array($entry)) {
                $result[] = $entry;
            }
        }
        return $result;
    }

    private function boolValue(Mage_Core_Block_Abstract $block, string $key, bool $default): bool
    {
        if (!$block->hasData($key)) {
            return $default;
        }
        return $this->flag($block->getData($key));
    }

    private function flag(mixed $value): bool
    {
        if (is_string($value)) {
            return !in_array(strtolower(trim($value)), ['', '0', 'false', 'no', 'off'], true);
        }
        return (bool) $value;
    }
}
