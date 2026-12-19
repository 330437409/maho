<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry entity collection
 */
class Enterprise_GiftRegistry_Model_Resource_Entity_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/entity', 'entity_id');
    }

    /**
     * Load collection by customer id
     */
    public function filterByCustomerId(int $id): static
    {
        $this->getSelect()->where('main_table.customer_id = ?', $id);
        return $this;
    }

    /**
     * Load collection by active status
     */
    public function filterByActive(): static
    {
        $this->getSelect()->where('main_table.is_active = ?', 1);
        return $this;
    }

    /**
     * Add registry info
     */
    public function addRegistryInfo(): static
    {
        $this->_addQtyItemsData();
        $this->_addEventData();
        $this->_addRegistrantData();

        return $this;
    }

    /**
     * Add registry quantity info
     */
    protected function _addQtyItemsData(): static
    {
        $select = $this->getConnection()->select()
            ->from(['item' => $this->getTable('enterprise_giftregistry/item')], [
                'entity_id',
                'qty' => new Maho\Db\Expr('SUM(item.qty)'),
                'qty_fulfilled' => new Maho\Db\Expr('SUM(item.qty_fulfilled)'),
                'qty_remaining' => new Maho\Db\Expr('SUM(item.qty - item.qty_fulfilled)'),
            ])
            ->group('entity_id');
        $query = $select->assemble();

        $this->getSelect()->joinLeft(
            ['items' => new Maho\Db\Expr(sprintf('(%s)', $query))],
            'main_table.entity_id = items.entity_id',
            ['qty', 'qty_fulfilled', 'qty_remaining'],
        );

        return $this;
    }

    /**
     * Add event info to collection
     */
    protected function _addEventData(): static
    {
        $this->getSelect()->joinLeft(
            ['data' => $this->getTable('enterprise_giftregistry/data')],
            'main_table.entity_id = data.entity_id',
            ['data.event_date'],
        );
        return $this;
    }

    /**
     * Add registrant info to collection
     */
    protected function _addRegistrantData(): static
    {
        $connection = $this->getConnection();
        if (!$connection) {
            return $this;
        }
        $select = $connection->select()
            ->from($this->getTable('enterprise_giftregistry/person'), ['entity_id'])
            ->group('entity_id');

        $helper = Mage::getResourceHelper('core');
        if ($helper instanceof Mage_Core_Model_Resource_Helper_Mysql
            || $helper instanceof Mage_Core_Model_Resource_Helper_Pgsql
            || $helper instanceof Mage_Core_Model_Resource_Helper_Sqlite
        ) {
            $helper->addGroupConcatColumn($select, 'registrants', ['firstname', 'lastname'], ', ', ' ');
        } else {
            $concat = $connection->getConcatSql(['firstname', 'lastname'], ' ');
            $select->columns(['registrants' => new Maho\Db\Expr('GROUP_CONCAT(' . $concat . ')')]);
        }
        $query = $select->assemble();

        $this->getSelect()->joinLeft(
            ['person' => new Maho\Db\Expr(sprintf('(%s)', $query))],
            'main_table.entity_id = person.entity_id',
            ['registrants'],
        );

        return $this;
    }

    /**
     * Apply search filters
     *
     * @param array<string, mixed> $params
     */
    public function applySearchFilters(array $params): static
    {
        $adapter = $this->getConnection();
        if (!$adapter) {
            return $this;
        }
        $select = $adapter->select();
        $select->from(['m' => $this->getMainTable()], ['*'])
            ->where('m.is_public = ?', 1)
            ->where('m.is_active = ?', 1)
            ->where('m.website_id = ?', (int) Mage::app()->getStore()->getWebsiteId());

        // Join registry type store label
        $select->joinLeft(
            ['i1' => $this->getTable('enterprise_giftregistry/info')],
            'i1.type_id = m.type_id AND i1.store_id = 0',
            [],
        );
        $typeExpr = $adapter->getCheckSql('i2.label IS NULL', 'i1.label', 'i2.label');
        $select->joinLeft(
            ['i2' => $this->getTable('enterprise_giftregistry/info')],
            $adapter->quoteInto('i2.type_id = m.type_id AND i2.store_id = ?', (int) Mage::app()->getStore()->getId()),
            ['type' => $typeExpr],
        );

        // Join registrant data
        $registrantExpr = $adapter->getConcatSql(['firstname', 'lastname'], ' ');
        $select->joinInner(
            ['p' => $this->getTable('enterprise_giftregistry/person')],
            'm.entity_id = p.entity_id',
            ['registrant' => $registrantExpr],
        );

        // Join entity event data
        $select->joinLeft(
            ['d' => $this->getTable('enterprise_giftregistry/data')],
            'm.entity_id = d.entity_id',
            ['event_date', 'event_location'],
        );

        // Apply search filters
        if (!empty($params['type_id'])) {
            $select->where('m.type_id = ?', (int) $params['type_id']);
        }
        if (!empty($params['id'])) {
            $select->where('m.url_key = ?', (string) $params['id']);
        }
        if (!empty($params['firstname'])) {
            $select->where($adapter->quoteInto('p.firstname LIKE ?', $params['firstname'] . '%'));
        }
        if (!empty($params['lastname'])) {
            $select->where($adapter->quoteInto('p.lastname LIKE ?', $params['lastname'] . '%'));
        }
        if (!empty($params['email'])) {
            $select->where('p.email = ?', (string) $params['email']);
        }

        // Apply search filters by static attributes
        /** @var Enterprise_GiftRegistry_Model_Attribute_Config $config */
        $config = Mage::getSingleton('enterprise_giftregistry/attribute_config');
        $staticCodes = $config->getStaticTypesCodes();
        foreach ($staticCodes as $code) {
            if (!empty($params[$code])) {
                $select->where($adapter->quoteInto($code . ' =?', $params[$code]));
            }
        }
        $dateType = $config->getStaticDateType();
        if ($dateType !== null) {
            if (!empty($params[$dateType . '_from'])) {
                $select->where($adapter->quoteInto($dateType . ' >= ?', $params[$dateType . '_from']));
            }
            if (!empty($params[$dateType . '_to'])) {
                $select->where($adapter->quoteInto($dateType . ' <= ?', $params[$dateType . '_to']));
            }
        }

        $select->group('m.entity_id');

        $query = $select->assemble();
        $this->getSelect()->reset()->from(
            ['main_table' => new Maho\Db\Expr(sprintf('(%s)', $query))],
            ['*'],
        );

        return $this;
    }

    /**
     * Filter collection by specified websites
     *
     * @param array<int, int>|int $websiteIds
     */
    public function addWebsiteFilter(array|int $websiteIds): static
    {
        $this->getSelect()->where('main_table.website_id IN (?)', $websiteIds);
        return $this;
    }

    /**
     * Filter collection by specified status
     */
    public function filterByIsActive(int $status): static
    {
        $this->getSelect()->where('main_table.is_active = ?', $status);
        return $this;
    }

    /**
     * Used to emulate after load functionality for each item without loading them
     */
    #[\Override]
    protected function _afterLoad(): static
    {
        parent::_afterLoad();
        $this->walk('afterLoad');
        return $this;
    }
}
