<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist search strategy interface
 */
interface Enterprise_Wishlist_Model_Search_Strategy_Interface
{
    /**
     * Set search fields required by search strategy
     *
     * @param array<string, mixed> $params
     */
    public function setSearchParams(array $params): void;

    /**
     * Filter given wishlist collection
     */
    public function filterCollection(Mage_Wishlist_Model_Resource_Wishlist_Collection $collection): Mage_Wishlist_Model_Resource_Wishlist_Collection;
}
