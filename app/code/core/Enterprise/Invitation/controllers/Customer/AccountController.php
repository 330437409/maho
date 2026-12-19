<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation customer account frontend controller
 */
class Enterprise_Invitation_Customer_AccountController extends Mage_Customer_AccountController
{
    /**
     * @var list<string>
     */
    protected array $_cookieCheckActions = ['createPost'];

    #[\Override]
    public function preDispatch(): static
    {
        Mage_Core_Controller_Front_Action::preDispatch();

        $request = $this->getRequest();
        if (!$request || !preg_match('/^(create|createpost)/i', (string) $request->getActionName())) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
            return $this;
        }
        $config = Mage::getSingleton('enterprise_invitation/config');
        if (!$config instanceof Enterprise_Invitation_Model_Config || !$config->isEnabledOnFront()) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
            return $this;
        }
        if ($this->_getSession()->isLoggedIn()) {
            $this->_redirect('customer/account/');
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
            return $this;
        }

        return $this;
    }

    #[\Override]
    protected function _getRealModuleName(): string
    {
        return 'Mage_Customer';
    }

    protected function _initInvitation(): Enterprise_Invitation_Model_Invitation
    {
        $invitation = Mage::registry('current_invitation');
        if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
            $invitation = Mage::getModel('enterprise_invitation/invitation');
            if (!$invitation instanceof Enterprise_Invitation_Model_Invitation) {
                throw new Mage_Core_Exception('Invitation model is unavailable.');
            }
            $request = $this->getRequest();
            $code = $request ? (string) $request->getParam('invitation', '') : '';
            $code = Mage::helper('core')->urlDecode($code);
            $invitation->loadByInvitationCode($code)->makeSureCanBeAccepted();
            Mage::register('current_invitation', $invitation);
        }
        return $invitation;
    }

    #[\Override]
    #[Maho\Config\Route('/invitation/customer_account/create', methods: ['GET'])]
    public function createAction(): void
    {
        try {
            $this->_initInvitation();
            $this->loadLayout();
            $this->_initLayoutMessages('customer/session');
            $this->renderLayout();
            return;
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        }
        $this->_redirect('customer/account/login');
    }

    #[\Override]
    #[Maho\Config\Route('/invitation/customer_account/createPost', methods: ['POST'])]
    public function createPostAction(): void
    {
        try {
            $invitation = $this->_initInvitation();

            $customer = Mage::getModel('customer/customer');
            if (!$customer instanceof Mage_Customer_Model_Customer) {
                throw new Mage_Core_Exception('Customer model is unavailable.');
            }
            $customer->setId(null);
            Mage::register('current_customer', $customer);

            if ($groupId = $invitation->getGroupId()) {
                $customer->setGroupId((int) $groupId);
            }

            parent::createPostAction();

            if ($customerId = $customer->getId()) {
                $invitation->accept((int) Mage::app()->getWebsite()->getId(), (int) $customerId);

                Mage::dispatchEvent('enterprise_invitation_customer_accepted', [
                    'customer' => $customer,
                    'invitation' => $invitation,
                ]);
            }
            return;
        } catch (Mage_Core_Exception $e) {
            $definedErrorCodes = [
                Enterprise_Invitation_Model_Invitation::ERROR_CUSTOMER_EXISTS,
                Enterprise_Invitation_Model_Invitation::ERROR_INVALID_DATA,
            ];
            $post = $this->getRequest()->getPost();
            $postData = is_array($post) ? $post : null;
            if (in_array((int) $e->getCode(), $definedErrorCodes, true)) {
                $this->_getSession()->addError($e->getMessage())
                    ->setCustomerFormData($postData);
            } else {
                if (Mage::helper('customer')->isRegistrationAllowed()) {
                    $this->_getSession()->addError(
                        Mage::helper('enterprise_invitation')->__(
                            'Your invitation is not valid. Please create an account.',
                        ),
                    );
                    $this->_redirect('customer/account/create');
                    return;
                }
                $this->_getSession()->addError(
                    Mage::helper('enterprise_invitation')->__(
                        'Your invitation is not valid. Please contact us at %s.',
                        Mage::getStoreConfig('trans_email/ident_support/email'),
                    ),
                );
                $this->_redirect('customer/account/login');
                return;
            }
        } catch (Exception $e) {
            $post = $this->getRequest()->getPost();
            $this->_getSession()->setCustomerFormData(is_array($post) ? $post : null)
                ->addException($e, Mage::helper('customer')->__('Unable to save the customer.'));
        }

        $this->_redirectError('');

        return;
    }

    #[\Override]
    protected function _redirectSuccess(?string $defaultUrl): static
    {
        return $this->_redirect('customer/account/');
    }

    #[\Override]
    protected function _redirectError(string $defaultUrl): static
    {
        return $this->_redirect(
            'invitation/customer_account/create',
            ['_current' => true, '_secure' => true],
        );
    }
}
