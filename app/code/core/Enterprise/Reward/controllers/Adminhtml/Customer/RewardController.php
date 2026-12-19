<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Reward admin customer controller
 */
class Enterprise_Reward_Adminhtml_Customer_RewardController extends Mage_Adminhtml_Controller_Action
{
    public const string ADMIN_RESOURCE = Enterprise_Reward_Helper_Data::XML_PATH_PERMISSION_BALANCE;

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
     * History Ajax action.
     */
    #[Maho\Config\Route('/admin/customer_reward/history')]
    public function historyAction(): void
    {
        $customerId = (int) $this->getRequest()?->getParam('id', 0);
        $history = $this->getLayout()->createBlock(
            'enterprise_reward/adminhtml_customer_edit_tab_reward_history',
            '',
            ['customer_id' => $customerId],
        );
        $response = $this->getResponse();
        if ($history && $response) {
            $response->setBody($history->toHtml());
        }
    }

    /**
     * History grid Ajax action.
     */
    #[Maho\Config\Route('/admin/customer_reward/historyGrid')]
    public function historyGridAction(): void
    {
        $customerId = (int) $this->getRequest()?->getParam('id', 0);
        $history = $this->getLayout()->createBlock(
            'enterprise_reward/adminhtml_customer_edit_tab_reward_history_grid',
            '',
            ['customer_id' => $customerId],
        );
        $response = $this->getResponse();
        if ($history && $response) {
            $response->setBody($history->toHtml());
        }
    }

    /**
     * Delete orphan points action.
     */
    #[Maho\Config\Route('/admin/customer_reward/deleteOrphanPoints')]
    public function deleteOrphanPointsAction(): void
    {
        $customerId = (int) $this->getRequest()?->getParam('id', 0);
        if ($customerId) {
            try {
                $reward = Mage::getModel('enterprise_reward/reward');
                if ($reward instanceof Enterprise_Reward_Model_Reward) {
                    $reward->deleteOrphanPointsByCustomer($customerId);
                }
                $this->_getSession()
                    ->addSuccess(Mage::helper('enterprise_reward')->__('The orphan points have been removed.'));
            } catch (Throwable $e) {
                $this->_getSession()->addError($e->getMessage());
            }
        }
        $this->_redirect('*/customer/edit', ['_current' => true]);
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
