<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_AdminGws
 */

declare(strict_types=1);

/**
 * Admin GWS helper
 */
class Enterprise_AdminGws_Helper_Data extends Mage_Core_Helper_Abstract
{
    /**
     * Transform comma-separated ids string into array
     *
     * @return array<int|string, mixed>
     */
    public function explodeIds(mixed $ids, string $separator = ','): array
    {
        if (empty($ids) && $ids !== 0 && $ids !== '0') {
            return [];
        }
        if (!is_array($ids)) {
            return explode($separator, (string) $ids);
        }
        return $ids;
    }
}
