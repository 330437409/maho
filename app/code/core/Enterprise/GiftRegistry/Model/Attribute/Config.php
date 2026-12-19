<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry custom attribute config model
 */
class Enterprise_GiftRegistry_Model_Attribute_Config extends Mage_Core_Model_Abstract
{
    protected ?Maho\Simplexml\Config $_config = null;

    /**
     * @var array<string, array<string, mixed>>|null
     */
    protected ?array $_staticTypes = null;

    /**
     * Paths to attribute groups and types nodes
     */
    public const string XML_ATTRIBUTE_GROUPS_PATH = 'prototype/attribute_groups';
    public const string XML_ATTRIBUTE_TYPES_PATH = 'prototype/attribute_types';

    /**
     * Load config from giftregistry.xml files and try to cache it
     */
    public function getXmlConfig(): Maho\Simplexml\Config
    {
        if ($this->_config === null) {
            $cachedXml = Mage::app()->loadCache('giftregistry_config');
            if (is_string($cachedXml) && $cachedXml !== '') {
                $xmlConfig = new Maho\Simplexml\Config($cachedXml);
            } else {
                $xmlConfig = new Maho\Simplexml\Config();
                $xmlConfig->loadString('<?xml version="1.0"?><prototype></prototype>');
                Mage::getConfig()->loadModulesConfiguration('giftregistry.xml', $xmlConfig);

                if (Mage::app()->useCache('config')) {
                    $xmlString = $xmlConfig->getXmlString();
                    if (is_string($xmlString)) {
                        Mage::app()->saveCache(
                            $xmlString,
                            'giftregistry_config',
                            [Mage_Core_Model_Config::CACHE_TAG],
                        );
                    }
                }
            }
            $this->_config = $xmlConfig;
        }
        return $this->_config;
    }

    /**
     * Return array of default options
     *
     * @return array<int, array{value: string, label: string}>
     */
    protected function _getDefaultOption(): array
    {
        return [[
            'value' => '',
            'label' => Mage::helper('enterprise_giftregistry')->__('-- Please select --'),
        ]];
    }

    /**
     * Return array of attribute types for using as options
     *
     * @return list<array<string, mixed>>
     */
    public function getAttributeTypesOptions(): array
    {
        return array_merge($this->_getDefaultOption(), [
            [
                'label' => Mage::helper('enterprise_giftregistry')->__('Custom Types'),
                'value' => $this->getAttributeCustomTypesOptions(),
            ],
            [
                'label' => Mage::helper('enterprise_giftregistry')->__('Static Types'),
                'value' => $this->getAttributeStaticTypesOptions(),
            ],
        ]);
    }

    /**
     * Return array of attribute groups for using as options
     *
     * @return list<array{value: string, label: string}>
     */
    public function getAttributeGroupsOptions(): array
    {
        $options = $this->_getDefaultOption();
        $groups = $this->getAttributeGroups();

        foreach ($groups as $code => $group) {
            if (!empty($group['visible'])) {
                $options[] = [
                    'value' => $code,
                    'label' => (string) ($group['label'] ?? $code),
                ];
            }
        }
        return $options;
    }

    /**
     * Return array of attribute groups
     *
     * @return array<string, array<string, mixed>>
     */
    public function getAttributeGroups(): array
    {
        $groups = $this->getXmlConfig()->getNode(self::XML_ATTRIBUTE_GROUPS_PATH);
        if ($groups instanceof Maho\Simplexml\Element) {
            $data = $groups->asCanonicalArray();
            return is_array($data) ? $data : [];
        }
        return [];
    }

    /**
     * Return array of static attribute types for using as options
     *
     * @return array<string, array<string, mixed>>
     */
    public function getStaticTypes(): array
    {
        if ($this->_staticTypes === null) {
            $staticTypes = [];
            foreach (['registry', 'registrant'] as $node) {
                $nodeValue = $this->getXmlConfig()->getNode('prototype/' . $node . '/attributes/static');
                if ($nodeValue instanceof Maho\Simplexml\Element) {
                    $data = $nodeValue->asCanonicalArray();
                    if (is_array($data)) {
                        $staticTypes = array_merge($staticTypes, $data);
                    }
                }
            }
            $this->_staticTypes = $staticTypes;
        }
        return $this->_staticTypes;
    }

    /**
     * Return array of codes of static attribute types
     *
     * @return list<string>
     */
    public function getStaticTypesCodes(): array
    {
        return array_map(strval(...), array_keys($this->getStaticTypes()));
    }

    /**
     * Check if attribute is in registrant group
     */
    public function isRegistrantAttribute(string $attribute): bool
    {
        return array_any($this->getStaticTypes(), fn($data, $code) => $attribute == $code && ($data['group'] ?? null) === 'registrant');
    }

    /**
     * Return code of static date attribute type
     */
    public function getStaticDateType(): ?string
    {
        foreach ($this->getStaticTypes() as $code => $type) {
            if (isset($type['type']) && $type['type'] === 'date') {
                return (string) $code;
            }
        }
        return null;
    }

    /**
     * Return code of static region attribute type
     */
    public function getStaticRegionType(): ?string
    {
        foreach ($this->getStaticTypes() as $code => $type) {
            if (isset($type['type']) && $type['type'] === 'region') {
                return (string) $code;
            }
        }
        return null;
    }

    /**
     * Return array of custom attribute types for using as options
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function getAttributeCustomTypesOptions(): array
    {
        $types = $this->getXmlConfig()->getNode(self::XML_ATTRIBUTE_TYPES_PATH);
        $options = [];
        if (!$types instanceof Maho\Simplexml\Element) {
            return $options;
        }

        $typesArray = $types->asCanonicalArray();
        if (!is_array($typesArray)) {
            return $options;
        }
        foreach ($typesArray as $code => $type) {
            if (!is_array($type)) {
                continue;
            }
            $options[] = [
                'value' => (string) $code,
                'label' => (string) ($type['label'] ?? $code),
            ];
        }
        return $options;
    }

    /**
     * Return array of static attribute types for using as options
     *
     * @return list<array{value: string, label: string}>
     */
    public function getAttributeStaticTypesOptions(): array
    {
        $options = [];
        foreach ($this->getStaticTypes() as $code => $type) {
            if (empty($type['visible'])) {
                continue;
            }
            $valueParts = [(string) ($type['type'] ?? ''), (string) $code];
            if (!empty($type['group'])) {
                $valueParts[] = (string) $type['group'];
            }

            $options[] = [
                'value' => implode(':', $valueParts),
                'label' => (string) ($type['label'] ?? $code),
            ];
        }
        return $options;
    }
}
