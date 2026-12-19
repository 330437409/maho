<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PricePermissions
 */

declare(strict_types=1);

/**
 * Default Product Price field renderer
 */
class Enterprise_PricePermissions_Block_Adminhtml_Catalog_Product_Price_Default extends Mage_Adminhtml_Block_System_Config_Form_Field
{
    /**
     * Render Default Product Price field as disabled if user does not have enough permissions
     */
    #[\Override]
    protected function _getElementHtml(\Maho\Data\Form\Element\AbstractElement $element): string
    {
        if (!Mage::helper('enterprise_pricepermissions')->getCanAdminEditProductPrice()) {
            $element->setReadonly(true, true);
        }
        return parent::_getElementHtml($element);
    }
}
