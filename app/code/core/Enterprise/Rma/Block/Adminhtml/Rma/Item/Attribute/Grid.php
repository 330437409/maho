<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item Attributes Grid Block
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Item_Attribute_Grid extends Mage_Eav_Block_Adminhtml_Attribute_Grid_Abstract
{
    /**
     * Initialize grid, set grid Id
     */
    public function __construct()
    {
        parent::__construct();
        $this->setId('rmaItemAttributeGrid');
        $this->setDefaultSort('sort_order');
    }

    /**
     * Prepare RMA item attributes grid collection object
     */
    #[\Override]
    protected function _prepareCollection(): static
    {
        $collection = Mage::getResourceModel('enterprise_rma/item_attribute_collection');
        if ($collection instanceof Enterprise_Rma_Model_Resource_Item_Attribute_Collection) {
            $collection->addSystemHiddenFilter()
                ->addExcludeHiddenFrontendFilter();
            $this->setCollection($collection);
        }
        return parent::_prepareCollection();
    }

    /**
     * Prepare RMA item attributes grid columns
     */
    #[\Override]
    protected function _prepareColumns(): static
    {
        parent::_prepareColumns();

        $helper = Mage::helper('enterprise_rma');
        $this->addColumn('is_visible', [
            'header'   => $helper->__('Visible on Frontend'),
            'sortable' => true,
            'index'    => 'is_visible',
            'type'     => 'options',
            'options'  => [
                '0' => $helper->__('No'),
                '1' => $helper->__('Yes'),
            ],
            'align'    => 'center',
        ]);

        $this->addColumn('sort_order', [
            'header'   => $helper->__('Sort Order'),
            'sortable' => true,
            'align'    => 'center',
            'index'    => 'sort_order',
        ]);

        return $this;
    }
}
