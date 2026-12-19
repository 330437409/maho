<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled operation collection
 */
class Enterprise_ImportExport_Model_Resource_Scheduled_Operation_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_importexport/scheduled_operation');
    }

    #[\Override]
    protected function _afterLoad(): static
    {
        foreach ($this->_items as $item) {
            if ($item instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
                $item->afterLoad();
            }
        }
        return parent::_afterLoad();
    }
}
