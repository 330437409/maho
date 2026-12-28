<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Product owner attribute source: admin users.
 */
class Enterprise_AdminGws_Model_Source_Adminuser extends Mage_Eav_Model_Entity_Attribute_Source_Abstract
{
    /**
     * @var array<int, list<array{value: int, label: string}>>
     */
    private array $_ownerOptions = [];

    /**
     * @return list<array{value: int, label: string}>
     */
    #[\Override]
    public function getAllOptions(bool $withEmpty = true, bool $defaultValues = false): array
    {
        $key = $withEmpty ? 1 : 0;
        if (!isset($this->_ownerOptions[$key])) {
            $options = [];
            if ($withEmpty) {
                $options[] = [
                    'value' => 0,
                    'label' => (string) Mage::helper('enterprise_admingws')->__('- Not Specified -'),
                ];
            }
            $helper = Mage::helper('enterprise_admingws');
            $names = $helper instanceof Enterprise_AdminGws_Helper_Data ? $helper->getAdminUserNames() : [];
            foreach ($names as $userId => $name) {
                $options[] = [
                    'value' => (int) $userId,
                    'label' => (string) $name,
                ];
            }
            $this->_ownerOptions[$key] = $options;
        }
        return $this->_ownerOptions[$key];
    }

    /**
     * @return array<int, string>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->getAllOptions(false) as $option) {
            if (is_int($option['value'])) {
                $options[$option['value']] = (string) $option['label'];
            }
        }
        return $options;
    }
}
