<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Shipments tab
 */
class Enterprise_SalesArchive_Block_Adminhtml_Sales_Order_View_Tab_Shipments extends Mage_Adminhtml_Block_Sales_Order_View_Tab_Shipments
{
    /**
     * Retrieve collection class
     */
    #[\Override]
    protected function _getCollectionClass(): string
    {
        return 'enterprise_salesarchive/order_shipment_collection';
    }
}
