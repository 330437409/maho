<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward admin rate controller
 */
class Enterprise_Reward_Adminhtml_Reward_RateController extends Mage_Adminhtml_Controller_Action
{
    public const string ADMIN_RESOURCE = 'customer/rates';

    /**
     * Check if module functionality enabled.
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        $request = $this->getRequest();
        if (!Mage::helper('enterprise_reward')->isEnabled()
            && $request?->getActionName() !== 'noroute'
        ) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        return $this;
    }

    /**
     * Initialize layout, breadcrumbs.
     */
    protected function _initAction(): static
    {
        $this->loadLayout()
            ->_setActiveMenu('customer/reward_rates')
            ->_addBreadcrumb(
                Mage::helper('enterprise_reward')->__('Customers'),
                Mage::helper('enterprise_reward')->__('Customers'),
            )
            ->_addBreadcrumb(
                Mage::helper('enterprise_reward')->__('Manage Reward Exchange Rates'),
                Mage::helper('enterprise_reward')->__('Manage Reward Exchange Rates'),
            );
        return $this;
    }

    /**
     * Initialize rate object.
     */
    protected function _initRate(): Enterprise_Reward_Model_Reward_Rate
    {
        $this->_title($this->__('Customers'))->_title($this->__('Reward Exchange Rates'));

        $rateId = (int) $this->getRequest()?->getParam('rate_id', 0);
        $rate = Mage::getModel('enterprise_reward/reward_rate');
        if (!$rate instanceof Enterprise_Reward_Model_Reward_Rate) {
            throw new Mage_Core_Exception('Reward rate model is unavailable.');
        }
        if ($rateId) {
            $rate->load($rateId);
        }
        Mage::register('current_reward_rate', $rate);
        return $rate;
    }

    /**
     * Index action.
     */
    #[Maho\Config\Route('/admin/reward_rate/index')]
    public function indexAction(): void
    {
        $this->_title($this->__('Customers'))->_title($this->__('Reward Exchange Rates'));

        $this->_initAction()->renderLayout();
    }

    /**
     * New action. Forward to edit action.
     */
    #[Maho\Config\Route('/admin/reward_rate/new')]
    public function newAction(): void
    {
        $this->_forward('edit');
    }

    /**
     * Edit action.
     */
    #[Maho\Config\Route('/admin/reward_rate/edit')]
    public function editAction(): void
    {
        $rate = $this->_initRate();

        $this->_title(
            $rate->getRateId() ? sprintf('#%s', $rate->getRateId()) : $this->__('New Rate'),
        );

        $this->_initAction()->renderLayout();
    }

    /**
     * Save action.
     */
    #[Maho\Config\Route('/admin/reward_rate/save')]
    public function saveAction(): void
    {
        $request = $this->getRequest();
        $data = $request?->getPost('rate');

        if (is_array($data) && $data !== []) {
            $rate = $this->_initRate();

            if ($request?->getParam('rate_id') && !$rate->getId()) {
                $this->_redirect('*/*/');
                return;
            }

            $rate->addData($data);

            try {
                $rate->save();
                $this->_getSession()->addSuccess(
                    Mage::helper('enterprise_reward')->__('The rate has been saved.'),
                );
            } catch (Throwable $e) {
                Mage::logException($e);
                $this->_getSession()->addError($this->__('Cannot save Rate.'));
                $this->_redirect('*/*/edit', ['rate_id' => $rate->getId(), '_current' => true]);
                return;
            }
        }

        $this->_redirect('*/*/');
    }

    /**
     * Delete action.
     */
    #[Maho\Config\Route('/admin/reward_rate/delete')]
    public function deleteAction(): void
    {
        $rate = $this->_initRate();
        if ($rate->getId()) {
            try {
                $rate->delete();
                $this->_getSession()->addSuccess(
                    Mage::helper('enterprise_reward')->__('The rate has been deleted.'),
                );
            } catch (Throwable $e) {
                $this->_getSession()->addError($e->getMessage());
                $this->_redirect('*/*/edit', ['_current' => true]);
                return;
            }
        }

        $this->_redirect('*/*/');
    }

    /**
     * Validate action.
     */
    #[Maho\Config\Route('/admin/reward_rate/validate')]
    public function validateAction(): void
    {
        $response = new Maho\DataObject(['error' => false]);
        $post = $this->getRequest()?->getParam('rate');
        $message = null;

        if (!is_array($post)
            || !isset($post['customer_group_id'], $post['website_id'], $post['direction'], $post['value'], $post['equal_value'])
        ) {
            $message = $this->__('Please enter all Rate information.');
        } elseif ($post['direction'] == Enterprise_Reward_Model_Reward_Rate::RATE_EXCHANGE_DIRECTION_TO_CURRENCY
            && ((int) $post['value'] <= 0 || (float) $post['equal_value'] <= 0)
        ) {
            if ((int) $post['value'] <= 0) {
                $message = $this->__('Please enter a positive integer number in the left rate field.');
            } else {
                $message = $this->__('Please enter a positive number in the right rate field.');
            }
        } elseif ($post['direction'] == Enterprise_Reward_Model_Reward_Rate::RATE_EXCHANGE_DIRECTION_TO_POINTS
            && ((float) $post['value'] <= 0 || (int) $post['equal_value'] <= 0)
        ) {
            if ((int) $post['equal_value'] <= 0) {
                $message = $this->__('Please enter a positive integer number in the right rate field.');
            } else {
                $message = $this->__('Please enter a positive number in the left rate field.');
            }
        } else {
            $rate = $this->_initRate();
            $isRateUnique = $rate->getIsRateUniqueToCurrent(
                (int) $post['website_id'],
                (int) $post['customer_group_id'],
                (int) $post['direction'],
            );

            if (!$isRateUnique) {
                $message = $this->__(
                    'Rate with the same website, customer group and direction or covering rate already exists.',
                );
            }
        }

        if ($message) {
            $this->_getSession()->addError($message);
            $this->_initLayoutMessages('adminhtml/session');
            $response->setData('error', true);
            $response->setData(
                'message',
                $this->getLayout()->getMessagesBlock()->getGroupedHtml(),
            );
        }

        $httpResponse = $this->getResponse();
        if ($httpResponse) {
            $httpResponse->setBody((string) $response->toJson());
        }
    }

    /**
     * Acl check for admin.
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed(self::ADMIN_RESOURCE);
    }
}
