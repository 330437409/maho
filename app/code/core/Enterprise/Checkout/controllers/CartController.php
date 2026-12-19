<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Enterprise checkout cart controller
 */
class Enterprise_Checkout_CartController extends Mage_Checkout_CartController
{
    /**
     * Disable frontend-only checks that do not apply in this controller
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        return $this;
    }

    /**
     * Retrieve helper instance
     */
    protected function _getHelper(): Enterprise_Checkout_Helper_Data
    {
        $helper = Mage::helper('enterprise_checkout');
        if (!$helper instanceof Enterprise_Checkout_Helper_Data) {
            Mage::throwException('Unable to load enterprise checkout helper.');
        }
        return $helper;
    }

    /**
     * Get failed items cart model instance
     */
    protected function _getFailedItemsCart(): Enterprise_Checkout_Model_Cart
    {
        $cart = Mage::getSingleton('enterprise_checkout/cart');
        if (!$cart instanceof Enterprise_Checkout_Model_Cart) {
            Mage::throwException('Unable to load enterprise checkout cart model.');
        }
        return $cart->setContext(Enterprise_Checkout_Model_Cart::CONTEXT_FRONTEND);
    }

    /**
     * Add to cart products whose SKU is specified in request
     */
    #[Maho\Config\Route('/checkout/cart/advancedAdd', methods: ['POST'])]
    public function advancedAddAction(): void
    {
        if (!$this->_validateFormKey()) {
            $this->_redirect('checkout/cart');
            return;
        }
        $request = $this->getRequest();
        if (!$request) {
            return;
        }
        $helper = $this->_getHelper();
        $items = $request->getParam('items');
        if (!is_array($items)) {
            $items = [];
        }
        foreach ($items as $k => $item) {
            if (!is_array($item) || empty($item['sku'])) {
                unset($items[$k]);
            }
        }
        if (empty($items) && !$helper->isSkuFileUploaded($request)) {
            $this->_getSession()->addError($helper->getSkuEmptyDataMessageText());
            $this->_redirect('checkout/cart');
            return;
        }

        try {
            // perform data
            $cart = $this->_getFailedItemsCart()
                ->prepareAddProductsBySku($items)
                ->saveAffectedProducts();

            $this->_getSession()->addMessages($cart->getMessages());

            if ($cart->hasErrorMessage()) {
                Mage::throwException($cart->getErrorMessage());
            }
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addException($e, $e->getMessage());
        }

        $this->_redirect('checkout/cart');
    }

    /**
     * Add failed items to cart
     */
    #[Maho\Config\Route('/checkout/cart/addFailedItems', methods: ['POST'])]
    public function addFailedItemsAction(): void
    {
        if (!$this->_validateFormKey()) {
            $this->_redirect('checkout/cart');
            return;
        }
        $request = $this->getRequest();
        if (!$request) {
            return;
        }
        $failedItemsCart = $this->_getFailedItemsCart()->removeAllAffectedItems();
        $failedItems = $request->getParam('failed', []);
        if (is_array($failedItems)) {
            foreach ($failedItems as $data) {
                if (!is_array($data)) {
                    continue;
                }
                $data += ['sku' => '', 'qty' => ''];
                $sku = is_scalar($data['sku']) ? (string) $data['sku'] : '';
                $qty = is_scalar($data['qty']) ? $data['qty'] : '';
                $failedItemsCart->prepareAddProductBySku($sku, $qty);
            }
        }
        $failedItemsCart->saveAffectedProducts();
        $this->_redirect('checkout/cart');
    }

    /**
     * Remove failed item from storage
     */
    #[Maho\Config\Route('/checkout/cart/removeFailed', methods: ['GET'])]
    public function removeFailedAction(): void
    {
        $request = $this->getRequest();
        $sku = $request?->getParam('sku');
        $removed = $this->_getFailedItemsCart()->removeAffectedItem(
            Mage::helper('core/url')->urlDecode(is_scalar($sku) ? (string) $sku : ''),
        );

        if ($removed) {
            $this->_getSession()->addSuccess(
                $this->__('Item was successfully removed.'),
            );
        }

        $this->_redirect('checkout/cart');
    }

    /**
     * Remove all failed items from storage
     */
    #[Maho\Config\Route('/checkout/cart/removeAllFailed', methods: ['GET'])]
    public function removeAllFailedAction(): void
    {
        $this->_getFailedItemsCart()->removeAllAffectedItems();
        $this->_getSession()->addSuccess(
            $this->__('Items were successfully removed.'),
        );
        $this->_redirect('checkout/cart');
    }

    /**
     * Configure failed item options
     */
    #[Maho\Config\Route('/checkout/cart/configureFailed', methods: ['GET'])]
    public function configureFailedAction(): void
    {
        $request = $this->getRequest();
        $id = (int) ($request?->getParam('id') ?? 0);
        $qty = $request?->getParam('qty', 1) ?? 1;

        try {
            $params = new Maho\DataObject();
            $params->setCategoryId(false);
            $params->setConfigureMode(true);

            $buyRequest = new Maho\DataObject([
                'product' => $id,
                'qty' => $qty,
            ]);

            $params->setBuyRequest($buyRequest);

            Mage::helper('catalog/product_view')->prepareAndRender($id, $this, $params);
        } catch (Mage_Core_Exception $e) {
            $this->_getCustomerSession()->addError($e->getMessage());
            $this->_redirect('*');
        } catch (Exception $e) {
            $this->_getCustomerSession()->addError($this->__('Cannot configure product'));
            Mage::logException($e);
            $this->_redirect('*');
        }
    }

    /**
     * Update failed items options data and add it to cart
     */
    #[Maho\Config\Route('/checkout/cart/updateFailedItemOptions', methods: ['POST'])]
    public function updateFailedItemOptionsAction(): void
    {
        $hasError = false;
        $request = $this->getRequest();
        if (!$request) {
            return;
        }
        $id = (int) $request->getParam('id');
        $buyRequest = new Maho\DataObject($request->getParams());
        try {
            $cart = $this->_getCart();

            $product = Mage::getModel('catalog/product');
            if (!$product instanceof Mage_Catalog_Model_Product) {
                Mage::throwException($this->__('Cannot add product'));
            }
            $product->setStoreId(Mage::app()->getStore()->getId())->load($id);

            $cart->addProduct($product, $buyRequest)->save();

            $this->_getFailedItemsCart()->removeAffectedItem((string) $request->getParam('sku'));

            if (!$this->_getSession()->getNoCartRedirect(true)) {
                if (!$cart->getQuote()?->getHasError()) {
                    $productName = Mage::helper('core')->escapeHtml($product->getName());
                    $message = $this->__('%s was added to your shopping cart.', $productName);
                    $this->_getSession()->addSuccess($message);
                }
            }
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
            $hasError = true;
        } catch (Exception $e) {
            $this->_getSession()->addError($this->__('Cannot add product'));
            Mage::logException($e);
            $hasError = true;
        }

        $sku = $buyRequest->getSku();
        if ($hasError) {
            $this->_redirect('checkout/cart/configureFailed', ['id' => $id, 'sku' => $sku]);
        } else {
            $this->_redirect('checkout/cart');
        }
    }
}
