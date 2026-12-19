<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation reports controller
 */
class Enterprise_Invitation_Adminhtml_Report_InvitationController extends Mage_Adminhtml_Controller_Report_Abstract
{
    protected function _initInvitationAction(): static
    {
        $this->loadLayout()
            ->_addBreadcrumb(Mage::helper('reports')->__('Reports'), Mage::helper('reports')->__('Reports'))
            ->_addBreadcrumb(
                Mage::helper('enterprise_invitation')->__('Invitations'),
                Mage::helper('enterprise_invitation')->__('Invitations'),
            );
        return $this;
    }

    #[Maho\Config\Route('/admin/report_invitation/index')]
    public function indexAction(): void
    {
        $this->_title($this->__('Reports'))
            ->_title($this->__('Invitations'))
            ->_title($this->__('General'));

        $this->_initInvitationAction()
            ->_setActiveMenu('report/enterprise_invitation/general')
            ->_addBreadcrumb(
                Mage::helper('enterprise_invitation')->__('General Report'),
                Mage::helper('enterprise_invitation')->__('General Report'),
            )
            ->_addContent(
                $this->getLayout()->createBlock('enterprise_invitation/adminhtml_report_invitation_general'),
            );
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/report_invitation/exportCsv')]
    public function exportCsvAction(): void
    {
        $fileName = 'invitation_general.csv';
        $grid = $this->getLayout()->createBlock('enterprise_invitation/adminhtml_report_invitation_general_grid');
        if ($grid instanceof Enterprise_Invitation_Block_Adminhtml_Report_Invitation_General_Grid) {
            $this->_initReportAction($grid);
            $this->_prepareDownloadResponse($fileName, $grid->getCsv());
        }
    }

    #[Maho\Config\Route('/admin/report_invitation/exportExcel')]
    public function exportExcelAction(): void
    {
        $fileName = 'invitation_general.xml';
        $grid = $this->getLayout()->createBlock('enterprise_invitation/adminhtml_report_invitation_general_grid');
        if ($grid instanceof Enterprise_Invitation_Block_Adminhtml_Report_Invitation_General_Grid) {
            $this->_initReportAction($grid);
            $this->_prepareDownloadResponse($fileName, $grid->getExcel($fileName));
        }
    }

    #[Maho\Config\Route('/admin/report_invitation/customer')]
    public function customerAction(): void
    {
        $this->_title($this->__('Reports'))
            ->_title($this->__('Invitations'))
            ->_title($this->__('Customers'));

        $this->_initInvitationAction()
            ->_setActiveMenu('report/enterprise_invitation/customer')
            ->_addBreadcrumb(
                Mage::helper('enterprise_invitation')->__('Invitation Report by Customers'),
                Mage::helper('enterprise_invitation')->__('Invitation Report by Customers'),
            )
            ->_addContent(
                $this->getLayout()->createBlock('enterprise_invitation/adminhtml_report_invitation_customer'),
            );
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/report_invitation/exportCustomerCsv')]
    public function exportCustomerCsvAction(): void
    {
        $fileName = 'invitation_customer.csv';
        $grid = $this->getLayout()->createBlock('enterprise_invitation/adminhtml_report_invitation_customer_grid');
        if ($grid instanceof Enterprise_Invitation_Block_Adminhtml_Report_Invitation_Customer_Grid) {
            $this->_initReportAction($grid);
            $this->_prepareDownloadResponse($fileName, $grid->getCsv());
        }
    }

    #[Maho\Config\Route('/admin/report_invitation/exportCustomerExcel')]
    public function exportCustomerExcelAction(): void
    {
        $fileName = 'invitation_customer.xml';
        $grid = $this->getLayout()->createBlock('enterprise_invitation/adminhtml_report_invitation_customer_grid');
        if ($grid instanceof Enterprise_Invitation_Block_Adminhtml_Report_Invitation_Customer_Grid) {
            $this->_initReportAction($grid);
            $this->_prepareDownloadResponse($fileName, $grid->getExcel($fileName));
        }
    }

    #[Maho\Config\Route('/admin/report_invitation/order')]
    public function orderAction(): void
    {
        $this->_title($this->__('Reports'))
            ->_title($this->__('Invitations'))
            ->_title($this->__('Order Conversion Rate'));

        $this->_initInvitationAction()
            ->_setActiveMenu('report/enterprise_invitation/order')
            ->_addBreadcrumb(
                Mage::helper('enterprise_invitation')->__('Invitation Report by Customers'),
                Mage::helper('enterprise_invitation')->__('Invitation Report by Order Conversion Rate'),
            )
            ->_addContent(
                $this->getLayout()->createBlock('enterprise_invitation/adminhtml_report_invitation_order'),
            );
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/report_invitation/exportOrderCsv')]
    public function exportOrderCsvAction(): void
    {
        $fileName = 'invitation_order.csv';
        $grid = $this->getLayout()->createBlock('enterprise_invitation/adminhtml_report_invitation_order_grid');
        if ($grid instanceof Enterprise_Invitation_Block_Adminhtml_Report_Invitation_Order_Grid) {
            $this->_initReportAction($grid);
            $this->_prepareDownloadResponse($fileName, $grid->getCsv());
        }
    }

    #[Maho\Config\Route('/admin/report_invitation/exportOrderExcel')]
    public function exportOrderExcelAction(): void
    {
        $fileName = 'invitation_order.xml';
        $grid = $this->getLayout()->createBlock('enterprise_invitation/adminhtml_report_invitation_order_grid');
        if ($grid instanceof Enterprise_Invitation_Block_Adminhtml_Report_Invitation_Order_Grid) {
            $this->_initReportAction($grid);
            $this->_prepareDownloadResponse($fileName, $grid->getExcel($fileName));
        }
    }

    #[\Override]
    protected function _isAllowed(): bool
    {
        $config = Mage::getSingleton('enterprise_invitation/config');
        return $config instanceof Enterprise_Invitation_Model_Config
            && $config->isEnabled()
            && (bool) Mage::getSingleton('admin/session')->isAllowed('report/enterprise_invitation');
    }
}
