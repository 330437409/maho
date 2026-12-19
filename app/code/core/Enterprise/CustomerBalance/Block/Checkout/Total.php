<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance total block for checkout
 */
class Enterprise_CustomerBalance_Block_Checkout_Total extends Mage_Checkout_Block_Total_Default
{
    #[\Override]
    protected ?string $_template = 'customerbalance/checkout/total.phtml';
}
