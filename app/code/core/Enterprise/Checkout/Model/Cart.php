<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Admin Checkout cart processing model
 *
 * @method bool hasErrorMessage()
 * @method string getErrorMessage()
 * @method $this setErrorMessage(string $message)
 */
class Enterprise_Checkout_Model_Cart extends Maho\DataObject implements Mage_Checkout_Model_Cart_Interface
{
    public const string CONTEXT_ADMIN_ORDER = 'admin_order';
    public const string CONTEXT_ADMIN_CHECKOUT = 'admin_checkout';
    public const string CONTEXT_FRONTEND = 'frontend';

    protected ?string $_context = null;
    protected ?Mage_Sales_Model_Quote $_quote = null;
    protected ?Mage_Customer_Model_Customer $_customer = null;

    /**
     * List of result errors
     *
     * @var list<string>
     */
    protected array $_resultErrors = [];

    /**
     * List of currently affected item SKUs
     *
     * @var list<string>
     */
    protected array $_currentlyAffectedItems = [];

    /**
     * Configs of currently affected items
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $_affectedItemsConfig = [];

    /**
     * Customer cart instance
     */
    protected ?Mage_Sales_Model_Quote $_cart = null;

    /**
     * Customer wishlist instance
     */
    protected Mage_Wishlist_Model_Wishlist|false|null $_wishlist = null;

    /**
     * Product options for configuring
     *
     * @var array<int, int|array<int, int|null>|null>
     */
    protected array $_successOptions = [];

    protected ?Mage_Core_Model_Store $_currentStore = null;
    protected bool $_needCollect = false;
    protected bool $_needCollectCart = false;

    /**
     * Set context of the cart
     */
    public function setContext(string $context): static
    {
        $this->_context = $context;
        return $this;
    }

    /**
     * Setter for $_customer
     */
    public function setCustomer(?Mage_Customer_Model_Customer $customer): static
    {
        if ($customer !== null && $customer->getId()) {
            $this->_customer = $customer;
            $this->_quote = null;
        }
        return $this;
    }

    /**
     * Getter for $_customer
     */
    public function getCustomer(): ?Mage_Customer_Model_Customer
    {
        return $this->_customer;
    }

    /**
     * Return quote store
     */
    public function getStore(): ?Mage_Core_Model_Store
    {
        return $this->_requireQuote()->getStore();
    }

    /**
     * Return current active quote for specified customer
     */
    #[\Override]
    public function getQuote(): ?Mage_Sales_Model_Quote
    {
        if ($this->_quote !== null) {
            return $this->_quote;
        }

        $quote = Mage::getModel('sales/quote');
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return null;
        }
        $this->_quote = $quote;

        if ($this->getCustomer() !== null) {
            $this->_quote
                ->setSharedStoreIds($this->getQuoteSharedStoreIds())
                ->loadByCustomer($this->getCustomer()->getId());
        }

        return $this->_quote;
    }

    protected function _requireQuote(): Mage_Sales_Model_Quote
    {
        $quote = $this->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Unable to load quote.'));
        }
        return $quote;
    }

    /**
     * Sets a different quote model
     */
    #[\Override]
    public function setQuote(Mage_Sales_Model_Quote $quote): static
    {
        $this->_quote = $quote;
        return $this;
    }

    /**
     * Return quote instance depending on current area
     */
    public function getActualQuote(): ?Mage_Sales_Model_Quote
    {
        if (Mage::app()->getStore()->isAdmin()) {
            return Mage::getSingleton('adminhtml/session_quote')->getQuote();
        }
        if (!$this->getCustomer()) {
            $customer = Mage::helper('customer')->getCustomer();
            if ($customer instanceof Mage_Customer_Model_Customer && $customer->getId()) {
                $this->setCustomer($customer);
            }
        }
        return $this->getQuote();
    }

    /**
     * Return appropriate store IDs for retrieving quote in current store.
     * Correct customer shared store IDs when customer has Admin Store.
     *
     * @return list<int>
     */
    public function getQuoteSharedStoreIds(): array
    {
        $storeId = $this->getData('store_id');
        if ($storeId) {
            $website = Mage::app()->getStore((int) $storeId)->getWebsite();
            return $website ? array_map(intval(...), $website->getStoreIds()) : [];
        }
        $customer = $this->getCustomer();
        if (!$customer) {
            return [];
        }
        if ($customer->getSharingConfig()->isWebsiteScope()) {
            $website = Mage::app()->getWebsite((int) $customer->getWebsiteId());
            return array_map(intval(...), $website->getStoreIds());
        }
        return array_map(intval(...), $customer->getSharedStoreIds());
    }

    /**
     * Create quote by demand or return active customer quote if it exists
     */
    public function createQuote(): Mage_Sales_Model_Quote
    {
        $quote = $this->_requireQuote();
        if (!$quote->getId() && $this->getCustomer() !== null) {
            $quote->assignCustomer($this->getCustomer())->save();
        }
        return $quote;
    }

    /**
     * Recollect quote and save it
     */
    #[\Override]
    public function saveQuote(bool $recollect = true): static
    {
        $quote = $this->_requireQuote();
        if (!$quote->getId()) {
            return $this;
        }
        if ($recollect || $this->_needCollect) {
            $quote->collectTotals();
            $this->_needCollect = false;
        }
        $quote->save();
        return $this;
    }

    /**
     * Return preferred non-admin store ID.
     * If customer has active quote - return its store, otherwise try to get customer store or default store.
     */
    public function getPreferredStoreId(): int|false
    {
        $quote = $this->_requireQuote();
        $customer = $this->getCustomer();

        if ($quote->getId() && $quote->getStoreId()) {
            $storeId = $quote->getStoreId();
        } elseif ($customer !== null && $customer->getStoreId() && $customer->getStore() !== null
            && !$customer->getStore()->isAdmin()
        ) {
            $storeId = $customer->getStoreId();
        } else {
            $customerStoreIds = $this->getQuoteSharedStoreIds();
            $storeId = array_shift($customerStoreIds);
            if (!$storeId || Mage::app()->getStore($storeId)->isAdmin()) {
                $defaultStore = Mage::app()->getAnyStoreView();
                $storeId = $defaultStore ? $defaultStore->getId() : null;
            }
        }

        return $storeId ? (int) $storeId : false;
    }

    /**
     * Add product to current order quote
     *
     * @param Maho\DataObject|array<string, mixed>|int|float|string|null $config
     */
    #[\Override]
    public function addProduct(
        Mage_Catalog_Model_Product|int $product,
        Maho\DataObject|array|string|int|float|null $config = 1,
    ): static {
        if (is_array($config) || $config instanceof Maho\DataObject) {
            if (is_array($config)) {
                $config = new Maho\DataObject($config);
            }
            $qty = (float) $config->getQty();
            $separateSameProducts = true;
        } else {
            $qty = (float) $config;
            $config = new Maho\DataObject();
            $config->setQty($qty);
            $separateSameProducts = false;
        }

        if (!$product instanceof Mage_Catalog_Model_Product) {
            $productId = $product;
            $productModel = Mage::getModel('catalog/product');
            if (!$productModel instanceof Mage_Catalog_Model_Product) {
                Mage::throwException(Mage::helper('adminhtml')->__('Failed to add a product to cart by id "%s".', $productId));
            }
            $store = $this->getStore();
            if ($store) {
                $productModel->setStore($store)->setStoreId($store->getId());
            }
            $product = $productModel->load($productId);
            if (!$product->getId()) {
                Mage::throwException(
                    Mage::helper('adminhtml')->__('Failed to add a product to cart by id "%s".', $productId),
                );
            }
        }

        $stockItem = $product->getStockItem();
        if ($stockItem) {
            if (!$stockItem->getIsQtyDecimal()) {
                $qty = (int) $qty;
            } else {
                $product->setIsQtyDecimal(true);
            }
        }
        $qty = $qty > 0 ? $qty : 1;

        $item = null;
        if (!$separateSameProducts) {
            $item = $this->_requireQuote()->getItemByProduct($product);
            if (!$item) {
                $item = null;
            }
        }
        if ($item) {
            $item->setQty((float) $item->getQty() + $qty);
        } else {
            $item = $this->_requireQuote()->addProduct($product, $config);
            if (is_string($item)) {
                Mage::throwException($item);
            }
            $item->checkData();
        }

        $this->setRecollect(true);
        return $this;
    }

    /**
     * Add new item to quote based on existing order item
     *
     * @throws Mage_Core_Exception
     */
    public function reorderItem(Mage_Sales_Model_Order_Item $orderItem, int|float $qty = 1): Mage_Sales_Model_Quote_Item
    {
        if (!$orderItem->getId()) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Failed to reorder item'));
        }

        $product = Mage::getModel('catalog/product');
        if (!$product instanceof Mage_Catalog_Model_Product) {
            Mage::throwException(Mage::helper('enterprise_checkout')->__('Failed to add a product of order item'));
        }
        $store = $this->getStore();
        $product->setStoreId($store?->getId())->load($orderItem->getProductId());

        if ($product->getId()) {
            $info = $orderItem->getProductOptionByCode('info_buyRequest');
            $info = new Maho\DataObject(is_array($info) ? $info : []);
            $product->setSkipCheckRequiredOption(true);
            $item = $this->createQuote()->addProduct($product, $info);
            if (is_string($item)) {
                Mage::throwException($item);
            }

            $item->setQty((float) $qty);

            $additionalOptions = $orderItem->getProductOptionByCode('additional_options');
            if ($additionalOptions) {
                $item->addOption(new Maho\DataObject([
                    'product' => $item->getProduct(),
                    'code' => 'additional_options',
                    'value' => serialize($additionalOptions),
                ]));
            }

            Mage::dispatchEvent('sales_convert_order_item_to_quote_item', [
                'order_item' => $orderItem,
                'quote_item' => $item,
            ]);

            return $item;
        }

        Mage::throwException(Mage::helper('enterprise_checkout')->__('Failed to add a product of order item'));
    }

    /**
     * Set collect totals flag for quote
     */
    public function setRecollect(bool $flag): static
    {
        $this->_needCollect = $flag;
        return $this;
    }

    /**
     * Recollect totals for customer cart and set recollect totals flag for quote
     */
    public function recollectCart(): static
    {
        if ($this->_needCollectCart === true) {
            $customerCart = $this->getCustomerCart();
            $customerCart?->collectTotals()->save();
            $this->_needCollectCart = false;
        }
        return $this->setRecollect(true);
    }

    /**
     * Adds error of operation either to internal array or directly to session (if set)
     */
    protected function _addResultError(string $message): static
    {
        $this->getSession()->addError($message);
        return $this;
    }

    /**
     * Returns array of errors encountered during previous operations
     *
     * @return list<string>
     */
    protected function getResultErrors(): array
    {
        return $this->_resultErrors;
    }

    /**
     * Clears array of operation errors, so caller will get only errors related to last operation
     */
    protected function clearResultErrors(): static
    {
        $this->_resultErrors = [];
        return $this;
    }

    /**
     * Add multiple products to current order quote
     *
     * @param array<int|string, array<string, mixed>|int|float|string> $products
     */
    public function addProducts(array $products): static|Exception
    {
        foreach ($products as $productId => $config) {
            if (!is_array($config)) {
                $config = ['qty' => $config];
            }
            $config['qty'] = isset($config['qty']) ? (float) $config['qty'] : 1;
            try {
                $this->addProduct((int) $productId, $config);
            } catch (Mage_Core_Exception $e) {
                $this->_addResultError($e->getMessage());
            } catch (Exception $e) {
                return $e;
            }
        }

        return $this;
    }

    /**
     * Remove items from quote or move them to wishlist etc.
     *
     * @param array<int|string, array<string, mixed>> $data
     */
    public function updateQuoteItems(array $data): static
    {
        $quote = $this->_requireQuote();
        if (!$quote->getId() || !$data) {
            return $this;
        }

        foreach ($data as $itemId => $info) {
            if (!is_array($info)) {
                continue;
            }
            if (!empty($info['configured'])) {
                $item = $quote->updateItem((int) $itemId, new Maho\DataObject($info));
                $itemQty = (float) $item->getQty();
            } else {
                $item = $quote->getItemById((int) $itemId);
                $itemQty = (float) ($info['qty'] ?? 0);
            }

            $product = $item?->getProduct();
            if ($item && $product) {
                $stockItem = $product->getStockItem();
                if ($stockItem) {
                    if (!$stockItem->getIsQtyDecimal()) {
                        $itemQty = (int) $itemQty;
                    } else {
                        $item->setIsQtyDecimal(true);
                    }
                }
            }

            $itemQty = ($itemQty > 0) ? $itemQty : 1;
            if (isset($info['custom_price'])) {
                $itemPrice = $this->_parseCustomPrice($info['custom_price']);
            } else {
                $itemPrice = null;
            }
            $noDiscount = !isset($info['use_discount']);

            if (empty($info['action']) || !empty($info['configured'])) {
                if ($item) {
                    $item->setQty($itemQty);
                    $item->setCustomPrice($itemPrice);
                    $item->setOriginalCustomPrice($itemPrice);
                    $item->setNoDiscount($noDiscount);
                    $product?->setIsSuperMode(true);
                    $item->checkData();
                }
            } elseif ($item && isset($info['action']) && is_scalar($info['action'])) {
                $this->moveQuoteItem($item, (string) $info['action'], (float) $itemQty);
            }
        }
        $this->recollectCart();

        return $this;
    }

    /**
     * Move quote item to wishlist
     */
    public function moveQuoteItem(
        Mage_Sales_Model_Quote_Item|int $item,
        string $moveTo,
        ?float $qty = null,
    ): static {
        $item = $this->_getQuoteItem($item);
        if ($item) {
            $moveTo = explode('_', $moveTo);
            if ($moveTo[0] === 'wishlist') {
                $customer = $this->getCustomer();
                if (!isset($moveTo[1])) {
                    $wishlist = Mage::getModel('wishlist/wishlist')->loadByCustomer($customer, true);
                } else {
                    $wishlist = Mage::getModel('wishlist/wishlist')->load($moveTo[1]);
                    if (!$wishlist instanceof Mage_Wishlist_Model_Wishlist
                        || !$wishlist->getId()
                        || $wishlist->getCustomerId() != $customer?->getId()
                    ) {
                        $wishlist = false;
                    }
                }
                if (!$wishlist instanceof Mage_Wishlist_Model_Wishlist) {
                    $this->_addResultError(Mage::helper('wishlist')->__('Could not find such wishlist'));
                    return $this;
                }
                $store = $this->getStore();
                if (!$store) {
                    return $this;
                }
                $wishlist->setStore($store)
                    ->setSharedStoreIds($store->getWebsite()?->getStoreIds() ?? []);
                $product = $item->getProduct();
                if ($wishlist->getId() && $product && $product->isVisibleInSiteVisibility()) {
                    $buyRequest = $item->getBuyRequest();
                    if ($qty !== null) {
                        $buyRequest->setQty($qty);
                    }
                    $wishlistItem = $wishlist->addNewItem($product, $buyRequest);
                    if (is_string($wishlistItem)) {
                        $this->_addResultError($wishlistItem);
                    } elseif ($wishlistItem instanceof Mage_Wishlist_Model_Item && $wishlistItem->getId()) {
                        $quote = $this->getQuote();
                        $itemId = $item->getId();
                        if ($quote && $itemId !== null) {
                            $quote->removeItem((int) $itemId);
                        }
                    }
                }
            } else {
                $quote = $this->getQuote();
                $itemId = $item->getId();
                if ($quote && $itemId !== null) {
                    $quote->removeItem((int) $itemId);
                }
            }
        }
        return $this;
    }

    /**
     * Remove item from one of customer item storages (shopping cart, wishlist etc.)
     */
    public function removeItem(int $itemId, string $from): static
    {
        switch ($from) {
            case 'quote':
                $this->_requireQuote()->removeItem($itemId);
                $this->setRecollect(true);
                break;
            case 'cart':
                $cart = $this->getCustomerCart();
                if ($cart) {
                    $cart->removeItem($itemId)->collectTotals()->save();
                }
                break;
            case 'wishlist':
                $wishlist = $this->getCustomerWishlist();
                if ($wishlist) {
                    $item = Mage::getModel('wishlist/item')->load($itemId);
                    if ($item instanceof Mage_Wishlist_Model_Item) {
                        $item->delete();
                    }
                }
                break;
            case 'compared':
                $item = Mage::getModel('catalog/product_compare_item')->load($itemId);
                if ($item instanceof Maho\DataObject) {
                    $item->delete();
                }
                break;
        }
        return $this;
    }

    /**
     * Retrieve customer wishlist model object
     */
    public function getCustomerWishlist(bool $cacheReload = false): Mage_Wishlist_Model_Wishlist|false
    {
        if ($this->_wishlist !== null && !$cacheReload) {
            return $this->_wishlist;
        }

        $customer = $this->getCustomer();
        if ($customer && $customer->getId()) {
            $wishlist = Mage::getModel('wishlist/wishlist')->loadByCustomer($customer, true);
            if (!$wishlist instanceof Mage_Wishlist_Model_Wishlist) {
                $this->_wishlist = false;
                return false;
            }
            $store = $this->getStore();
            if ($store) {
                $wishlist->setStore($store)
                    ->setSharedStoreIds($store->getWebsite()?->getStoreIds() ?? []);
            }
            $this->_wishlist = $wishlist;
        } else {
            $this->_wishlist = false;
        }

        return $this->_wishlist;
    }

    /**
     * Retrieve customer cart quote object model
     */
    public function getCustomerCart(): ?Mage_Sales_Model_Quote
    {
        if ($this->_cart !== null) {
            return $this->_cart;
        }

        $cart = Mage::getModel('sales/quote');
        if (!$cart instanceof Mage_Sales_Model_Quote) {
            return null;
        }
        $this->_cart = $cart;

        $customer = $this->getCustomer();
        if ($customer && $customer->getId()) {
            $cart->setStore($this->_currentStore ?? Mage::app()->getStore())
                ->loadByCustomer($customer->getId());
            if (!$cart->getId()) {
                $cart->assignCustomer($customer);
                $cart->save();
            }
        }

        return $this->_cart;
    }

    /**
     * Parse custom price value
     */
    protected function _parseCustomPrice(string|float|int $price): float
    {
        $price = Mage::app()->getLocale()->getNumber($price);
        return $price !== null && $price > 0 ? $price : 0.0;
    }

    /**
     * Create duplicate of quote preserving all data (items, addresses, payment etc.)
     */
    public function copyQuote(Mage_Sales_Model_Quote $quote, bool $active = false): Mage_Sales_Model_Quote
    {
        if (!$quote->getId()) {
            return $quote;
        }
        $newQuote = clone $quote;
        $newQuote->setId(null);
        $newQuote->setIsActive($active);
        $newQuote->save();

        // copy items with their options
        $newParentItemIds = [];
        $itemsCollection = $quote->getItemsCollection();
        $items = $itemsCollection ? $itemsCollection->getItems() : [];
        foreach ($items as $item) {
            // save child items later
            if ($item->getParentItem()) {
                continue;
            }
            $oldItemId = $item->getId();
            $newItem = clone $item;
            $newItem->setQuote($newQuote);
            $newItem->save();
            $newParentItemIds[$oldItemId] = $newItem->getId();
        }

        // save children with new parent id
        foreach ($items as $item) {
            $parentItemId = $item->getParentItemId();
            if (!$item->getParentItem() || !isset($newParentItemIds[$parentItemId])) {
                continue;
            }
            $newItem = clone $item;
            $newItem->setQuote($newQuote);
            $newItem->setParentItemId($newParentItemIds[$parentItemId]);
            $newItem->save();
        }

        // copy billing and shipping addresses
        foreach ($quote->getAddressesCollection() as $address) {
            $address->setQuote($newQuote);
            $address->setId(null);
            $address->save();
        }

        // copy payment info
        foreach ($quote->getPaymentsCollection() as $payment) {
            $payment->setQuote($newQuote);
            $payment->setId(null);
            $payment->save();
        }

        return $newQuote;
    }

    /**
     * Wrapper for getting quote item
     */
    protected function _getQuoteItem(Mage_Sales_Model_Quote_Item|int $item): Mage_Sales_Model_Quote_Item|false
    {
        if ($item instanceof Mage_Sales_Model_Quote_Item) {
            return $item;
        }
        return $this->getQuote()?->getItemById($item) ?? false;
    }

    /**
     * Add a single item to the stack and return the extended pushed item.
     *
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    public function prepareAddProductBySku(
        string $sku,
        string|int|float|null $qty,
        array $config = [],
    ): array {
        $affectedItems = $this->getAffectedItems();

        if (isset($affectedItems[$sku])) {
            /*
             * When the same SKU is entered in several rows, update qty; otherwise getQtyStatus()
             * may return an invalid result.
             */
            if (empty($qty) || empty($affectedItems[$sku]['item']['qty'])) {
                $qty = '';
            } else {
                $qty = (float) $qty + (float) $affectedItems[$sku]['item']['qty'];
            }
            unset($affectedItems[$sku]);
            $this->setAffectedItems($affectedItems);
        }

        $checkedItem = $this->checkItem($sku, $qty, $config);
        $code = (string) $checkedItem['code'];
        unset($checkedItem['code']);
        return $this->_addAffectedItem($checkedItem, $code);
    }

    /**
     * Check submitted SKUs
     *
     * @param array<int, array<string, mixed>> $items
     */
    public function prepareAddProductsBySku(array $items): static
    {
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $item += ['sku' => '', 'qty' => ''];
            $sku = is_scalar($item['sku']) ? (string) $item['sku'] : '';
            $qty = is_scalar($item['qty']) ? $item['qty'] : '';
            $validatedItem = $this->_getValidatedItem($sku, $qty);

            if ($validatedItem['code'] != Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_EMPTY) {
                $this->prepareAddProductBySku((string) $validatedItem['sku'], $validatedItem['qty']);
            }
        }
        return $this;
    }

    /**
     * Checks whether requested quantity is allowed taking into account items already added to quote.
     *
     * @return array<string, mixed>|true
     */
    public function getQtyStatus(
        Mage_CatalogInventory_Model_Stock_Item $stockItem,
        Mage_Catalog_Model_Product $product,
        float|int|string|null $requestedQty,
    ): array|true {
        $result = $stockItem->checkQuoteItemQty($requestedQty, (float) $requestedQty);
        if ($result->getHasError()) {
            $return = [];

            switch ($result->getErrorCode()) {
                case 'qty_increments':
                    $status = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_INCREMENTS;
                    $return['qty_increments'] = $stockItem->getQtyIncrements();
                    break;
                case 'qty_min':
                    $status = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_ALLOWED_IN_CART;
                    $return['qty_min_allowed'] = $stockItem->getMinSaleQty();
                    break;
                case 'qty_max':
                    $status = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_ALLOWED_IN_CART;
                    $return['qty_max_allowed'] = $stockItem->getMaxSaleQty();
                    break;
                default:
                    $status = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_ALLOWED;
                    $return['qty_max_allowed'] = $stockItem->getStockQty();
            }

            $return['status'] = $status;
            $return['error'] = $result->getMessage();

            return $return;
        }
        return true;
    }

    /**
     * Decide whether product has been configured or not
     *
     * @param array<string, mixed> $config
     */
    protected function _isConfigured(Mage_Catalog_Model_Product $product, array $config): bool
    {
        // If below POST fields were submitted - this is product's options, it has been already configured
        return match ($product->getTypeId()) {
            Mage_Catalog_Model_Product_Type::TYPE_SIMPLE, Mage_Catalog_Model_Product_Type::TYPE_VIRTUAL => isset($config['options']),
            Mage_Catalog_Model_Product_Type::TYPE_CONFIGURABLE => isset($config['super_attribute']),
            Mage_Catalog_Model_Product_Type::TYPE_BUNDLE => isset($config['bundle_option']),
            Mage_Catalog_Model_Product_Type::TYPE_GROUPED => isset($config['super_group']),
            'giftcard' => isset($config['giftcard_amount']),
            Mage_Downloadable_Model_Product_Type::TYPE_DOWNLOADABLE => isset($config['links']),
            default => false,
        };
    }

    /**
     * Load product by specified SKU
     */
    protected function _loadProductBySku(string $sku): Mage_Catalog_Model_Product|false
    {
        $product = Mage::getModel('catalog/product');
        if (!$product instanceof Mage_Catalog_Model_Product) {
            return false;
        }
        $product = $product->setStore($this->getCurrentStore())->loadByAttribute('sku', $sku);
        if ($product instanceof Mage_Catalog_Model_Product && $product->getId()) {
            $stockItem = Mage::getModel('cataloginventory/stock_item');
            if ($stockItem instanceof Mage_CatalogInventory_Model_Stock_Item) {
                $stockItem->assignProduct($product);
            }
        }

        return $product;
    }

    /**
     * Check whether required option is not missed, add values to configuration
     *
     * @param array<int, string> $skuParts
     */
    protected function _processProductOption(array &$skuParts, Mage_Catalog_Model_Product_Option $option): bool
    {
        $missedRequired = true;
        $optionValues = $option->getValues();
        if (empty($optionValues)) {
            if ($option->hasSku()) {
                $found = array_search((string) $option->getSku(), $skuParts, true);
                if ($found !== false) {
                    unset($skuParts[$found]);
                }
            }
            // We are not able to configure such option automatically
            return false;
        }

        /** @var Mage_Catalog_Model_Product_Option_Value $optionValue */
        foreach ($optionValues as $optionValue) {
            $found = array_search((string) $optionValue->getSku(), $skuParts, true);
            if ($found !== false) {
                $this->_addSuccessOption($option, $optionValue);
                unset($skuParts[$found]);
                // We've found the value of required option
                $missedRequired = false;
                if (!$this->_isOptionMultiple($option)) {
                    break;
                }
            }
        }

        return !$missedRequired;
    }

    /**
     * Load product with its options by specified SKU
     *
     * @param array<string, mixed> $config
     */
    protected function _loadProductWithOptionsBySku(
        string $sku,
        array $config = [],
    ): Mage_Catalog_Model_Product|false {
        $product = $this->_loadProductBySku($sku);
        if ($product && $product->getId()) {
            return $product;
        }

        $skuParts = explode('-', $sku);
        $primarySku = array_shift($skuParts);

        if (empty($primarySku) || $primarySku == $sku) {
            return false;
        }

        $product = $this->_loadProductBySku($primarySku);

        if ($product && $this->_shouldBeConfigured($product) && $this->_isConfigured($product, $config)) {
            return $product;
        }

        if ($product && $product->getId()) {
            $missedRequiredOption = false;
            $this->_successOptions = [];

            $option = Mage::getModel('catalog/product_option');
            if (!$option instanceof Mage_Catalog_Model_Product_Option) {
                return $product;
            }
            $option->setAddRequiredFilter(true)
                ->setAddRequiredFilterValue(true);

            /** @var Mage_Catalog_Model_Product_Option $requiredOption */
            foreach ($option->getProductOptionCollection($product) as $requiredOption) {
                $missedRequiredOption = !$this->_processProductOption($skuParts, $requiredOption)
                    || $missedRequiredOption;
            }

            $option->setAddRequiredFilterValue(false);
            /** @var Mage_Catalog_Model_Product_Option $productOption */
            foreach ($option->getProductOptionCollection($product) as $productOption) {
                $this->_processProductOption($skuParts, $productOption);
            }

            if (!empty($skuParts)) {
                return false;
            }

            if (!$missedRequiredOption && !empty($this->_successOptions)) {
                $product->setConfiguredOptions($this->_successOptions);
                $this->setAffectedItemConfig($sku, ['options' => $this->_successOptions]);
                $this->_successOptions = [];
            }
        }

        return $product;
    }

    /**
     * Check whether specified option could have multiple values
     */
    protected function _isOptionMultiple(Mage_Catalog_Model_Product_Option $option): bool
    {
        return match ($option->getType()) {
            Mage_Catalog_Model_Product_Option::OPTION_TYPE_MULTIPLE,
            Mage_Catalog_Model_Product_Option::OPTION_TYPE_CHECKBOX => true,
            default => false,
        };
    }

    /**
     * Add product option for configuring
     */
    protected function _addSuccessOption(
        Mage_Catalog_Model_Product_Option $option,
        Mage_Catalog_Model_Product_Option_Value $value,
    ): static {
        $optionId = (int) $option->getOptionId();
        if ($this->_isOptionMultiple($option)) {
            if (isset($this->_successOptions[$optionId]) && is_array($this->_successOptions[$optionId])) {
                $this->_successOptions[$optionId][] = $value->getOptionTypeId();
            } else {
                $this->_successOptions[$optionId] = [$value->getOptionTypeId()];
            }
        } else {
            $this->_successOptions[$optionId] = $value->getOptionTypeId();
        }

        return $this;
    }

    /**
     * Check whether current context is checkout
     */
    protected function _isCheckout(): bool
    {
        return in_array($this->_context, [self::CONTEXT_FRONTEND, self::CONTEXT_ADMIN_CHECKOUT], true);
    }

    /**
     * Check whether current context is frontend
     */
    protected function _isFrontend(): bool
    {
        return $this->_context === self::CONTEXT_FRONTEND;
    }

    /**
     * Update item with assigning the code to it
     *
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    protected function _updateItem(array $item, string $code): array
    {
        $item['code'] = $code;
        return $item;
    }

    /**
     * Check item before adding by SKU
     *
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    public function checkItem(string $sku, mixed $qty, array $config = []): array
    {
        $item = $this->_getValidatedItem($sku, $qty);
        if ($item['code'] == Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_EMPTY) {
            return $item;
        }
        $prevalidateStatus = $item['code'];
        unset($item['code']);

        if (!empty($config)) {
            $this->setAffectedItemConfig($sku, $config);
        }

        $product = $this->_loadProductWithOptionsBySku((string) $item['sku'], $config);

        if ($product && $product->hasConfiguredOptions()) {
            $config['options'] = $product->getConfiguredOptions();
        }

        if ($product && $product->getId()) {
            $item['id'] = $product->getId();
            $item['is_qty_disabled'] = $product->getTypeId() == Mage_Catalog_Model_Product_Type::TYPE_GROUPED;

            if ($this->_isCheckout() && $product->isDisabled()) {
                $item['is_configure_disabled'] = true;
                $failCode = $this->_context === self::CONTEXT_FRONTEND
                    ? Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_SKU
                    : Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_DISABLED;
                return $this->_updateItem($item, $failCode);
            }

            if ($this->_isFrontend() && true === $product->getDisableAddToCart()) {
                return $this->_updateItem($item, Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_PERMISSIONS);
            }

            $productWebsiteValidationResult = $this->_validateProductWebsite($product);
            if ($productWebsiteValidationResult !== true) {
                $item['is_configure_disabled'] = true;
                return $this->_updateItem($item, $productWebsiteValidationResult);
            }

            if ($this->_isCheckout() && $this->_isProductOutOfStock($product)) {
                $item['is_configure_disabled'] = true;
                return $this->_updateItem($item, Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_OUT_OF_STOCK);
            }

            if ($this->_shouldBeConfigured($product)) {
                if (!$this->_isConfigured($product, $config)) {
                    $failCode = (!$this->_isFrontend() || $product->isVisibleInSiteVisibility())
                        ? Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_CONFIGURE
                        : Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_SKU;
                    return $this->_updateItem($item, $failCode);
                }
                $item['code'] = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS;
            }

            if ($prevalidateStatus != Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS) {
                return $this->_updateItem($item, (string) $prevalidateStatus);
            }

            if ($this->_isFrontend() && !$item['is_qty_disabled']) {
                $stockItem = $product->getStockItem();
                $qtyStatus = $stockItem
                    ? $this->getQtyStatus($stockItem, $product, $item['qty'])
                    : true;
                if ($qtyStatus === true) {
                    return $this->_updateItem($item, Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS);
                }
                $item['code'] = $qtyStatus['status'];
                unset($qtyStatus['status']);
                // Add qty_max_allowed and qty_min_allowed, if present
                $item = array_merge($item, $qtyStatus);
                return $item;
            }
        } else {
            return $this->_updateItem($item, Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_SKU);
        }

        return $this->_updateItem($item, Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS);
    }

    /**
     * Check product availability for current website
     */
    protected function _validateProductWebsite(Mage_Catalog_Model_Product $product): bool|string
    {
        if (in_array($this->getCurrentStore()->getWebsiteId(), $product->getWebsiteIds())) {
            return true;
        }

        return Mage::app()->getStore()->isAdmin()
            ? Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_WEBSITE
            : Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_SKU;
    }

    /**
     * Returns validated item
     *
     * @return array{sku: string, qty: mixed, code: string}
     */
    protected function _getValidatedItem(string $sku, mixed $qty): array
    {
        $code = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS;
        if ($sku === '') {
            $code = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_EMPTY;
        } else {
            if (!filter_var($qty, FILTER_VALIDATE_FLOAT) && !is_int($qty) && !is_float($qty)) {
                $code = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_INVALID_NUMBER;
            } elseif (!is_scalar($qty)) {
                $code = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_INVALID_NUMBER;
            } else {
                $qty = Mage::app()->getLocale()->getNumber((string) $qty);
                if ($qty === null || $qty <= 0) {
                    $code = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_INVALID_NON_POSITIVE;
                } elseif ($qty < 0.0001 || $qty > 99999999.9999) {
                    // same as checkout/widget/sku.phtml
                    $code = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_QTY_INVALID_RANGE;
                }
            }
        }

        if ($code != Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS) {
            $qty = '';
        }

        return ['sku' => $sku, 'qty' => $qty, 'code' => $code];
    }

    /**
     * Check whether specified product is out of stock
     */
    protected function _isProductOutOfStock(Mage_Catalog_Model_Product $product): bool
    {
        if ($product->isComposite()) {
            $stockItem = $product->getStockItem();
            if ($stockItem && !$stockItem->getIsInStock()) {
                return true;
            }
            $productsByGroups = $product->getTypeInstance(true)->getProductsToPurchaseByReqGroups($product);
            foreach ($productsByGroups as $productsInGroup) {
                foreach ($productsInGroup as $childProduct) {
                    if ($childProduct->hasStockItem() && $childProduct->getStockItem()?->getIsInStock()
                        && !$childProduct->isDisabled()
                    ) {
                        return false;
                    }
                }
            }
            return true;
        }

        /** @var Mage_CatalogInventory_Model_Stock_Item $stockItem */
        $stockItem = Mage::getModel('cataloginventory/stock_item');
        $stockItem->loadByProduct($product);
        $stockItem->setProduct($product);
        return !$stockItem->getIsInStock();
    }

    /**
     * Check whether specified product should be configured
     */
    protected function _shouldBeConfigured(Mage_Catalog_Model_Product $product): bool
    {
        if ($product->getTypeId() == Mage_Downloadable_Model_Product_Type::TYPE_DOWNLOADABLE
            && !$product->getLinksPurchasedSeparately()
        ) {
            return false;
        }

        if ($product->isComposite() || $product->getRequiredOptions()) {
            return true;
        }
        return match ($product->getTypeId()) {
            'giftcard', Mage_Downloadable_Model_Product_Type::TYPE_DOWNLOADABLE => true,
            default => false,
        };
    }

    /**
     * Set config for specific item
     *
     * @param array<string, mixed> $config
     */
    public function setAffectedItemConfig(string $sku, array $config): static
    {
        if ($sku !== '' && !empty($config)) {
            $this->_affectedItemsConfig[$sku] = $config;
        }
        return $this;
    }

    /**
     * Return config of specific item
     *
     * @return array<string, mixed>
     */
    public function getAffectedItemConfig(string $sku): array
    {
        return $this->_affectedItemsConfig[$sku] ?? [];
    }

    /**
     * Add products previously successfully processed by prepareAddProductsBySku() to cart
     */
    public function saveAffectedProducts(
        ?Mage_Checkout_Model_Cart_Interface $cart = null,
        bool $saveQuote = true,
    ): static {
        $cart ??= $this->_getCart();
        $affectedItems = $this->getAffectedItems();
        foreach ($affectedItems as &$item) {
            if ($item['code'] == Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS) {
                $this->_safeAddProduct($item, $cart);
            }
        }
        unset($item);
        $this->setAffectedItems($affectedItems);
        $this->removeSuccessItems();
        if ($saveQuote) {
            $cart->saveQuote();
        }
        return $this;
    }

    /**
     * Safely add product to cart, revert cart in error case
     *
     * @param array<string, mixed> $item
     */
    protected function _safeAddProduct(
        array &$item,
        Mage_Checkout_Model_Cart_Interface $cart,
        bool $suppressSuperMode = false,
    ): static {
        $quote = $cart->getQuote();
        if (!$quote) {
            return $this;
        }

        // copy data to temporary quote
        $temporaryQuote = Mage::getModel('sales/quote');
        if (!$temporaryQuote instanceof Mage_Sales_Model_Quote) {
            return $this;
        }
        $temporaryQuote->setStore($quote->getStore())->setIsSuperMode($quote->getIsSuperMode());
        foreach ($quote->getAllItems() as $quoteItem) {
            $temporaryItem = clone $quoteItem;
            $temporaryItem->setQuote($temporaryQuote);
            $temporaryQuote->addItem($temporaryItem);
            $quoteItem->setClonnedItem($temporaryItem);

            // Check for parent item
            $parentItem = null;
            if ($quoteItem->getParentItem()) {
                $parentItem = $quoteItem->getParentItem();
                $temporaryItem->setParentProductId(null);
            } elseif ($quoteItem->getParentProductId()) {
                $parentItem = $quote->getItemById((int) $quoteItem->getParentProductId());
            }
            if ($parentItem && $parentItem->getClonnedItem()) {
                $temporaryItem->setParentItem($parentItem->getClonnedItem());
            }
        }

        $cart->setQuote($temporaryQuote);
        $success = true;
        $skipCheckQty = !$suppressSuperMode && $this->_isCheckout() && !$this->_isFrontend()
            && empty($item['item']['is_qty_disabled']) && !$temporaryQuote->getIsSuperMode();
        if ($skipCheckQty) {
            $temporaryQuote->setIsSuperMode(true);
        }

        try {
            $config = $this->getAffectedItemConfig((string) $item['item']['sku']);
            if (!empty($config)) {
                $config['qty'] = $item['item']['qty'];
            } else {
                // If second parameter of addProduct() is not an array then it is considered to be qty
                $config = $item['item']['qty'];
            }
            $cart->addProduct((int) $item['item']['id'], $config);
        } catch (Mage_Core_Exception $e) {
            if (!$suppressSuperMode) {
                $success = false;
                $item['code'] = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_UNKNOWN;
                if ($this->_isFrontend()) {
                    $item['item']['error'] = $e->getMessage();
                } else {
                    $item['error'] = $e->getMessage();
                }
            }
        } catch (Exception) {
            $success = false;
            $item['code'] = Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_UNKNOWN;
            $error = Mage::helper('enterprise_checkout')->__('The product cannot be added to cart.');
            if ($this->_isFrontend()) {
                $item['item']['error'] = $error;
            } else {
                $item['error'] = $error;
            }
        }
        if ($skipCheckQty) {
            $temporaryQuote->setIsSuperMode(false);
            if ($success) {
                $cart->setQuote($quote);
                // we need add products with checking their stock qty
                return $this->_safeAddProduct($item, $cart, true);
            }
        }

        if ($success) {
            // copy temporary data to real quote
            $quote->removeAllItems();
            foreach ($temporaryQuote->getAllItems() as $quoteItem) {
                $quoteItem->setQuote($quote);
                $quote->addItem($quoteItem);
            }
        }

        $cart->setQuote($quote);

        return $this;
    }

    /**
     * Returns affected items
     *
     * @return array<string, array<string, mixed>>
     */
    public function getAffectedItems(?int $storeId = null): array
    {
        $storeId ??= (int) Mage::app()->getStore()->getId();
        $affectedItems = $this->_getHelper()->getSession()->getAffectedItems();

        return (is_array($affectedItems) && isset($affectedItems[$storeId]) && is_array($affectedItems[$storeId]))
            ? $affectedItems[$storeId]
            : [];
    }

    /**
     * Returns only items with 'success' status
     *
     * @return list<array<string, mixed>>
     */
    public function getSuccessfulAffectedItems(): array
    {
        $items = [];
        foreach ($this->getAffectedItems() as $item) {
            if ($item['code'] == Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS) {
                $items[] = $item;
            }
        }
        return $items;
    }

    /**
     * Set affected items
     *
     * @param array<string, array<string, mixed>> $items
     */
    public function setAffectedItems(array $items, ?int $storeId = null): static
    {
        $storeId ??= (int) Mage::app()->getStore()->getId();
        $affectedItems = $this->_getHelper()->getSession()->getAffectedItems();
        if (!is_array($affectedItems)) {
            $affectedItems = [];
        }

        $affectedItems[$storeId] = $items;
        $this->_getHelper()->getSession()->setAffectedItems($affectedItems);
        return $this;
    }

    /**
     * Retrieve info messages
     *
     * @return list<Mage_Core_Model_Message_Abstract>
     */
    public function getMessages(): array
    {
        $affectedItems = $this->getAffectedItems();
        $currentlyAffectedItemsCount = count($this->_currentlyAffectedItems);
        $currentlyFailedItemsCount = 0;

        foreach ($this->_currentlyAffectedItems as $sku) {
            if (isset($affectedItems[$sku])
                && $affectedItems[$sku]['code'] != Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS
            ) {
                $currentlyFailedItemsCount++;
            }
        }

        $addedItemsCount = $currentlyAffectedItemsCount - $currentlyFailedItemsCount;

        $failedItemsCount = count($this->getFailedItems());
        $messages = [];
        if ($addedItemsCount) {
            $message = ($addedItemsCount == 1)
                ? Mage::helper('enterprise_checkout')->__('%s product was added to your shopping cart.', $addedItemsCount)
                : Mage::helper('enterprise_checkout')->__('%s products were added to your shopping cart.', $addedItemsCount);
            $messages[] = Mage::getSingleton('core/message')->success($message);
        }
        if ($failedItemsCount) {
            $warning = ($failedItemsCount == 1)
                ? Mage::helper('enterprise_checkout')->__('%s product requires your attention.', $failedItemsCount)
                : Mage::helper('enterprise_checkout')->__('%s products require your attention.', $failedItemsCount);
            $messages[] = Mage::getSingleton('core/message')->error($warning);
        }
        return $messages;
    }

    /**
     * Retrieve list of failed items. For return format see getAffectedItems().
     *
     * @return list<array<string, mixed>>
     */
    public function getFailedItems(): array
    {
        $failedItems = [];
        foreach ($this->getAffectedItems() as $item) {
            if ($item['code'] != Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS) {
                $failedItems[] = $item;
            }
        }
        return $failedItems;
    }

    /**
     * Add processed item to stack
     *
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    protected function _addAffectedItem(array $item, string $code): array
    {
        $result = ['item' => $item, 'code' => $code, 'orig_qty' => $item['qty'] ?? ''];
        if (!isset($item['sku']) || $code == Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_FAILED_EMPTY) {
            return $result;
        }
        $sku = (string) $item['sku'];
        $affectedItems = $this->getAffectedItems();
        $affectedItems[$sku] = $result;
        $this->_currentlyAffectedItems[] = $sku;
        $this->setAffectedItems($affectedItems);
        return $affectedItems[$sku];
    }

    /**
     * Update qty of specified item
     */
    public function updateItemQty(string $sku, int $qty): static
    {
        $affectedItems = $this->getAffectedItems();
        if (isset($affectedItems[$sku])) {
            $affectedItems[$sku]['item']['qty'] = $qty;
        }
        $this->setAffectedItems($affectedItems);
        return $this;
    }

    /**
     * Remove item from storage by specified key (SKU)
     */
    public function removeAffectedItem(string $sku): bool
    {
        $affectedItems = $this->getAffectedItems();
        if (isset($affectedItems[$sku])) {
            unset($affectedItems[$sku]);
            $this->setAffectedItems($affectedItems);
            return true;
        }
        return false;
    }

    /**
     * Remove all affected items from storage
     */
    public function removeAllAffectedItems(): static
    {
        $this->setAffectedItems([]);
        return $this;
    }

    /**
     * Remove all affected items with code=success
     */
    public function removeSuccessItems(): static
    {
        $affectedItems = $this->getAffectedItems();
        foreach ($affectedItems as $key => $item) {
            if ($item['code'] == Enterprise_Checkout_Helper_Data::ADD_ITEM_STATUS_SUCCESS) {
                unset($affectedItems[$key]);
            }
        }
        $this->setAffectedItems($affectedItems);
        return $this;
    }

    /**
     * Retrieve shopping cart model object
     */
    protected function _getCart(): Mage_Checkout_Model_Cart
    {
        $cart = Mage::getSingleton('checkout/cart');
        if (!$cart instanceof Mage_Checkout_Model_Cart) {
            Mage::throwException('Unable to load checkout cart model.');
        }
        return $cart;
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
     * Sets session where data is going to be stored
     */
    public function setSession(Mage_Core_Model_Session_Abstract $session): static
    {
        $this->_getHelper()->setSession($session);
        return $this;
    }

    /**
     * Returns current session used to store data about affected items
     */
    public function getSession(): Mage_Core_Model_Session_Abstract
    {
        return $this->_getHelper()->getSession();
    }

    /**
     * Retrieve instance of current store
     */
    public function getCurrentStore(): Mage_Core_Model_Store
    {
        if ($this->_currentStore === null) {
            return Mage::app()->getStore();
        }
        return $this->_currentStore;
    }

    /**
     * Set current store
     */
    public function setCurrentStore(mixed $store): static
    {
        if ($store !== null && $store !== '') {
            $this->_currentStore = Mage::app()->getStore($store);
        }
        return $this;
    }
}
