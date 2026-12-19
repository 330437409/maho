<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_WebsiteRestriction
 */

declare(strict_types=1);

/**
 * System config source model for restriction modes
 */
class Enterprise_WebsiteRestriction_Model_System_Config_Source_Modes extends Maho\DataObject
{
    /**
     * @return list<array{value: int, label: string}>
     */
    public function toOptionArray(): array
    {
        return [
            [
                'value' => Enterprise_WebsiteRestriction_Model_Mode::ALLOW_NONE,
                'label' => Mage::helper('enterprise_websiterestriction')->__('Website Closed'),
            ],
            [
                'value' => Enterprise_WebsiteRestriction_Model_Mode::ALLOW_LOGIN,
                'label' => Mage::helper('enterprise_websiterestriction')->__('Private Sales: Login Only'),
            ],
            [
                'value' => Enterprise_WebsiteRestriction_Model_Mode::ALLOW_REGISTER,
                'label' => Mage::helper('enterprise_websiterestriction')->__('Private Sales: Login and Register'),
            ],
        ];
    }
}
