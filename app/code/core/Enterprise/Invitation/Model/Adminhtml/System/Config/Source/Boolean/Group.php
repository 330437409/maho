<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation source for referred customer group system configuration
 */
class Enterprise_Invitation_Model_Adminhtml_System_Config_Source_Boolean_Group
{
    /**
     * @return list<array{value: int, label: string}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 1, 'label' => Mage::helper('enterprise_invitation')->__('Same as Inviter')],
            ['value' => 0, 'label' => Mage::helper('enterprise_invitation')->__('Default Customer Group from System Configuration')],
        ];
    }
}
