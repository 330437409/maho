<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance controller for My Account
 */
class Enterprise_CustomerBalance_InfoController extends Mage_Core_Controller_Front_Action
{
    /**
     * Only logged in users can use this functionality.
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();

        if (!Mage::getSingleton('customer/session')->authenticate($this)) {
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        return $this;
    }

    /**
     * Store Credit dashboard
     */
    #[Maho\Config\Route('/storecredit/info', name: 'storecredit.info.index', methods: ['GET'])]
    public function indexAction(): void
    {
        if (!Mage::helper('enterprise_customerbalance')->isEnabled()) {
            $this->_redirect('customer/account/');
            return;
        }

        $this->loadLayout();
        $this->_initLayoutMessages('customer/session');
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock) {
            $headBlock->setData('title', Mage::helper('enterprise_customerbalance')->__('Store Credit'));
        }
        $this->renderLayout();
    }
}
