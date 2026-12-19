<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner grid
 */
class Enterprise_Banner_Block_Adminhtml_Banner_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('bannerGrid');
        $this->setDefaultSort('banner_id');
        $this->setDefaultDir('desc');
        $this->setSaveParametersInSession(true);
        $this->setUseAjax(true);
        $this->setVarNameFilter('banner_filter');
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        /** @var Enterprise_Banner_Model_Resource_Banner_Collection $collection */
        $collection = Mage::getResourceModel('enterprise_banner/banner_collection');
        $collection->addStoresVisibility();
        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_banner');

        $this->addColumn('banner_id', [
            'header' => $helper->__('ID'),
            'width' => 1,
            'type' => 'number',
            'index' => 'banner_id',
        ]);

        $this->addColumn('banner_name', [
            'header' => $helper->__('Banner Name'),
            'type' => 'text',
            'index' => 'name',
            'escape' => true,
        ]);

        $config = Mage::getSingleton('enterprise_banner/config');
        $configOptions = $config instanceof Enterprise_Banner_Model_Config
            ? $config->toOptionArray(true, false)
            : [];
        $this->addColumn('banner_types', [
            'header' => $helper->__('Banner Types'),
            'type' => 'options',
            'options' => $configOptions,
            'index' => 'types',
            'width' => 250,
            'filter' => false,
        ]);

        if (!Mage::app()->isSingleStoreMode()) {
            $this->addColumn('visible_in', [
                'header' => $helper->__('Visible In'),
                'type' => 'store',
                'index' => 'stores',
                'sortable' => false,
                'store_view' => true,
                'width' => 200,
            ]);
        }

        $this->addColumn('banner_is_enabled', [
            'header' => $helper->__('Active'),
            'align' => 'center',
            'width' => 1,
            'index' => 'is_enabled',
            'type' => 'options',
            'options' => [
                Enterprise_Banner_Model_Banner::STATUS_ENABLED => $helper->__('Yes'),
                Enterprise_Banner_Model_Banner::STATUS_DISABLED => $helper->__('No'),
            ],
        ]);

        return parent::_prepareColumns();
    }

    #[\Override]
    protected function _prepareMassaction(): static
    {
        $helper = Mage::helper('enterprise_banner');
        $this->setMassactionIdField('banner_id');
        $this->getMassactionBlock()->setFormFieldName('banner');

        $this->getMassactionBlock()->addItem('delete', [
            'label' => $helper->__('Delete'),
            'url' => $this->getUrl('*/*/massDelete'),
            'confirm' => $helper->__('Are you sure you want to delete these banners?'),
        ]);

        return $this;
    }

    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        $bannerId = $row->getData('banner_id');
        return $this->getUrl('*/*/edit', ['id' => is_scalar($bannerId) ? (int) $bannerId : null]);
    }

    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/grid', ['_current' => true]);
    }

    #[\Override]
    protected function _addColumnFilterToCollection(Mage_Adminhtml_Block_Widget_Grid_Column $column): static
    {
        if ($column->getIndex() === 'stores') {
            $collection = $this->getCollection();
            if ($collection instanceof Enterprise_Banner_Model_Resource_Banner_Collection) {
                $filter = $column->getFilter();
                $value = $filter ? $filter->getValue() : null;
                if ($value !== null && $value !== '' && $value !== '_deleted_') {
                    $collection->addStoreFilter((int) $value, false);
                }
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }
        return $this;
    }
}
