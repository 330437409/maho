<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Wishlist report controller
 */
class Enterprise_Wishlist_Adminhtml_Report_Customer_WishlistController extends Mage_Adminhtml_Controller_Action
{
    /**
     * Init layout and add breadcrumbs
     */
    protected function _initAction(): static
    {
        $helper = Mage::helper('enterprise_wishlist');
        $this->loadLayout()
            ->_setActiveMenu('report/customers')
            ->_addBreadcrumb($helper->__('Reports'), $helper->__('Reports'))
            ->_addBreadcrumb($helper->__('Customers'), $helper->__('Customers'));
        return $this;
    }

    /**
     * Index action, forward to wishlist action
     */
    #[Maho\Config\Route('/admin/report_customer_wishlist/index')]
    public function indexAction(): void
    {
        $this->_forward('wishlist');
    }

    /**
     * Wishlist report view action
     */
    #[Maho\Config\Route('/admin/report_customer_wishlist/wishlist')]
    public function wishlistAction(): void
    {
        $this->_title($this->__('Reports'))
            ->_title($this->__('Customers'))
            ->_title($this->__("Customer's wishlists"));

        $this->_initAction();
        $this->renderLayout();
    }

    /**
     * Export Excel action
     */
    #[Maho\Config\Route('/admin/report_customer_wishlist/exportExcel')]
    public function exportExcelAction(): void
    {
        $fileName = 'customer_wishlists.xml';
        $grid = $this->getLayout()->createBlock('enterprise_wishlist/adminhtml_report_customer_wishlist_grid');
        if ($grid instanceof Enterprise_Wishlist_Block_Adminhtml_Report_Customer_Wishlist_Grid) {
            $this->_prepareDownloadResponse($fileName, $grid->getExcelFile($fileName));
        }
    }

    /**
     * Export CSV action
     */
    #[Maho\Config\Route('/admin/report_customer_wishlist/exportCsv')]
    public function exportCsvAction(): void
    {
        $fileName = 'customer_wishlists.csv';
        $grid = $this->getLayout()->createBlock('enterprise_wishlist/adminhtml_report_customer_wishlist_grid');
        if ($grid instanceof Enterprise_Wishlist_Block_Adminhtml_Report_Customer_Wishlist_Grid) {
            $this->_prepareDownloadResponse($fileName, $grid->getCsvFile($fileName));
        }
    }

    /**
     * Retrieve admin session model
     */
    protected function _getAdminSession(): Mage_Admin_Model_Session
    {
        /** @var Mage_Admin_Model_Session $session */
        $session = Mage::getSingleton('admin/session');
        return $session;
    }

    /**
     * Check the permission to run it
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        return (bool) $this->_getAdminSession()->isAllowed('admin/report/customers/wishlist');
    }
}
