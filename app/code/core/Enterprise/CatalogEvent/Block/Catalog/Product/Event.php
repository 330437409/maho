<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Event on product page
 */
class Enterprise_CatalogEvent_Block_Catalog_Product_Event extends Enterprise_CatalogEvent_Block_Event_Abstract
{
    /**
     * Return current product event
     */
    public function getEvent(): ?Enterprise_CatalogEvent_Model_Event
    {
        $product = $this->getProduct();
        if (!$product) {
            return null;
        }
        $event = $product->getData('event');
        return $event instanceof Enterprise_CatalogEvent_Model_Event ? $event : null;
    }

    /**
     * Return current product
     */
    public function getProduct(): ?Mage_Catalog_Model_Product
    {
        $product = Mage::registry('current_product');
        return $product instanceof Mage_Catalog_Model_Product ? $product : null;
    }

    /**
     * Check availability to display event block
     */
    #[\Override]
    public function canDisplay(): bool
    {
        $product = $this->getProduct();
        $event = $this->getEvent();
        return Mage::helper('enterprise_catalogevent')->isEnabled()
            && $product !== null
            && $event !== null
            && $event->canDisplayProductPage()
            && !$product->getData('event_no_ticker');
    }

    /**
     * Retrieve block cache tags
     *
     * @return list<string>
     */
    #[\Override]
    public function getCacheTags(): array
    {
        $tags = parent::getCacheTags();
        $product = $this->getProduct();
        if ($product) {
            $productTags = $product->getCacheIdTags();
            if (is_array($productTags)) {
                $tags = array_merge($tags, $productTags);
            }
        }
        return $tags;
    }
}
