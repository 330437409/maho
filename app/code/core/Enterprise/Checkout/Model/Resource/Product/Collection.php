<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Product collection resource that joins the price table using a left join
 */
class Enterprise_Checkout_Model_Resource_Product_Collection extends Mage_Catalog_Model_Resource_Product_Collection
{
    #[\Override]
    protected function _productLimitationJoinPrice(): static
    {
        return $this->_productLimitationPrice(true);
    }
}
