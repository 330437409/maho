<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation admin controller
 */
class Enterprise_Invitation_Adminhtml_InvitationController extends Mage_Adminhtml_Controller_Action
{
    #[Maho\Config\Route('/admin/invitation/index')]
    public function indexAction(): void
    {
        $this->_title($this->__('Customers'))->_title($this->__('Invitations'));

        $this->loadLayout()->_setActiveMenu('customer/invitation');
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/invitation/new')]
    public function newAction(): void
    {
        $this->loadLayout()->_setActiveMenu('customer/invitation');
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/invitation/view')]
    public function viewAction(): void
    {
        try {
            $this->_initInvitation();
            $this->loadLayout()->_setActiveMenu('customer/invitation');
            $this->renderLayout();
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
            $this->_redirect('*/*/');
        }
    }

    #[Maho\Config\Route('/admin/invitation/save')]
    public function saveAction(): void
    {
        $request = $this->getRequest();
        $session = $this->_getSession();
        try {
            if (!$request || !$request->isPost()) {
                $this->_redirect('*/*/');
                return;
            }
            $post = $request->getPost();
            if (!is_array($post)) {
                $post = [];
            }
            $session->setData('invitation_form_data', $post);
            $emailsRaw = $request->getParam('email');
            $emails = preg_split('/\s+/s', is_string($emailsRaw) ? $emailsRaw : '');
            if (!is_array($emails)) {
                $emails = [];
            }
            foreach ($emails as $key => $email) {
                $email = trim($email);
                if ($email === '') {
                    unset($emails[$key]);
                } else {
                    $emails[$key] = $email;
                }
            }
            if (empty($emails)) {
                Mage::throwException(
                    Mage::helper('enterprise_invitation')->__('Please specify at least one email.'),
                );
            }
            if (Mage::app()->isSingleStoreMode()) {
                $storeId = (int) Mage::app()->getStore()->getId();
            } else {
                $storeId = (int) $request->getParam('store_id');
            }

            $sentCount = 0;
            $failedCount = 0;
            $customerExistsCount = 0;
            foreach ($emails as $email) {
                try {
                    $invitation = Mage::getModel('enterprise_invitation/invitation');
                    if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
                        continue;
                    }
                    $invitation->setData([
                        'email' => $email,
                        'store_id' => $storeId,
                        'message' => $request->getParam('message'),
                        'group_id' => $request->getParam('group_id'),
                    ])->save();
                    if ($invitation->sendInvitationEmail()) {
                        $sentCount++;
                    } else {
                        $failedCount++;
                    }
                } catch (Mage_Core_Exception $e) {
                    if ($e->getCode()) {
                        $failedCount++;
                        if ((int) $e->getCode() === Enterprise_Invitation_Model_Invitation::ERROR_CUSTOMER_EXISTS) {
                            $customerExistsCount++;
                        }
                    } else {
                        throw $e;
                    }
                }
            }
            if ($sentCount) {
                $session->addSuccess(
                    Mage::helper('enterprise_invitation')->__('%d invitation(s) were sent.', $sentCount),
                );
            }
            if ($failedCount) {
                $session->addError(
                    Mage::helper('enterprise_invitation')->__(
                        'Failed to send %1$d of %2$d invitation(s).',
                        $failedCount,
                        count($emails),
                    ),
                );
            }
            if ($customerExistsCount) {
                $session->addNotice(
                    Mage::helper('enterprise_invitation')->__(
                        '%d invitation(s) were not sent, because customer accounts already exist for specified email addresses.',
                        $customerExistsCount,
                    ),
                );
            }
            $session->unsetData('invitation_form_data');
            $this->_redirect('*/*/');
            return;
        } catch (Mage_Core_Exception $e) {
            $session->addError($e->getMessage());
        }
        $this->_redirect('*/*/new');
    }

    #[Maho\Config\Route('/admin/invitation/saveInvitation')]
    public function saveInvitationAction(): void
    {
        $request = $this->getRequest();
        $session = $this->_getSession();
        try {
            $invitation = $this->_initInvitation();
            if ($request && $request->isPost()) {
                $invitation->setData('message', $request->getParam('message'))
                    ->setData('email', $request->getParam('email'));

                $result = $invitation->validate();
                if (is_array($result) && $result !== []) {
                    foreach ($result as $message) {
                        $session->addError($message);
                    }
                    $this->_redirect('*/*/view', ['_current' => true]);
                    return;
                }
                $invitation->save();
                $session->addSuccess(
                    Mage::helper('enterprise_invitation')->__('The invitation has been saved.'),
                );
            }
        } catch (Mage_Core_Exception $e) {
            $session->addError($e->getMessage());
        }
        $this->_redirect('*/*/view', ['_current' => true]);
    }

    #[Maho\Config\Route('/admin/invitation/massResend')]
    public function massResendAction(): void
    {
        $request = $this->getRequest();
        $session = $this->_getSession();
        try {
            $invitationsPost = $request ? $request->getParam('invitations', []) : [];
            if (empty($invitationsPost) || !is_array($invitationsPost)) {
                Mage::throwException(
                    Mage::helper('enterprise_invitation')->__('Please select invitations.'),
                );
            }
            $model = Mage::getModel('enterprise_invitation/invitation');
            if (!$model instanceof Enterprise_Invitation_Model_Invitation) {
                throw new Mage_Core_Exception('Invitation model is unavailable.');
            }
            $collection = $model->getCollection();
            if (!$collection instanceof Enterprise_Invitation_Model_Resource_Invitation_Collection) {
                throw new Mage_Core_Exception('Invitation collection is unavailable.');
            }
            $collection->addFieldToFilter('invitation_id', ['in' => $invitationsPost])
                ->addCanBeSentFilter();
            $found = 0;
            $sent = 0;
            $customerExists = 0;
            foreach ($collection as $invitation) {
                if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
                    continue;
                }
                try {
                    $invitation->makeSureCanBeSent();
                    $found++;
                    if ($invitation->sendInvitationEmail()) {
                        $sent++;
                    }
                } catch (Mage_Core_Exception $e) {
                    if (!$e->getCode()) {
                        throw $e;
                    }
                    if ((int) $e->getCode() === Enterprise_Invitation_Model_Invitation::ERROR_CUSTOMER_EXISTS) {
                        $customerExists++;
                        $invitation->cancel();
                    }
                }
            }
            if (!$found) {
                $session->addError(
                    Mage::helper('enterprise_invitation')->__('No invitations have been resent'),
                );
            }
            if ($sent) {
                $session->addSuccess(
                    Mage::helper('enterprise_invitation')->__(
                        '%1$d of %2$d invitations were sent.',
                        $sent,
                        $found,
                    ),
                );
            }
            if ($failed = ($found - $sent)) {
                $session->addError(
                    Mage::helper('enterprise_invitation')->__(
                        'Failed to send %d invitation(s).',
                        $failed,
                    ),
                );
            }
            if ($customerExists) {
                $session->addNotice(
                    Mage::helper('enterprise_invitation')->__(
                        '%d invitation(s) cannot be sent, because customer already exists for their emails. These invitations were discarded.',
                        $customerExists,
                    ),
                );
            }
        } catch (Mage_Core_Exception $e) {
            $session->addError($e->getMessage());
        }
        $this->_redirect('*/*/');
    }

    #[Maho\Config\Route('/admin/invitation/massCancel')]
    public function massCancelAction(): void
    {
        $request = $this->getRequest();
        $session = $this->_getSession();
        try {
            $invitationsPost = $request ? $request->getParam('invitations', []) : [];
            if (empty($invitationsPost) || !is_array($invitationsPost)) {
                Mage::throwException(
                    Mage::helper('enterprise_invitation')->__('Please select invitations.'),
                );
            }
            $model = Mage::getModel('enterprise_invitation/invitation');
            if (!$model instanceof Enterprise_Invitation_Model_Invitation) {
                throw new Mage_Core_Exception('Invitation model is unavailable.');
            }
            $collection = $model->getCollection();
            if (!$collection instanceof Enterprise_Invitation_Model_Resource_Invitation_Collection) {
                throw new Mage_Core_Exception('Invitation collection is unavailable.');
            }
            $collection->addFieldToFilter('invitation_id', ['in' => $invitationsPost])
                ->addCanBeCanceledFilter();
            $found = 0;
            $cancelled = 0;
            foreach ($collection as $invitation) {
                if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
                    continue;
                }
                try {
                    $found++;
                    if ($invitation->canBeCanceled()) {
                        $invitation->cancel();
                        $cancelled++;
                    }
                } catch (Mage_Core_Exception $e) {
                    if (!$e->getCode()) {
                        throw $e;
                    }
                }
            }
            if ($cancelled) {
                $session->addSuccess(
                    Mage::helper('enterprise_invitation')->__(
                        '%1$d of %2$d invitations were discarded.',
                        $cancelled,
                        $found,
                    ),
                );
            }
            if ($failed = ($found - $cancelled)) {
                $session->addNotice(
                    Mage::helper('enterprise_invitation')->__(
                        '%d of selected invitation(s) were skipped.',
                        $failed,
                    ),
                );
            }
        } catch (Mage_Core_Exception $e) {
            $session->addError($e->getMessage());
        }
        $this->_redirect('*/*/');
    }

    protected function _initInvitation(): Enterprise_Invitation_Model_Invitation
    {
        $this->_title($this->__('Customers'))->_title($this->__('Invitations'));

        $request = $this->getRequest();
        $id = $request ? (int) $request->getParam('id') : 0;
        $invitation = Mage::getModel('enterprise_invitation/invitation');
        if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
            Mage::throwException(Mage::helper('enterprise_invitation')->__('Invitation not found.'));
        }
        $invitation->load($id);
        if (!$invitation->getId()) {
            Mage::throwException(Mage::helper('enterprise_invitation')->__('Invitation not found.'));
        }
        Mage::register('current_invitation', $invitation);

        return $invitation;
    }

    #[\Override]
    protected function _isAllowed(): bool
    {
        $config = Mage::getSingleton('enterprise_invitation/config');
        return $config instanceof Enterprise_Invitation_Model_Config
            && $config->isEnabled()
            && (bool) Mage::getSingleton('admin/session')->isAllowed('customer/enterprise_invitation');
    }
}
