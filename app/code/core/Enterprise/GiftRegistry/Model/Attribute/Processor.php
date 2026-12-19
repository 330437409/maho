<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry custom attribute processor model
 */
class Enterprise_GiftRegistry_Model_Attribute_Processor extends Mage_Core_Model_Abstract
{
    public const string XML_PROTOTYPE_NODE = 'prototype';
    public const string XML_REGISTRY_NODE = 'registry';
    public const string XML_REGISTRANT_NODE = 'registrant';

    /**
     * Convert attributes data to xml
     *
     * @throws Mage_Core_Exception
     */
    public function processData(Enterprise_GiftRegistry_Model_Type $type): ?string
    {
        $data = $type->getAttributes();
        if (!$data) {
            return null;
        }

        $xmlObj = new Maho\Simplexml\Element('<config></config>');
        $typeXml = $xmlObj->addChild(self::XML_PROTOTYPE_NODE);
        if (is_array($data)) {
            $groups = [];
            /** @var Enterprise_GiftRegistry_Model_Attribute_Config $config */
            $config = Mage::getSingleton('enterprise_giftregistry/attribute_config');
            $attributeGroups = $config->getAttributeGroups();
            $helper = Mage::helper('enterprise_giftregistry');
            foreach ($data as $attributes) {
                if (!is_array($attributes)) {
                    continue;
                }
                foreach ($attributes as $attribute) {
                    if (!is_array($attribute)) {
                        continue;
                    }
                    if (isset($attribute['options']) && is_array($attribute['options'])) {
                        foreach ($attribute['options'] as $option) {
                            if (!is_array($option) || !isset($option['code'])
                                || !$helper->validateAttributeCode((string) $option['code'])
                            ) {
                                Mage::throwException($helper->__('Failed to save gift registry.'));
                            }
                        }
                    }
                    $attributeCode = (string) ($attribute['code'] ?? '');
                    $attributeGroup = (string) ($attribute['group'] ?? '');
                    if (array_key_exists($attributeGroup, $attributeGroups)
                        && $helper->validateAttributeCode($attributeCode)
                    ) {
                        $group = $attributeGroup === self::XML_REGISTRANT_NODE
                            ? self::XML_REGISTRANT_NODE
                            : self::XML_REGISTRY_NODE;
                        $attribute['code'] = $attributeCode;
                        $groups[$group][$attributeCode] = $attribute;
                    } else {
                        Mage::throwException($helper->__('Failed to save gift registry.'));
                    }
                }
            }
            foreach ($groups as $group => $attributes) {
                $this->processDataType($typeXml, $group, $attributes);
            }
        }
        return $xmlObj->asNiceXml();
    }

    /**
     * Process attribute types as xml
     *
     * @param array<string, array<string, mixed>> $attributes
     */
    public function processDataType(Maho\Simplexml\Element $typeXml, string $group, array $attributes): void
    {
        $groupXml = $typeXml->addChild($group);

        foreach ($attributes as $attribute) {
            if (!empty($attribute['is_deleted'])) {
                continue;
            }
            $attributeXml = $groupXml->addChild((string) $attribute['code']);
            $attributeXml->addChild('label', (string) ($attribute['label'] ?? ''));
            if (isset($attribute['group'])) {
                $attributeXml->addChild('group', (string) $attribute['group']);
            }
            $attributeXml->addChild('type', (string) ($attribute['type'] ?? ''));
            $attributeXml->addChild('sort_order', (string) ($attribute['sort_order'] ?? ''));

            switch ($attribute['type'] ?? '') {
                case 'select':
                    $this->addSelectOptions($attribute, $attributeXml);
                    break;
                case 'date':
                    $this->addDateOptions($attribute, $attributeXml);
                    break;
                case 'country':
                    $this->addCountryOptions($attribute, $attributeXml);
                    break;
            }
            $this->addFrontendParams($attribute, $attributeXml);
        }
    }

    /**
     * Add select type options to attribute node
     *
     * @param array<string, mixed> $attribute
     */
    public function addSelectOptions(array $attribute, Maho\Simplexml\Element $itemXml): void
    {
        if (isset($attribute['options']) && is_array($attribute['options'])) {
            $optionXml = $itemXml->addChild('options');
            foreach ($attribute['options'] as $option) {
                if (!is_array($option) || !empty($option['is_deleted'])) {
                    continue;
                }
                $optionXml->addChild((string) $option['code'], (string) ($option['label'] ?? ''));
            }
            if (isset($attribute['default']) && is_array($attribute['options'])
                && isset($attribute['options'][$attribute['default']]['code'])
            ) {
                $itemXml->addChild('default', (string) $attribute['options'][$attribute['default']]['code']);
            }
        }
    }

    /**
     * Add date type options to attribute node
     *
     * @param array<string, mixed> $attribute
     */
    public function addDateOptions(array $attribute, Maho\Simplexml\Element $itemXml): void
    {
        $dateFormat = isset($attribute['date_format']) ? (string) $attribute['date_format'] : '';
        $itemXml->addChild('date_format', $dateFormat);
    }

    /**
     * Add region type options to attribute node
     *
     * @param array<string, mixed> $attribute
     */
    public function addCountryOptions(array $attribute, Maho\Simplexml\Element $itemXml): void
    {
        $regionCountry = isset($attribute['show_region']) ? (string) $attribute['show_region'] : '';
        $itemXml->addChild('show_region', $regionCountry);
    }

    /**
     * Add frontend params to attribute node
     *
     * @param array<string, mixed> $attribute
     */
    public function addFrontendParams(array $attribute, Maho\Simplexml\Element $itemXml): void
    {
        if (isset($attribute['frontend']) && is_array($attribute['frontend'])) {
            $paramXml = $itemXml->addChild('frontend');
            foreach ($attribute['frontend'] as $param => $value) {
                if (is_scalar($value)) {
                    $paramXml->addChild((string) $param, (string) $value);
                }
            }
        }
    }

    /**
     * Convert attributes xml to array
     *
     * @return array<string, mixed>
     */
    public function processXml(string $xmlString = ''): array
    {
        if ($xmlString) {
            $xmlObj = new Maho\Simplexml\Element($xmlString);
            $attributes = $xmlObj->asArray();
            if (is_array($attributes) && isset($attributes[self::XML_PROTOTYPE_NODE])) {
                $prototype = $attributes[self::XML_PROTOTYPE_NODE];
                return is_array($prototype) ? $prototype : [];
            }
        }
        return [];
    }
}
