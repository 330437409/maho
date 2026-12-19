<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled export model
 */
class Enterprise_ImportExport_Model_Export extends Mage_ImportExport_Model_Export implements Enterprise_ImportExport_Model_Scheduled_Operation_Interface
{
    #[\Override]
    public function runSchedule(Enterprise_ImportExport_Model_Scheduled_Operation $operation): bool
    {
        $file = $this->exportFile();
        return (bool) $operation->saveFileSource($this, $file);
    }

    #[\Override]
    public function initialize(Enterprise_ImportExport_Model_Scheduled_Operation $operation): object
    {
        $fileInfo = $operation->getFileInfo();
        $attrsInfo = $operation->getEntityAttributes();
        if (!is_array($fileInfo)) {
            $fileInfo = [];
        }
        if (!is_array($attrsInfo)) {
            $attrsInfo = [];
        }
        $data = [
            'entity' => $operation->getEntityType(),
            'file_format' => $fileInfo['file_format'] ?? null,
            'export_filter' => $attrsInfo['export_filter'] ?? [],
            'operation_type' => $operation->getOperationType(),
            'run_at' => $operation->getStartTime(),
            'scheduled_operation_id' => $operation->getId(),
        ];
        if (isset($attrsInfo['skip_attr'])) {
            $data['skip_attr'] = $attrsInfo['skip_attr'];
        }
        $this->setData($data);
        return $this;
    }

    #[\Override]
    public function getScheduledFileName(): string
    {
        return date('Y-m-d_H-i-s') . '_' . $this->getOperationType()
            . '_' . $this->getEntity();
    }
}
