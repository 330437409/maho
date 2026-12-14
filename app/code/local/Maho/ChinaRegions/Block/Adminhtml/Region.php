<?php

/**
 * Container for the China administrative region grid.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Block_Adminhtml_Region extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_controller = 'adminhtml_region';
        $this->_blockGroup = 'chinaregions';
        $this->_headerText = Mage::helper('chinaregions')->__('China Administrative Regions');
        $this->_addButtonLabel = Mage::helper('chinaregions')->__('Add Region');

        parent::__construct();

        $this->_addButton('import', [
            'label' => Mage::helper('chinaregions')->__('Import Regions'),
            'onclick' => "setLocation('" . $this->getUrl('*/*/import') . "')",
            'class' => 'add',
        ]);
    }
}
