<?php

/**
 * Store switcher block for hierarchy scopes.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Adminhtml_Scope_Switcher extends Mage_Adminhtml_Block_System_Config_Switcher
{
    /**
     * @var array<string, array{label?: ?string, url?: string, selected?: bool, style?: string, is_group?: bool, is_close?: bool}>|null
     */
    protected ?array $_options = null;

    /**
     * @return array<string, array{label?: ?string, url?: string, selected?: bool, style?: string, is_group?: bool, is_close?: bool}>
     */
    #[\Override]
    public function getStoreSelectOptions(): array
    {
        if ($this->_options === null) {
            $this->_options = parent::getStoreSelectOptions();
            $this->_options['default']['label'] = Mage::helper('enterprise_cms')->__('All Store Views');
        }

        return $this->_options;
    }

    public function getDefaultValue(): string
    {
        foreach ($this->getStoreSelectOptions() as $value => $option) {
            if (array_key_exists('selected', $option) && $option['selected']) {
                return (string) $value;
            }
        }

        return '';
    }
}
