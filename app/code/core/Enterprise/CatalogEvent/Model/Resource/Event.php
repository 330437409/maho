<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Event resource model
 */
class Enterprise_CatalogEvent_Model_Resource_Event extends Mage_Core_Model_Resource_Db_Abstract
{
    public const int EVENT_FROM_PARENT_FIRST = 1;
    public const int EVENT_FROM_PARENT_LAST  = 2;

    /**
     * Child to parent list
     *
     * @var array<int, int>
     */
    protected array $_childToParentList = [];

    /**
     * Var which represented catalogevent collection
     *
     * @var array<int, array<string, mixed>>
     */
    protected array $_eventCategories = [];

    /**
     * Initialize resource
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_catalogevent/event', 'event_id');
        $this->addUniqueField([
            'field' => 'category_id',
            'title' => Mage::helper('enterprise_catalogevent')->__('Event for selected category'),
        ]);
    }

    /**
     * Before model save
     */
    #[\Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object): static
    {
        $sortOrder = $object->getData('sort_order');
        if ($sortOrder === null || (string) $sortOrder === '') {
            $object->setData('sort_order');
        }

        return parent::_beforeSave($object);
    }

    /**
     * Retrieve category ids with events
     *
     * @return array<int|string, int|null>
     */
    public function getCategoryIdsWithEvent(Mage_Core_Model_Store|int|string|null $storeId = null): array
    {
        $store = Mage::app()->getStore($storeId);
        $rootCategoryId = $store->getRootCategoryId();

        /** @var Mage_Catalog_Model_Resource_Category_Collection $collection */
        $collection = Mage::getModel('catalog/category')->getCollection();
        $collection->setStoreId((int) $store->getId())
            ->addIsActiveFilter()
            ->addPathsFilter(Mage_Catalog_Model_Category::TREE_ROOT_ID . '/' . $rootCategoryId);
        $select = $collection->getSelect();
        if (!$select) {
            return [];
        }

        $parts = $select->getPart(Maho\Db\Select::FROM);
        $categoryCorrelationName = isset($parts['main_table']) ? 'main_table' : 'e';

        $select->reset(Maho\Db\Select::COLUMNS);
        $select->columns(['entity_id', 'level', 'path'], $categoryCorrelationName);

        $select
            ->joinLeft(
                ['event' => $this->getMainTable()],
                'event.category_id = ' . $categoryCorrelationName . '.entity_id',
                'event_id',
            )
            ->order($categoryCorrelationName . '.level ASC');

        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return [];
        }
        $this->_eventCategories = $adapter->fetchAssoc($select);
        if (empty($this->_eventCategories)) {
            return [];
        }

        $this->_setChildToParentList();

        $result = [];
        foreach ($this->_eventCategories as $categoryId => $category) {
            if ($category['event_id'] === null && isset($category['level']) && (int) $category['level'] > 2) {
                $result[$categoryId] = $this->_getEventFromParent(
                    (int) $categoryId,
                    self::EVENT_FROM_PARENT_LAST,
                );
            } elseif ($category['event_id'] !== null) {
                $result[$categoryId] = (int) $category['event_id'];
            } else {
                $result[$categoryId] = null;
            }
        }

        return $result;
    }

    /**
     * Method for building relations between child and parent node
     */
    protected function _setChildToParentList(): static
    {
        foreach ($this->_eventCategories as $row) {
            $category = explode('/', (string) $row['path']);
            $amount = count($category);
            if ($amount > 2) {
                $key = (int) $category[$amount - 1];
                $val = (int) $category[$amount - 2];
                if (empty($this->_childToParentList[$key])) {
                    $this->_childToParentList[$key] = $val;
                }
            }
        }
        return $this;
    }

    /**
     * Retrieve Event from close parent
     */
    protected function _getEventFromParent(int $categoryId, int $flag = self::EVENT_FROM_PARENT_LAST): ?int
    {
        $parentId = $this->_childToParentList[$categoryId] ?? null;
        if ($parentId === null) {
            return null;
        }
        $eventId = null;
        if (isset($this->_eventCategories[$parentId])) {
            $rawEventId = $this->_eventCategories[$parentId]['event_id'];
            $eventId = $rawEventId === null ? null : (int) $rawEventId;
        }
        if ($flag == self::EVENT_FROM_PARENT_LAST) {
            if ($eventId !== null) {
                return $eventId;
            }
            if (isset($this->_eventCategories[$parentId])) {
                return $this->_getEventFromParent($parentId, $flag);
            }
        }
        return null;
    }

    /**
     * After model save (save event image)
     */
    #[\Override]
    protected function _afterSave(Mage_Core_Model_Abstract $object): static
    {
        if (!$object instanceof Enterprise_CatalogEvent_Model_Event) {
            return parent::_afterSave($object);
        }
        $write = $this->_getWriteAdapter();
        if ($write) {
            $where = [
                $object->getIdFieldName() . '=?' => $object->getId(),
                'store_id = ?' => $object->getStoreId(),
            ];
            $write->delete($this->getTable('enterprise_catalogevent/event_image'), $where);

            $image = $object->getData('image');
            if ($image !== null) {
                $write->insert($this->getTable('enterprise_catalogevent/event_image'), [
                    $object->getIdFieldName() => $object->getId(),
                    'store_id' => $object->getStoreId(),
                    'image'    => $image,
                ]);
            }
        }
        return parent::_afterSave($object);
    }

    /**
     * After model load (loads event image)
     */
    #[\Override]
    protected function _afterLoad(Mage_Core_Model_Abstract $object): static
    {
        if (!$object instanceof Enterprise_CatalogEvent_Model_Event) {
            return parent::_afterLoad($object);
        }
        $adapter = $this->_getReadAdapter();
        if ($adapter) {
            $select = $adapter->select()
                ->from($this->getTable('enterprise_catalogevent/event_image'), [
                    'type' => $adapter->getCheckSql('store_id = 0', "'default'", "'store'"),
                    'image',
                ])
                ->where($object->getIdFieldName() . '=?', $object->getId())
                ->where('store_id IN (0, ?)', $object->getStoreId());

            $images = $adapter->fetchPairs($select);

            if (isset($images['store'])) {
                $object->setData('image', $images['store']);
                $object->setData('image_default', $images['default'] ?? '');
            }

            if (isset($images['default']) && !isset($images['store'])) {
                $object->setData('image', $images['default']);
            }
        }
        return parent::_afterLoad($object);
    }
}
