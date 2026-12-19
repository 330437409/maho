<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist report grid container
 */
class Enterprise_Wishlist_Block_Adminhtml_Report_Customer_Wishlist extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->_blockGroup = 'enterprise_wishlist';
        $this->_controller = 'adminhtml_report_customer_wishlist';
        $this->_headerText = Mage::helper('enterprise_wishlist')->__("Customer's Wishlist Report");
        parent::__construct();
        $this->_removeButton('add');
    }
}
