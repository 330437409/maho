<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled import model
 */
class Enterprise_ImportExport_Model_Import extends Mage_ImportExport_Model_Import implements Enterprise_ImportExport_Model_Scheduled_Operation_Interface
{
    /**
     * Reindex indexes by process codes.
     */
    public function reindexAll(): static
    {
        if (!isset(self::$_entityInvalidatedIndexes[$this->getEntity()])) {
            return $this;
        }
        foreach (self::$_entityInvalidatedIndexes[$this->getEntity()] as $indexer) {
            $indexProcess = Mage::getSingleton('index/indexer')->getProcessByCode($indexer);
            if ($indexProcess) {
                $indexProcess->reindexEverything();
            }
        }
        return $this;
    }

    #[\Override]
    public function runSchedule(Enterprise_ImportExport_Model_Scheduled_Operation $operation): bool
    {
        $sourceFile = $operation->getFileSource($this);
        $result = $sourceFile && $this->validateSource($sourceFile);
        $isAllowedForcedImport = $operation->getForceImport()
            && $this->getProcessedRowsCount() !== $this->getInvalidRowsCount();
        if ($isAllowedForcedImport || $result) {
            $result = $this->importSource();
        }
        if ($result) {
            $this->reindexAll();
        }
        return (bool) $result;
    }

    #[\Override]
    public function getScheduledFileName(): string
    {
        return date('Y-m-d_H-i-s') . '_' . $this->getOperationType() . '_' . $this->getEntity();
    }

    #[\Override]
    public function initialize(Enterprise_ImportExport_Model_Scheduled_Operation $operation): object
    {
        $this->setData([
            'entity' => $operation->getEntityType(),
            'behavior' => $operation->getBehavior(),
            'operation_type' => $operation->getOperationType(),
            'run_at' => $operation->getStartTime(),
            'scheduled_operation_id' => $operation->getId(),
        ]);
        return $this;
    }
}
