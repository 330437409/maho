<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward customer controller
 */
class Enterprise_Reward_CustomerController extends Mage_Core_Controller_Front_Action
{
    /**
     * Predispatch: check customer authentication and frontend availability.
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        if (!Mage::getSingleton('customer/session')->authenticate($this)) {
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        if (!Mage::helper('enterprise_reward')->isEnabledOnFront()) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        return $this;
    }

    /**
     * Info action.
     */
    #[Maho\Config\Route('/reward/customer/info', name: 'reward.customer.info', methods: ['GET'])]
    public function infoAction(): void
    {
        Mage::register('current_reward', $this->_getReward());
        $this->loadLayout();
        $this->_initLayoutMessages('customer/session');
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle(Mage::helper('enterprise_reward')->__('Reward Points'));
        }
        $this->renderLayout();
    }

    /**
     * Save settings.
     */
    #[Maho\Config\Route('/reward/customer/saveSettings', name: 'reward.customer.saveSettings', methods: ['POST'])]
    public function saveSettingsAction(): void
    {
        if (!$this->_validateFormKey()) {
            $this->_redirect('*/*/info');
            return;
        }

        $customer = $this->_getCustomer();
        if ($customer instanceof Mage_Customer_Model_Customer && $customer->getId()) {
            $request = $this->getRequest();
            $customer->setRewardUpdateNotification($request?->getParam('subscribe_updates'))
                ->setRewardWarningNotification($request?->getParam('subscribe_warnings'));
            $resource = $customer->getResource();
            if ($resource instanceof Mage_Eav_Model_Entity_Abstract) {
                $resource->saveAttribute($customer, 'reward_update_notification');
                $resource->saveAttribute($customer, 'reward_warning_notification');
            }

            $this->_getSession()->addSuccess(
                $this->__('The settings have been saved.'),
            );
        }
        $this->_redirect('*/*/info');
    }

    /**
     * Unsubscribe customer from update/warning balance notifications.
     */
    #[Maho\Config\Route(
        '/reward/customer/unsubscribe',
        name: 'reward.customer.unsubscribe',
        methods: ['GET', 'POST'],
    )]
    public function unsubscribeAction(): void
    {
        $notification = $this->getRequest()?->getParam('notification');
        if (!in_array($notification, ['update', 'warning'], true)) {
            $this->_forward('noroute');
            return;
        }

        try {
            $customer = $this->_getCustomer();
            if ($customer instanceof Mage_Customer_Model_Customer && $customer->getId()) {
                $resource = $customer->getResource();
                if ($notification === 'update') {
                    $customer->setRewardUpdateNotification(false);
                    if ($resource instanceof Mage_Eav_Model_Entity_Abstract) {
                        $resource->saveAttribute($customer, 'reward_update_notification');
                    }
                } elseif ($notification === 'warning') {
                    $customer->setRewardWarningNotification(false);
                    if ($resource instanceof Mage_Eav_Model_Entity_Abstract) {
                        $resource->saveAttribute($customer, 'reward_warning_notification');
                    }
                }
                $this->_getSession()->addSuccess(
                    $this->__('You have been unsubscribed.'),
                );
            }
        } catch (Throwable) {
            $this->_getSession()->addError($this->__('Failed to unsubscribe.'));
        }

        $this->_redirect('*/*/info');
    }

    /**
     * Retrieve customer session model object.
     */
    protected function _getSession(): Mage_Customer_Model_Session
    {
        $session = Mage::getSingleton('customer/session');
        if (!$session instanceof Mage_Customer_Model_Session) {
            throw new Mage_Core_Exception('Customer session is unavailable.');
        }
        return $session;
    }

    /**
     * Retrieve customer model.
     */
    protected function _getCustomer(): ?Mage_Customer_Model_Customer
    {
        return $this->_getSession()->getCustomer();
    }

    /**
     * Load reward by customer.
     */
    protected function _getReward(): Enterprise_Reward_Model_Reward
    {
        $reward = Mage::getModel('enterprise_reward/reward');
        if (!$reward instanceof Enterprise_Reward_Model_Reward) {
            throw new Mage_Core_Exception('Reward model is unavailable.');
        }
        $customer = $this->_getCustomer();
        if ($customer instanceof Mage_Customer_Model_Customer) {
            $reward->setCustomer($customer);
        }
        return $reward
            ->setWebsiteId((int) Mage::app()->getStore()->getWebsiteId())
            ->loadByCustomer();
    }
}
