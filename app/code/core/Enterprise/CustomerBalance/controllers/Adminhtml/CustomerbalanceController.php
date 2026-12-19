<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Controller for Customer account -> Store Credit ajax tab and all its contents
 */
class Enterprise_CustomerBalance_Adminhtml_CustomerbalanceController extends Mage_Adminhtml_Controller_Action
{
    public const string ADMIN_RESOURCE = 'customer/manage';

    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        if (!$this->getFlag('', self::FLAG_NO_DISPATCH) && !Mage::helper('enterprise_customerbalance')->isEnabled()) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        return $this;
    }

    /**
     * Customer balance form
     */
    #[Maho\Config\Route('/admin/customerbalance/form')]
    public function formAction(): void
    {
        $this->_initCustomer();
        $this->loadLayout();
        $this->renderLayout();
    }

    /**
     * Customer balance history grid
     */
    #[Maho\Config\Route('/admin/customerbalance/gridHistory')]
    public function gridHistoryAction(): void
    {
        $this->_initCustomer();
        $this->loadLayout();
        $block = $this->getLayout()->createBlock(
            'enterprise_customerbalance/adminhtml_customer_edit_tab_customerbalance_balance_history_grid',
        );
        if ($block) {
            $this->getResponse()?->setBody($block->toHtml());
        }
    }

    /**
     * Delete orphan balances
     */
    #[Maho\Config\Route('/admin/customerbalance/deleteOrphanBalances')]
    public function deleteOrphanBalancesAction(): void
    {
        $balance = Mage::getSingleton('enterprise_customerbalance/balance');
        if ($balance instanceof Enterprise_CustomerBalance_Model_Balance) {
            $balance->deleteBalancesByCustomerId((int) $this->getRequest()->getParam('id'));
        }
        $this->_redirect('*/customer/edit/', ['_current' => true]);
    }

    /**
     * Instantiate customer model
     */
    protected function _initCustomer(string $idFieldName = 'id'): void
    {
        $customer = Mage::getModel('customer/customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            Mage::throwException(
                Mage::helper('enterprise_customerbalance')->__('Failed to initialize customer'),
            );
        }
        $customer->load((int) $this->getRequest()->getParam($idFieldName));
        if (!$customer->getId()) {
            Mage::throwException(
                Mage::helper('enterprise_customerbalance')->__('Failed to initialize customer'),
            );
        }
        Mage::register('current_customer', $customer);
    }

    #[\Override]
    protected function _isAllowed(): bool
    {
        return Mage::getSingleton('admin/session')->isAllowed(self::ADMIN_RESOURCE);
    }
}
