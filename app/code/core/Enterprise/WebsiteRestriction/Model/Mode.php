<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_WebsiteRestriction
 */

declare(strict_types=1);

/**
 * Restriction modes dictionary
 */
class Enterprise_WebsiteRestriction_Model_Mode
{
    public const int ALLOW_NONE = 0;
    public const int ALLOW_LOGIN = 1;
    public const int ALLOW_REGISTER = 2;

    public const int HTTP_200 = 0;
    public const int HTTP_503 = 1;
    public const int HTTP_302_LOGIN = 0;
    public const int HTTP_302_LANDING = 1;
}
