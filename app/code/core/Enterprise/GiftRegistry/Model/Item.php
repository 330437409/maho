<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Entity items data model
 *
 * @method Enterprise_GiftRegistry_Model_Resource_Item _getResource()
 * @method Enterprise_GiftRegistry_Model_Resource_Item getResource()
 * @method Enterprise_GiftRegistry_Model_Item setEntityId(int $value)
 * @method int getEntityId()
 * @method int getProductId()
 * @method Enterprise_GiftRegistry_Model_Item setProductId(int $value)
 * @method float getQtyFulfilled()
 * @method Enterprise_GiftRegistry_Model_Item setQtyFulfilled(float $value)
 * @method string getNote()
 * @method Enterprise_GiftRegistry_Model_Item setNote(string $value)
 * @method string getAddedAt()
 * @method Enterprise_GiftRegistry_Model_Item setAddedAt(string $value)
 * @method string getCustomOptions()
 * @method Enterprise_GiftRegistry_Model_Item setCustomOptions(string $value)
 * @method Enterprise_GiftRegistry_Model_Item setName(string $value)
 * @method Enterprise_GiftRegistry_Model_Item setPrice(float|int|string $value)
 */
class Enterprise_GiftRegistry_Model_Item extends Mage_Core_Model_Abstract implements Mage_Catalog_Model_Product_Configuration_Item_Interface
{
    /**
     * List of options related to item
     *
     * @var array<int, Enterprise_GiftRegistry_Model_Item_Option>
     */
    protected array $_options = [];

    /**
     * Assoc array of item options
     * Option codes are used as array keys
     *
     * @var array<string, Enterprise_GiftRegistry_Model_Item_Option>
     */
    protected array $_optionsByCode = [];

    /**
     * Flag stating that options were successfully saved
     */
    protected ?bool $_flagOptionsSaved = null;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/item');
    }

    /**
     * Load item by registry id and product id
     */
    public function loadByProductRegistry(int $registryId, int $productId): static
    {
        /** @var Enterprise_GiftRegistry_Model_Resource_Item $resource */
        $resource = $this->_getResource();
        $resource->loadByProductRegistry($this, $registryId, $productId);
        return $this;
    }

    /**
     * Add or Move item product to shopping cart
     *
     * @throws Mage_Core_Exception
     */
    public function addToCart(Mage_Checkout_Model_Cart $cart, int|float|string $qty): bool
    {
        $product = $this->_getProduct();
        $storeId = (int) $this->getStoreId();

        $qty = (float) $qty;
        if ($this->getQty() < ($qty + $this->getQtyFulfilled())) {
            $qty = $this->getQty() - $this->getQtyFulfilled();
        }
        if ($qty <= 0) {
            return false;
        }

        if ($product->getStatus() != Mage_Catalog_Model_Product_Status::STATUS_ENABLED) {
            return false;
        }

        if (!$product->isVisibleInSiteVisibility()) {
            if ($product->getStoreId() == $storeId) {
                return false;
            }
        }

        if (!$product->isSalable()) {
            Mage::throwException(
                Mage::helper('enterprise_giftregistry')->__('This product(s) is currently out of stock.'),
            );
        }

        $product->setGiftregistryItemId($this->getId());
        $product->addCustomOption('giftregistry_id', (string) $this->getEntityId());
        $request = $this->getBuyRequest();
        $request->setQty($qty)->setGiftregistryItemId($this->getId());

        $cart->addProduct($product, $request);
        $relatedProduct = $request->getRelatedProduct();
        if (!empty($relatedProduct) && is_string($relatedProduct)) {
            $cart->addProductsByIds(explode(',', $relatedProduct));
        }

        if (!$product->isVisibleInSiteVisibility()) {
            $quoteItem = $cart->getQuote()->getItemByProduct($product);
            if ($quoteItem) {
                $quoteItem->setStoreId($storeId);
            }
        }
        return true;
    }

    /**
     * Check product representation in item
     */
    public function isRepresentProduct(Mage_Catalog_Model_Product $product): bool
    {
        if ($this->getProductId() != $product->getId()) {
            return false;
        }

        $itemOptions = $this->getOptionsByCode();
        $productOptions = $product->getCustomOptions();

        if (!$this->_compareOptions($itemOptions, $productOptions)) {
            return false;
        }
        if (!$this->_compareOptions($productOptions, $itemOptions)) {
            return false;
        }
        return true;
    }

    /**
     * Check if two option sets are identical
     *
     * @param array<string, mixed> $options1
     * @param array<string, mixed> $options2
     */
    protected function _compareOptions(array $options1, array $options2): bool
    {
        $skipOptions = ['qty', 'info_buyRequest'];
        foreach ($options1 as $option) {
            if (!$option instanceof Maho\DataObject) {
                continue;
            }
            $code = (string) $option->getData('code');
            if (in_array($code, $skipOptions, true)) {
                continue;
            }
            $other = $options2[$code] ?? null;
            if (!$other instanceof Maho\DataObject
                || $other->getData('value') === null
                || $other->getData('value') != $option->getData('value')
            ) {
                return false;
            }
        }
        return true;
    }

    /**
     * Set product attributes to item
     */
    public function setProduct(Mage_Catalog_Model_Product $product): static
    {
        $this->setName($product->getName());
        $this->setData('product', $product);
        return $this;
    }

    /**
     * Return product url
     */
    public function getProductUrl(): string
    {
        return (string) $this->getProduct()?->getProductUrl();
    }

    /**
     * Return item product
     */
    protected function _getProduct(): Mage_Catalog_Model_Product
    {
        $product = $this->_getData('product');
        if (!$product instanceof Mage_Catalog_Model_Product) {
            $product = Mage::getModel('catalog/product')->load($this->getProductId());
            if (!$product instanceof Mage_Catalog_Model_Product || !$product->getId()) {
                Mage::throwException(
                    Mage::helper('enterprise_giftregistry')->__('Invalid product for adding item to quote.'),
                );
            }
            $this->setProduct($product);
        }
        return $product;
    }

    /**
     * Return item product
     */
    #[\Override]
    public function getProduct(): ?Mage_Catalog_Model_Product
    {
        return $this->_getProduct();
    }

    /**
     * Checks if item model has data changes
     */
    #[\Override]
    protected function _hasModelChanged(): bool
    {
        if (!$this->hasDataChanges()) {
            return false;
        }

        return $this->_getResource()->hasDataChanged($this);
    }

    /**
     * Save item options after item is saved
     */
    #[\Override]
    protected function _afterSave(): static
    {
        $this->_saveItemOptions();
        return parent::_afterSave();
    }

    /**
     * Save item options
     */
    protected function _saveItemOptions(): static
    {
        foreach ($this->_options as $index => $option) {
            if ($option->isDeleted()) {
                $option->delete();
                unset($this->_options[$index], $this->_optionsByCode[$option->getCode()]);
            } else {
                $option->save();
            }
        }

        $this->_flagOptionsSaved = true; // Report to watchers that options were saved

        return $this;
    }

    /**
     * Save model plus its options
     */
    #[\Override]
    public function save(): static
    {
        $hasDataChanges = $this->hasDataChanges();
        $this->_flagOptionsSaved = false;

        parent::save();

        if ($hasDataChanges && !$this->_flagOptionsSaved) {
            $this->_saveItemOptions();
        }
        return $this;
    }

    /**
     * Initialize item options
     *
     * @param iterable<mixed> $options
     */
    public function setOptions(iterable $options): static
    {
        foreach ($options as $option) {
            $this->addOption($option);
        }
        return $this;
    }

    /**
     * Retrieve all item options
     *
     * @return array<int, Enterprise_GiftRegistry_Model_Item_Option>
     */
    public function getOptions(): array
    {
        return $this->_options;
    }

    /**
     * Retrieve all item options as assoc array with option codes as array keys
     *
     * @return array<string, Enterprise_GiftRegistry_Model_Item_Option>
     */
    public function getOptionsByCode(): array
    {
        return $this->_optionsByCode;
    }

    /**
     * Remove option from item options
     */
    public function removeOption(string $code): static
    {
        $option = $this->getOptionByCode($code);
        if ($option) {
            $option->isDeleted(true);
        }
        return $this;
    }

    /**
     * Add option to item
     *
     * @throws Mage_Core_Exception
     */
    public function addOption(mixed $option): static
    {
        if (is_array($option)) {
            $option = Mage::getModel('enterprise_giftregistry/item_option')->setData($option)
                ->setItem($this);
        } elseif ($option instanceof Mage_Sales_Model_Quote_Item_Option) {
            // import data from existing quote item option
            $option = Mage::getModel('enterprise_giftregistry/item_option')
                ->setProduct($option->getProduct())
                ->setCode($option->getCode())
                ->setValue($option->getValue())
                ->setItem($this);
        } elseif (($option instanceof Maho\DataObject)
            && !($option instanceof Enterprise_GiftRegistry_Model_Item_Option)
        ) {
            $option = Mage::getModel('enterprise_giftregistry/item_option')->setData($option->getData())
                ->setProduct($option->getProduct())
                ->setItem($this);
        } elseif ($option instanceof Enterprise_GiftRegistry_Model_Item_Option) {
            $option->setItem($this);
        } else {
            Mage::throwException(Mage::helper('enterprise_giftregistry')->__('Invalid item option format.'));
        }

        if (!$option instanceof Enterprise_GiftRegistry_Model_Item_Option) {
            throw new Mage_Core_Exception('Gift registry item option model is unavailable.');
        }

        $exOption = $this->getOptionByCode((string) $option->getCode());
        if ($exOption !== null) {
            $exOption->addData($option->getData());
        } else {
            $this->_addOptionCode($option);
            $this->_options[] = $option;
        }
        return $this;
    }

    /**
     * Register option code
     *
     * @throws Mage_Core_Exception
     */
    protected function _addOptionCode(Enterprise_GiftRegistry_Model_Item_Option $option): static
    {
        $code = (string) $option->getCode();
        if (!isset($this->_optionsByCode[$code])) {
            $this->_optionsByCode[$code] = $option;
        } else {
            Mage::throwException(
                Mage::helper('enterprise_giftregistry')
                    ->__('An item option with code %s already exists.', $code),
            );
        }
        return $this;
    }

    /**
     * Retrieve item option by code
     */
    #[\Override]
    public function getOptionByCode(string $code): ?Enterprise_GiftRegistry_Model_Item_Option
    {
        if (isset($this->_optionsByCode[$code]) && !$this->_optionsByCode[$code]->isDeleted()) {
            return $this->_optionsByCode[$code];
        }
        return null;
    }

    /**
     * Returns formatted buy request
     */
    public function getBuyRequest(): Maho\DataObject
    {
        $option = $this->getOptionByCode('info_buyRequest');
        $raw = $option?->getValue();
        $data = $raw ? Mage::helper('core/string')->unserialize($raw) : [];
        if ($data instanceof Maho\DataObject) {
            $data = $data->getData();
        }
        $buyRequest = new Maho\DataObject(is_array($data) ? $data : []);
        $buyRequest->setOriginalQty($buyRequest->getQty())
            ->setQty($this->getQty() * 1); // Qty value that is stored in buyRequest can be out-of-date
        return $buyRequest;
    }

    /**
     * Clone gift registry item
     */
    public function __clone()
    {
        $options = $this->getOptions();
        $this->_options = [];
        $this->_optionsByCode = [];
        foreach ($options as $option) {
            $this->addOption(clone $option);
        }
    }

    /**
     * Returns special download params for custom option with type file
     */
    #[\Override]
    public function getFileDownloadParams(): ?Maho\DataObject
    {
        return null;
    }

    /**
     * Validates and sets quantity for the related product
     *
     * @throws Mage_Core_Exception
     */
    public function setQty(mixed $quantity): static
    {
        $quantity = (float) $quantity;

        if (!$this->_getProduct()->getTypeInstance()->canUseQtyDecimals()) {
            $quantity = round($quantity);
        }

        if ($quantity <= 0) {
            $quantity = 1;
        }

        return $this->setData('qty', $quantity);
    }

    /**
     * Retrieve item quantity
     */
    #[\Override]
    public function getQty(): ?float
    {
        $qty = $this->_getData('qty');
        return $qty === null ? null : (float) $qty;
    }

    /**
     * Retrieve store id
     */
    public function getStoreId(): ?int
    {
        $storeId = $this->_getData('store_id');
        return $storeId === null ? null : (int) $storeId;
    }
}
