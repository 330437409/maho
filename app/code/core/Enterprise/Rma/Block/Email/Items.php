<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA email items block
 */
class Enterprise_Rma_Block_Email_Items extends Enterprise_Rma_Block_Form
{
    /**
     * Store-dependent string values of attributes
     *
     * @var array<int|string, mixed>|null
     */
    protected ?array $_attributeOptionValues = null;

    /**
     * Get string label of option-type item attributes
     */
    public function getOptionAttributeStringValue(mixed $attributeValue): string
    {
        $this->_attributeOptionValues ??= Mage::helper('enterprise_rma/eav')->getAttributeOptionStringValues();
        $key = is_scalar($attributeValue) ? (string) $attributeValue : '';
        $value = $this->_attributeOptionValues[$key] ?? '';
        return is_scalar($value) ? (string) $value : '';
    }
}
