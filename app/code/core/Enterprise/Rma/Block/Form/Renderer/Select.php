<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item form renderer block for select
 */
class Enterprise_Rma_Block_Form_Renderer_Select extends Enterprise_Rma_Block_Form_Renderer_Abstract
{
    /**
     * Return array of select options
     *
     * @return list<array{label: string, value: int|string|list<array{value: int|string, label: string}>, ...<string, string|int|float|bool|null>}>
     */
    public function getOptions(): array
    {
        return $this->getAttributeObject()->getSource()->getAllOptions();
    }

    /**
     * Prepare rma item attribute
     */
    public function getAttribute(string $code): Enterprise_Rma_Model_Item_Attribute|false
    {
        $itemModel = Mage::getModel('enterprise_rma/item');
        if (!$itemModel instanceof Enterprise_Rma_Model_Item) {
            return false;
        }

        $itemForm = Mage::getModel('enterprise_rma/item_form');
        if (!$itemForm instanceof Enterprise_Rma_Model_Item_Form) {
            return false;
        }
        $store = $this->getData('store');
        $itemForm->setFormCode('default')
            ->setStore($store instanceof Mage_Core_Model_Store ? $store : Mage::app()->getStore())
            ->setEntity($itemModel);

        $attribute = $itemForm->getAttribute($code);
        if ($attribute instanceof Enterprise_Rma_Model_Item_Attribute && $attribute->getIsVisible()) {
            return $attribute;
        }
        return false;
    }
}
