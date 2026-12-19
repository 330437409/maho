<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Event resource collection
 */
class Enterprise_CatalogEvent_Model_Resource_Event_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * Whether category data was added to collection
     */
    protected bool $_categoryDataAdded = false;

    /**
     * Whether collection should dispose of the closed events
     */
    protected bool $_skipClosed = false;

    /**
     * Initialize collection
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_catalogevent/event');
    }

    /**
     * Redefining of standard field to filter adding, for availability of
     * bit operations for display state
     *
     * @param string|array<mixed>|null $field
     * @param array<mixed>|int|string|null $condition
     */
    #[\Override]
    public function addFieldToFilter(string|array|null $field, array|int|string|null $condition = null): static
    {
        if ($field == 'display_state') {
            if (is_array($condition) && isset($condition['eq'])) {
                $condition = $condition['eq'];
            }
            if (in_array((int) $condition, [0, 1], true)) {
                $this->getSelect()?->where('display_state = ?', (int) $condition);
            } else {
                $this->getSelect()?->where('display_state=?', 0);
            }
            return $this;
        }
        if ($field == 'status') {
            $this->getSelect()?->where(
                $this->_getConditionSql($this->_getStatusColumnExpr(), $condition),
            );
            return $this;
        }
        return parent::addFieldToFilter($field, $condition);
    }

    /**
     * Add filter for visible events on frontend
     */
    public function addVisibilityFilter(): static
    {
        $this->_skipClosed = true;
        $this->addFieldToFilter('status', [
            'nin' => Enterprise_CatalogEvent_Model_Event::STATUS_CLOSED,
        ]);
        return $this;
    }

    /**
     * Translate category_name sorting to category_position when category data is joined
     */
    #[\Override]
    public function setOrder(array|string|null $field, string $direction = self::SORT_ORDER_DESC): static
    {
        if (is_string($field) && $field === 'category_name' && $this->_categoryDataAdded) {
            $field = 'category_position';
        }
        return parent::setOrder($field, $direction);
    }

    #[\Override]
    public function addOrder(string $field, string $direction = self::SORT_ORDER_DESC): static
    {
        if ($field === 'category_name' && $this->_categoryDataAdded) {
            $field = 'category_position';
        }
        return parent::addOrder($field, $direction);
    }

    #[\Override]
    public function unshiftOrder(string $field, string $direction = self::SORT_ORDER_DESC): static
    {
        if ($field === 'category_name' && $this->_categoryDataAdded) {
            $field = 'category_position';
        }
        return parent::unshiftOrder($field, $direction);
    }

    /**
     * Add category data to collection select (name, position)
     */
    public function addCategoryData(): static
    {
        if (!$this->_categoryDataAdded) {
            $varcharTable = $this->getResource()->getTable(['catalog/category', 'varchar']);
            $this->getSelect()
                ?->joinLeft(
                    ['category' => $this->getTable('catalog/category')],
                    'category.entity_id = main_table.category_id',
                    ['category_position' => 'position'],
                )
                ?->joinLeft(
                    ['category_name_attribute' => $this->getTable('eav/attribute')],
                    'category_name_attribute.entity_type_id = category.entity_type_id
                    AND category_name_attribute.attribute_code = \'name\'',
                    [],
                )
                ?->joinLeft(
                    ['category_varchar' => $varcharTable],
                    'category_varchar.entity_id = category.entity_id
                    AND category_varchar.attribute_id = category_name_attribute.attribute_id
                    AND category_varchar.store_id = 0',
                    ['category_name' => 'value'],
                );
            $this->_map['fields']['category_name'] = 'category_varchar.value';
            $this->_map['fields']['category_position'] = 'category.position';
            $this->_categoryDataAdded = true;
        }
        return $this;
    }

    /**
     * Add sorting by status.
     * first will be open, then upcoming
     */
    public function addSortByStatus(): static
    {
        $adapter = $this->getConnection();
        $select = $this->getSelect();
        if (!$adapter || !$select) {
            return $this;
        }
        $columnExpr = $adapter->quoteInto(
            $this->_getStatusColumnExpr() . ' = ?',
            Enterprise_CatalogEvent_Model_Event::STATUS_OPEN,
        );

        $select->order([
            (string) $adapter->getCheckSql($columnExpr, '0', '1') . ' ASC',
            (string) $adapter->getCheckSql($columnExpr, 'main_table.date_end', 'main_table.date_start') . ' ASC',
            'main_table.sort_order ASC',
        ]);

        return $this;
    }

    /**
     * Add image data
     */
    public function addImageData(): static
    {
        $adapter = $this->getConnection();
        $select = $this->getSelect();
        if (!$adapter || !$select) {
            return $this;
        }
        $select->joinLeft(
            ['event_image' => $this->getTable('enterprise_catalogevent/event_image')],
            implode(' AND ', [
                'event_image.event_id = main_table.event_id',
                $adapter->quoteInto('event_image.store_id = ?', Mage::app()->getStore()->getId()),
            ]),
            [
                'image' => $adapter->getCheckSql(
                    'event_image.image IS NULL',
                    'event_image_default.image',
                    'event_image.image',
                ),
            ],
        )
            ->joinLeft(
                ['event_image_default' => $this->getTable('enterprise_catalogevent/event_image')],
                'event_image_default.event_id = main_table.event_id
            AND event_image_default.store_id = 0',
                [],
            )
            ->group('main_table.event_id');

        return $this;
    }

    /**
     * Limit collection by specified category paths
     *
     * @param array<int, string> $allowedPaths
     */
    public function capByCategoryPaths(array $allowedPaths): static
    {
        $this->addCategoryData();
        $adapter = $this->getConnection();
        if (!$adapter) {
            return $this;
        }
        $paths = [];
        foreach ($allowedPaths as $path) {
            $paths[] = $adapter->quoteInto('category.path = ?', $path);
            $paths[] = $adapter->quoteInto('category.path LIKE ?', $path . '/%');
        }
        if ($paths) {
            $this->getSelect()?->where(implode(' OR ', $paths));
        }
        return $this;
    }

    /**
     * Override _afterLoad() implementation
     */
    #[\Override]
    protected function _afterLoad(): static
    {
        parent::_afterLoad();
        foreach ($this->_items as $event) {
            if ($this->_skipClosed
                && $event instanceof Enterprise_CatalogEvent_Model_Event
                && $event->getStatus() === Enterprise_CatalogEvent_Model_Event::STATUS_CLOSED
            ) {
                $this->removeItemByKey($event->getId());
            }
        }
        return $this;
    }

    /**
     * Reset collection
     */
    #[\Override]
    protected function _reset(): static
    {
        $this->_skipClosed = false;
        return parent::_reset();
    }

    /**
     * Retrieve DB Expression for status column
     */
    protected function _getStatusColumnExpr(): Maho\Db\Expr
    {
        $adapter = $this->getConnection();
        if (!$adapter) {
            return new Maho\Db\Expr("'" . Enterprise_CatalogEvent_Model_Event::STATUS_CLOSED . "'");
        }
        $timeNow    = Mage::app()->getLocale()->nowUtc();
        $dateStart1 = $adapter->quoteInto('date_start <= ?', $timeNow);
        $dateEnd1   = $adapter->quoteInto('date_end >= ?', $timeNow);
        $dateStart2 = $adapter->quoteInto('date_start > ?', $timeNow);
        $dateEnd2   = $adapter->quoteInto('date_end > ?', $timeNow);

        return $adapter->getCaseSql(
            '',
            [
                "({$dateStart1} AND {$dateEnd1})" => $adapter->quote(
                    Enterprise_CatalogEvent_Model_Event::STATUS_OPEN,
                ),
                "({$dateStart2} AND {$dateEnd2})" => $adapter->quote(
                    Enterprise_CatalogEvent_Model_Event::STATUS_UPCOMING,
                ),
            ],
            $adapter->quote(Enterprise_CatalogEvent_Model_Event::STATUS_CLOSED),
        );
    }

    /**
     * Add status column based on dates
     */
    #[\Override]
    protected function _initSelect(): static
    {
        parent::_initSelect();
        $this->getSelect()?->columns(['status' => $this->_getStatusColumnExpr()]);
        return $this;
    }
}
