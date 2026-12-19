<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Items Attributes Edit JavaScript Block
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Item_Attribute_Edit_Js extends Mage_Adminhtml_Block_Template
{
    /**
     * Retrieve allowed Input Validate Filters in JSON format
     */
    public function getValidateFiltersJson(): string
    {
        return Mage::helper('core')->jsonEncode(Mage::helper('enterprise_rma/eav')->getAttributeValidateFilters());
    }

    /**
     * Retrieve allowed Input Filter Types in JSON format
     */
    public function getFilteTypesJson(): string
    {
        return Mage::helper('core')->jsonEncode(Mage::helper('enterprise_rma/eav')->getAttributeFilterTypes());
    }

    /**
     * Returns array of input types with type properties
     *
     * @return array<string, array<string, mixed>>
     */
    public function getAttributeInputTypes(): array
    {
        return Mage::helper('enterprise_rma/eav')->getAttributeInputTypes();
    }
}
