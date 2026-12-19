<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item Attributes grid container
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Item_Attribute extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    /**
     * Initialize RMA item attributes management page
     */
    public function __construct()
    {
        $this->_controller = 'adminhtml_rma_item_attribute';
        $this->_blockGroup = 'enterprise_rma';
        $this->_headerText = Mage::helper('enterprise_rma')->__('Manage RMA Item Attribute');
        $this->_addButtonLabel = Mage::helper('enterprise_rma')->__('Add New Attribute');
        parent::__construct();
    }
}
