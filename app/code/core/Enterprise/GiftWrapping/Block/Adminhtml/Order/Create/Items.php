<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping order create items info block
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Order_Create_Items extends Enterprise_GiftWrapping_Block_Adminhtml_Order_Create_Abstract
{
    /**
     * Select element for choosing gift wrapping design
     */
    public function getDesignSelectHtml(): string
    {
        $layout = $this->getLayout();
        if (!$layout) {
            return '';
        }
        $select = $layout->createBlock('core/html_select');
        if (!$select instanceof Mage_Core_Block_Html_Select) {
            return '';
        }
        $select->setData([
            'id' => 'giftwrapping_design_item',
            'class' => 'select',
        ]);
        $select->setOptions($this->getDesignCollection()->toOptionArray());
        return (string) $select->toHtml();
    }

    /**
     * Prepare and return quote items info
     */
    public function getItemsInfo(): Maho\DataObject
    {
        $data = [];
        $quote = $this->getQuote();
        if ($quote) {
            foreach ($quote->getAllItems() as $item) {
                if ($item->getParentItem()) {
                    continue;
                }
                if ($this->getDisplayGiftWrappingForItem($item)) {
                    $temp = [];
                    $product = $item->getProduct();
                    $price = $product ? $product->getGiftWrappingPrice() : null;
                    if ($price) {
                        if ($this->getDisplayWrappingBothPrices()) {
                            $temp['price_incl_tax'] = $this->calculatePrice(
                                new Maho\DataObject(),
                                (float) $price,
                                true,
                            );
                            $temp['price_excl_tax'] = $this->calculatePrice(
                                new Maho\DataObject(),
                                (float) $price,
                            );
                        } else {
                            $temp['price'] = $this->calculatePrice(
                                new Maho\DataObject(),
                                (float) $price,
                                $this->getDisplayWrappingPriceInclTax(),
                            );
                        }
                    }
                    $temp['design'] = $item->getGwId();
                    $data[$item->getId()] = $temp;
                }
            }
        }
        return new Maho\DataObject($data);
    }

    /**
     * Check ability to display gift wrapping for items during backend order create
     */
    public function canDisplayGiftWrappingForItems(): bool
    {
        $canDisplay = false;
        $count = count($this->getDesignCollection());
        if ($count) {
            $quote = $this->getQuote();
            if ($quote) {
                foreach ($quote->getAllItems() as $item) {
                    if ($item->getParentItem()) {
                        continue;
                    }
                    if ($this->getDisplayGiftWrappingForItem($item)) {
                        $canDisplay = true;
                    }
                }
            }
        }
        return $canDisplay;
    }

    /**
     * Check ability to display gift wrapping for quote item
     */
    public function getDisplayGiftWrappingForItem(Mage_Sales_Model_Quote_Item $item): bool
    {
        $product = $item->getProduct();
        if (!$product) {
            return false;
        }
        $allowed = $product->getGiftWrappingAvailable();
        $helper = Mage::helper('enterprise_giftwrapping');
        return $helper instanceof Enterprise_GiftWrapping_Helper_Data
            && $helper->isGiftWrappingAvailableForProduct($allowed, $this->getStoreId());
    }
}
