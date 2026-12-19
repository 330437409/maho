<?php

/**
 * CMS Hierarchy pages tree edit CMS page grid block.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Adminhtml_Cms_Hierarchy_Edit_Form_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setRowClickCallback('hierarchyNodes.pageGridRowClick.bind(hierarchyNodes)');
        $this->setCheckboxCheckCallback('hierarchyNodes.checkCheckboxes.bind(hierarchyNodes)');
        $this->setDefaultSort('page_id');
        $this->setMassactionIdField('page_id');
        $this->setUseAjax(true);
        $this->setId('cms_page_grid');
    }

    #[\Override]
    protected function _prepareCollection(): static
    {
        $pageModel = Mage::getModel('cms/page');
        $collection = $pageModel instanceof Mage_Cms_Model_Page ? $pageModel->getCollection() : null;
        if (!$collection instanceof Mage_Cms_Model_Resource_Page_Collection) {
            $collection = Mage::getResourceModel('cms/page_collection');
        }
        if (!$collection instanceof Mage_Cms_Model_Resource_Page_Collection) {
            throw new Mage_Core_Exception('CMS page collection is unavailable.');
        }

        $store = $this->_getStore();
        if ($store->getId()) {
            $collection->addStoreFilter($store);
        }

        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    #[\Override]
    protected function _prepareColumns(): static
    {
        $helper = Mage::helper('enterprise_cms');
        $this->addColumn('is_selected', [
            'header_css_class' => 'a-center',
            'type' => 'checkbox',
            'align' => 'center',
            'index' => 'page_id',
            'filter' => false,
        ]);
        $this->addColumn('page_id', [
            'header' => $helper->__('Page ID'),
            'sortable' => true,
            'width' => '60px',
            'type' => 'range',
            'index' => 'page_id',
        ]);
        $this->addColumn('title', [
            'header' => $helper->__('Title'),
            'index' => 'title',
            'column_css_class' => 'label',
        ]);
        $this->addColumn('identifier', [
            'header' => $helper->__('URL Key'),
            'index' => 'identifier',
            'column_css_class' => 'identifier',
        ]);

        return parent::_prepareColumns();
    }

    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/pageGrid', ['_current' => true]);
    }

    protected function _getStore(): Mage_Core_Model_Store
    {
        $request = $this->getRequest();
        $storeParam = $request?->getParam('store');
        if ($storeParam !== null && $storeParam !== '') {
            try {
                return Mage::app()->getStore($storeParam);
            } catch (Mage_Core_Model_Store_Exception) {
                // Fall through to the current store.
            }
        }
        return Mage::app()->getStore();
    }
}
