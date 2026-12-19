<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA grid resource model
 */
class Enterprise_Rma_Model_Resource_Grid extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected bool $_isPkAutoIncrement = false;

    /**
     * Internal constructor
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_rma/rma_grid', 'entity_id');
    }
}
