<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * @phpstan-import-type CalculationStep from Mage_Tax_Model_Resource_Calculation
 * @phpstan-type FixedTaxStep array{id: string, percent: null, hidden: bool, rates: list<array{base_real_amount: float|int, base_amount: float|int, amount: float|int, code: string, title: string, percent: null, position: int, priority: int}>}
 *
 * GiftWrapping tax total calculator for quote
 */
class Enterprise_GiftWrapping_Model_Total_Quote_Tax_Giftwrapping extends Mage_Sales_Model_Quote_Address_Total_Abstract
{
    protected ?Mage_Sales_Model_Quote $_quote = null;

    protected Mage_Sales_Model_Quote|Mage_Sales_Model_Quote_Address|null $_quoteEntity = null;

    protected Mage_Tax_Model_Calculation $_taxCalculationModel;

    protected ?Maho\DataObject $_request = null;

    protected float $_rate = 0.0;

    protected Enterprise_GiftWrapping_Helper_Data $_helper;

    public function __construct()
    {
        $this->setCode('tax_giftwrapping');
        $taxCalculationModel = Mage::getSingleton('tax/calculation');
        if (!$taxCalculationModel instanceof Mage_Tax_Model_Calculation) {
            throw new Mage_Core_Exception('Tax calculation model is unavailable.');
        }
        $this->_taxCalculationModel = $taxCalculationModel;
        $helper = Mage::helper('enterprise_giftwrapping');
        if (!$helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            throw new Mage_Core_Exception('Gift wrapping helper is unavailable.');
        }
        $this->_helper = $helper;
    }

    /**
     * Collect applied tax rates information on address level
     *
     * @param list<CalculationStep|FixedTaxStep> $applied
     */
    protected function _saveAppliedTaxes(
        Mage_Sales_Model_Quote_Address $address,
        array $applied,
        float $amount,
        float $baseAmount,
        float $rate,
    ): static {
        $previouslyAppliedTaxes = $address->getAppliedTaxes();
        $process = count($previouslyAppliedTaxes);

        foreach ($applied as $row) {
            if ($row['percent'] == 0) {
                continue;
            }
            if (!isset($previouslyAppliedTaxes[$row['id']])) {
                $row['process'] = $process;
                $row['amount'] = 0;
                $row['base_amount'] = 0;
                $previouslyAppliedTaxes[$row['id']] = $row;
            }

            if (!is_null($row['percent'])) {
                $row['percent'] = $row['percent'] ?: 1;
                $rate = $rate ?: 1;

                $appliedAmount = $amount / $rate * $row['percent'];
                $baseAppliedAmount = $baseAmount / $rate * $row['percent'];
            } else {
                $appliedAmount = 0;
                $baseAppliedAmount = 0;
                foreach ($row['rates'] as $appliedRate) {
                    $appliedAmount += $appliedRate['amount'];
                    $baseAppliedAmount += $appliedRate['base_amount'];
                }
            }

            if ($appliedAmount || $previouslyAppliedTaxes[$row['id']]['amount']) {
                $previouslyAppliedTaxes[$row['id']]['amount'] += $appliedAmount;
                $previouslyAppliedTaxes[$row['id']]['base_amount'] += $baseAppliedAmount;
            } else {
                unset($previouslyAppliedTaxes[$row['id']]);
            }
        }
        $address->setAppliedTaxes($previouslyAppliedTaxes);
        return $this;
    }

    /**
     * Collect gift wrapping tax totals
     */
    #[\Override]
    public function collect(Mage_Sales_Model_Quote_Address $address): static
    {
        parent::collect($address);
        if ($address->getAddressType() != Mage_Sales_Model_Quote_Address::TYPE_SHIPPING) {
            return $this;
        }

        $quote = $address->getQuote();
        if (!$quote) {
            return $this;
        }
        $this->_quote = $quote;
        if ($quote->getIsMultiShipping()) {
            $this->_quoteEntity = $address;
        } else {
            $this->_quoteEntity = $quote;
        }

        $this->_initRate($address)
            ->_collectWrappingForItems($address)
            ->_collectWrappingForQuote($address)
            ->_collectPrintedCard($address);

        $baseTaxAmount = (float) $address->getGwItemsBaseTaxAmount()
            + (float) $address->getGwBaseTaxAmount()
            + (float) $address->getGwCardBaseTaxAmount();
        $taxAmount = (float) $address->getGwItemsTaxAmount()
            + (float) $address->getGwTaxAmount()
            + (float) $address->getGwCardTaxAmount();
        $address->setBaseTaxAmount((float) $address->getBaseTaxAmount() + $baseTaxAmount);
        $address->setTaxAmount((float) $address->getTaxAmount() + $taxAmount);
        $address->setBaseGrandTotal((float) $address->getBaseGrandTotal() + $baseTaxAmount);
        $address->setGrandTotal((float) $address->getGrandTotal() + $taxAmount);

        if ($quote->getIsNewGiftWrappingTaxCollecting()) {
            $quote->setGwItemsBaseTaxAmount(0);
            $quote->setGwItemsTaxAmount(0);
            $quote->setGwBaseTaxAmount(0);
            $quote->setGwTaxAmount(0);
            $quote->setGwCardBaseTaxAmount(0);
            $quote->setGwCardTaxAmount(0);
            $quote->setIsNewGiftWrappingTaxCollecting(false);
        }
        $quote->setGwItemsBaseTaxAmount(
            (float) $address->getGwItemsBaseTaxAmount() + (float) $quote->getGwItemsBaseTaxAmount(),
        );
        $quote->setGwItemsTaxAmount(
            (float) $address->getGwItemsTaxAmount() + (float) $quote->getGwItemsTaxAmount(),
        );
        $quote->setGwBaseTaxAmount((float) $address->getGwBaseTaxAmount() + (float) $quote->getGwBaseTaxAmount());
        $quote->setGwTaxAmount((float) $address->getGwTaxAmount() + (float) $quote->getGwTaxAmount());
        $quote->setGwCardBaseTaxAmount(
            (float) $address->getGwCardBaseTaxAmount() + (float) $quote->getGwCardBaseTaxAmount(),
        );
        $quote->setGwCardTaxAmount(
            (float) $address->getGwCardTaxAmount() + (float) $quote->getGwCardTaxAmount(),
        );

        if ($this->_request !== null) {
            $applied = $this->_taxCalculationModel->getAppliedRates($this->_request);
            $this->_saveAppliedTaxes($address, $applied, $taxAmount, $baseTaxAmount, $this->_rate);
        }

        return $this;
    }

    /**
     * Collect wrapping tax total for items
     */
    protected function _collectWrappingForItems(Mage_Sales_Model_Quote_Address $address): static
    {
        $items = $this->_getAddressItems($address);
        $wrappingForItemsBaseTaxAmount = 0.0;
        $wrappingForItemsTaxAmount = 0.0;

        foreach ($items as $item) {
            $product = $item->getProduct();
            if (!$product instanceof Mage_Catalog_Model_Product
                || $product->isVirtual()
                || $item->getParentItem()
                || !$item->getGwId()
            ) {
                continue;
            }
            $wrappingBaseTaxAmount = $this->_calcTaxAmount((float) $item->getGwBasePrice());
            $wrappingTaxAmount = $this->_calcTaxAmount((float) $item->getGwPrice());
            $item->setGwBaseTaxAmount($wrappingBaseTaxAmount);
            $item->setGwTaxAmount($wrappingTaxAmount);
            $qty = (float) $item->getQty();
            $wrappingForItemsBaseTaxAmount += $wrappingBaseTaxAmount * $qty;
            $wrappingForItemsTaxAmount += $wrappingTaxAmount * $qty;
        }
        $address->setGwItemsBaseTaxAmount($wrappingForItemsBaseTaxAmount);
        $address->setGwItemsTaxAmount($wrappingForItemsTaxAmount);
        return $this;
    }

    /**
     * Collect wrapping tax total for quote
     */
    protected function _collectWrappingForQuote(Mage_Sales_Model_Quote_Address $address): static
    {
        $wrappingBaseTaxAmount = 0.0;
        $wrappingTaxAmount = 0.0;
        if ($this->_quoteEntity && $this->_quoteEntity->getGwId()) {
            $wrappingBaseTaxAmount = $this->_calcTaxAmount((float) $this->_quoteEntity->getGwBasePrice());
            $wrappingTaxAmount = $this->_calcTaxAmount((float) $this->_quoteEntity->getGwPrice());
        }
        $address->setGwBaseTaxAmount($wrappingBaseTaxAmount);
        $address->setGwTaxAmount($wrappingTaxAmount);
        return $this;
    }

    /**
     * Collect printed card tax total for quote
     */
    protected function _collectPrintedCard(Mage_Sales_Model_Quote_Address $address): static
    {
        $printedCardBaseTaxAmount = 0.0;
        $printedCardTaxAmount = 0.0;
        if ($this->_quoteEntity && $this->_quoteEntity->getGwAddCard()) {
            $printedCardBaseTaxAmount = $this->_calcTaxAmount((float) $this->_quoteEntity->getGwCardBasePrice());
            $printedCardTaxAmount = $this->_calcTaxAmount((float) $this->_quoteEntity->getGwCardPrice());
        }
        $address->setGwCardBaseTaxAmount($printedCardBaseTaxAmount);
        $address->setGwCardTaxAmount($printedCardTaxAmount);
        return $this;
    }

    /**
     * Init gift wrapping and printed card tax rate for address
     */
    protected function _initRate(Mage_Sales_Model_Quote_Address $address): static
    {
        $quote = $address->getQuote();
        if (!$quote) {
            return $this;
        }
        $store = $quote->getStore();
        $billingAddress = $quote->getBillingAddress();
        $customerTaxClassId = $quote->getCustomerTaxClassId();
        $customerTaxClass = is_numeric($customerTaxClassId) ? (int) $customerTaxClassId : null;
        $this->_request = $this->_taxCalculationModel->getRateRequest(
            $address,
            $billingAddress,
            $customerTaxClass,
            $store,
        );
        $this->_request->setProductClassId($this->_helper->getWrappingTaxClass($store));
        $this->_rate = (float) $this->_taxCalculationModel->getRate($this->_request);
        return $this;
    }

    /**
     * Calculate tax for amount
     */
    protected function _calcTaxAmount(float $price): float
    {
        return $this->_taxCalculationModel->calcTaxAmount($price, $this->_rate);
    }

    /**
     * Assign wrapping tax totals and labels to address object
     */
    #[\Override]
    public function fetch(Mage_Sales_Model_Quote_Address $address): static
    {
        $address->addTotal([
            'code' => 'giftwrapping',
            'title' => (string) $this->getLabel(),
            'value' => (float) $address->getGwPrice()
                + (float) $address->getGwItemsPrice()
                + (float) $address->getGwCardPrice()
                + (float) $address->getGwTaxAmount()
                + (float) $address->getGwItemsTaxAmount()
                + (float) $address->getGwCardTaxAmount(),
        ]);
        return $this;
    }
}
