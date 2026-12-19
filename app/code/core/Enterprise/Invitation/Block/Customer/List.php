<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Customer invitation list block
 */
class Enterprise_Invitation_Block_Customer_List extends Mage_Customer_Block_Account_Dashboard
{
    public function getInvitationCollection(): Enterprise_Invitation_Model_Resource_Invitation_Collection
    {
        if (!$this->hasData('invitation_collection')) {
            $model = Mage::getModel('enterprise_invitation/invitation');
            if (!$model instanceof Enterprise_Invitation_Model_Invitation) {
                throw new Mage_Core_Exception('Invitation model is unavailable.');
            }
            $collection = $model->getCollection();
            if (!$collection instanceof Enterprise_Invitation_Model_Resource_Invitation_Collection) {
                throw new Mage_Core_Exception('Invitation collection is unavailable.');
            }
            $customerId = Mage::getSingleton('customer/session')->getCustomerId();
            $collection->addOrder('invitation_id', Maho\Data\Collection::SORT_ORDER_DESC)
                ->loadByCustomerId((int) $customerId);
            $this->setData('invitation_collection', $collection);
        }
        $collection = $this->getData('invitation_collection');
        if (!$collection instanceof Enterprise_Invitation_Model_Resource_Invitation_Collection) {
            throw new Mage_Core_Exception('Invitation collection is unavailable.');
        }
        return $collection;
    }

    public function getStatusText(Enterprise_Invitation_Model_Invitation $invitation): string
    {
        $status = Mage::getSingleton('enterprise_invitation/source_invitation_status');
        if ($status instanceof Enterprise_Invitation_Model_Source_Invitation_Status) {
            return (string) $status->getOptionText($invitation->getStatus());
        }
        return '';
    }
}
