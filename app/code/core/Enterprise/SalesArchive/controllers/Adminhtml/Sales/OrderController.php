<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Adminhtml sales orders controller
 */
class Enterprise_SalesArchive_Adminhtml_Sales_OrderController extends Mage_Adminhtml_Sales_OrderController
{
    /**
     * Overwritten for archive permissions validation
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        $request = $this->getRequest();
        if ($request && strtolower((string) $request->getActionName()) === 'view') {
            $id = $request->getParam('order_id');
            if (is_int($id) || is_string($id)) {
                $archive = Mage::getModel('enterprise_salesarchive/archive');
                if ($archive instanceof Enterprise_SalesArchive_Model_Archive) {
                    $ids = $archive->getIdsInArchive(Enterprise_SalesArchive_Model_Archive::ORDER, $id);
                    if ($ids) {
                        return (bool) Mage::getSingleton('admin/session')->isAllowed('sales/archive/orders');
                    }
                }
            }
        }
        return parent::_isAllowed();
    }
}
