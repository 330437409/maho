<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_WebsiteRestriction
 */

declare(strict_types=1);

/**
 * System config source model for stub page HTTP statuses
 */
class Enterprise_WebsiteRestriction_Model_System_Config_Source_Http extends Maho\DataObject
{
    /**
     * @return list<array{value: int, label: string}>
     */
    public function toOptionArray(): array
    {
        return [
            [
                'value' => Enterprise_WebsiteRestriction_Model_Mode::HTTP_503,
                'label' => Mage::helper('enterprise_websiterestriction')->__('503 Service Unavailable'),
            ],
            [
                'value' => Enterprise_WebsiteRestriction_Model_Mode::HTTP_200,
                'label' => Mage::helper('enterprise_websiterestriction')->__('200 OK'),
            ],
        ];
    }
}
