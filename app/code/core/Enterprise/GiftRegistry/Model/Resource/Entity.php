<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry entity resource model
 */
class Enterprise_GiftRegistry_Model_Resource_Entity extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Event table name
     */
    protected string $_eventTable;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/entity', 'entity_id');
        $this->_eventTable = $this->getTable('enterprise_giftregistry/data');
    }

    /**
     * Converting some data to internal database format
     */
    #[\Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object): static
    {
        $customValues = $object->getCustomValues();
        $object->setCustomValues(serialize($customValues));
        return parent::_beforeSave($object);
    }

    /**
     * Fetching data from event table at same time as from entity table
     */
    #[\Override]
    protected function _getLoadSelect(string $field, int|string $value, Mage_Core_Model_Abstract $object): Maho\Db\Select
    {
        $select = parent::_getLoadSelect($field, $value, $object);
        $this->_joinEventData($select);

        return $select;
    }

    /**
     * Join event table to select object
     */
    protected function _joinEventData(Maho\Db\Select $select): Maho\Db\Select
    {
        $joinCondition = sprintf('e.%1$s = %2$s.%1$s', $this->getIdFieldName(), $this->getMainTable());
        $select->joinLeft(['e' => $this->_eventTable], $joinCondition, '*');
        return $select;
    }

    /**
     * Perform actions after object is loaded
     */
    #[\Override]
    protected function _afterLoad(Mage_Core_Model_Abstract $object): static
    {
        if ($object->getId() && $object instanceof Enterprise_GiftRegistry_Model_Entity) {
            $object->setTypeById((int) $object->getData('type_id'));
            $raw = $object->getData('custom_values');
            $object->setCustomValues(is_string($raw) && $raw !== ''
                ? unserialize($raw, ['allowed_classes' => false])
                : []);
        }
        return parent::_afterLoad($object);
    }

    /**
     * Perform action after object is saved - saving data to the event table
     */
    #[\Override]
    protected function _afterSave(Mage_Core_Model_Abstract $object): static
    {
        $data = [];
        if ($object instanceof Enterprise_GiftRegistry_Model_Entity) {
            foreach ($object->getStaticTypeIds() as $code) {
                $objectData = $object->getData($code);
                if ($objectData) {
                    $data[$code] = $objectData;
                }
            }

            if ($object->getId()) {
                $data['entity_id'] = (int) $object->getId();
                $adapter = $this->_getWriteAdapter();
                if ($adapter) {
                    $adapter->insertOnDuplicate($this->_eventTable, $data, array_keys($data));
                }
            }
        }
        return parent::_afterSave($object);
    }

    /**
     * Fetches typeId for entity
     */
    public function getTypeIdByEntityId(int $entityId): string
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return '';
        }
        $select = $adapter->select()
            ->from($this->getMainTable(), 'type_id')
            ->where($this->getIdFieldName() . ' = :entity_id');
        return (string) $adapter->fetchOne($select, [':entity_id' => $entityId]);
    }

    /**
     * Fetches websiteId for entity
     */
    public function getWebsiteIdByEntityId(int $entityId): string
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return '';
        }
        $select = $adapter->select()
            ->from($this->getMainTable(), 'website_id')
            ->where($this->getIdFieldName() . ' = :entity_id');
        return (string) $adapter->fetchOne($select, [':entity_id' => $entityId]);
    }

    /**
     * Set active entity filtered by customer
     */
    public function setActiveEntity(int $customerId, int $entityId): static
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        $adapter->update(
            $this->getMainTable(),
            ['is_active' => new Maho\Db\Expr('0')],
            ['customer_id =?' => $customerId],
        );
        $adapter->update(
            $this->getMainTable(),
            ['is_active' => new Maho\Db\Expr('1')],
            ['customer_id =?' => $customerId, 'entity_id = ?' => $entityId],
        );
        return $this;
    }

    /**
     * Load entity by gift registry item id
     */
    public function loadByEntityItem(Enterprise_GiftRegistry_Model_Entity $object, int $itemId): static
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return $this;
        }
        $select = $adapter->select()->from(['e' => $this->getMainTable()]);
        $select->joinInner(
            ['i' => $this->getTable('enterprise_giftregistry/item')],
            'e.entity_id = i.entity_id AND i.item_id = :item_id',
            [],
        );

        $data = $adapter->fetchRow($select, [':item_id' => $itemId]);
        if ($data) {
            $object->setData($data);
            $this->_afterLoad($object);
        }
        return $this;
    }

    /**
     * Load entity by url key
     */
    public function loadByUrlKey(Enterprise_GiftRegistry_Model_Entity $object, string $urlKey): static
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return $this;
        }
        $select = $adapter->select()
            ->from($this->getMainTable())
            ->where('url_key = :url_key');

        $this->_joinEventData($select);

        $data = $adapter->fetchRow($select, [':url_key' => $urlKey]);
        if ($data) {
            $object->setData($data);
            $this->_afterLoad($object);
        }

        return $this;
    }
}
