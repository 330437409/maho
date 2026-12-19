<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog event backend config cache model
 */
class Enterprise_CatalogEvent_Model_Adminhtml_System_Config_Backend_Cache extends Mage_Adminhtml_Model_System_Config_Backend_Cache
{
    /**
     * Cache tags to clean
     *
     * @var list<string>
     */
    #[\Override]
    protected array $_cacheTags = [
        Mage_Adminhtml_Block_Page_Menu::CACHE_TAGS,
    ];
}
