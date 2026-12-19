<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Order creditmemo archive collection
 */
class Enterprise_SalesArchive_Model_Resource_Order_Creditmemo_Collection extends Mage_Sales_Model_Resource_Order_Creditmemo_Grid_Collection
{
    /**
     * Collection initialization
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setMainTable('enterprise_salesarchive/creditmemo_grid');
    }
}
