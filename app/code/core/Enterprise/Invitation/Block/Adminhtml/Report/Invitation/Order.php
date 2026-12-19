<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Adminhtml invitation order conversion report page content block
 */
class Enterprise_Invitation_Block_Adminhtml_Report_Invitation_Order extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_controller = 'adminhtml_report_invitation_order';
        $this->_blockGroup = 'enterprise_invitation';
        $this->_headerText = Mage::helper('enterprise_invitation')->__('Order Conversion Rate');
        parent::__construct();
        $this->_removeButton('add');
    }
}
