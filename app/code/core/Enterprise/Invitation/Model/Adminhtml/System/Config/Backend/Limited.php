<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Backend model for max_invitation_amount_per_send
 */
class Enterprise_Invitation_Model_Adminhtml_System_Config_Backend_Limited extends Mage_Core_Model_Config_Data
{
    #[\Override]
    protected function _beforeSave(): static
    {
        parent::_beforeSave();

        if ((int) $this->getValue() <= 0) {
            $parameter = Mage::helper('enterprise_invitation')->__('Max Invitations Allowed to be Sent at One Time');
            $value = (int) $this->getOldValue();
            if ($value < 1) {
                $value = 1;
            }
            $this->setValue($value);
            Mage::getSingleton('adminhtml/session')->addNotice(
                Mage::helper('enterprise_invitation')->__(
                    'Invalid value used for "%s" parameter. Previous value saved.',
                    $parameter,
                ),
            );
        }
        return $this;
    }
}
