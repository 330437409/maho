<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_WebsiteRestriction
 */

declare(strict_types=1);

/**
 * WebsiteRestriction helper for translations and config paths
 */
class Enterprise_WebsiteRestriction_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const string XML_PATH_RESTRICTION_ENABLED = 'general/restriction/is_active';
    public const string XML_PATH_RESTRICTION_MODE = 'general/restriction/mode';
    public const string XML_PATH_RESTRICTION_LANDING_PAGE = 'general/restriction/cms_page';
    public const string XML_PATH_RESTRICTION_HTTP_STATUS = 'general/restriction/http_status';
    public const string XML_PATH_RESTRICTION_HTTP_REDIRECT = 'general/restriction/http_redirect';
    public const string XML_NODE_RESTRICTION_ALLOWED_GENERIC = 'frontend/enterprise/websiterestriction/full_action_names/generic';
    public const string XML_NODE_RESTRICTION_ALLOWED_REGISTER = 'frontend/enterprise/websiterestriction/full_action_names/register';

    public function getIsRestrictionEnabled(Mage_Core_Model_Store|string|int|null $store = null): bool
    {
        return (bool) (int) Mage::getStoreConfig(self::XML_PATH_RESTRICTION_ENABLED, $store);
    }
}
