<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Customer registration form block
 */
class Enterprise_Invitation_Block_Customer_Form_Register extends Mage_Customer_Block_Form_Register
{
    #[\Override]
    public function getFormData(): ?Maho\DataObject
    {
        $data = $this->getData('form_data');
        if ($data === null) {
            $customerFormData = Mage::getSingleton('customer/session')->getCustomerFormData(true);
            $data = new Maho\DataObject($customerFormData);
            if (empty($customerFormData)) {
                $invitation = $this->getCustomerInvitation();
                if ($invitation->getId()) {
                    $data->setData('email', $invitation->getEmail());
                }
            }
            $this->setData('form_data', $data);
        }
        return $data instanceof Maho\DataObject ? $data : null;
    }

    #[\Override]
    public function getPostActionUrl(): string
    {
        return $this->getUrl('*/*/createpost', ['_current' => true]);
    }

    public function getCustomerInvitation(): Enterprise_Invitation_Model_Invitation
    {
        $invitation = Mage::registry('current_invitation');
        if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
            throw new Mage_Core_Exception(Mage::helper('enterprise_invitation')->__('Invitation not found.'));
        }
        return $invitation;
    }
}
