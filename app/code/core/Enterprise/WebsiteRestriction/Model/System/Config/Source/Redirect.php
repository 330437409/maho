<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_WebsiteRestriction
 */

declare(strict_types=1);

/**
 * System config source model for private sales redirect modes
 */
class Enterprise_WebsiteRestriction_Model_System_Config_Source_Redirect extends Maho\DataObject
{
    /**
     * @return list<array{value: int, label: string}>
     */
    public function toOptionArray(): array
    {
        return [
            [
                'value' => Enterprise_WebsiteRestriction_Model_Mode::HTTP_302_LOGIN,
                'label' => Mage::helper('enterprise_websiterestriction')->__('To login form (302 Found)'),
            ],
            [
                'value' => Enterprise_WebsiteRestriction_Model_Mode::HTTP_302_LANDING,
                'label' => Mage::helper('enterprise_websiterestriction')->__('To landing page (302 Found)'),
            ],
        ];
    }
}
