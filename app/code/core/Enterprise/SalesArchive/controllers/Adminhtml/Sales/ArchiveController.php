<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_SalesArchive
 */

declare(strict_types=1);

/**
 * Archive controller
 */
class Enterprise_SalesArchive_Adminhtml_Sales_ArchiveController extends Mage_Adminhtml_Controller_Action
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setUsedModuleName('Enterprise_SalesArchive');
    }

    protected function _getArchive(): Enterprise_SalesArchive_Model_Archive
    {
        $archive = Mage::getSingleton('enterprise_salesarchive/archive');
        if (!$archive instanceof Enterprise_SalesArchive_Model_Archive) {
            throw new Mage_Core_Exception('Unable to load sales archive model.');
        }
        return $archive;
    }

    /**
     * Render archive grid
     */
    protected function _renderGrid(): static
    {
        $this->loadLayout(false);
        $this->renderLayout();
        return $this;
    }

    /**
     * Orders view page
     */
    #[Maho\Config\Route('/admin/sales_archive/orders')]
    public function ordersAction(): void
    {
        $this->loadLayout();
        $this->_setActiveMenu('sales/archive/orders');
        $this->renderLayout();
    }

    /**
     * Orders grid
     */
    #[Maho\Config\Route('/admin/sales_archive/ordersGrid')]
    public function ordersGridAction(): void
    {
        $this->_renderGrid();
    }

    /**
     * Invoices view page
     */
    #[Maho\Config\Route('/admin/sales_archive/invoices')]
    public function invoicesAction(): void
    {
        $this->loadLayout();
        $this->_setActiveMenu('sales/archive/invoices');
        $this->renderLayout();
    }

    /**
     * Invoices grid
     */
    #[Maho\Config\Route('/admin/sales_archive/invoicesGrid')]
    public function invoicesGridAction(): void
    {
        $this->_renderGrid();
    }

    /**
     * Creditmemos view page
     */
    #[Maho\Config\Route('/admin/sales_archive/creditmemos')]
    public function creditmemosAction(): void
    {
        $this->loadLayout();
        $this->_setActiveMenu('sales/archive/creditmemos');
        $this->renderLayout();
    }

    /**
     * Creditmemos grid
     */
    #[Maho\Config\Route('/admin/sales_archive/creditmemosGrid')]
    public function creditmemosGridAction(): void
    {
        $this->_renderGrid();
    }

    /**
     * Shipments view page
     */
    #[Maho\Config\Route('/admin/sales_archive/shipments')]
    public function shipmentsAction(): void
    {
        $this->loadLayout();
        $this->_setActiveMenu('sales/archive/shipments');
        $this->renderLayout();
    }

    /**
     * Shipments grid
     */
    #[Maho\Config\Route('/admin/sales_archive/shipmentsGrid')]
    public function shipmentsGridAction(): void
    {
        $this->_renderGrid();
    }

    /**
     * Cancel orders mass action
     */
    #[Maho\Config\Route('/admin/sales_archive/massCancel')]
    public function massCancelAction(): void
    {
        $this->_forward('massCancel', 'sales_order', null, ['origin' => 'archive']);
    }

    /**
     * Hold orders mass action
     */
    #[Maho\Config\Route('/admin/sales_archive/massHold')]
    public function massHoldAction(): void
    {
        $this->_forward('massHold', 'sales_order', null, ['origin' => 'archive']);
    }

    /**
     * Unhold orders mass action
     */
    #[Maho\Config\Route('/admin/sales_archive/massUnhold')]
    public function massUnholdAction(): void
    {
        $this->_forward('massUnhold', 'sales_order', null, ['origin' => 'archive']);
    }

    /**
     * Massaction for removing orders from archive
     */
    #[Maho\Config\Route('/admin/sales_archive/massRemove')]
    public function massRemoveAction(): void
    {
        $orderIds = $this->getRequest()?->getPost('order_ids', []);
        if (!is_array($orderIds)) {
            $orderIds = $orderIds ? [$orderIds] : [];
        }
        $orderIds = array_values($orderIds);
        $removedFromArchive = $this->_getArchive()->removeOrdersFromArchiveById($orderIds);

        $removedFromArchiveCount = count($removedFromArchive);
        if ($removedFromArchiveCount > 0) {
            $this->_getSession()->addSuccess(
                $this->__('%s order(s) have been removed from archive.', $removedFromArchiveCount),
            );
        }
        $this->_redirect('*/*/orders');
    }

    /**
     * Massaction for adding orders to archive
     */
    #[Maho\Config\Route('/admin/sales_archive/massAdd')]
    public function massAddAction(): void
    {
        $orderIds = $this->getRequest()?->getPost('order_ids', []);
        if (!is_array($orderIds)) {
            $orderIds = $orderIds ? [$orderIds] : [];
        }
        $orderIds = array_values($orderIds);
        $archivedIds = $this->_getArchive()->archiveOrdersById($orderIds);

        $archivedCount = count($archivedIds);
        if ($archivedCount > 0) {
            $this->_getSession()->addSuccess($this->__('%s order(s) have been archived.', $archivedCount));
        } else {
            $this->_getSession()->addWarning($this->__('Selected order(s) cannot be archived.'));
        }
        $this->_redirect('*/sales_order/');
    }

    /**
     * Archive order action
     */
    #[Maho\Config\Route('/admin/sales_archive/add')]
    public function addAction(): void
    {
        $orderId = $this->getRequest()?->getParam('order_id');
        if ($orderId && (is_int($orderId) || is_string($orderId))) {
            $this->_getArchive()->archiveOrdersById([$orderId]);
            $this->_getSession()->addSuccess($this->__('The order has been archived.'));
            $this->_redirect('*/sales_order/view', ['order_id' => $orderId]);
        } else {
            $this->_getSession()->addError($this->__('Please specify order id to be archived.'));
            $this->_redirect('*/sales_order');
        }
    }

    /**
     * Unarchive order action
     */
    #[Maho\Config\Route('/admin/sales_archive/remove')]
    public function removeAction(): void
    {
        $orderId = $this->getRequest()?->getParam('order_id');
        if ($orderId && (is_int($orderId) || is_string($orderId))) {
            $this->_getArchive()->removeOrdersFromArchiveById([$orderId]);
            $this->_getSession()->addSuccess($this->__('The order has been removed from the archive.'));
            $this->_redirect('*/sales_order/view', ['order_id' => $orderId]);
        } else {
            $this->_getSession()->addError($this->__('Please specify order id to be removed from archive.'));
            $this->_redirect('*/sales_order');
        }
    }

    /**
     * Print invoices mass action
     */
    #[Maho\Config\Route('/admin/sales_archive/massPrintInvoices')]
    public function massPrintInvoicesAction(): void
    {
        $this->_forward('pdfinvoices', 'sales_order', null, ['origin' => 'archive']);
    }

    /**
     * Print Credit Memos mass action
     */
    #[Maho\Config\Route('/admin/sales_archive/massPrintCreditMemos')]
    public function massPrintCreditMemosAction(): void
    {
        $this->_forward('pdfcreditmemos', 'sales_order', null, ['origin' => 'archive']);
    }

    /**
     * Print all documents mass action
     */
    #[Maho\Config\Route('/admin/sales_archive/massPrintAllDocuments')]
    public function massPrintAllDocumentsAction(): void
    {
        $this->_forward('pdfdocs', 'sales_order', null, ['origin' => 'archive']);
    }

    /**
     * Print packing slips mass action
     */
    #[Maho\Config\Route('/admin/sales_archive/massPrintPackingSlips')]
    public function massPrintPackingSlipsAction(): void
    {
        $this->_forward('pdfshipments', 'sales_order', null, ['origin' => 'archive']);
    }

    /**
     * Print shipping labels mass action
     */
    #[Maho\Config\Route('/admin/sales_archive/massPrintShippingLabel')]
    public function massPrintShippingLabelAction(): void
    {
        $this->_forward('massPrintShippingLabel', 'sales_order_shipment', null, ['origin' => 'archive']);
    }

    /**
     * Export order grid to CSV format
     */
    #[Maho\Config\Route('/admin/sales_archive/exportCsv')]
    public function exportCsvAction(): void
    {
        $this->_export('csv');
    }

    /**
     * Export order grid to Excel XML format
     */
    #[Maho\Config\Route('/admin/sales_archive/exportExcel')]
    public function exportExcelAction(): void
    {
        $this->_export('xml');
    }

    /**
     * Declare headers and content file in response for file download
     */
    protected function _export(string $type): void
    {
        $action = strtolower((string) ($this->getRequest()?->getParam('action') ?? ''));
        $layout = $this->getLayout();

        switch ($action) {
            case 'invoice':
                $fileName = 'invoice_archive.' . $type;
                $grid = $layout->createBlock('enterprise_salesarchive/adminhtml_sales_archive_order_invoice_grid');
                break;
            case 'shipment':
                $fileName = 'shipment_archive.' . $type;
                $grid = $layout->createBlock('enterprise_salesarchive/adminhtml_sales_archive_order_shipment_grid');
                break;
            case 'creditmemo':
                $fileName = 'creditmemo_archive.' . $type;
                $grid = $layout->createBlock('enterprise_salesarchive/adminhtml_sales_archive_order_creditmemo_grid');
                break;
            default:
                $fileName = 'orders_archive.' . $type;
                $grid = $layout->createBlock('enterprise_salesarchive/adminhtml_sales_archive_order_grid');
        }

        if (!$grid instanceof Mage_Adminhtml_Block_Widget_Grid) {
            throw new Mage_Core_Exception('Unable to load sales archive grid block.');
        }

        if ($type === 'csv') {
            $this->_prepareDownloadResponse($fileName, $grid->getCsvFile());
        } else {
            $this->_prepareDownloadResponse($fileName, $grid->getExcelFile($fileName));
        }
    }

    /**
     * Check ACL permissions
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        $acl = match (strtolower((string) $this->getRequest()?->getActionName())) {
            'orders', 'ordersgrid' => 'sales/archive/orders',
            'invoices', 'invoicesgrid' => 'sales/archive/invoices',
            'creditmemos', 'creditmemosgrid' => 'sales/archive/creditmemos',
            'shipments', 'shipmentsgrid' => 'sales/archive/shipments',
            'massadd', 'add' => 'sales/archive/orders/add',
            'massremove', 'remove' => 'sales/archive/orders/remove',
            default => 'sales/archive/orders',
        };

        return (bool) Mage::getSingleton('admin/session')->isAllowed($acl);
    }
}
