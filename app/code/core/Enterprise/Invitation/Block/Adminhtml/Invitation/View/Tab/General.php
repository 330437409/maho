<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation view general tab
 */
class Enterprise_Invitation_Block_Adminhtml_Invitation_View_Tab_General extends Mage_Adminhtml_Block_Template implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/invitation/view/tab/general.phtml');
    }

    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_invitation')->__('General');
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return $this->getTabLabel();
    }

    #[\Override]
    public function canShowTab(): bool
    {
        return true;
    }

    #[\Override]
    public function isHidden(): bool
    {
        return false;
    }

    public function getInvitation(): Enterprise_Invitation_Model_Invitation
    {
        $invitation = Mage::registry('current_invitation');
        if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
            throw new Mage_Core_Exception(Mage::helper('enterprise_invitation')->__('Invitation not found.'));
        }
        return $invitation;
    }

    public function canEditMessage(): bool
    {
        return $this->getInvitation()->canMessageBeUpdated();
    }

    public function getSaveMessageButtonHtml(): string
    {
        return $this->getChildHtml('save_message_button');
    }

    #[\Override]
    public function formatDate(
        DateTimeInterface|int|string|null $date = null,
        string $format = Mage_Core_Model_Locale::FORMAT_TYPE_SHORT,
        bool $showTime = false,
    ): string {
        return parent::formatDate($date, $format, $showTime);
    }

    public function getReferral(): ?Mage_Customer_Model_Customer
    {
        if (!$this->hasData('referral')) {
            $referral = null;
            $referralId = $this->getInvitation()->getReferralId();
            if ($referralId) {
                $loaded = Mage::getModel('customer/customer')->load($referralId);
                if ($loaded instanceof Mage_Customer_Model_Customer) {
                    $referral = $loaded;
                }
            }
            $this->setData('referral', $referral);
        }
        $referral = $this->getData('referral');
        return $referral instanceof Mage_Customer_Model_Customer ? $referral : null;
    }

    public function getCustomer(): ?Mage_Customer_Model_Customer
    {
        if (!$this->hasData('customer')) {
            $customer = null;
            $customerId = $this->getInvitation()->getCustomerId();
            if ($customerId) {
                $loaded = Mage::getModel('customer/customer')->load($customerId);
                if ($loaded instanceof Mage_Customer_Model_Customer) {
                    $customer = $loaded;
                }
            }
            $this->setData('customer', $customer);
        }
        $customer = $this->getData('customer');
        return $customer instanceof Mage_Customer_Model_Customer ? $customer : null;
    }

    public function getCustomerGroupCollection(): Mage_Customer_Model_Resource_Group_Collection
    {
        if (!$this->hasData('customer_groups_collection')) {
            $collection = Mage::getModel('customer/group')->getCollection()
                ->addFieldToFilter('customer_group_id', ['gt' => 0])
                ->load();
            $this->setData('customer_groups_collection', $collection);
        }
        $collection = $this->getData('customer_groups_collection');
        if (!$collection instanceof Mage_Customer_Model_Resource_Group_Collection) {
            throw new Mage_Core_Exception('Customer group collection is unavailable.');
        }
        return $collection;
    }

    public function getCustomerGroupCode(int|string|null $groupId, bool $configUsed = false): string
    {
        $group = $this->getCustomerGroupCollection()->getItemById($groupId);
        if ($group) {
            return (string) $group->getCustomerGroupCode();
        }
        if ($configUsed) {
            return Mage::helper('enterprise_invitation')->__('Default from System Configuration');
        }
        return Mage::helper('enterprise_invitation')->__('N/A');
    }

    public function getWebsiteName(): string
    {
        return (string) Mage::app()->getStore($this->getInvitation()->getStoreId())
            ->getWebsite()
            ->getName();
    }

    public function getStoreName(): string
    {
        return (string) Mage::app()->getStore($this->getInvitation()->getStoreId())->getName();
    }

    public function getInvitationUrl(): string|false
    {
        if (!$this->getInvitation()->canBeAccepted(
            Mage::app()->getStore($this->getInvitation()->getStoreId())->getWebsiteId(),
        )) {
            return false;
        }
        return Mage::helper('enterprise_invitation')->getInvitationUrl($this->getInvitation());
    }

    public function isInvitedByAdmin(): bool
    {
        return $this->getInvitation()->getCustomerId() == null;
    }

    public function canShowReferralLink(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed('customer/manage');
    }
}
