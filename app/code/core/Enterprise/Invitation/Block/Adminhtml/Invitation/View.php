<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation view container
 */
class Enterprise_Invitation_Block_Adminhtml_Invitation_View extends Mage_Adminhtml_Block_Widget_Container
{
    #[\Override]
    protected function _prepareLayout(): static
    {
        $helper = Mage::helper('enterprise_invitation');
        $invitation = $this->getInvitation();
        $this->_headerText = $helper->__(
            'View Invitation for %s (ID: %s)',
            Mage::helper('core')->escapeHtml((string) $invitation->getEmail()),
            $invitation->getId(),
        );
        $this->_addButton('back', [
            'label' => $helper->__('Back'),
            'onclick' => "setLocation('{$this->getUrl('*/*/')}')",
            'class' => 'back',
        ], -1);
        if ($invitation->canBeCanceled()) {
            $massCancelUrl = $this->getUrl('*/*/massCancel', [
                '_query' => ['invitations' => [$invitation->getId()]],
            ]);
            $this->_addButton('cancel', [
                'label' => $helper->__('Discard Invitation'),
                'onclick' => 'deleteConfirm(\'' . $this->jsQuoteEscape(
                    $helper->__('Are you sure you want to discard this invitation?'),
                ) . '\', \'' . $massCancelUrl . '\' )',
                'class' => 'cancel',
            ], -1);
        }
        if ($invitation->canMessageBeUpdated()) {
            $this->_addButton('save_message_button', [
                'label' => $helper->__('Save Invitation'),
                'onclick' => 'invitationForm.submit()',
            ], -1);
        }
        if ($invitation->canBeSent()) {
            $massResendUrl = $this->getUrl('*/*/massResend', [
                '_query' => http_build_query(['invitations' => [$invitation->getId()]]),
            ]);
            $this->_addButton('resend', [
                'label' => $helper->__('Send Invitation'),
                'onclick' => "setLocation('{$massResendUrl}')",
            ], -1);
        }

        parent::_prepareLayout();
        return $this;
    }

    public function getInvitation(): Enterprise_Invitation_Model_Invitation
    {
        $invitation = Mage::registry('current_invitation');
        if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
            throw new Mage_Core_Exception(Mage::helper('enterprise_invitation')->__('Invitation not found.'));
        }
        return $invitation;
    }

    public function getSaveMessageUrl(): string
    {
        return $this->getUrl('*/*/saveInvitation', ['id' => $this->getInvitation()->getId()]);
    }
}
