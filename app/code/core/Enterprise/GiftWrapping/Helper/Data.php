<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping default helper
 */
class Enterprise_GiftWrapping_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const string XML_PATH_ALLOWED_FOR_ITEMS = 'sales/gift_options/wrapping_allow_items';
    public const string XML_PATH_ALLOWED_FOR_ORDER = 'sales/gift_options/wrapping_allow_order';

    public const string XML_PATH_TAX_CLASS = 'tax/classes/wrapping_tax_class';

    public const string XML_PATH_PRICE_DISPLAY_CART_WRAPPING = 'tax/cart_display/gift_wrapping';
    public const string XML_PATH_PRICE_DISPLAY_CART_PRINTED_CARD = 'tax/cart_display/printed_card';

    public const string XML_PATH_PRICE_DISPLAY_SALES_WRAPPING = 'tax/sales_display/gift_wrapping';
    public const string XML_PATH_PRICE_DISPLAY_SALES_PRINTED_CARD = 'tax/sales_display/printed_card';

    public const string XML_PATH_ALLOW_GIFT_RECEIPT = 'sales/gift_options/allow_gift_receipt';
    public const string XML_PATH_ALLOW_PRINTED_CARD = 'sales/gift_options/allow_printed_card';
    public const string XML_PATH_PRINTED_CARD_PRICE = 'sales/gift_options/printed_card_price';

    protected ?Mage_Core_Model_Factory $_factory = null;

    /**
     * @param array{factory?: Mage_Core_Model_Factory} $args
     */
    public function __construct(array $args = [])
    {
        $factory = $args['factory'] ?? Mage::getSingleton('core/factory');
        $this->_factory = $factory instanceof Mage_Core_Model_Factory ? $factory : new Mage_Core_Model_Factory();
    }

    /**
     * Check availability of gift wrapping for product
     */
    public function isGiftWrappingAvailableForProduct(
        mixed $productConfig,
        Mage_Core_Model_Store|bool|int|string|null $store = null,
    ): bool {
        if ($productConfig === null || $productConfig === '' || $productConfig === false) {
            return $this->isGiftWrappingAvailableForItems($store);
        }
        return (bool) $productConfig;
    }

    /**
     * Check availability of gift wrapping on items level
     */
    public function isGiftWrappingAvailableForItems(Mage_Core_Model_Store|bool|int|string|null $store = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ALLOWED_FOR_ITEMS, $store);
    }

    /**
     * Check availability of gift wrapping on order level
     */
    public function isGiftWrappingAvailableForOrder(Mage_Core_Model_Store|bool|int|string|null $store = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ALLOWED_FOR_ORDER, $store);
    }

    /**
     * Retrieve tax class id for gift wrapping
     */
    public function getWrappingTaxClass(Mage_Core_Model_Store|bool|int|string|null $store = null): int
    {
        return (int) Mage::getStoreConfig(self::XML_PATH_TAX_CLASS, $store);
    }

    /**
     * Check printed card is allowed
     */
    public function allowPrintedCard(Mage_Core_Model_Store|bool|int|string|null $store = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ALLOW_PRINTED_CARD, $store);
    }

    /**
     * Check gift receipt is allowed
     */
    public function allowGiftReceipt(Mage_Core_Model_Store|bool|int|string|null $store = null): bool
    {
        return Mage::getStoreConfigFlag(self::XML_PATH_ALLOW_GIFT_RECEIPT, $store);
    }

    /**
     * Return printed card base price
     */
    public function getPrintedCardPrice(Mage_Core_Model_Store|bool|int|string|null $store = null): float
    {
        return Mage::getStoreConfigAsFloat(self::XML_PATH_PRINTED_CARD_PRICE, $store);
    }

    /**
     * Check ability to display prices including tax for gift wrapping in shopping cart
     */
    public function displayCartWrappingIncludeTaxPrice(
        Mage_Core_Model_Store|bool|int|string|null $store = null,
    ): bool {
        $configValue = (int) Mage::getStoreConfig(self::XML_PATH_PRICE_DISPLAY_CART_WRAPPING, $store);
        return $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_BOTH
            || $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_INCLUDING_TAX;
    }

    /**
     * Check ability to display prices excluding tax for gift wrapping in shopping cart
     */
    public function displayCartWrappingExcludeTaxPrice(
        Mage_Core_Model_Store|bool|int|string|null $store = null,
    ): bool {
        $configValue = (int) Mage::getStoreConfig(self::XML_PATH_PRICE_DISPLAY_CART_WRAPPING, $store);
        return $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_EXCLUDING_TAX;
    }

    /**
     * Check ability to display both prices for gift wrapping in shopping cart
     */
    public function displayCartWrappingBothPrices(Mage_Core_Model_Store|bool|int|string|null $store = null): bool
    {
        $configValue = (int) Mage::getStoreConfig(self::XML_PATH_PRICE_DISPLAY_CART_WRAPPING, $store);
        return $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_BOTH;
    }

    /**
     * Check ability to display prices including tax for printed card in shopping cart
     */
    public function displayCartCardIncludeTaxPrice(Mage_Core_Model_Store|bool|int|string|null $store = null): bool
    {
        $configValue = (int) Mage::getStoreConfig(self::XML_PATH_PRICE_DISPLAY_CART_PRINTED_CARD, $store);
        return $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_BOTH
            || $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_INCLUDING_TAX;
    }

    /**
     * Check ability to display both prices for printed card in shopping cart
     */
    public function displayCartCardBothPrices(Mage_Core_Model_Store|bool|int|string|null $store = null): bool
    {
        $configValue = (int) Mage::getStoreConfig(self::XML_PATH_PRICE_DISPLAY_CART_PRINTED_CARD, $store);
        return $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_BOTH;
    }

    /**
     * Check ability to display prices including tax for gift wrapping in backend sales
     */
    public function displaySalesWrappingIncludeTaxPrice(
        Mage_Core_Model_Store|bool|int|string|null $store = null,
    ): bool {
        $configValue = (int) Mage::getStoreConfig(self::XML_PATH_PRICE_DISPLAY_SALES_WRAPPING, $store);
        return $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_BOTH
            || $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_INCLUDING_TAX;
    }

    /**
     * Check ability to display prices excluding tax for gift wrapping in backend sales
     */
    public function displaySalesWrappingExcludeTaxPrice(
        Mage_Core_Model_Store|bool|int|string|null $store = null,
    ): bool {
        $configValue = (int) Mage::getStoreConfig(self::XML_PATH_PRICE_DISPLAY_SALES_WRAPPING, $store);
        return $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_EXCLUDING_TAX;
    }

    /**
     * Check ability to display both prices for gift wrapping in backend sales
     */
    public function displaySalesWrappingBothPrices(Mage_Core_Model_Store|bool|int|string|null $store = null): bool
    {
        $configValue = (int) Mage::getStoreConfig(self::XML_PATH_PRICE_DISPLAY_SALES_WRAPPING, $store);
        return $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_BOTH;
    }

    /**
     * Check ability to display prices including tax for printed card in backend sales
     */
    public function displaySalesCardIncludeTaxPrice(Mage_Core_Model_Store|bool|int|string|null $store = null): bool
    {
        $configValue = (int) Mage::getStoreConfig(self::XML_PATH_PRICE_DISPLAY_SALES_PRINTED_CARD, $store);
        return $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_BOTH
            || $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_INCLUDING_TAX;
    }

    /**
     * Check ability to display both prices for printed card in backend sales
     */
    public function displaySalesCardBothPrices(Mage_Core_Model_Store|bool|int|string|null $store = null): bool
    {
        $configValue = (int) Mage::getStoreConfig(self::XML_PATH_PRICE_DISPLAY_SALES_PRINTED_CARD, $store);
        return $configValue === Mage_Tax_Model_Config::DISPLAY_TYPE_BOTH;
    }

    /**
     * Return totals of data object
     *
     * @return list<array{code: string, value: float, base_value: float, label: string}>
     */
    public function getTotals(Maho\DataObject $dataObject): array
    {
        $totals = [];

        $displayWrappingBothPrices = false;
        $displayWrappingIncludeTaxPrice = false;
        $displayCardBothPrices = false;
        $displayCardIncludeTaxPrice = false;

        if ($dataObject instanceof Mage_Sales_Model_Order
            || $dataObject instanceof Mage_Sales_Model_Order_Invoice
            || $dataObject instanceof Mage_Sales_Model_Order_Creditmemo) {
            $displayWrappingBothPrices = $this->displaySalesWrappingBothPrices();
            $displayWrappingIncludeTaxPrice = $this->displaySalesWrappingIncludeTaxPrice();
            $displayCardBothPrices = $this->displaySalesCardBothPrices();
            $displayCardIncludeTaxPrice = $this->displaySalesCardIncludeTaxPrice();
        } elseif ($dataObject instanceof Mage_Sales_Model_Quote_Address_Total) {
            $displayWrappingBothPrices = $this->displayCartWrappingBothPrices();
            $displayWrappingIncludeTaxPrice = $this->displayCartWrappingIncludeTaxPrice();
            $displayCardBothPrices = $this->displayCartCardBothPrices();
            $displayCardIncludeTaxPrice = $this->displayCartCardIncludeTaxPrice();
        }

        $source = $dataObject;
        if ($dataObject instanceof Mage_Sales_Model_Quote_Address_Total) {
            $address = $dataObject->getAddress();
            if ($address instanceof Maho\DataObject) {
                $source = $address;
            }
        }
        $gwPrice = (float) $source->getData('gw_price');
        $gwBasePrice = (float) $source->getData('gw_base_price');
        $gwTaxAmount = (float) $source->getData('gw_tax_amount');
        $gwBaseTaxAmount = (float) $source->getData('gw_base_tax_amount');
        $gwItemsPrice = (float) $source->getData('gw_items_price');
        $gwItemsBasePrice = (float) $source->getData('gw_items_base_price');
        $gwItemsTaxAmount = (float) $source->getData('gw_items_tax_amount');
        $gwItemsBaseTaxAmount = (float) $source->getData('gw_items_base_tax_amount');
        $gwCardPrice = (float) $source->getData('gw_card_price');
        $gwCardBasePrice = (float) $source->getData('gw_card_base_price');
        $gwCardTaxAmount = (float) $source->getData('gw_card_tax_amount');
        $gwCardBaseTaxAmount = (float) $source->getData('gw_card_base_tax_amount');

        /**
         * Gift wrapping for order totals
         */
        if ($displayWrappingBothPrices || $displayWrappingIncludeTaxPrice) {
            if ($displayWrappingBothPrices) {
                $this->_addTotalToTotals(
                    $totals,
                    'gw_order_excl',
                    $gwPrice,
                    $gwBasePrice,
                    $this->__('Gift Wrapping for Order (Excl. Tax)'),
                );
            }
            $this->_addTotalToTotals(
                $totals,
                'gw_order_incl',
                $gwPrice + $gwTaxAmount,
                $gwBasePrice + $gwBaseTaxAmount,
                $this->__('Gift Wrapping for Order (Incl. Tax)'),
            );
        } else {
            $this->_addTotalToTotals(
                $totals,
                'gw_order',
                $gwPrice,
                $gwBasePrice,
                $this->__('Gift Wrapping for Order'),
            );
        }

        /**
         * Gift wrapping for items totals
         */
        if ($displayWrappingBothPrices || $displayWrappingIncludeTaxPrice) {
            $this->_addTotalToTotals(
                $totals,
                'gw_items_incl',
                $gwItemsPrice + $gwItemsTaxAmount,
                $gwItemsBasePrice + $gwItemsBaseTaxAmount,
                $this->__('Gift Wrapping for Items (Incl. Tax)'),
            );
            if ($displayWrappingBothPrices) {
                $this->_addTotalToTotals(
                    $totals,
                    'gw_items_excl',
                    $gwItemsPrice,
                    $gwItemsBasePrice,
                    $this->__('Gift Wrapping for Items (Excl. Tax)'),
                );
            }
        } else {
            $this->_addTotalToTotals(
                $totals,
                'gw_items',
                $gwItemsPrice,
                $gwItemsBasePrice,
                $this->__('Gift Wrapping for Items'),
            );
        }

        /**
         * Printed card totals
         */
        if ($displayCardBothPrices || $displayCardIncludeTaxPrice) {
            $this->_addTotalToTotals(
                $totals,
                'gw_printed_card_incl',
                $gwCardPrice + $gwCardTaxAmount,
                $gwCardBasePrice + $gwCardBaseTaxAmount,
                $this->__('Printed Card (Incl. Tax)'),
            );
            if ($displayCardBothPrices) {
                $this->_addTotalToTotals(
                    $totals,
                    'gw_printed_card_excl',
                    $gwCardPrice,
                    $gwCardBasePrice,
                    $this->__('Printed Card (Excl. Tax)'),
                );
            }
        } else {
            $this->_addTotalToTotals(
                $totals,
                'gw_printed_card',
                $gwCardPrice,
                $gwCardBasePrice,
                $this->__('Printed Card'),
            );
        }

        return $totals;
    }

    /**
     * Add total into array totals
     *
     * @param list<array{code: string, value: float, base_value: float, label: string}> $totals
     */
    protected function _addTotalToTotals(
        array &$totals,
        string $code,
        float $value,
        float $baseValue,
        string $label,
    ): void {
        if ($value == 0 && $baseValue == 0) {
            return;
        }
        $totals[] = [
            'code' => $code,
            'value' => $value,
            'base_value' => $baseValue,
            'label' => $label,
        ];
    }

    /**
     * Get gift wrapping price with tax processing
     */
    public function getPrice(
        Maho\DataObject $item,
        float|int|string|null $price,
        bool $includeTax = false,
        ?Mage_Customer_Model_Address_Abstract $shippingAddress = null,
        ?Mage_Customer_Model_Address_Abstract $billingAddress = null,
        ?int $ctc = null,
        Mage_Core_Model_Store|bool|int|string|null $store = null,
    ): float {
        if (!$price) {
            return (float) $price;
        }
        $store = Mage::app()->getStore($store);
        $taxClassId = $item->getTaxClassId();
        if ($taxClassId && $includeTax) {
            $request = Mage::getSingleton('tax/calculation')->getRateRequest(
                $shippingAddress,
                $billingAddress,
                $ctc,
                $store,
            );
            $request->setProductClassId($taxClassId);
            $percent = Mage::getSingleton('tax/calculation')->getRate($request);
            if ($percent) {
                $price = (float) $price * (1 + ($percent / 100));
            }
        }
        return $store->roundPrice((float) $price);
    }

    /**
     * Check if tax calculation type and price display settings are compatible
     *
     * Invalid settings if tax calculation method is based on Total or Row
     * and at least one Display Setting has value Including and Excluding Tax.
     */
    public function checkDisplaySettings(
        Mage_Core_Model_Store|bool|int|string|null $store = null,
    ): bool {
        $storeId = null;
        if ($store instanceof Mage_Core_Model_Store) {
            $id = $store->getId();
            $storeId = $id === null ? null : (int) $id;
        } elseif (is_int($store)) {
            $storeId = $store;
        } elseif (is_string($store) && is_numeric($store)) {
            $storeId = (int) $store;
        }

        $taxHelper = $this->_factory?->getHelper('tax');
        if (!$taxHelper instanceof Mage_Tax_Helper_Data) {
            return true;
        }
        if ($taxHelper->getCalculationAgorithm($storeId) == Mage_Tax_Model_Calculation::CALC_UNIT_BASE) {
            return true;
        }
        return !$this->displayCartWrappingBothPrices($store)
            && !$this->displayCartCardBothPrices($store)
            && !$this->displaySalesWrappingBothPrices($store)
            && !$this->displaySalesCardBothPrices($store);
    }
}
