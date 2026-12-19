<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled Import/Export helper
 */
class Enterprise_ImportExport_Helper_Data extends Mage_ImportExport_Helper_Data
{
    public function getOperationHeaderText(string $type, string $action = 'new'): string
    {
        return match ($type) {
            'import' => $action === 'edit'
                ? $this->__('Edit Scheduled Import')
                : $this->__('New Scheduled Import'),
            'export' => $action === 'edit'
                ? $this->__('Edit Scheduled Export')
                : $this->__('New Scheduled Export'),
            default => '',
        };
    }

    public function getSuccessSaveMessage(string $type): string
    {
        return match ($type) {
            'import' => $this->__('The scheduled import has been saved.'),
            'export' => $this->__('The scheduled export has been saved.'),
            default => '',
        };
    }

    public function getSuccessDeleteMessage(string $type): string
    {
        return match ($type) {
            'import' => $this->__('The scheduled import has been deleted.'),
            'export' => $this->__('The scheduled export has been deleted.'),
            default => '',
        };
    }

    public function getConfirmationDeleteMessage(string $type): string
    {
        return match ($type) {
            'import' => $this->__('Are you sure you want to delete this scheduled import?'),
            'export' => $this->__('Are you sure you want to delete this scheduled export?'),
            default => '',
        };
    }

    public function getNoticeMessage(string $type): string
    {
        if ($type === 'import') {
            return $this->__('Total size of the file must not exceed %s', $this->getMaxUploadSize());
        }
        return '';
    }
}
