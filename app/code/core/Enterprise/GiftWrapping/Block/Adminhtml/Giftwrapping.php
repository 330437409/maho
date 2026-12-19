<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift Wrapping Adminhtml Block
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Giftwrapping extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    /**
     * Initialize gift wrapping management page
     */
    public function __construct()
    {
        $this->_controller = 'adminhtml_giftwrapping';
        $this->_blockGroup = 'enterprise_giftwrapping';
        $this->_headerText = Mage::helper('enterprise_giftwrapping')->__('Manage Gift Wrapping');
        $this->_addButtonLabel = Mage::helper('enterprise_giftwrapping')->__('Add Gift Wrapping');
        parent::__construct();
    }
}
