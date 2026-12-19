<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation view status history tab
 */
class Enterprise_Invitation_Block_Adminhtml_Invitation_View_Tab_History extends Mage_Adminhtml_Block_Template implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('enterprise/invitation/view/tab/history.phtml');
    }

    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_invitation')->__('Status History');
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return Mage::helper('enterprise_invitation')->__('Status History');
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

    public function getHistoryCollection(): Enterprise_Invitation_Model_Resource_Invitation_History_Collection
    {
        $model = Mage::getModel('enterprise_invitation/invitation_history');
        if (!$model instanceof Enterprise_Invitation_Model_Invitation_History) {
            throw new Mage_Core_Exception('Invitation history model is unavailable.');
        }
        $collection = $model->getCollection();
        if (!$collection instanceof Enterprise_Invitation_Model_Resource_Invitation_History_Collection) {
            throw new Mage_Core_Exception('Invitation history collection is unavailable.');
        }
        return $collection
            ->addFieldToFilter('invitation_id', $this->getInvitation()->getId())
            ->addOrder('history_id');
    }

    #[\Override]
    public function formatDate(
        DateTimeInterface|int|string|null $date = null,
        string $format = Mage_Core_Model_Locale::FORMAT_TYPE_SHORT,
        bool $showTime = false,
    ): string {
        return parent::formatDate($date, $format, $showTime);
    }

    #[\Override]
    public function formatTime(
        string|DateTimeInterface|null $time = null,
        string $format = Mage_Core_Model_Locale::FORMAT_TYPE_SHORT,
        bool $showDate = false,
    ): string {
        return parent::formatTime($time, $format, $showDate);
    }
}
