<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Event observer
 */
class Enterprise_CatalogEvent_Model_Observer
{
    /**
     * Store categories events
     *
     * @var array<int, int|Enterprise_CatalogEvent_Model_Event|null>|null
     */
    protected ?array $_eventsToCategories = null;

    /**
     * Applies event status by cron
     */
    public function applyEventStatus(): void
    {
        /** @var Enterprise_CatalogEvent_Model_Resource_Event_Collection $collection */
        $collection = Mage::getResourceModel('enterprise_catalogevent/event_collection');
        if (!$collection instanceof Enterprise_CatalogEvent_Model_Resource_Event_Collection) {
            return;
        }
        // We should check only not closed events.
        $collection->addFieldToFilter('status', [
            'in' => [
                Enterprise_CatalogEvent_Model_Event::STATUS_OPEN,
                Enterprise_CatalogEvent_Model_Event::STATUS_UPCOMING,
            ],
        ]);
        foreach ($collection as $event) {
            if (!$event instanceof Enterprise_CatalogEvent_Model_Event) {
                continue;
            }
            try {
                $event->applyStatusByDates();
                if ($event->dataHasChangedFor('status')) {
                    // Save only if status was changed.
                    $event->save();
                }
            } catch (Exception $e) {
                // Ignore
                Mage::logException($e);
            }
        }
    }

    /**
     * Applies event to category
     */
    #[Maho\Config\Observer(
        'catalog_category_load_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogevent_apply_event_to_category',
    )]
    public function applyEventToCategory(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_catalogevent')->isEnabled()) {
            return;
        }

        $category = $observer->getEvent()?->getCategory();
        if (!$category instanceof Mage_Catalog_Model_Category) {
            return;
        }
        $categoryIds = $this->_parseCategoryPath((string) $category->getPath());
        if (!empty($categoryIds)) {
            $eventCollection = $this->_getEventCollection($categoryIds);
            $this->_applyEventToCategory($category, $eventCollection);
        }
    }

    /**
     * Applies event to category collection
     */
    #[Maho\Config\Observer(
        'catalog_category_collection_load_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogevent_apply_event_to_category_collection',
    )]
    public function applyEventToCategoryCollection(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_catalogevent')->isEnabled()) {
            return;
        }

        $categoryCollection = $observer->getEvent()?->getCategoryCollection();
        if (!$categoryCollection instanceof Maho\Data\Collection) {
            return;
        }

        $categoryIds = [];
        foreach ($categoryCollection->getColumnValues('path') as $path) {
            if (is_string($path)) {
                $categoryIds = array_merge($categoryIds, $this->_parseCategoryPath($path));
            }
        }

        if (!empty($categoryIds)) {
            $eventCollection = $this->_getEventCollection($categoryIds);
            foreach ($categoryCollection as $category) {
                if ($category instanceof Mage_Catalog_Model_Category) {
                    $this->_applyEventToCategory($category, $eventCollection);
                }
            }
        }
    }

    /**
     * Applies event to product
     */
    #[Maho\Config\Observer(
        'catalog_controller_product_init_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogevent_apply_event_to_product',
    )]
    #[Maho\Config\Observer(
        'review_controller_product_init_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogevent_apply_event_to_product_review',
    )]
    public function applyEventToProduct(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_catalogevent')->isEnabled()) {
            return;
        }

        $product = $observer->getEvent()?->getProduct();
        if ($product instanceof Mage_Catalog_Model_Product) {
            $this->_applyEventToProduct($product);
        }
    }

    /**
     * Apply is salable to product
     */
    #[Maho\Config\Observer(
        'catalog_product_is_salable_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogevent_apply_is_salable_to_product',
    )]
    public function applyIsSalableToProduct(Maho\Event\Observer $observer): void
    {
        $product = $observer->getEvent()?->getProduct();
        if (!$product instanceof Mage_Catalog_Model_Product) {
            return;
        }
        $event = $product->getData('event');
        if ($event instanceof Enterprise_CatalogEvent_Model_Event
            && in_array($event->getStatus(), [
                Enterprise_CatalogEvent_Model_Event::STATUS_CLOSED,
                Enterprise_CatalogEvent_Model_Event::STATUS_UPCOMING,
            ], true)
        ) {
            $salable = $observer->getEvent()?->getSalable();
            if ($salable instanceof Maho\DataObject) {
                $salable->setData('is_salable', false);
            }
        }
    }

    /**
     * Applies event to product
     */
    protected function _applyEventToProduct(Mage_Catalog_Model_Product $product): static
    {
        if ($product->getData('event') === null) {
            $product->setData('event', $this->_getProductEvent($product));
        }
        return $this;
    }

    /**
     * Applies events to quote item when product is set
     */
    #[Maho\Config\Observer(
        'checkout_cart_product_add_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogevent_apply_event_on_quote_item_set_product',
    )]
    public function applyEventOnQuoteItemSetProduct(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_catalogevent')->isEnabled()) {
            return;
        }

        $product = $observer->getEvent()?->getProduct();
        $quoteItem = $observer->getEvent()?->getQuoteItem();
        if (!$product instanceof Mage_Catalog_Model_Product
            || !$quoteItem instanceof Mage_Sales_Model_Quote_Item_Abstract
        ) {
            return;
        }

        $this->_applyEventToProduct($product);

        $event = $product->getData('event');
        if ($event instanceof Enterprise_CatalogEvent_Model_Event) {
            $quoteItem->setData('event_id', $event->getId());
            $parentItem = $quoteItem->getParentItem();
            if ($parentItem) {
                $parentItem->setData('event_id', $quoteItem->getData('event_id'));
            }
        }
    }

    /**
     * Applies events to quote item when qty is set
     */
    #[Maho\Config\Observer(
        'sales_quote_item_qty_set_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogevent_apply_event_on_quote_item_set_qty',
    )]
    public function applyEventOnQuoteItemSetQty(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_catalogevent')->isEnabled()) {
            return;
        }

        $item = $observer->getEvent()?->getItem();
        if (!$item instanceof Mage_Sales_Model_Quote_Item) {
            return;
        }
        $this->_initializeEventsForQuoteItems($item->getQuote());

        if ($item->getData('event_id')) {
            $event = $item->getData('event');
            if ($event instanceof Enterprise_CatalogEvent_Model_Event) {
                if ($event->getStatus() !== Enterprise_CatalogEvent_Model_Event::STATUS_OPEN) {
                    $item->setHasError(true)
                        ->setMessage(
                            Mage::helper('enterprise_catalogevent')->__('Sale was closed for this product.'),
                        );
                    $item->getQuote()->setHasError(true)
                        ->addMessage(
                            Mage::helper('enterprise_catalogevent')->__('Some products are not salable anymore.'),
                        );
                }
            } else {
                /*
                 * If quote item has event id but event was
                 * not assigned to it then we should set event id to
                 * null as event was removed already
                 */
                $item->setData('event_id');
            }
        }
    }

    /**
     * Applies events to product collection
     */
    #[Maho\Config\Observer(
        'catalog_product_collection_load_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_catalogevent_apply_event_to_product_collection',
    )]
    public function applyEventToProductCollection(Maho\Event\Observer $observer): void
    {
        if (!Mage::helper('enterprise_catalogevent')->isEnabled()) {
            return;
        }

        $collection = $observer->getEvent()?->getCollection();
        if (!$collection instanceof Mage_Catalog_Model_Resource_Product_Collection) {
            return;
        }
        $collection->addCategoryIds();
        foreach ($collection as $product) {
            $this->_applyEventToProduct($product);
        }
    }

    /**
     * Get event for product
     */
    protected function _getProductEvent(
        Mage_Catalog_Model_Product $product,
    ): Enterprise_CatalogEvent_Model_Event|false|null {
        $categoryIds = $product->getCategoryIds();

        $event = false;
        $noOpenEvent = false;
        $eventCount = 0;
        foreach ($categoryIds as $categoryId) {
            $categoryEvent = $this->_getEventInStore((int) $categoryId);
            if ($categoryEvent === false) {
                continue;
            }
            if ($categoryEvent === null) {
                // If product assigned to category without event
                return null;
            }
            if ($categoryEvent->getStatus() === Enterprise_CatalogEvent_Model_Event::STATUS_OPEN) {
                $event = $categoryEvent;
            } else {
                $noOpenEvent = $categoryEvent;
            }
            $eventCount++;
        }

        if ($eventCount > 1) {
            $product->setData('event_no_ticker', true);
        }

        return ($event ?: $noOpenEvent);
    }

    /**
     * Get event in store
     */
    protected function _getEventInStore(int $categoryId): Enterprise_CatalogEvent_Model_Event|false|null
    {
        $currentCategory = Mage::registry('current_category');
        if ($currentCategory instanceof Mage_Catalog_Model_Category
            && (int) $currentCategory->getId() === $categoryId
        ) {
            // If category already loaded for page, we don't need to load categories tree
            $event = $currentCategory->getData('event');
            return $event instanceof Enterprise_CatalogEvent_Model_Event ? $event : null;
        }

        if ($this->_eventsToCategories === null) {
            $this->_eventsToCategories = Mage::getModel('enterprise_catalogevent/event')->getCategoryIdsWithEvent(
                Mage::app()->getStore()->getId(),
            );

            $eventCollection = $this->_getEventCollection(array_map(intval(...), array_keys($this->_eventsToCategories)));

            foreach ($this->_eventsToCategories as $catId => $eventId) {
                if ($eventId !== null) {
                    $item = $eventCollection->getItemById($eventId);
                    $this->_eventsToCategories[$catId] = $item instanceof Enterprise_CatalogEvent_Model_Event
                        ? $item
                        : null;
                }
            }
        }

        if (isset($this->_eventsToCategories[$categoryId])) {
            $event = $this->_eventsToCategories[$categoryId];
            return $event instanceof Enterprise_CatalogEvent_Model_Event ? $event : false;
        }

        return false;
    }

    /**
     * Return event collection
     *
     * @param list<int|string>|null $categoryIds
     */
    protected function _getEventCollection(?array $categoryIds = null): Enterprise_CatalogEvent_Model_Resource_Event_Collection
    {
        /** @var Enterprise_CatalogEvent_Model_Resource_Event_Collection $collection */
        $collection = Mage::getResourceModel('enterprise_catalogevent/event_collection');
        if (!$collection instanceof Enterprise_CatalogEvent_Model_Resource_Event_Collection) {
            throw new Mage_Core_Exception(
                Mage::helper('enterprise_catalogevent')->__('Unable to load catalog event collection.'),
            );
        }
        if ($categoryIds !== null) {
            $collection->addFieldToFilter('category_id', [
                'in' => $categoryIds,
            ]);
        }

        return $collection;
    }

    /**
     * Initialize events for quote items
     */
    protected function _initializeEventsForQuoteItems(Mage_Sales_Model_Quote $quote): static
    {
        if (!$quote->getData('event_initialized')) {
            $quote->setData('event_initialized', true);
            $itemsCollection = $quote->getItemsCollection();
            if (!$itemsCollection) {
                return $this;
            }
            $eventIds = array_diff(
                $itemsCollection->getColumnValues('event_id'),
                [0],
            );

            if (!empty($eventIds)) {
                $collection = $this->_getEventCollection();
                $collection->addFieldToFilter('event_id', ['in' => $eventIds]);
                foreach ($collection as $event) {
                    if (!$event instanceof Enterprise_CatalogEvent_Model_Event) {
                        continue;
                    }
                    foreach ($itemsCollection->getItemsByColumnValue('event_id', $event->getId()) as $quoteItem) {
                        $quoteItem->setData('event', $event);
                    }
                }
            }
        }

        return $this;
    }

    /**
     * Parse categories ids from category path
     *
     * @return list<string>
     */
    protected function _parseCategoryPath(string $path): array
    {
        return explode('/', $path);
    }

    /**
     * Apply event to category
     */
    protected function _applyEventToCategory(
        Mage_Catalog_Model_Category $category,
        Maho\Data\Collection $eventCollection,
    ): static {
        // Walk through category path, search event for category
        foreach (array_reverse($this->_parseCategoryPath((string) $category->getPath())) as $categoryId) {
            $event = $eventCollection->getItemByColumnValue('category_id', (int) $categoryId);
            if ($event instanceof Enterprise_CatalogEvent_Model_Event) {
                $category->setData('event', $event);
                return $this;
            }
        }

        return $this;
    }
}
