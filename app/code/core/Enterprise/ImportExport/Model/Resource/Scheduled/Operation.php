<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled operation resource model
 */
class Enterprise_ImportExport_Model_Resource_Scheduled_Operation extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_importexport/scheduled_operation', 'id');
    }
}
