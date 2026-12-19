<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Event on category page
 */
class Enterprise_CatalogEvent_Block_Catalog_Category_Event extends Enterprise_CatalogEvent_Block_Event_Abstract
{
    /**
     * Return current category event
     */
    public function getEvent(): ?Enterprise_CatalogEvent_Model_Event
    {
        $category = $this->getCategory();
        if (!$category) {
            return null;
        }
        $event = $category->getData('event');
        return $event instanceof Enterprise_CatalogEvent_Model_Event ? $event : null;
    }

    /**
     * Return current category
     */
    public function getCategory(): ?Mage_Catalog_Model_Category
    {
        $category = Mage::registry('current_category');
        return $category instanceof Mage_Catalog_Model_Category ? $category : null;
    }

    /**
     * Return category url
     */
    public function getCategoryUrl(?Mage_Catalog_Model_Category $category = null): string
    {
        $category ??= $this->getCategory();
        return $category ? $category->getUrl() : '';
    }

    /**
     * Check availability to display event block
     */
    #[\Override]
    public function canDisplay(): bool
    {
        $event = $this->getEvent();
        return Mage::helper('enterprise_catalogevent')->isEnabled()
            && $event !== null
            && $event->canDisplayCategoryPage();
    }

    /**
     * Retrieve block cache tags based on category
     *
     * @return list<string>
     */
    #[\Override]
    public function getCacheTags(): array
    {
        $tags = parent::getCacheTags();
        $category = $this->getCategory();
        if ($category) {
            $categoryTags = $category->getCacheIdTags();
            if (is_array($categoryTags)) {
                $tags = array_merge($tags, $categoryTags);
            }
        }
        return $tags;
    }
}
