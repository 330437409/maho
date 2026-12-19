<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item attribute form renderer block for text
 */
class Enterprise_Rma_Block_Form_Renderer_Text extends Enterprise_Rma_Block_Form_Renderer_Abstract
{
    /**
     * Return filtered and escaped value
     */
    public function getEscapedValue(): string
    {
        $value = $this->getValue();
        return (string) $this->escapeHtml($this->_applyOutputFilter(is_scalar($value) ? (string) $value : ''));
    }

    /**
     * Return array of validate classes
     *
     * @return list<string>
     */
    #[\Override]
    protected function _getValidateClasses(bool $withRequired = true): array
    {
        $classes = parent::_getValidateClasses($withRequired);
        $rules = $this->getAttributeObject()->getValidateRules();
        if (!empty($rules['min_text_length'])) {
            $classes[] = 'validate-length';
            $classes[] = 'minimum-length-' . $rules['min_text_length'];
        }
        if (!empty($rules['max_text_length'])) {
            if (!in_array('validate-length', $classes, true)) {
                $classes[] = 'validate-length';
            }
            $classes[] = 'maximum-length-' . $rules['max_text_length'];
        }
        return $classes;
    }
}
