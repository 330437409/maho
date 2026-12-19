<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PricePermissions
 */

declare(strict_types=1);

/**
 * Catalog Default Product Price Backend Model
 */
class Enterprise_PricePermissions_Model_System_Config_Backend_Catalog_Product_Price_Default extends Mage_Core_Model_Config_Data
{
    /**
     * Check permission to edit product prices before the value is saved
     */
    #[\Override]
    protected function _beforeSave(): static
    {
        parent::_beforeSave();
        $defaultProductPriceValue = (float) $this->getValue();
        if (!Mage::helper('enterprise_pricepermissions')->getCanAdminEditProductPrice()
            || $defaultProductPriceValue < 0
        ) {
            $defaultProductPriceValue = (float) $this->getOldValue();
        }
        $this->setValue((string) $defaultProductPriceValue);
        return $this;
    }

    /**
     * Check permission to read product prices before the value is shown to user
     */
    #[\Override]
    protected function _afterLoad(): static
    {
        parent::_afterLoad();
        if (!Mage::helper('enterprise_pricepermissions')->getCanAdminReadProductPrice()) {
            $this->setValue(null);
        }
        return $this;
    }
}
