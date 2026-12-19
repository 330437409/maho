<?php

/**
 * Page cache trend grid.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_PageCache
 */

declare(strict_types=1);

class Enterprise_PageCache_Block_Adminhtml_Dashboard_Tab_Trend extends Enterprise_PageCache_Block_Adminhtml_Dashboard_Tab_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('page_cache_trend_grid');
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $this->setCollection($this->makeCollection(
            Mage::getSingleton('page_cache/stat')->getTrend($this->getDays(), $this->getStoreId()),
        ));

        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $this->addColumn('bucket', [
            'header' => $this->__('Bucket'),
            'index' => 'bucket',
            'type' => 'string',
            'sortable' => false,
        ]);
        foreach (['hit', 'miss', 'bypass', 'revalidated', 'dynamic'] as $column) {
            $this->addColumn($column, [
                'header' => $this->__($column === 'revalidated' ? 'Revalidated' : ucfirst($column)),
                'index' => $column,
                'type' => 'number',
                'sortable' => false,
            ]);
        }

        $this->addExports('Trend');

        return parent::_prepareColumns();
    }
}
