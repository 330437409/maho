<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_WebsiteRestriction
 */

declare(strict_types=1);

/**
 * Cleanup cache when restriction configuration changes
 */
class Enterprise_WebsiteRestriction_Model_System_Config_Backend_Active extends Mage_Core_Model_Config_Data
{
    #[\Override]
    protected function _afterSave(): static
    {
        if ($this->isValueChanged()) {
            Mage::app()->cleanCache([
                Mage_Core_Model_Store::CACHE_TAG,
                Mage_Cms_Model_Block::CACHE_TAG,
            ]);
        }
        return parent::_afterSave();
    }
}
