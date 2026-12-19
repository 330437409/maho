<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Admin Checkout processing observer
 */
class Enterprise_Checkout_Model_Observer
{
    /**
     * Get cart model instance
     */
    protected function _getCart(): Enterprise_Checkout_Model_Cart
    {
        $cart = Mage::getSingleton('enterprise_checkout/cart');
        if (!$cart instanceof Enterprise_Checkout_Model_Cart) {
            Mage::throwException('Unable to load enterprise checkout cart model.');
        }
        return $cart;
    }

    /**
     * Returns cart model for backend
     */
    protected function _getBackendCart(Maho\Event\Observer $observer): Enterprise_Checkout_Model_Cart
    {
        $event = $observer->getEvent();
        $request = $event?->getRequestModel();
        $storeId = null;
        if ($request instanceof Mage_Core_Controller_Request_Http) {
            $storeId = $request->getParam('storeId');
            $storeId ??= $request->getParam('store_id');
        }
        $cart = $this->_getCart()
            ->setContext(Enterprise_Checkout_Model_Cart::CONTEXT_ADMIN_ORDER)
            ->setCurrentStore($storeId);
        $session = $event?->getSession();
        if ($session instanceof Mage_Core_Model_Session_Abstract) {
            $cart->setSession($session);
        }
        return $cart;
    }

    /**
     * Check submitted SKUs from the form or from the error grid
     */
    #[Maho\Config\Observer(
        'adminhtml_sales_order_create_process_data_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_checkout_add_by_sku',
    )]
    public function addBySku(Maho\Event\Observer $observer): void
    {
        $request = $observer->getEvent()?->getRequestModel();
        if (!$request instanceof Mage_Core_Controller_Request_Http) {
            return;
        }
        $cart = $this->_getBackendCart($observer);

        $removeFailed = $request->getPost('sku_remove_failed');

        if ($removeFailed || $request->getPost('from_error_grid')) {
            $cart->removeAllAffectedItems();
            if ($removeFailed) {
                return;
            }
        }

        $sku = $request->getPost('remove_sku', false);

        if ($sku) {
            $this->_getBackendCart($observer)->removeAffectedItem((string) $sku);
            return;
        }

        $addBySkuItems = $request->getPost(Enterprise_Checkout_Block_Adminhtml_Sku_Abstract::LIST_TYPE, []);
        $items = $request->getPost('item', []);
        if (!is_array($addBySkuItems) || !$addBySkuItems) {
            return;
        }
        if (!is_array($items)) {
            $items = [];
        }
        foreach ($addBySkuItems as $id => $params) {
            if (!is_array($params)) {
                continue;
            }
            $sku = (string) ($params['sku'] ?? $id);
            $qty = $params['qty'] ?? '';
            $config = isset($items[$id]) && is_array($items[$id]) ? $items[$id] : [];
            $cart->prepareAddProductBySku($sku, $qty, $config);
        }
        $orderCreateModel = $observer->getEvent()?->getOrderCreateModel();
        $cart->saveAffectedProducts(
            $orderCreateModel instanceof Mage_Checkout_Model_Cart_Interface ? $orderCreateModel : null,
            false,
        );
        // Successfully added SKU items are already saved in saveAffectedProducts(). Avoid duplicate saving.
        $request->setPost('item', []);
    }

    /**
     * Upload and parse CSV file with SKUs
     */
    #[Maho\Config\Observer(
        'adminhtml_sales_order_create_process_data_before',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_checkout_upload_sku_csv',
    )]
    public function uploadSkuCsv(Maho\Event\Observer $observer): void
    {
        /** @var Enterprise_Checkout_Helper_Data $helper */
        $helper = Mage::helper('enterprise_checkout');
        $request = $observer->getEvent()?->getRequestModel();
        if (!$request instanceof Mage_Core_Controller_Request_Http) {
            return;
        }
        $session = $observer->getEvent()?->getSession();
        $rows = $helper->isSkuFileUploaded($request)
            ? $helper->processSkuFileUploading(
                $session instanceof Mage_Core_Model_Session_Abstract ? $session : null,
            )
            : [];
        if (empty($rows)) {
            return;
        }

        $orderCreateModel = $observer->getEvent()?->getOrderCreateModel();
        $cart = $this->_getBackendCart($observer);
        $cart->prepareAddProductsBySku($rows);
        $cart->saveAffectedProducts(
            $orderCreateModel instanceof Mage_Checkout_Model_Cart_Interface ? $orderCreateModel : null,
            false,
        );
    }

    /**
     * Create layout handle for SKU failed products
     */
    #[Maho\Config\Observer(
        'controller_action_layout_load_before',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_checkout_create_sku_error_handle_layout',
    )]
    public function createSkuErrorHandleLayout(Maho\Event\Observer $observer): void
    {
        $layout = $observer->getEvent()?->getLayout();
        if (!$layout instanceof Mage_Core_Model_Layout) {
            return;
        }

        $affectedItems = $this->_getCart()->getFailedItems();
        if (!empty($affectedItems)) {
            $update = $layout->getUpdate();
            if ($update) {
                $update->addHandle(Enterprise_Checkout_Helper_Data::SKU_FAILED_PRODUCTS_HANDLE);
            }
        }
    }

    /**
     * Copy real address to the quote
     */
    protected function _copyAddress(
        Mage_Sales_Model_Quote $quote,
        Mage_Sales_Model_Quote_Address $realAddress,
    ): Mage_Sales_Model_Quote_Address {
        $address = Mage::getModel('sales/quote_address');
        if (!$address instanceof Mage_Sales_Model_Quote_Address) {
            Mage::throwException('Unable to load quote address model.');
        }
        $address->setData($realAddress->getData());
        $address
            ->setId(null)
            ->unsEntityId()
            ->unsetData('cached_items_nominal')
            ->unsetData('cached_items_nonnominal')
            ->unsetData('cached_items_all')
            ->setQuote($quote);
        return $address;
    }

    /**
     * Calculate failed items quote-related data
     */
    #[Maho\Config\Observer(
        'controller_action_layout_generate_blocks_before',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_checkout_collect_totals_failed_items',
    )]
    public function collectTotalsFailedItems(Maho\Event\Observer $observer): void
    {
        $action = $observer->getEvent()?->getAction();
        if (!$action instanceof Mage_Core_Controller_Varien_Action
            || $action->getFullActionName() !== 'checkout_cart_index'
        ) {
            return;
        }

        /** @var Mage_Sales_Model_Quote $realQuote */
        $realQuote = Mage::getSingleton('sales/quote');
        $affectedItems = $this->_getCart()->getFailedItems();
        if (empty($affectedItems)) {
            return;
        }

        $quote = Mage::getModel('sales/quote');
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return;
        }
        $collection = Mage::getModel('sales/quote_item')->getCollection();
        if (!$collection instanceof Mage_Sales_Model_Resource_Quote_Item_Collection) {
            return;
        }
        $collection->setQuote($quote);

        /** @var Enterprise_Checkout_Helper_Data $helper */
        $helper = Mage::helper('enterprise_checkout');
        foreach ($helper->getFailedItems(false) as $item) {
            if ((float) $item->getQty() <= 0) {
                $item->setSkuRequestedQty($item->getQty());
                $item->setData('qty', 1);
            }
            $item->setQuote($quote);
            $collection->addItem($item);
        }

        $quote->preventSaving()->setItemsCollection($collection);

        $quote->setShippingAddress($this->_copyAddress($quote, $realQuote->getShippingAddress()));
        $quote->setBillingAddress($this->_copyAddress($quote, $realQuote->getBillingAddress()));
        $quote->setTotalsCollectedFlag(false)->collectTotals();

        foreach ($quote->getAllItems() as $item) {
            if ($item->hasSkuRequestedQty()) {
                $item->setData('qty', $item->getSkuRequestedQty());
            }
        }
    }

    /**
     * Add link to cart in cart sidebar to view grid with failed products
     */
    #[Maho\Config\Observer(
        'core_block_abstract_to_html_before',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_checkout_add_cart_link',
    )]
    public function addCartLink(Maho\Event\Observer $observer): void
    {
        $block = $observer->getEvent()?->getBlock();
        if (!$block instanceof Mage_Checkout_Block_Cart_Sidebar) {
            return;
        }

        $failedItemsCount = count($this->_getCart()->getFailedItems());
        if ($failedItemsCount > 0) {
            $block->setAllowCartLink(true);
            $block->setCartEmptyMessage(
                Mage::helper('enterprise_checkout')->__('You have %d item(s) requiring attention.', $failedItemsCount),
            );
        }
    }
}
