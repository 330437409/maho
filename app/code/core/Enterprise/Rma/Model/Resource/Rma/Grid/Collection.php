<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA grid collection
 */
class Enterprise_Rma_Model_Resource_Rma_Grid_Collection extends Enterprise_Rma_Model_Resource_Rma_Collection
{
    /**
     * Event prefix
     */
    #[\Override]
    protected string $_eventPrefix = 'rma_rma_grid_collection';

    /**
     * Event object
     */
    #[\Override]
    protected string $_eventObject = 'rma_grid_collection';

    /**
     * Model initialization
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setMainTable('enterprise_rma/rma_grid');
    }

    /**
     * Get SQL for get record count
     */
    #[\Override]
    public function getSelectCountSql(): Maho\Db\Select
    {
        $this->_renderFilters();

        $select = $this->getSelect();
        if (!$select) {
            throw new Mage_Core_Exception('Select is not initialized.');
        }
        $unionSelect = clone $select;

        $unionSelect->reset(Maho\Db\Select::ORDER);
        $unionSelect->reset(Maho\Db\Select::LIMIT_COUNT);
        $unionSelect->reset(Maho\Db\Select::LIMIT_OFFSET);

        $countSelect = clone $select;
        $countSelect->reset();
        $countSelect->from(['a' => $unionSelect], 'COUNT(*)');

        return $countSelect;
    }

    /**
     * Emulate simple add attribute filter to collection
     */
    public function addAttributeToFilter(string $attribute, mixed $condition = null): static
    {
        if ($condition === null) {
            return $this;
        }

        return $this->addFieldToFilter($attribute, $condition);
    }
}
