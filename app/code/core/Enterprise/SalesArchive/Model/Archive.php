<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Sales archive operations model
 */
class Enterprise_SalesArchive_Model_Archive
{
    public const string ORDER      = 'order';
    public const string INVOICE    = 'invoice';
    public const string SHIPMENT   = 'shipment';
    public const string CREDITMEMO = 'creditmemo';

    /**
     * Archive entities definition
     *
     * @var array<string, string>
     */
    protected array $_entities = [
        self::ORDER      => 'sales/order',
        self::INVOICE    => 'sales/order_invoice',
        self::SHIPMENT   => 'sales/order_shipment',
        self::CREDITMEMO => 'sales/order_creditmemo',
    ];

    /**
     * Entities data getter
     *
     * @return string|array<string, string>|false
     */
    public function getEntityModel(?string $entity = null): string|array|false
    {
        if ($entity) {
            return $this->_entities[$entity] ?? false;
        }

        return $this->_entities;
    }

    /**
     * Get archive resource model
     */
    protected function _getResource(): Enterprise_SalesArchive_Model_Resource_Archive
    {
        $resource = Mage::getResourceSingleton('enterprise_salesarchive/archive');
        if (!$resource instanceof Enterprise_SalesArchive_Model_Resource_Archive) {
            throw new Mage_Core_Exception('Unable to load sales archive resource model.');
        }

        return $resource;
    }

    /**
     * Update grid records in archive
     *
     * @param array<int|string> $ids
     */
    public function updateGridRecords(string $archiveEntity, array $ids): static
    {
        $this->_getResource()->updateGridRecords($this, $archiveEntity, $ids);
        return $this;
    }

    /**
     * Retrieve ids in archive for specified entity
     *
     * @param array<int|string>|int|string $ids
     * @return array<int|string>
     */
    public function getIdsInArchive(string $archiveEntity, array|int|string $ids): array
    {
        return $this->_getResource()->getIdsInArchive($archiveEntity, $ids);
    }

    /**
     * Detects archive entity by object class
     */
    public function detectArchiveEntity(object $object): string|false
    {
        foreach ($this->_entities as $archiveEntity => $entityModel) {
            $className = Mage::getConfig()->getModelClassName($entityModel);
            $resourceClassName = Mage::getConfig()->getResourceModelClassName($entityModel);
            if ($object instanceof $className || ($resourceClassName !== false && $object instanceof $resourceClassName)) {
                return $archiveEntity;
            }
        }

        return false;
    }

    /**
     * Archive orders
     */
    public function archiveOrders(): static
    {
        $orderIds = $this->_getResource()->getOrderIdsForArchiveExpression();
        $this->_getResource()->beginTransaction();
        try {
            $this->_getResource()->moveToArchive($this, self::ORDER, 'entity_id', $orderIds);
            $this->_getResource()->moveToArchive($this, self::INVOICE, 'order_id', $orderIds);
            $this->_getResource()->moveToArchive($this, self::SHIPMENT, 'order_id', $orderIds);
            $this->_getResource()->moveToArchive($this, self::CREDITMEMO, 'order_id', $orderIds);
            $this->_getResource()->removeFromGrid($this, self::ORDER, 'entity_id', $orderIds);
            $this->_getResource()->removeFromGrid($this, self::INVOICE, 'order_id', $orderIds);
            $this->_getResource()->removeFromGrid($this, self::SHIPMENT, 'order_id', $orderIds);
            $this->_getResource()->removeFromGrid($this, self::CREDITMEMO, 'order_id', $orderIds);
            $this->_getResource()->commit();
        } catch (Throwable $e) {
            $this->_getResource()->rollBack();
            throw $e;
        }
        Mage::dispatchEvent(
            'enterprise_salesarchive_archive_archive_orders',
            ['order_ids' => $orderIds],
        );
        return $this;
    }

    /**
     * Archive orders, returns archived order ids
     *
     * @param array<int|string> $orderIds
     * @return array<int|string>
     */
    public function archiveOrdersById(array $orderIds): array
    {
        $orderIds = $this->_getResource()->getOrderIdsForArchive($orderIds, false);

        if (!empty($orderIds)) {
            $this->_getResource()->beginTransaction();
            try {
                $this->_getResource()->moveToArchive($this, self::ORDER, 'entity_id', $orderIds);
                $this->_getResource()->moveToArchive($this, self::INVOICE, 'order_id', $orderIds);
                $this->_getResource()->moveToArchive($this, self::SHIPMENT, 'order_id', $orderIds);
                $this->_getResource()->moveToArchive($this, self::CREDITMEMO, 'order_id', $orderIds);
                $this->_getResource()->removeFromGrid($this, self::ORDER, 'entity_id', $orderIds);
                $this->_getResource()->removeFromGrid($this, self::INVOICE, 'order_id', $orderIds);
                $this->_getResource()->removeFromGrid($this, self::SHIPMENT, 'order_id', $orderIds);
                $this->_getResource()->removeFromGrid($this, self::CREDITMEMO, 'order_id', $orderIds);
                $this->_getResource()->commit();
            } catch (Throwable $e) {
                $this->_getResource()->rollBack();
                throw $e;
            }
            Mage::dispatchEvent(
                'enterprise_salesarchive_archive_archive_orders',
                ['order_ids' => $orderIds],
            );
        }

        return $orderIds;
    }

    /**
     * Move all orders from archive grid tables to regular grid tables
     */
    public function removeOrdersFromArchive(): static
    {
        $this->_getResource()->beginTransaction();
        try {
            $this->_getResource()->removeFromArchive($this, self::ORDER);
            $this->_getResource()->removeFromArchive($this, self::INVOICE);
            $this->_getResource()->removeFromArchive($this, self::SHIPMENT);
            $this->_getResource()->removeFromArchive($this, self::CREDITMEMO);
            $this->_getResource()->commit();
        } catch (Throwable $e) {
            $this->_getResource()->rollBack();
            throw $e;
        }
        return $this;
    }

    /**
     * Removes orders from archive and restore in orders grid tables,
     * returns restored order ids
     *
     * @param array<int|string> $orderIds
     * @return array<int|string>
     */
    public function removeOrdersFromArchiveById(array $orderIds): array
    {
        $orderIds = $this->_getResource()->getIdsInArchive(self::ORDER, $orderIds);

        if (!empty($orderIds)) {
            $this->_getResource()->beginTransaction();
            try {
                $this->_getResource()->removeFromArchive($this, self::ORDER, 'entity_id', $orderIds);
                $this->_getResource()->removeFromArchive($this, self::INVOICE, 'order_id', $orderIds);
                $this->_getResource()->removeFromArchive($this, self::SHIPMENT, 'order_id', $orderIds);
                $this->_getResource()->removeFromArchive($this, self::CREDITMEMO, 'order_id', $orderIds);
                $this->_getResource()->commit();
            } catch (Throwable $e) {
                $this->_getResource()->rollBack();
                throw $e;
            }

            Mage::dispatchEvent(
                'enterprise_salesarchive_archive_remove_orders_from_archive',
                ['order_ids' => $orderIds],
            );
        }

        return $orderIds;
    }

    /**
     * Find related to order entity ids for checking of new items in archive
     *
     * @param array<int|string> $ids
     * @return array<int|string>
     */
    public function getRelatedIds(string $archiveEntity, array $ids): array
    {
        return $this->_getResource()->getRelatedIds($this, $archiveEntity, $ids);
    }
}
