<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Enterprise Checkout data helper
 */
class Enterprise_Checkout_Helper_Data extends Mage_Core_Helper_Abstract
{
    /**
     * Config path to enable Order by SKU in the customer account dashboard
     */
    public const string XML_PATH_SKU_ENABLED = 'sales/product_sku/my_account_enable';

    /**
     * Config path to allowed customer groups
     */
    public const string XML_PATH_SKU_ALLOWED_GROUPS = 'sales/product_sku/allowed_groups';

    /**
     * Status of an item that was added by SKU
     */
    public const string ADD_ITEM_STATUS_SUCCESS = 'success';
    public const string ADD_ITEM_STATUS_FAILED_SKU = 'failed_sku';
    public const string ADD_ITEM_STATUS_FAILED_OUT_OF_STOCK = 'failed_out_of_stock';
    public const string ADD_ITEM_STATUS_FAILED_QTY_ALLOWED = 'failed_qty_allowed';
    public const string ADD_ITEM_STATUS_FAILED_QTY_ALLOWED_IN_CART = 'failed_qty_allowed_in_cart';
    public const string ADD_ITEM_STATUS_FAILED_QTY_INVALID_NUMBER = 'failed_qty_invalid_number';
    public const string ADD_ITEM_STATUS_FAILED_QTY_INVALID_NON_POSITIVE = 'failed_qty_invalid_non_positive';
    public const string ADD_ITEM_STATUS_FAILED_QTY_INVALID_RANGE = 'failed_qty_invalid_range';
    public const string ADD_ITEM_STATUS_FAILED_QTY_INCREMENTS = 'failed_qty_increment';
    public const string ADD_ITEM_STATUS_FAILED_CONFIGURE = 'failed_configure';
    public const string ADD_ITEM_STATUS_FAILED_PERMISSIONS = 'failed_permissions';
    public const string ADD_ITEM_STATUS_FAILED_WEBSITE = 'failed_website';
    public const string ADD_ITEM_STATUS_FAILED_UNKNOWN = 'failed_unknown';
    public const string ADD_ITEM_STATUS_FAILED_EMPTY = 'failed_empty';
    public const string ADD_ITEM_STATUS_FAILED_DISABLED = 'failed_disabled';

    /**
     * Request parameter name indicating whether a file was uploaded
     */
    public const string REQUEST_PARAMETER_SKU_FILE_IMPORTED_FLAG = 'sku_file_uploaded';

    /**
     * Layout handle for SKU failed items
     */
    public const string SKU_FAILED_PRODUCTS_HANDLE = 'sku_failed_products_handle';

    /**
     * Items for requiring attention grid (doesn't include SKU-failed items)
     *
     * @var list<Mage_Sales_Model_Quote_Item>|null
     */
    protected ?array $_items = null;

    /**
     * Items for requiring attention grid (including SKU-failed items)
     *
     * @var list<Mage_Sales_Model_Quote_Item>|null
     */
    protected ?array $_itemsAll = null;

    /**
     * Customer groups that allow Order by SKU
     *
     * @var list<string>|null
     */
    protected ?array $_allowedGroups = null;

    /**
     * Session object to which data is saved
     */
    protected ?Mage_Core_Model_Session_Abstract $_session = null;

    /**
     * Item statuses that should be rendered by the 'failed' template
     *
     * @var list<string>
     */
    protected array $_failedTemplateStatusCodes = [
        self::ADD_ITEM_STATUS_FAILED_SKU,
        self::ADD_ITEM_STATUS_FAILED_PERMISSIONS,
    ];

    /**
     * Return session for affected items
     */
    public function getSession(): Mage_Core_Model_Session_Abstract
    {
        if (!$this->_session) {
            $sessionClassPath = Mage::app()->getStore()->isAdmin() ? 'adminhtml/session' : 'customer/session';
            $session = Mage::getSingleton($sessionClassPath);
            if (!$session instanceof Mage_Core_Model_Session_Abstract) {
                Mage::throwException('Unable to load session model.');
            }
            $this->_session = $session;
        }

        return $this->_session;
    }

    /**
     * Set session instance to use for saving data
     */
    public function setSession(Mage_Core_Model_Session_Abstract $session): void
    {
        $this->_session = $session;
    }

    /**
     * Retrieve error message for the item
     */
    public function getMessageByItem(Maho\DataObject $item): string
    {
        $message = $this->getMessage((string) $item->getCode());
        return $message !== '' ? $message : (string) $item->getError();
    }

    /**
     * Retrieve message by specified error code
     */
    public function getMessage(string $code): string
    {
        return match ($code) {
            self::ADD_ITEM_STATUS_FAILED_SKU => $this->__('SKU not found in catalog.'),
            self::ADD_ITEM_STATUS_FAILED_OUT_OF_STOCK => $this->__('Availability: Out of stock.'),
            self::ADD_ITEM_STATUS_FAILED_QTY_ALLOWED => $this->__('Requested quantity is not available.'),
            self::ADD_ITEM_STATUS_FAILED_QTY_ALLOWED_IN_CART => $this->__(
                'The product cannot be added to cart in requested quantity.',
            ),
            self::ADD_ITEM_STATUS_FAILED_CONFIGURE => $this->__('Please specify the product\'s options.'),
            self::ADD_ITEM_STATUS_FAILED_PERMISSIONS => $this->__('The product cannot be added to cart.'),
            self::ADD_ITEM_STATUS_FAILED_QTY_INVALID_NUMBER,
            self::ADD_ITEM_STATUS_FAILED_QTY_INVALID_NON_POSITIVE,
            self::ADD_ITEM_STATUS_FAILED_QTY_INVALID_RANGE => $this->__(
                'Please enter a valid number in the "Qty" field.',
            ),
            self::ADD_ITEM_STATUS_FAILED_WEBSITE => $this->__('The product is assigned to another website.'),
            self::ADD_ITEM_STATUS_FAILED_DISABLED => $this->__('Disabled products cannot be added.'),
            default => '',
        };
    }

    /**
     * Check whether module is enabled
     */
    public function isSkuEnabled(): bool
    {
        $storeData = Mage::getStoreConfig(self::XML_PATH_SKU_ENABLED);
        return (int) $storeData !== Enterprise_Checkout_Model_Cart_Sku_Source_Settings::NO_VALUE;
    }

    /**
     * Check whether Order by SKU functionality applies to the current customer
     */
    public function isSkuApplied(): bool
    {
        $result = false;
        $data = Mage::getStoreConfig(self::XML_PATH_SKU_ENABLED);
        switch ((int) $data) {
            case Enterprise_Checkout_Model_Cart_Sku_Source_Settings::YES_VALUE:
                $result = true;
                break;
            case Enterprise_Checkout_Model_Cart_Sku_Source_Settings::YES_SPECIFIED_GROUPS_VALUE:
                /** @var Mage_Customer_Model_Session $customerSession */
                $customerSession = Mage::getSingleton('customer/session');
                $groupId = $customerSession->getCustomerGroupId();
                $result = $groupId === Mage_Customer_Model_Group::NOT_LOGGED_IN_ID
                    || in_array((string) $groupId, $this->getSkuCustomerGroups(), true);
                break;
        }
        return $result;
    }

    /**
     * Retrieve customer groups that allow Order by SKU from config
     *
     * @return list<string>
     */
    public function getSkuCustomerGroups(): array
    {
        if ($this->_allowedGroups === null) {
            $configuredGroups = trim((string) Mage::getStoreConfig(self::XML_PATH_SKU_ALLOWED_GROUPS));
            $this->_allowedGroups = $configuredGroups === ''
                ? []
                : array_values(array_filter(
                    array_map(trim(...), explode(',', $configuredGroups)),
                    static fn(string $value): bool => $value !== '',
                ));
        }
        return $this->_allowedGroups;
    }

    /**
     * Get add by SKU failed items
     *
     * @return list<Mage_Sales_Model_Quote_Item>
     */
    public function getFailedItems(bool $all = true): array
    {
        return $this->getFailedItemsCustom($all);
    }

    /**
     * Get add by SKU failed items with or without form key in 'Add to Cart' URLs
     *
     * @return list<Mage_Sales_Model_Quote_Item>
     */
    public function getFailedItemsCustom(bool $all = true, bool $addFormKey = true): array
    {
        if (($all && $this->_itemsAll === null) || (!$all && $this->_items === null)) {
            /** @var Enterprise_Checkout_Model_Cart $cart */
            $cart = Mage::getSingleton('enterprise_checkout/cart');
            $failedItems = $cart->getFailedItems();
            /** @var Mage_Catalog_Model_Resource_Product_Collection $collection */
            $collection = Mage::getResourceSingleton('enterprise_checkout/product_collection')
                ->joinMinimalPrice()
                ->addTaxPercents()
                ->addAttributeToSelect(Mage::getSingleton('catalog/config')->getProductAttributes())
                ->addUrlRewrite();
            $itemsToLoad = [];

            $quoteItemsCollection = $this->_items ?? [];

            foreach ($failedItems as $item) {
                if ($this->_items === null && !in_array($item['code'], $this->_failedTemplateStatusCodes, true)) {
                    $id = $item['item']['id'];
                    $itemsToLoad[$id] ??= [];
                    $itemToLoad = $item['item'];
                    $itemToLoad['code'] = $item['code'];
                    $itemToLoad['error'] = $item['item']['error'] ?? '';
                    // Avoid collisions of product ID with quote item ID
                    unset($itemToLoad['id']);
                    $itemsToLoad[$id][] = $itemToLoad;
                } elseif ($all && in_array($item['code'], $this->_failedTemplateStatusCodes, true)) {
                    $item['item']['code'] = $item['code'];
                    $item['item']['product_type'] = 'undefined';
                    // Create empty quote item, otherwise it won't be treated correctly inside failed.phtml
                    /** @var Mage_Catalog_Model_Product $emptyProduct */
                    $emptyProduct = Mage::getModel('catalog/product');
                    /** @var Mage_Sales_Model_Quote_Item $collectionItem */
                    $collectionItem = Mage::getModel('sales/quote_item')
                        ->setProduct($emptyProduct)
                        ->addData($item['item']);
                    $quoteItemsCollection[] = $collectionItem;
                }
            }
            $ids = array_keys($itemsToLoad);
            if ($ids) {
                $collection->addIdFilter($ids);

                $quote = Mage::getSingleton('checkout/session')->getQuote();
                $emptyQuoteItem = Mage::getModel('sales/quote_item');
                if (!$emptyQuoteItem instanceof Mage_Sales_Model_Quote_Item) {
                    Mage::throwException('Unable to create quote item model.');
                }

                /** @var Mage_Catalog_Model_Product $product */
                foreach ($collection->getItems() as $product) {
                    $itemsCount = count($itemsToLoad[$product->getId()]);
                    foreach ($itemsToLoad[$product->getId()] as $index => $itemToLoad) {
                        $itemProduct = ($index == $itemsCount - 1) ? $product : clone $product;
                        $itemProduct->addData($itemToLoad);
                        if (!$itemProduct->getOptionsByCode()) {
                            $itemProduct->setOptionsByCode([]);
                        }
                        // Create a new quote item and import data to it
                        $quoteItem = clone $emptyQuoteItem;
                        $quoteItem->addData($itemProduct->getData())
                            ->setQuote($quote)
                            ->setProduct($itemProduct)
                            ->setOptions($itemProduct->getOptions())
                            ->setRedirectUrl($itemProduct->getUrlModel()->getUrl($itemProduct));

                        $itemProduct->setCustomOptions($itemProduct->getOptionsByCode());
                        if (Mage::helper('catalog')->canApplyMsrp($itemProduct)) {
                            $quoteItem->setCanApplyMsrp(true);
                            $store = Mage::app()->getStore();
                            $itemProduct->setRealPriceHtml(
                                $store->formatPrice($store->convertPrice(
                                    Mage::helper('tax')->getPrice($itemProduct, $itemProduct->getFinalPrice(), true),
                                )),
                            );
                            if ($addFormKey) {
                                $itemProduct->setAddToCartUrl(Mage::helper('checkout/cart')->getAddUrl($itemProduct));
                            } else {
                                $itemProduct->setAddToCartUrl(
                                    Mage::helper('checkout/cart')->getAddUrlCustom($itemProduct, [], false),
                                );
                            }
                        } else {
                            $quoteItem->setCanApplyMsrp(false);
                        }

                        /** @var Mage_CatalogInventory_Model_Stock_Item $stockItem */
                        $stockItem = Mage::getModel('cataloginventory/stock_item');
                        $stockItem->assignProduct($itemProduct);
                        $quoteItem->setStockItem($stockItem);

                        $quoteItemsCollection[] = $quoteItem;
                    }
                }
            }

            if ($all) {
                $this->_itemsAll = $quoteItemsCollection;
            } else {
                $this->_items = $quoteItemsCollection;
            }
        }
        return $all ? ($this->_itemsAll ?? []) : ($this->_items ?? []);
    }

    /**
     * Get text of general error while file uploading
     */
    public function getFileGeneralErrorText(): string
    {
        return $this->__('File cannot be uploaded.');
    }

    /**
     * Process SKU file uploading and get uploaded data
     *
     * @return array<int, array<string, string>>
     */
    public function processSkuFileUploading(?Mage_Core_Model_Session_Abstract $session): array
    {
        /** @var Enterprise_Checkout_Model_Import $importModel */
        $importModel = Mage::getModel('enterprise_checkout/import');
        try {
            if (!$importModel instanceof Enterprise_Checkout_Model_Import) {
                Mage::throwException($this->getFileGeneralErrorText());
            }
            $importModel->uploadFile();
            $rows = $importModel->getRows();
            if (empty($rows)) {
                Mage::throwException($this->__('File is empty.'));
            }
            return $rows;
        } catch (Mage_Core_Exception $e) {
            if ($session !== null) {
                $session->addError($e->getMessage());
            }
        } catch (Exception $e) {
            if ($session !== null) {
                $session->addException($e, $this->getFileGeneralErrorText());
            }
        }
        return [];
    }

    /**
     * Check whether SKU file was uploaded
     */
    public function isSkuFileUploaded(Mage_Core_Controller_Request_Http $request): bool
    {
        return (bool) $request->getPost(self::REQUEST_PARAMETER_SKU_FILE_IMPORTED_FLAG);
    }

    /**
     * Get url of account SKU tab
     */
    public function getAccountSkuUrl(): string
    {
        return Mage::getSingleton('core/url')->getUrl('customer_order/sku');
    }

    /**
     * Get text of message in case of empty SKU data error
     */
    public function getSkuEmptyDataMessageText(): string
    {
        return $this->isSkuApplied()
            ? $this->__(
                'You have not entered any product sku. Please <a href="%s">click here</a> to add product(s) by sku.',
                $this->getAccountSkuUrl(),
            )
            : $this->__('You have not entered any product sku.');
    }
}
