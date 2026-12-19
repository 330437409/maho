<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner configuration/source model
 */
class Enterprise_Banner_Model_Config extends Maho\DataObject
{
    /**
     * @return array<string, string>
     */
    public function getTypes(bool $sorted = true, bool $withEmpty = false): array
    {
        $result = [];
        $typesNode = Mage::getConfig()->getNode('global/enterprise/banner/types');
        if ($typesNode) {
            foreach ($typesNode->asCanonicalArray() as $type => $label) {
                $result[(string) $type] = Mage::helper('enterprise_banner')->__((string) $label);
            }
        }
        if ($sorted) {
            asort($result);
        }
        if ($withEmpty) {
            return array_merge(['' => Mage::helper('enterprise_banner')->__('-- None --')], $result);
        }
        return $result;
    }

    /**
     * @return list<array{value: string, label: string}>|array<string, string>
     */
    public function toOptionArray(bool $simplified = false, bool $withEmpty = true): array
    {
        $types = $this->getTypes(true, $withEmpty);
        if ($simplified) {
            return $types;
        }
        $result = [];
        foreach ($types as $key => $label) {
            $result[] = ['value' => (string) $key, 'label' => $label];
        }
        return $result;
    }

    /**
     * @param string|array<int, string>|null $types
     * @return list<string>
     */
    public function explodeTypes(string|array|null $types): array
    {
        if (is_string($types)) {
            $types = explode(',', $types);
        }
        if (!is_array($types)) {
            return [];
        }
        $availableTypes = $this->getTypes(false);
        $result = [];
        foreach ($types as $type) {
            if ($type !== '' && isset($availableTypes[$type])) {
                $result[] = (string) $type;
            }
        }
        return $result;
    }
}
