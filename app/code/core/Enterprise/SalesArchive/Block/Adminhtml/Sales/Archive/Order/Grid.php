<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Archive orders grid block
 */
class Enterprise_SalesArchive_Block_Adminhtml_Sales_Archive_Order_Grid extends Mage_Adminhtml_Block_Sales_Order_Grid
{
    public function __construct()
    {
        parent::__construct();
        $this->_defaultSort = false;
        $this->setId('sales_order_grid_archive');
    }

    /**
     * Retrieve collection class
     */
    #[\Override]
    protected function _getCollectionClass(): string
    {
        return 'enterprise_salesarchive/order_collection';
    }

    /**
     * Retrieve grid url
     */
    #[\Override]
    public function getGridUrl(): string
    {
        return $this->getUrl('*/*/ordersgrid', ['_current' => true]);
    }

    /**
     * Init sales archive massactions
     */
    #[\Override]
    protected function _prepareMassaction(): static
    {
        parent::_prepareMassaction();
        $this->_rssLists = [];

        if (Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/cancel')) {
            $this->getMassactionBlock()->addItem('cancel_order', [
                'label' => Mage::helper('sales')->__('Cancel'),
                'url' => $this->getUrl('*/sales_archive/massCancel'),
            ]);
        }

        if (Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/hold')) {
            $this->getMassactionBlock()->addItem('hold_order', [
                'label' => Mage::helper('sales')->__('Hold'),
                'url' => $this->getUrl('*/sales_archive/massHold'),
            ]);
        }

        if (Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/unhold')) {
            $this->getMassactionBlock()->addItem('unhold_order', [
                'label' => Mage::helper('sales')->__('Unhold'),
                'url' => $this->getUrl('*/sales_archive/massUnhold'),
            ]);
        }

        if (Mage::getSingleton('admin/session')->isAllowed('sales/archive/orders/remove')) {
            $this->getMassactionBlock()->addItem('remove_order_from_archive', [
                'label' => Mage::helper('enterprise_salesarchive')->__('Move to Orders Management'),
                'url' => $this->getUrl('*/sales_archive/massRemove'),
            ]);
        }

        $this->getMassactionBlock()->addItem('pdfinvoices_order', [
            'label' => Mage::helper('sales')->__('Print Invoices'),
            'url' => $this->getUrl('*/sales_archive/massPrintInvoices'),
        ]);

        $this->getMassactionBlock()->addItem('pdfcreditmemos_order', [
            'label' => Mage::helper('sales')->__('Print Credit Memos'),
            'url' => $this->getUrl('*/sales_archive/massPrintCreditMemos'),
        ]);

        $this->getMassactionBlock()->addItem('pdfdocs_order', [
            'label' => Mage::helper('sales')->__('Print All'),
            'url' => $this->getUrl('*/sales_archive/massPrintAllDocuments'),
        ]);

        $this->getMassactionBlock()->addItem('pdfshipments_order', [
            'label' => Mage::helper('sales')->__('Print Packingslips'),
            'url' => $this->getUrl('*/sales_archive/massPrintPackingSlips'),
        ]);

        $this->getMassactionBlock()->addItem('print_shipping_label', [
            'label' => Mage::helper('sales')->__('Print Shipping Labels'),
            'url' => $this->getUrl('*/sales_archive/massPrintShippingLabel'),
        ]);

        return $this;
    }

    #[\Override]
    public function getRowUrl(Maho\DataObject $row): string
    {
        if (Mage::getSingleton('admin/session')->isAllowed('sales/archive/orders')) {
            return $this->getUrl('*/sales_order/view', ['order_id' => $row->getId()]);
        }
        return '';
    }
}
