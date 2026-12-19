<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Archive resource model
 */
class Enterprise_SalesArchive_Model_Resource_Archive extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Archive entities tables association
     *
     * @var array<string, array{0: string, 1: string}>
     */
    protected array $_archiveTables = [
        Enterprise_SalesArchive_Model_Archive::ORDER => [
            'sales/order_grid',
            'enterprise_salesarchive/order_grid',
        ],
        Enterprise_SalesArchive_Model_Archive::INVOICE => [
            'sales/invoice_grid',
            'enterprise_salesarchive/invoice_grid',
        ],
        Enterprise_SalesArchive_Model_Archive::SHIPMENT => [
            'sales/shipment_grid',
            'enterprise_salesarchive/shipment_grid',
        ],
        Enterprise_SalesArchive_Model_Archive::CREDITMEMO => [
            'sales/creditmemo_grid',
            'enterprise_salesarchive/creditmemo_grid',
        ],
    ];

    /**
     * Model initialization
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_setResource('enterprise_salesarchive');
    }

    /**
     * Check archive entity existance
     */
    public function isArchiveEntityExists(string $archiveEntity): bool
    {
        return isset($this->_archiveTables[$archiveEntity]);
    }

    /**
     * Get archive config
     */
    protected function _getConfig(): Enterprise_SalesArchive_Model_Config
    {
        $config = Mage::getSingleton('enterprise_salesarchive/config');
        if (!$config instanceof Enterprise_SalesArchive_Model_Config) {
            throw new Mage_Core_Exception('Unable to load sales archive config model.');
        }

        return $config;
    }

    /**
     * Get archive entity table
     */
    public function getArchiveEntityTable(string $archiveEntity): string|false
    {
        if (!$this->isArchiveEntityExists($archiveEntity)) {
            return false;
        }
        return $this->getTable($this->_archiveTables[$archiveEntity][1]);
    }

    /**
     * Retrieve archive entity source table
     */
    public function getArchiveEntitySourceTable(string $archiveEntity): string|false
    {
        if (!$this->isArchiveEntityExists($archiveEntity)) {
            return false;
        }
        return $this->getTable($this->_archiveTables[$archiveEntity][0]);
    }

    /**
     * Retrieve entity ids in archive
     *
     * @param array<int|string>|int|string $ids
     * @return array<int|string>
     */
    public function getIdsInArchive(string $archiveEntity, array|int|string $ids): array
    {
        if (!$this->isArchiveEntityExists($archiveEntity) || empty($ids)) {
            return [];
        }

        if (!is_array($ids)) {
            $ids = [$ids];
        }

        $table = $this->getArchiveEntityTable($archiveEntity);
        if ($table === false) {
            return [];
        }

        $select = $this->_getReadAdapter()->select()
            ->from($table, 'entity_id')
            ->where('entity_id IN(?)', $ids);

        return $this->_getReadAdapter()->fetchCol($select);
    }

    /**
     * Retrieve order ids for archive
     *
     * @param array<int|string>|int|string $orderIds
     * @return array<int|string>
     */
    public function getOrderIdsForArchive(array|int|string $orderIds = [], bool $useAge = false): array
    {
        $statuses = $this->_getConfig()->getArchiveOrderStatuses();
        $archiveAge = $useAge ? $this->_getConfig()->getArchiveAge() : 0;

        if (empty($statuses)) {
            return [];
        }

        $select = $this->_getOrderIdsForArchiveSelect($statuses, $archiveAge);
        if (!is_array($orderIds)) {
            $orderIds = [$orderIds];
        }
        if (!empty($orderIds)) {
            $select->where('entity_id IN(?)', $orderIds);
        }
        return $this->_getReadAdapter()->fetchCol($select);
    }

    /**
     * Retrieve order ids in archive select
     *
     * @param array<int|string> $statuses
     */
    protected function _getOrderIdsForArchiveSelect(array $statuses, int $archiveAge): Maho\Db\Select
    {
        $adapter = $this->_getReadAdapter();
        $table = $this->getArchiveEntitySourceTable(Enterprise_SalesArchive_Model_Archive::ORDER);
        if ($table === false) {
            throw new Mage_Core_Exception('Unable to load sales order grid table.');
        }
        $select = $adapter->select()
            ->from($table, 'entity_id')
            ->where('status IN(?)', $statuses);

        if ($archiveAge) { // Check archive age
            $archivePeriodExpr = $adapter->getDateSubSql(
                $adapter->quote((string) Mage::app()->getLocale()->formatDateForDb('now')),
                $archiveAge,
                Maho\Db\Adapter\AdapterInterface::INTERVAL_DAY,
            );
            $select->where($archivePeriodExpr . ' >= updated_at');
        }

        return $select;
    }

    /**
     * Retrieve order ids for archive subselect expression
     */
    public function getOrderIdsForArchiveExpression(): Maho\Db\Expr
    {
        $statuses = $this->_getConfig()->getArchiveOrderStatuses();
        $archiveAge = $this->_getConfig()->getArchiveAge();

        if (empty($statuses)) {
            $statuses = ['0'];
        }
        $select = $this->_getOrderIdsForArchiveSelect($statuses, $archiveAge);
        return new Maho\Db\Expr($select->assemble());
    }

    /**
     * Move records to from regular grid tables to archive
     *
     * @param array<int|string>|int|string|Maho\Db\Expr|null $conditionValue
     */
    public function moveToArchive(
        Enterprise_SalesArchive_Model_Archive $archive,
        string $archiveEntity,
        string $conditionField,
        array|int|string|Maho\Db\Expr|null $conditionValue,
    ): static {
        if (!$this->isArchiveEntityExists($archiveEntity)) {
            return $this;
        }
        $adapter = $this->_getWriteAdapter();
        $sourceTable = $this->getArchiveEntitySourceTable($archiveEntity);
        $targetTable = $this->getArchiveEntityTable($archiveEntity);
        if ($sourceTable === false || $targetTable === false) {
            return $this;
        }

        $insertFields = array_values(array_intersect(
            array_keys($adapter->describeTable($targetTable)),
            array_keys($adapter->describeTable($sourceTable)),
        ));

        $fieldCondition = $adapter->quoteIdentifier($conditionField) . ' IN(?)';
        $select = $adapter->select()
            ->from($sourceTable, $insertFields)
            ->where($fieldCondition, $conditionValue);

        $adapter->query($select->insertFromSelect($targetTable, $insertFields, true));
        return $this;
    }

    /**
     * Remove records from source grid table
     *
     * @param array<int|string>|int|string|Maho\Db\Expr $conditionValue
     */
    public function removeFromGrid(
        Enterprise_SalesArchive_Model_Archive $archive,
        string $archiveEntity,
        string $conditionField,
        array|int|string|Maho\Db\Expr $conditionValue,
    ): static {
        if (!$this->isArchiveEntityExists($archiveEntity)) {
            return $this;
        }
        $adapter = $this->_getWriteAdapter();
        $sourceTable = $this->getArchiveEntitySourceTable($archiveEntity);
        $targetTable = $this->getArchiveEntityTable($archiveEntity);
        if ($sourceTable === false || $targetTable === false) {
            return $this;
        }
        $entityModel = $archive->getEntityModel($archiveEntity);
        if (!is_string($entityModel)) {
            return $this;
        }
        $sourceResource = Mage::getResourceSingleton($entityModel);
        if (!$sourceResource instanceof Mage_Sales_Model_Resource_Order_Abstract) {
            return $this;
        }
        if ($conditionValue instanceof Maho\Db\Expr) {
            $select = $adapter->select();
            // Remove order grid records moved to archive
            $select->from($targetTable, $sourceResource->getIdFieldName());
            $condition = $adapter->quoteInto(
                $sourceResource->getIdFieldName() . ' IN(?)',
                new Maho\Db\Expr($select->assemble()),
            );
        } else {
            $fieldCondition = $adapter->quoteIdentifier($conditionField) . ' IN(?)';
            $condition = $adapter->quoteInto($fieldCondition, $conditionValue);
        }

        $adapter->delete($sourceTable, $condition);
        return $this;
    }

    /**
     * Remove records from archive
     *
     * @param array<int|string>|int|string|Maho\Db\Expr|null $conditionValue
     */
    public function removeFromArchive(
        Enterprise_SalesArchive_Model_Archive $archive,
        string $archiveEntity,
        string $conditionField = '',
        array|int|string|Maho\Db\Expr|null $conditionValue = null,
    ): static {
        if (!$this->isArchiveEntityExists($archiveEntity)) {
            return $this;
        }
        $adapter = $this->_getWriteAdapter();
        $sourceTable = $this->getArchiveEntityTable($archiveEntity);
        $targetTable = $this->getArchiveEntitySourceTable($archiveEntity);
        if ($sourceTable === false || $targetTable === false) {
            return $this;
        }
        $entityModel = $archive->getEntityModel($archiveEntity);
        if (!is_string($entityModel)) {
            return $this;
        }
        $sourceResource = Mage::getResourceSingleton($entityModel);
        if (!$sourceResource instanceof Mage_Sales_Model_Resource_Order_Abstract) {
            return $this;
        }

        $insertFields = array_values(array_intersect(
            array_keys($adapter->describeTable($targetTable)),
            array_keys($adapter->describeTable($sourceTable)),
        ));

        $selectFields = $insertFields;
        $updatedAtIndex = array_search('updated_at', $selectFields);
        if ($updatedAtIndex !== false) {
            unset($selectFields[$updatedAtIndex]);
            $selectFields['updated_at'] = new Maho\Db\Expr(
                $adapter->quoteInto(
                    '?',
                    (string) Mage::app()->getLocale()->formatDateForDb('now'),
                ),
            );
        }

        $select = $adapter->select()
            ->from($sourceTable, $selectFields);

        if (!empty($conditionField)) {
            $select->where($adapter->quoteIdentifier($conditionField) . ' IN(?)', $conditionValue);
        }

        $adapter->query($select->insertFromSelect($targetTable, $insertFields, true));
        if ($conditionValue instanceof Maho\Db\Expr) {
            $select->reset()
                ->from($targetTable, $sourceResource->getIdFieldName()); // Remove order grid records from archive
            $condition = $adapter->quoteInto(
                $sourceResource->getIdFieldName() . ' IN(?)',
                new Maho\Db\Expr($select->assemble()),
            );
        } elseif (!empty($conditionField)) {
            $condition = $adapter->quoteInto(
                $adapter->quoteIdentifier($conditionField) . ' IN(?)',
                $conditionValue,
            );
        } else {
            $condition = '';
        }

        $adapter->delete($sourceTable, $condition);
        return $this;
    }

    /**
     * Update grid records
     *
     * @param array<int|string> $ids
     */
    public function updateGridRecords(
        Enterprise_SalesArchive_Model_Archive $archive,
        string $archiveEntity,
        array $ids,
    ): static {
        if (!$this->isArchiveEntityExists($archiveEntity) || empty($ids)) {
            return $this;
        }

        $entityModel = $archive->getEntityModel($archiveEntity);
        if (!is_string($entityModel)) {
            return $this;
        }
        $resource = Mage::getResourceSingleton($entityModel);
        if (!$resource instanceof Mage_Sales_Model_Resource_Order_Abstract) {
            return $this;
        }
        $targetTable = $this->getArchiveEntityTable($archiveEntity);
        if ($targetTable === false) {
            return $this;
        }

        $gridColumns = array_keys($this->_getWriteAdapter()->describeTable($targetTable));

        $columnsToSelect = [];

        $select = $resource->getUpdateGridRecordsSelect($ids, $columnsToSelect, $gridColumns);

        $this->_getWriteAdapter()->query(
            $select->insertFromSelect($targetTable, $columnsToSelect, true),
        );

        return $this;
    }

    /**
     * Find related to order entity ids for checking of new items in archive
     *
     * @param array<int|string> $ids
     * @return array<int|string>
     */
    public function getRelatedIds(
        Enterprise_SalesArchive_Model_Archive $archive,
        string $archiveEntity,
        array $ids,
    ): array {
        $resourceClass = $archive->getEntityModel($archiveEntity);

        if (!is_string($resourceClass) || empty($ids)) {
            return [];
        }

        $resource = Mage::getResourceSingleton($resourceClass);
        if (!$resource instanceof Mage_Sales_Model_Resource_Order_Abstract) {
            return [];
        }
        $orderArchiveTable = $this->getArchiveEntityTable(Enterprise_SalesArchive_Model_Archive::ORDER);
        if ($orderArchiveTable === false) {
            return [];
        }

        $select = $this->_getReadAdapter()->select()
            ->from(['main_table' => $resource->getMainTable()], 'entity_id')
            ->joinInner( // Filter by archived orders
                ['order_archive' => $orderArchiveTable],
                'main_table.order_id = order_archive.entity_id',
                [],
            )
            ->where('main_table.entity_id IN(?)', $ids);

        return $this->_getReadAdapter()->fetchCol($select);
    }
}
