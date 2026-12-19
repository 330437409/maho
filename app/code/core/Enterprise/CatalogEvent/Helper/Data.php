<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Event data helper
 */
class Enterprise_CatalogEvent_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const string XML_PATH_ENABLED = 'catalog/enterprise_catalogevent/enabled';

    /**
     * Retrieve event image url
     */
    public function getEventImageUrl(Enterprise_CatalogEvent_Model_Event $event): string|false
    {
        if ($event->getData('image')) {
            return $event->getImageUrl();
        }

        return false;
    }

    /**
     * Retrieve configuration value for enabled of catalog event
     */
    public function isEnabled(): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ENABLED);
    }
}
