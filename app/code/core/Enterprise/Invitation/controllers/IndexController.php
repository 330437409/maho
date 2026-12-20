<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation frontend controller
 */
class Enterprise_Invitation_IndexController extends Mage_Core_Controller_Front_Action
{
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        $config = Mage::getSingleton('enterprise_invitation/config');
        if (!$config instanceof Enterprise_Invitation_Model_Config || !$config->isEnabledOnFront()) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
            return $this;
        }

        if (!Mage::getSingleton('customer/session')->authenticate($this)) {
            $this->_redirectUrl(Mage::helper('customer')->getLoginUrl());
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        return $this;
    }

    #[Maho\Config\Route('/invitation/index/send', methods: ['GET', 'POST'])]
    public function sendAction(): void
    {
        $request = $this->getRequest();
        $data = $request ? $request->getPost() : null;
        if (is_array($data) && $data !== []) {
            if (!$this->_validateFormKey()) {
                $this->_redirect('*/*/');
                return;
            }
            $session = Mage::getSingleton('customer/session');
            $customer = $session->getCustomer();
            if (!$customer instanceof Mage_Customer_Model_Customer) {
                $this->_redirect('*/*/');
                return;
            }
            $attempts = 0;
            $customerExists = 0;
            $model = Mage::getModel('enterprise_invitation/invitation');
            if (!$model instanceof Enterprise_Invitation_Model_Invitation) {
                $this->_redirect('*/*/');
                return;
            }
            $leftAttempts = $model->isSendingLimitExceeded((int) $customer->getId());

            if (!$leftAttempts) {
                $session->addError(
                    Mage::helper('enterprise_invitation')->__(
                        'Invitations limit exceeded. Please try again later.',
                    ),
                );
                $this->_redirect('*/*/*');
                return;
            }
            $emails = $this->_normalizeEmails($data['email'] ?? []);
            foreach ($emails as $email) {
                $attempts++;
                if ($attempts > $leftAttempts) {
                    continue;
                }
                if (!Mage::helper('core')->isValidEmail($email)) {
                    continue;
                }
                try {
                    $invitation = Mage::getModel('enterprise_invitation/invitation');
                    if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
                        continue;
                    }
                    $message = isset($data['message']) && is_string($data['message'])
                        ? Mage::helper('core')->escapeHtml($data['message'])
                        : '';
                    $invitation->setData([
                        'email' => $email,
                        'customer' => $customer,
                        'message' => $message,
                    ])->save();
                    if ($invitation->sendInvitationEmail()) {
                        $session->addSuccess(
                            Mage::helper('enterprise_invitation')->__(
                                'Invitation for %s has been sent.',
                                Mage::helper('core')->escapeHtml($email),
                            ),
                        );
                    } else {
                        throw new Exception('Failed to send invitation email');
                    }
                } catch (Mage_Core_Exception $e) {
                    if ((int) $e->getCode() === Enterprise_Invitation_Model_Invitation::ERROR_CUSTOMER_EXISTS) {
                        $customerExists++;
                    } else {
                        $session->addError($e->getMessage());
                    }
                } catch (Exception) {
                    $session->addError(
                        Mage::helper('enterprise_invitation')->__(
                            'Failed to send email to %s.',
                            Mage::helper('core')->escapeHtml($email),
                        ),
                    );
                }
            }
            if ($customerExists) {
                $session->addNotice(
                    Mage::helper('enterprise_invitation')->__(
                        '%d invitation(s) were not sent, because customer accounts already exist for specified email addresses.',
                        $customerExists,
                    ),
                );
            }
            $this->_redirect('*/*/');
            return;
        }

        $this->loadLayout();
        $this->_initLayoutMessages('customer/session');
        $this->loadLayoutUpdates();
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle(Mage::helper('enterprise_invitation')->__('Send Invitations'));
        }
        $this->renderLayout();
    }

    /**
     * Normalize submitted invitation email addresses and drop blank entries.
     *
     * @return list<string>
     */
    protected function _normalizeEmails(mixed $emails): array
    {
        if (!is_array($emails)) {
            $emails = [$emails];
        }
        $result = [];
        foreach ($emails as $email) {
            if (!is_string($email)) {
                continue;
            }
            $email = trim($email);
            if ($email !== '') {
                $result[] = $email;
            }
        }
        return $result;
    }

    #[Maho\Config\Route('/invitation/index/index', methods: ['GET'])]
    public function indexAction(): void
    {
        $this->loadLayout();
        $this->_initLayoutMessages('customer/session');
        $this->loadLayoutUpdates();
        $block = $this->getLayout()->getBlock('invitations_list');
        if ($block instanceof Enterprise_Invitation_Block_Customer_List) {
            $block->setRefererUrl($this->_getRefererUrl());
        }
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle(Mage::helper('enterprise_invitation')->__('My Invitations'));
        }
        $this->renderLayout();
    }
}
