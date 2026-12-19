<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Export filter block
 */
class Enterprise_ImportExport_Block_Adminhtml_Export_Filter extends Mage_ImportExport_Block_Adminhtml_Export_Filter
{
    /**
     * @param array<string, mixed> $params
     */
    public function getAbsoluteGridUrl(array $params = []): string
    {
        return $this->getGridUrl();
    }

    #[\Override]
    public function getGridUrl(): string
    {
        $operation = $this->getData('operation');
        if ($operation instanceof Maho\DataObject) {
            return $this->getUrl('*/scheduled_operation/getFilter', [
                'entity' => $operation->getData('entity'),
            ]);
        }
        return $this->getUrl('*/scheduled_operation/getFilter');
    }
}
