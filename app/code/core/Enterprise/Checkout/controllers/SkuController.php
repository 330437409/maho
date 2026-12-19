<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Enterprise checkout SKU account controller
 */
class Enterprise_Checkout_SkuController extends Mage_Core_Controller_Front_Action
{
    /**
     * Check functionality is enabled and applicable to the customer
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();

        // guest redirected to "Login or Create an Account" page
        /** @var Mage_Customer_Model_Session $customerSession */
        $customerSession = Mage::getSingleton('customer/session');
        if (!$customerSession->authenticate($this)) {
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
            return $this;
        }

        /** @var Enterprise_Checkout_Helper_Data $helper */
        $helper = Mage::helper('enterprise_checkout');
        if (!$helper->isSkuEnabled() || !$helper->isSkuApplied()) {
            $this->_redirect('customer/account');
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }

        return $this;
    }

    /**
     * View Order by SKU page in 'My Account' section
     */
    #[Maho\Config\Route('/customer_order/sku', methods: ['GET'])]
    public function indexAction(): void
    {
        $this->loadLayout();
        $this->_initLayoutMessages('customer/session');
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle(Mage::helper('enterprise_checkout')->__('Order by SKU'));
        }
        $this->renderLayout();
    }

    /**
     * Upload file Action
     */
    #[Maho\Config\Route('/customer_order/sku/uploadFile', methods: ['POST'])]
    public function uploadFileAction(): void
    {
        /** @var Enterprise_Checkout_Helper_Data $helper */
        $helper = Mage::helper('enterprise_checkout');
        $request = $this->getRequest();
        if (!$request) {
            return;
        }
        $rows = $helper->isSkuFileUploaded($request)
            ? $helper->processSkuFileUploading($this->_getSession())
            : [];

        $items = $request->getPost('items');
        if (!is_array($items)) {
            $items = [];
        }
        foreach ($rows as $row) {
            $items[] = $row;
        }

        $request->setParam('items', $items);
        $this->_forward('advancedAdd', 'cart', 'checkout');
    }

    /**
     * Get checkout session model instance
     */
    protected function _getSession(): Mage_Checkout_Model_Session
    {
        return Mage::getSingleton('checkout/session');
    }
}
