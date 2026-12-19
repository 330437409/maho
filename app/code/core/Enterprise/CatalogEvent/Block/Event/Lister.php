<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Event homepage block
 */
class Enterprise_CatalogEvent_Block_Event_Lister extends Enterprise_CatalogEvent_Block_Event_Abstract
{
    /**
     * Events list
     *
     * @var list<Enterprise_CatalogEvent_Model_Event>|null
     */
    protected ?array $_events = null;

    /**
     * Retrieve html id
     */
    public function getHtmlId(): string
    {
        if (!$this->hasData('html_id')) {
            $this->setData('html_id', 'id_' . md5(uniqid('catalogevent', true)));
        }

        return (string) $this->getData('html_id');
    }

    /**
     * Check whether the block can be displayed
     */
    #[\Override]
    public function canDisplay(): bool
    {
        return Mage::helper('enterprise_catalogevent')->isEnabled()
            && Mage::getStoreConfigFlag('catalog/enterprise_catalogevent/lister_output')
            && count($this->getEvents()) > 0;
    }

    /**
     * Retrieve categories with events
     *
     * @return list<Enterprise_CatalogEvent_Model_Event>
     */
    public function getEvents(): array
    {
        if ($this->_events === null) {
            $this->_events = [];
            $categories = $this->helper('catalog/category')->getStoreCategories('position', true, false);
            if ($categories instanceof Mage_Catalog_Model_Resource_Category_Collection) {
                $allIds = $categories->getAllIds();
            } else {
                $allIds = [];
            }

            if (!empty($allIds)) {
                /** @var Enterprise_CatalogEvent_Model_Resource_Event_Collection $eventCollection */
                $eventCollection = Mage::getResourceModel('enterprise_catalogevent/event_collection');
                if (!$eventCollection instanceof Enterprise_CatalogEvent_Model_Resource_Event_Collection) {
                    return $this->_events;
                }
                $eventCollection->addFieldToFilter('category_id', ['in' => $allIds])
                    ->addVisibilityFilter()
                    ->addImageData()
                    ->addSortByStatus();

                $categories->addIdFilter($eventCollection->getColumnValues('category_id'));

                foreach ($categories as $category) {
                    if (!$category instanceof Mage_Catalog_Model_Category) {
                        continue;
                    }
                    $event = $eventCollection->getItemByColumnValue('category_id', $category->getId());
                    if ($event instanceof Enterprise_CatalogEvent_Model_Event) {
                        if ($category->getIsActive()) {
                            $event->setData('category', $category);
                        } else {
                            $eventCollection->removeItemByKey($event->getId());
                        }
                    }
                }

                foreach ($eventCollection as $event) {
                    if ($event instanceof Enterprise_CatalogEvent_Model_Event) {
                        $this->_events[] = $event;
                    }
                }
            }
        }

        return $this->_events;
    }

    /**
     * Retrieve category url
     */
    public function getCategoryUrl(Mage_Catalog_Model_Category $category): string
    {
        return $category->getUrl();
    }

    /**
     * Retrieve catalog category image url
     */
    public function getEventImageUrl(Enterprise_CatalogEvent_Model_Event $event): string|false
    {
        return $this->helper('enterprise_catalogevent')->getEventImageUrl($event);
    }

    /**
     * Get items number to show per page
     */
    public function getPageSize(): int
    {
        if ($this->hasData('limit') && is_numeric($this->getData('limit'))) {
            $pageSize = (int) $this->getData('limit');
        } else {
            $pageSize = (int) Mage::getStoreConfig('catalog/enterprise_catalogevent/lister_widget_limit');
        }
        return max($pageSize, 1);
    }

    /**
     * Get items number to scroll
     */
    public function getScrollSize(): int
    {
        if ($this->hasData('scroll') && is_numeric($this->getData('scroll'))) {
            $scrollSize = (int) $this->getData('scroll');
        } else {
            $scrollSize = (int) Mage::getStoreConfig('catalog/enterprise_catalogevent/lister_widget_scroll');
        }
        return min(max($scrollSize, 1), $this->getPageSize());
    }

    /**
     * Output content, if allowed
     */
    #[\Override]
    protected function _toHtml(): string
    {
        if (!$this->canDisplay()) {
            return '';
        }
        return parent::_toHtml();
    }
}
