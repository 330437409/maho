<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Archive shipment block
 */
class Enterprise_SalesArchive_Block_Adminhtml_Sales_Archive_Order_Shipment extends Enterprise_SalesArchive_Block_Adminhtml_Sales_Archive_Order_Container
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_controller = 'sales_shipment';
        $this->_headerText = Mage::helper('enterprise_salesarchive')->__('Shipments Archive');
    }
}
