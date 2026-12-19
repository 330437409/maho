<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Archive invoices grid block
 */
class Enterprise_SalesArchive_Block_Adminhtml_Sales_Archive_Order_Invoice_Grid extends Mage_Adminhtml_Block_Sales_Invoice_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('sales_invoice_grid_archive');
    }

    /**
     * Retrieve collection class
     */
    #[\Override]
    protected function _getCollectionClass(): string
    {
        return 'enterprise_salesarchive/order_invoice_collection';
    }

    /**
     * Retrieve grid url
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/invoicesgrid', ['_current' => true]);
    }

    /**
     * Retrieve grid export types
     *
     * @return list<Maho\DataObject>|false
     */
    #[\Override]
    public function getExportTypes(): array|false
    {
        if (!empty($this->_exportTypes)) {
            $urlHelper = Mage::helper('core/url');
            if (!$urlHelper instanceof Mage_Core_Helper_Url) {
                return false;
            }
            foreach ($this->_exportTypes as $exportType) {
                if (!$exportType instanceof Maho\DataObject) {
                    continue;
                }
                $url = $urlHelper->removeRequestParam((string) $exportType->getData('url'), 'action');
                $exportType->setData('url', $urlHelper->addRequestParam($url, ['action' => 'invoice']));
            }
            return $this->_exportTypes;
        }
        return false;
    }
}
