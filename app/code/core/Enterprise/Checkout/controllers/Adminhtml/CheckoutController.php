<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Admin Checkout index controller
 */
class Enterprise_Checkout_Adminhtml_CheckoutController extends Mage_Adminhtml_Controller_Action
{
    /**
     * Flag that indicates whether page must be reloaded with correct params or not
     */
    protected bool $_redirectFlag = false;

    /**
     * Return Checkout model as singleton
     */
    public function getCartModel(): Enterprise_Checkout_Model_Cart
    {
        $cart = Mage::getSingleton('enterprise_checkout/cart');
        if (!$cart instanceof Enterprise_Checkout_Model_Cart) {
            Mage::throwException('Unable to load enterprise checkout cart model.');
        }
        $session = Mage::getSingleton('adminhtml/session');
        if ($session instanceof Mage_Core_Model_Session_Abstract) {
            $cart->setSession($session);
        }
        $request = $this->getRequest();
        return $cart
            ->setContext(Enterprise_Checkout_Model_Cart::CONTEXT_ADMIN_CHECKOUT)
            ->setCurrentStore($request ? $request->getPost('store') : null);
    }

    /**
     * Init store based on quote and customer sharing options.
     * Store customer, store and quote to registry.
     *
     * @throws Mage_Core_Exception
     * @throws Enterprise_Checkout_Exception
     */
    protected function _initData(bool $useRedirects = true): static
    {
        $request = $this->getRequest();
        if (!$request) {
            throw new Enterprise_Checkout_Exception(
                Mage::helper('enterprise_checkout')->__('Customer not found'),
            );
        }
        $customerId = $request->getParam('customer');
        $customer = Mage::getModel('customer/customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            throw new Enterprise_Checkout_Exception(
                Mage::helper('enterprise_checkout')->__('Customer not found'),
            );
        }
        $customer->load($customerId);
        if (!$customer->getId()) {
            throw new Enterprise_Checkout_Exception(
                Mage::helper('enterprise_checkout')->__('Customer not found'),
            );
        }

        if (Mage::app()->getStore()->getWebsiteId() == $customer->getWebsiteId()) {
            if ($useRedirects) {
                $this->_getSession()->addError(
                    Mage::helper('enterprise_checkout')->__('Shopping cart management disabled for this customer.'),
                );
                $this->_redirect('*/customer/edit', ['id' => $customer->getId()]);
                $this->_redirectFlag = true;
                return $this;
            }
            throw new Enterprise_Checkout_Exception(
                $this->__('Shopping cart management disabled for this customer.'),
            );
        }

        $cart = $this->getCartModel();
        $cart->setCustomer($customer);

        $storeId = $request->getParam('store');
        if ($storeId !== null && !is_scalar($storeId)) {
            $storeId = null;
        }
        if ($storeId === null || Mage::app()->getStore((int) $storeId)->isAdmin()) {
            $preferredStoreId = $cart->getPreferredStoreId();
            if ($preferredStoreId && $useRedirects) {
                // Redirect to preferred store view
                if ($request->getQuery('isAjax', false) || $request->getQuery('ajax', false)) {
                    $response = $this->getResponse();
                    if ($response) {
                        $response->setBodyJson([
                            'url' => $this->getUrl('*/*/index', [
                                'store' => $preferredStoreId,
                                'customer' => $customerId,
                            ]),
                        ]);
                    }
                } else {
                    $this->_redirect('*/*/index', [
                        'store' => $preferredStoreId,
                        'customer' => $customerId,
                    ]);
                }
                $this->_redirectFlag = true;
                return $this;
            }
            throw new Enterprise_Checkout_Exception($this->__('Store not found.'));
        }
        // try to find quote for selected store
        $storeId = (int) $storeId;
        $cart->setStoreId($storeId);

        $quote = $cart->getQuote();
        if (!$quote) {
            throw new Enterprise_Checkout_Exception($this->__('Store not found.'));
        }

        $store = Mage::app()->getStore($storeId);
        // Currency init
        if ($quote->getId()) {
            $quoteCurrencyCode = $quote->getData('quote_currency_code');
            if ($quoteCurrencyCode != $store->getCurrentCurrencyCode()) {
                $quoteCurrency = Mage::getModel('directory/currency')->load($quoteCurrencyCode);
                if ($quoteCurrency instanceof Mage_Directory_Model_Currency) {
                    $quote->setForcedCurrency($quoteCurrency);
                    $store->setCurrentCurrencyCode((string) $quoteCurrency->getCode());
                }
            }
        } else {
            // customer and addresses should be set to resolve situation when no quote was saved for customer previously
            // otherwise quote would be saved with customer_id = null and zero totals
            $quote->setStore($store)->setCustomer($customer);
            $quote->getBillingAddress();
            $quote->getShippingAddress();
            $quote->save();
        }

        Mage::register('checkout_current_quote', $quote);
        Mage::register('checkout_current_customer', $customer);
        Mage::register('checkout_current_store', $store);

        return $this;
    }

    /**
     * Init store based on quote and customer sharing options.
     * Store customer, store and quote to registry.
     *
     * @deprecated after 1.5.0.0
     * @throws Mage_Core_Exception
     * @throws Enterprise_Checkout_Exception
     */
    protected function _initAction(): static
    {
        return $this->_initData();
    }

    /**
     * Renderer for page title
     */
    protected function _initTitle(): static
    {
        $this->_title($this->__('Customers'))
            ->_title($this->__('Manage Customers'));
        $customer = Mage::registry('checkout_current_customer');
        if ($customer instanceof Mage_Customer_Model_Customer) {
            $this->_title($customer->getName());
        }
        $this->_title($this->__('Shopping Cart'));
        return $this;
    }

    /**
     * Empty page for final errors occurred
     */
    #[Maho\Config\Route('/admin/checkout/error')]
    public function errorAction(): void
    {
        $this->loadLayout();
        $this->_initTitle();
        $this->renderLayout();
    }

    /**
     * Manage shopping cart layout
     */
    #[Maho\Config\Route('/admin/checkout/index')]
    public function indexAction(): void
    {
        try {
            $this->_initData();
            if ($this->_redirectFlag) {
                return;
            }
            $this->loadLayout();
            $this->_initTitle();
            $this->renderLayout();
            return;
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            Mage::logException($e);
            $this->_getSession()->addError(
                Mage::helper('enterprise_checkout')->__('An error has occurred. See error log for details.'),
            );
        }
        $this->_redirect('*/*/error');
    }

    /**
     * Quote items grid ajax callback
     */
    #[Maho\Config\Route('/admin/checkout/cart')]
    public function cartAction(): void
    {
        try {
            $this->_initData();
            if ($this->_redirectFlag) {
                return;
            }
            $this->loadLayout();
            $this->renderLayout();
        } catch (Exception $e) {
            $this->_processException($e);
        }
    }

    /**
     * Add products to quote, ajax
     * Currently not used, as all requests now go through loadBlock action
     */
    #[Maho\Config\Route('/admin/checkout/addToCart')]
    public function addToCartAction(): void
    {
        try {
            $this->_isModificationAllowed();
            $this->_initData();
            if ($this->_redirectFlag) {
                return;
            }

            $cart = $this->getCartModel();
            $customer = Mage::registry('checkout_current_customer');
            $store = Mage::registry('checkout_current_store');

            $request = $this->getRequest();
            $sourceRaw = $request ? $request->getPost('source') : '';
            $source = Mage::helper('core')->jsonDecode(is_string($sourceRaw) ? $sourceRaw : '');

            // Reorder products
            if (is_array($source) && isset($source['source_ordered']) && is_array($source['source_ordered'])) {
                foreach ($source['source_ordered'] as $orderItemId => $qty) {
                    $orderItem = Mage::getModel('sales/order_item')->load((int) $orderItemId);
                    if ($orderItem instanceof Mage_Sales_Model_Order_Item) {
                        $cart->reorderItem($orderItem, (float) $qty);
                    }
                }
                unset($source['source_ordered']);
            }

            // Add new products
            if (is_array($source)) {
                foreach ($source as $products) {
                    if (is_array($products)) {
                        foreach ($products as $productId => $qty) {
                            $cart->addProduct((int) $productId, is_scalar($qty) ? $qty : 1);
                        }
                    }
                }
            }

            // Collect quote totals and save it
            $cart->saveQuote();

            // Remove items from wishlist
            if (is_array($source) && isset($source['source_wishlist']) && is_array($source['source_wishlist'])
                && $customer instanceof Mage_Customer_Model_Customer
                && $store instanceof Mage_Core_Model_Store
            ) {
                $wishlist = Mage::getModel('wishlist/wishlist')->loadByCustomer($customer);
                if ($wishlist instanceof Mage_Wishlist_Model_Wishlist && $wishlist->getId()) {
                    $wishlist->setStore($store)
                        ->setSharedStoreIds($store->getWebsite()?->getStoreIds() ?? []);
                    $quoteProductIds = [];
                    $cartQuote = $cart->getQuote();
                    if ($cartQuote) {
                        foreach ($cartQuote->getAllItems() as $item) {
                            $quoteProductIds[] = $item->getProductId();
                        }
                    }
                    foreach ($source['source_wishlist'] as $productId => $qty) {
                        if (in_array($productId, $quoteProductIds)) {
                            $wishlistItem = Mage::getModel('wishlist/item')->loadByProductWishlist(
                                (int) $wishlist->getId(),
                                (int) $productId,
                                $wishlist->getSharedStoreIds(),
                            );
                            if ($wishlistItem instanceof Mage_Wishlist_Model_Item && $wishlistItem->getId()) {
                                $wishlistItem->delete();
                            }
                        }
                    }
                }
            }
        } catch (Exception $e) {
            $this->_processException($e);
        }
    }

    /**
     * Mass update quote items, ajax
     * Currently not used, as all requests now go through loadBlock action
     */
    #[Maho\Config\Route('/admin/checkout/updateItems')]
    public function updateItemsAction(): void
    {
        try {
            $this->_isModificationAllowed();
            $this->_initData();
            if ($this->_redirectFlag) {
                return;
            }
            $request = $this->getRequest();
            $items = $request ? $request->getPost('item', []) : [];
            if (is_array($items) && $items) {
                $this->getCartModel()->updateQuoteItems($items);
            }
            $this->getCartModel()->saveQuote();
        } catch (Exception $e) {
            $this->_processException($e);
        }
    }

    /**
     * Apply/cancel coupon code in quote, ajax
     */
    #[Maho\Config\Route('/admin/checkout/applyCoupon')]
    public function applyCouponAction(): void
    {
        try {
            $this->_isModificationAllowed();
            $this->_initData();
            if ($this->_redirectFlag) {
                return;
            }
            $request = $this->getRequest();
            $code = $request ? $request->getPost('code', '') : '';
            $quote = Mage::registry('checkout_current_quote');
            if (!$quote instanceof Mage_Sales_Model_Quote) {
                Mage::throwException($this->__('Unable to load quote.'));
            }
            $code = is_scalar($code) ? (string) $code : '';
            $quote->setCouponCode($code)
                ->collectTotals()
                ->save();

            $this->loadLayout();
            if (!$quote->getCouponCode()) {
                $couponBlock = $this->getLayout()->getBlock('form_coupon');
                if ($couponBlock instanceof Enterprise_Checkout_Block_Adminhtml_Manage_Form_Coupon) {
                    $couponBlock->setInvalidCouponCode($code);
                }
            }
            $this->renderLayout();
        } catch (Exception $e) {
            $this->_processException($e);
        }
    }

    /**
     * Coupon code block builder
     */
    #[Maho\Config\Route('/admin/checkout/coupon')]
    public function couponAction(): void
    {
        $this->accordionAction();
    }

    /**
     * Common action for accordion grids, ajax
     */
    #[Maho\Config\Route('/admin/checkout/accordion')]
    public function accordionAction(): void
    {
        try {
            $this->_initData();
            if ($this->_redirectFlag) {
                return;
            }
            $this->loadLayout();
            $this->renderLayout();
        } catch (Exception $e) {
            $this->_processException($e);
        }
    }

    /**
     * Redirect to order creation page based on current quote
     */
    #[Maho\Config\Route('/admin/checkout/createOrder')]
    public function createOrderAction(): void
    {
        if (!Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/create')) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Access denied.'));
        }
        try {
            $this->_initData();
            if ($this->_redirectFlag) {
                return;
            }
            $activeQuote = $this->getCartModel()->getQuote();
            if (!$activeQuote) {
                throw new Enterprise_Checkout_Exception($this->__('Unable to load quote.'));
            }
            $quote = $this->getCartModel()->copyQuote($activeQuote);
            if ($quote->getId()) {
                $orderCreate = Mage::getSingleton('adminhtml/sales_order_create');
                if ($orderCreate instanceof Mage_Adminhtml_Model_Sales_Order_Create) {
                    $session = $orderCreate->getSession();
                    if ($session) {
                        $session->setQuoteId($quote->getId())
                            ->setStoreId($quote->getStoreId())
                            ->setCustomerId($quote->getCustomerId());
                    }
                }
            }
            $customer = Mage::registry('checkout_current_customer');
            $store = Mage::registry('checkout_current_store');
            $this->_redirect('*/sales_order_create', [
                'customer_id' => $customer instanceof Mage_Customer_Model_Customer ? $customer->getId() : null,
                'store_id' => $store instanceof Mage_Core_Model_Store ? $store->getId() : null,
            ]);
            return;
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            Mage::logException($e);
            $this->_getSession()->addError(
                Mage::helper('enterprise_checkout')->__('An error has occurred. See error log for details.'),
            );
        }
        $this->_redirect('*/*/error');
    }

    /**
     * Catalog products accordion grid callback
     */
    #[Maho\Config\Route('/admin/checkout/products')]
    public function productsAction(): void
    {
        $this->accordionAction();
    }

    /**
     * Wishlist accordion grid callback
     */
    #[Maho\Config\Route('/admin/checkout/viewWishlist')]
    public function viewWishlistAction(): void
    {
        $this->accordionAction();
    }

    /**
     * Compared products accordion grid callback
     */
    #[Maho\Config\Route('/admin/checkout/viewCompared')]
    public function viewComparedAction(): void
    {
        $this->accordionAction();
    }

    /**
     * Recently compared products accordion grid callback
     */
    #[Maho\Config\Route('/admin/checkout/viewRecentlyCompared')]
    public function viewRecentlyComparedAction(): void
    {
        $this->accordionAction();
    }

    /**
     * Recently viewed products accordion grid callback
     */
    #[Maho\Config\Route('/admin/checkout/viewRecentlyViewed')]
    public function viewRecentlyViewedAction(): void
    {
        $this->accordionAction();
    }

    /**
     * Last ordered items accordion grid callback
     */
    #[Maho\Config\Route('/admin/checkout/viewOrdered')]
    public function viewOrderedAction(): void
    {
        $this->accordionAction();
    }

    /**
     * Ajax handler to response configuration fieldset of composite product in order
     */
    #[Maho\Config\Route('/admin/checkout/configureProductToAdd')]
    public function configureProductToAddAction(): void
    {
        $this->_initData();
        $customer = Mage::registry('checkout_current_customer');
        $store = Mage::registry('checkout_current_store');

        $storeId = ($store instanceof Mage_Core_Model_Store) ? $store->getId() : (int) $store;
        $customerId = ($customer instanceof Mage_Customer_Model_Customer) ? $customer->getId() : (int) $customer;

        // Prepare data
        $request = $this->getRequest();
        $productId = (int) ($request ? $request->getParam('id') : 0);

        $configureResult = new Maho\DataObject();
        $configureResult->setOk(true)
            ->setProductId($productId)
            ->setCurrentStoreId($storeId)
            ->setCurrentCustomerId($customerId);

        // Render page
        /** @var Mage_Adminhtml_Helper_Catalog_Product_Composite $helper */
        $helper = Mage::helper('adminhtml/catalog_product_composite');
        // During order creation in the backend admin has ability to add any products to order
        Mage::helper('catalog/product')->setSkipSaleableCheck(true);
        $helper->renderConfigureResult($this, $configureResult);
    }

    /**
     * Ajax handler to configure item in wishlist
     */
    #[Maho\Config\Route('/admin/checkout/configureWishlistItem')]
    public function configureWishlistItemAction(): void
    {
        // Prepare data
        $configureResult = new Maho\DataObject();
        try {
            $this->_initData();

            $customer = Mage::registry('checkout_current_customer');
            $customerId = ($customer instanceof Mage_Customer_Model_Customer) ? $customer->getId() : (int) $customer;
            $store = Mage::registry('checkout_current_store');
            $storeId = ($store instanceof Mage_Core_Model_Store) ? $store->getId() : (int) $store;

            $request = $this->getRequest();
            $itemId = (int) ($request ? $request->getParam('id') : 0);
            if (!$itemId) {
                Mage::throwException($this->__('Wishlist item id is not received.'));
            }

            $item = Mage::getModel('wishlist/item')->loadWithOptions($itemId, 'info_buyRequest');
            if (!$item instanceof Mage_Wishlist_Model_Item || !$item->getId()) {
                Mage::throwException($this->__('Wishlist item is not loaded.'));
            }

            $configureResult->setOk(true)
                ->setProductId($item->getProductId())
                ->setBuyRequest($item->getBuyRequest())
                ->setCurrentStoreId($storeId)
                ->setCurrentCustomerId($customerId);
        } catch (Exception $e) {
            $configureResult->setError(true);
            $configureResult->setMessage($e->getMessage());
        }

        // Render page
        /** @var Mage_Adminhtml_Helper_Catalog_Product_Composite $helper */
        $helper = Mage::helper('adminhtml/catalog_product_composite');
        Mage::helper('catalog/product')->setSkipSaleableCheck(true);
        $helper->renderConfigureResult($this, $configureResult);
    }

    /**
     * Ajax handler to configure item in last ordered products
     */
    #[Maho\Config\Route('/admin/checkout/configureOrderedItem')]
    public function configureOrderedItemAction(): void
    {
        // Prepare data
        $configureResult = new Maho\DataObject();
        try {
            $this->_initData();

            $customer = Mage::registry('checkout_current_customer');
            $customerId = ($customer instanceof Mage_Customer_Model_Customer) ? $customer->getId() : (int) $customer;
            $store = Mage::registry('checkout_current_store');
            $storeId = ($store instanceof Mage_Core_Model_Store) ? $store->getId() : (int) $store;

            $request = $this->getRequest();
            $itemId = (int) ($request ? $request->getParam('id') : 0);
            if (!$itemId) {
                Mage::throwException($this->__('Ordered item id is not received.'));
            }

            $item = Mage::getModel('sales/order_item')->load($itemId);
            if (!$item instanceof Mage_Sales_Model_Order_Item || !$item->getId()) {
                Mage::throwException($this->__('Ordered item is not loaded.'));
            }

            $configureResult->setOk(true)
                ->setProductId($item->getProductId())
                ->setBuyRequest($item->getBuyRequest())
                ->setCurrentStoreId($storeId)
                ->setCurrentCustomerId($customerId);
        } catch (Exception $e) {
            $configureResult->setError(true);
            $configureResult->setMessage($e->getMessage());
        }

        // Render page
        /** @var Mage_Adminhtml_Helper_Catalog_Product_Composite $helper */
        $helper = Mage::helper('adminhtml/catalog_product_composite');
        Mage::helper('catalog/product')->setSkipSaleableCheck(true);
        $helper->renderConfigureResult($this, $configureResult);
    }

    /**
     * Process exceptions in ajax requests
     */
    protected function _processException(Exception $e): void
    {
        if ($e instanceof Mage_Core_Exception) {
            $result = ['error' => $e->getMessage()];
        } else {
            Mage::logException($e);
            $result = [
                'error' => Mage::helper('enterprise_checkout')->__('An error has occurred. See error log for details.'),
            ];
        }
        $response = $this->getResponse();
        if ($response) {
            $response->setBodyJson($result);
        }
    }

    /**
     * ACL check for quote modifications
     */
    protected function _isModificationAllowed(): void
    {
        if (!Mage::getSingleton('admin/session')->isAllowed('sales/enterprise_checkout/update')) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Access denied.'));
        }
    }

    /**
     * ACL check for admin
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        $session = Mage::getSingleton('admin/session');
        return (bool) ($session->isAllowed('sales/enterprise_checkout/view')
            || $session->isAllowed('sales/enterprise_checkout/update'));
    }

    /**
     * Configure quote items
     */
    #[Maho\Config\Route('/admin/checkout/configureQuoteItems')]
    public function configureQuoteItemsAction(): void
    {
        $this->_initData();

        // Prepare data
        $configureResult = new Maho\DataObject();
        try {
            $request = $this->getRequest();
            $quoteItemId = (int) ($request ? $request->getParam('id') : 0);

            if (!$quoteItemId) {
                Mage::throwException($this->__('Quote item id is not received.'));
            }

            $quoteItem = Mage::getModel('sales/quote_item')->load($quoteItemId);
            if (!$quoteItem instanceof Mage_Sales_Model_Quote_Item || !$quoteItem->getId()) {
                Mage::throwException($this->__('Quote item is not loaded.'));
            }

            $configureResult->setOk(true);
            $optionCollection = Mage::getModel('sales/quote_item_option')->getCollection()
                ->addItemFilter([$quoteItemId]);
            $quoteItem->setOptions($optionCollection->getOptionsByItem($quoteItem));

            $configureResult->setBuyRequest($quoteItem->getBuyRequest());
            $configureResult->setCurrentStoreId($quoteItem->getStoreId());
            $configureResult->setProductId($quoteItem->getProductId());
            $sessionQuote = Mage::getSingleton('adminhtml/session_quote');
            $configureResult->setCurrentCustomerId($sessionQuote->getCustomerId());
        } catch (Exception $e) {
            $configureResult->setError(true);
            $configureResult->setMessage($e->getMessage());
        }

        // Render page
        /** @var Mage_Adminhtml_Helper_Catalog_Product_Composite $helper */
        $helper = Mage::helper('adminhtml/catalog_product_composite');
        Mage::helper('catalog/product')->setSkipSaleableCheck(true);
        $helper->renderConfigureResult($this, $configureResult);
    }

    /**
     * Reload quote
     */
    protected function _reloadQuote(): static
    {
        $cart = $this->getCartModel();
        $quote = $cart->getQuote();
        if ($quote) {
            $id = $quote->getId();
            $quote->load($id);
        }
        return $this;
    }

    /**
     * Loading page block
     */
    #[Maho\Config\Route('/admin/checkout/loadBlock')]
    public function loadBlockAction(): void
    {
        $criticalException = false;
        try {
            $this->_initData(false)
                ->_processData();
        } catch (Exception $e) {
            if ($e instanceof Enterprise_Checkout_Exception) {
                $this->_getSession()->addError($e->getMessage());
                $criticalException = true;
            } else {
                $this->_reloadQuote();
                if ($e instanceof Mage_Core_Exception) {
                    $this->_getSession()->addError($e->getMessage());
                } else {
                    $this->_getSession()->addException($e, $e->getMessage());
                }
            }
        }

        $request = $this->getRequest();
        $asJson = $request ? $request->getParam('json') : null;
        $block = $request ? $request->getParam('block') : null;

        $layout = $this->getLayout();
        $update = $layout->getUpdate();
        if (!$update) {
            return;
        }
        if ($asJson) {
            $update->addHandle('adminhtml_checkout_manage_load_block_json');
        } else {
            $update->addHandle('adminhtml_checkout_manage_load_block_plain');
        }

        if (is_string($block) && $block !== '') {
            $blocks = explode(',', $block);
            if ($asJson && !in_array('message', $blocks, true)) {
                $blocks[] = 'message';
            }

            foreach ($blocks as $blockName) {
                if ($criticalException && $blockName !== 'message') {
                    continue;
                }
                $update->addHandle('adminhtml_checkout_manage_load_block_' . $blockName);
            }
        }

        $this->loadLayoutUpdates()->generateLayoutXml()->generateLayoutBlocks();
        $contentBlock = $layout->getBlock('content');
        $result = $contentBlock ? $contentBlock->toHtml() : '';
        if ($request && $request->getParam('as_js_varname')) {
            Mage::getSingleton('adminhtml/session')->setUpdateResult($result);
            $this->_redirect('*/*/showUpdateResult');
        } elseif ($asJson) {
            $this->getResponse()?->setBodyJson($result);
        } else {
            $this->getResponse()?->setBody($result);
        }
    }

    /**
     * Returns item info by list and list item id.
     * Returned object has following keys: product_id (null if no item found), buy_request (Maho\DataObject)
     */
    protected function _getListItemInfo(string $listType, int|string $itemId): Maho\DataObject
    {
        $productId = null;
        $buyRequest = new Maho\DataObject();
        switch ($listType) {
            case 'wishlist':
                $item = Mage::getModel('wishlist/item')->loadWithOptions($itemId, 'info_buyRequest');
                if ($item instanceof Mage_Wishlist_Model_Item && $item->getId()) {
                    $productId = $item->getProductId();
                    $buyRequest = $item->getBuyRequest();
                }
                break;
            case 'ordered':
                $item = Mage::getModel('sales/order_item')->load((int) $itemId);
                if ($item instanceof Mage_Sales_Model_Order_Item && $item->getId()) {
                    $productId = $item->getProductId();
                    $buyRequest = $item->getBuyRequest();
                }
                break;
            default:
                $productId = (int) $itemId;
                break;
        }

        return new Maho\DataObject(['product_id' => $productId, 'buy_request' => $buyRequest]);
    }

    /**
     * Wrapper for _getListItemInfo() that supports additional list types (add_by_sku, errors)
     *
     * @param array<string, mixed> $info
     */
    protected function _getInfoForListItem(
        string $listType,
        int|string $itemId,
        array $info,
    ): Maho\DataObject|false {
        $buyRequest = new Maho\DataObject();
        switch ($listType) {
            case Enterprise_Checkout_Block_Adminhtml_Sku_Abstract::LIST_TYPE:
                $info['sku'] = $itemId;
                // no break
            case Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Abstract::LIST_TYPE:
                if (!isset($info['sku']) || (string) $info['sku'] === '') { // Allow SKU == '0'
                    return false;
                }
                $qty = $info['qty'] ?? '';
                $item = $this->getCartModel()->prepareAddProductBySku(
                    (string) $info['sku'],
                    is_scalar($qty) ? $qty : '',
                    $info,
                );
                if (($item['code'] ?? '') != Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS) {
                    return false;
                }
                $productId = $item['item']['id'] ?? null;
                break;

            default:
                return $this->_getListItemInfo($listType, $itemId);
        }
        return new Maho\DataObject(['product_id' => $productId, 'buy_request' => $buyRequest]);
    }

    /**
     * Processing request data
     */
    protected function _processData(): static
    {
        $request = $this->getRequest();
        if (!$request) {
            return $this;
        }
        $cart = $this->getCartModel();

        /**
         * Update quote items
         */
        if ($request->getPost('update_items')) {
            if ((int) $request->getPost('empty_customer_cart') == 1) {
                // Empty customer's shopping cart
                $quote = $cart->getQuote();
                if ($quote) {
                    $quote->removeAllItems()->collectTotals()->save();
                }
            } else {
                $items = $request->getPost('item', []);
                if (!is_array($items)) {
                    $items = [];
                }
                $items = $this->_processFiles($items);
                $cart->updateQuoteItems($items);
                $quote = $cart->getQuote();
                if ($quote && $quote->getHasError()) {
                    foreach ($quote->getErrors() as $error) {
                        /* @var $error Mage_Core_Model_Message_Error */
                        if ($error instanceof Mage_Core_Model_Message_Abstract) {
                            Mage::getSingleton('adminhtml/session')->addError($error->getText());
                        }
                    }
                }
            }
        }

        if ($request->getPost('sku_remove_failed')) {
            // "Remove all" button on error grid has been pressed: remove items from "add-by-SKU" queue
            $cart->removeAllAffectedItems();
        }

        $sku = $request->getPost('remove_sku', false);
        if ($sku) {
            $cart->removeAffectedItem((string) $sku);
        }

        /**
         * Add products from different lists
         */
        $skuListTypes = [
            Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Abstract::LIST_TYPE,
            Enterprise_Checkout_Block_Adminhtml_Sku_Abstract::LIST_TYPE,
        ];
        $listTypes = $request->getPost('configure_complex_list_types');
        if (is_string($listTypes) && $listTypes !== '') {
            /** @var Mage_Catalog_Helper_Product $productHelper */
            $productHelper = Mage::helper('catalog/product');
            $listTypes = array_filter(
                explode(',', $listTypes),
                static fn(string $value): bool => $value !== '',
            );
            if (in_array(Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Abstract::LIST_TYPE, $listTypes, true)) {
                // If results came from SKU error grid - clean them (submitted results are going to be re-checked)
                $cart->removeAllAffectedItems();
            }
            $listItems = $request->getPost('list');
            foreach ($listTypes as $listType) {
                if (!isset($listItems[$listType])
                    || !is_array($listItems[$listType])
                    || !isset($listItems[$listType]['item'])
                    || !is_array($listItems[$listType]['item'])
                ) {
                    continue;
                }

                $items = $listItems[$listType]['item'];

                foreach ($items as $itemId => $info) {
                    if (!is_array($info)) {
                        $info = []; // For sure to filter incoming data
                    }

                    $itemInfo = $this->_getInfoForListItem((string) $listType, $itemId, $info);
                    if (!$itemInfo) {
                        continue;
                    }

                    $currentConfig = $itemInfo->getBuyRequest();
                    if (!$currentConfig instanceof Maho\DataObject) {
                        $currentConfig = new Maho\DataObject();
                    }
                    if (isset($info['_config_absent'])) {
                        // User has added items without configuration (using multiple checkbox control)
                        // Try to use configs from list
                        if (isset($info['qty'])) {
                            $currentConfig->setQty($info['qty']);
                        }
                        $config = $currentConfig->getData();
                    } else {
                        $params = [
                            'files_prefix' => 'list_' . $listType . '_item_' . $itemId . '_',
                            'current_config' => $currentConfig,
                        ];
                        $config = $productHelper->addParamsToBuyRequest($info, $params)->toArray();
                    }
                    if (in_array($listType, $skuListTypes, true)) {
                        // Items will be later added to cart using saveAffectedProducts()
                        $cart->setAffectedItemConfig((string) $itemId, $config);
                    } else {
                        try {
                            $cart->addProduct((int) $itemInfo->getProductId(), $config);
                        } catch (Mage_Core_Exception $e) {
                            Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
                        } catch (Exception $e) {
                            Mage::logException($e);
                        }
                    }
                }
            }
        }

        if (is_array($listTypes) && array_intersect($listTypes, $skuListTypes)) {
            // We need to save products to enterprise_checkout/cart instead of checkout/cart
            $cart->saveAffectedProducts($cart, false);
        }

        /**
         * Remove quote item
         */
        $removeItemId = (int) $request->getPost('remove_item');
        $removeFrom = (string) $request->getPost('from');
        if ($removeItemId && $removeFrom) {
            $cart->removeItem($removeItemId, $removeFrom);
        }

        /**
         * Move quote item
         */
        $moveItemId = (int) $request->getPost('move_item');
        $moveTo = (string) $request->getPost('to');
        if ($moveItemId && $moveTo) {
            $cart->moveQuoteItem($moveItemId, $moveTo);
        }

        $cart->saveQuote();

        return $this;
    }

    /**
     * Process buyRequest file options of items
     *
     * @param array<int|string, mixed> $items
     * @return array<int|string, mixed>
     */
    protected function _processFiles(array $items): array
    {
        /** @var Mage_Catalog_Helper_Product $productHelper */
        $productHelper = Mage::helper('catalog/product');
        foreach ($items as $id => $item) {
            if (!is_array($item)) {
                continue;
            }
            $buyRequest = new Maho\DataObject($item);
            $params = ['files_prefix' => 'item_' . $id . '_'];
            $buyRequest = $productHelper->addParamsToBuyRequest($buyRequest, $params);
            if ($buyRequest->hasData()) {
                $items[$id] = $buyRequest->toArray();
            }
        }
        return $items;
    }

    /**
     * Show item update result from loadBlockAction to prevent popup alert with resend data question
     */
    #[Maho\Config\Route('/admin/checkout/showUpdateResult')]
    public function showUpdateResultAction(): void
    {
        $session = Mage::getSingleton('adminhtml/session');
        if ($session->hasUpdateResult() && is_scalar($session->getUpdateResult())) {
            $this->getResponse()?->setBody((string) $session->getUpdateResult());
            $session->unsUpdateResult();
        } else {
            $session->unsUpdateResult();
        }
    }

    /**
     * Upload and parse CSV file with SKUs and quantity
     */
    #[Maho\Config\Route('/admin/checkout/uploadSkuCsv')]
    public function uploadSkuCsvAction(): void
    {
        try {
            $this->_initData();
        } catch (Mage_Core_Exception $e) {
            Mage::logException($e);
            $this->_redirect('*/customer');
            $this->_redirectFlag = true;
        }
        if ($this->_redirectFlag) {
            return;
        }

        /** @var Enterprise_Checkout_Helper_Data $helper */
        $helper = Mage::helper('enterprise_checkout');
        $request = $this->getRequest();
        if (!$request) {
            return;
        }
        $rows = $helper->isSkuFileUploaded($request)
            ? $helper->processSkuFileUploading($this->_getSession())
            : [];

        $items = $request->getPost('add_by_sku');
        if (!is_array($items)) {
            $items = [];
        }
        $result = [];
        foreach ($items as $sku => $qty) {
            if (is_array($qty) && array_key_exists('qty', $qty)) {
                $result[] = ['sku' => $sku, 'qty' => $qty['qty']];
            } elseif (is_scalar($qty)) {
                $result[] = ['sku' => $sku, 'qty' => $qty];
            }
        }
        foreach ($rows as $row) {
            $result[] = $row;
        }

        if (!empty($result)) {
            $cart = $this->getCartModel();
            $cart->prepareAddProductsBySku($result);
            $cart->saveAffectedProducts($this->getCartModel(), true);
        }

        $this->_redirectReferer();
    }
}
