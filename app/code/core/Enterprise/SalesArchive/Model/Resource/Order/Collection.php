<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Order archive collection
 */
class Enterprise_SalesArchive_Model_Resource_Order_Collection extends Mage_Sales_Model_Resource_Order_Grid_Collection
{
    /**
     * Collection initialization
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setMainTable('enterprise_salesarchive/order_grid');
    }

    /**
     * Generate select based on order grid select for getting archived order fields.
     */
    public function getOrderGridArchiveSelect(Maho\Db\Select $gridSelect): Maho\Db\Select
    {
        $select = clone $gridSelect;
        $select->reset(Maho\Db\Select::FROM);
        $select->from(['main_table' => $this->getTable('enterprise_salesarchive/order_grid')], []);
        return $select;
    }
}
