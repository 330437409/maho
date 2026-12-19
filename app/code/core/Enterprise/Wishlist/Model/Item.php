<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Enterprise wishlist item
 */
class Enterprise_Wishlist_Model_Item extends Mage_Wishlist_Model_Item
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_wishlist/item');
    }
}
