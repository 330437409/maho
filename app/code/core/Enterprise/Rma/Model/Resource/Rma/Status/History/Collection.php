<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA status history collection
 */
class Enterprise_Rma_Model_Resource_Rma_Status_History_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * Model initialization
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_rma/rma_status_history');
    }
}
