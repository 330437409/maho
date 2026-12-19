<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Enable Order by SKU in 'My Account' options source
 */
class Enterprise_Checkout_Model_Cart_Sku_Source_Settings
{
    public const int NO_VALUE = 0;
    public const int YES_VALUE = 1;
    public const int YES_SPECIFIED_GROUPS_VALUE = 2;

    /**
     * @return array<int, array{label: string, value: int}>
     */
    public function toOptionArray(): array
    {
        $helper = Mage::helper('enterprise_checkout');

        return [
            [
                'label' => $helper->__('Yes, for Specified Customer Groups'),
                'value' => self::YES_SPECIFIED_GROUPS_VALUE,
            ],
            [
                'label' => $helper->__('Yes, for Everyone'),
                'value' => self::YES_VALUE,
            ],
            [
                'label' => $helper->__('No'),
                'value' => self::NO_VALUE,
            ],
        ];
    }
}
