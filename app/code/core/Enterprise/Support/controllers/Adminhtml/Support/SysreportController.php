<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support system report admin controller
 */
class Enterprise_Support_Adminhtml_Support_SysreportController extends Mage_Adminhtml_Controller_Action
{
    /**
     * Load layout, set active menu and breadcrumbs
     */
    protected function _initAction(): static
    {
        $helper = Mage::helper('enterprise_support');
        $this->loadLayout()
            ->_setActiveMenu('system/tools/enterprise_support/support_sysreport')
            ->_addBreadcrumb(
                $helper->__('Support'),
                $helper->__('Support'),
            )
            ->_addBreadcrumb(
                $helper->__('System Reports'),
                $helper->__('System Reports'),
            );

        $this->_title($this->__('Support'))
            ->_title($this->__('System Reports'));

        return $this;
    }

    /**
     * Load system report from request
     */
    protected function _initSysReport(string $idFieldName = 'id'): Enterprise_Support_Model_Sysreport
    {
        $id = (int) $this->getRequest()->getParam($idFieldName);
        $model = Mage::getModel('enterprise_support/sysreport');
        if (!$model instanceof Enterprise_Support_Model_Sysreport) {
            Mage::throwException(
                Mage::helper('enterprise_support')->__('Unable to read system report data to display.'),
            );
        }
        if ($id) {
            $model->load($id);
        }
        if (!Mage::registry('current_sysreport')) {
            Mage::register('current_sysreport', $model);
        }
        return $model;
    }

    /**
     * Index action
     */
    #[Maho\Config\Route('/admin/support_sysreport/index')]
    public function indexAction(): void
    {
        $this->_initAction();
        $this->_title($this->__('Manage Reports'));
        $this->renderLayout();
    }

    /**
     * Render system reports grid
     */
    #[Maho\Config\Route('/admin/support_sysreport/grid')]
    public function gridAction(): void
    {
        $this->loadLayout()->renderLayout();
    }

    /**
     * New system report form action
     */
    #[Maho\Config\Route('/admin/support_sysreport/new')]
    public function newAction(): void
    {
        $this->_getSession()->addWarning(
            Mage::helper('enterprise_support')->__(
                'After you make your selections, click the "Create" button. Then stand by while the System Report is generated. This may take a few minutes. You will receive a notification once this step is completed.',
            ),
        );
        $this->loadLayout('empty')->renderLayout();
    }

    /**
     * Create action
     */
    #[Maho\Config\Route('/admin/support_sysreport/create')]
    public function createAction(): void
    {
        if (!$this->getRequest()->isPost()) {
            $this->_redirect('*/*/');
            return;
        }
        $types = $this->getRequest()->getPost('report_types', []);
        if (!is_array($types)) {
            $types = $types ? array_map(trim(...), explode(',', (string) $types)) : [];
        }
        $types = array_values(array_filter(
            array_map(strval(...), $types),
            static fn(string $value): bool => $value !== '',
        ));
        if (!$types) {
            $this->_getSession()->addError(
                Mage::helper('enterprise_support')->__('No types were specified to generate system report.'),
            );

            return;
        }
        try {
            Mage::getSingleton('adminhtml/session')->setFormData($types);
            $model = Mage::getModel('enterprise_support/sysreport');
            if (!$model instanceof Enterprise_Support_Model_Sysreport) {
                Mage::throwException(
                    Mage::helper('enterprise_support')->__('An error occurred while the system report was being created. Please review the log and try again.'),
                );
            }
            $resourceModel = $model->getResource();
            if (!$resourceModel instanceof Enterprise_Support_Model_Resource_Sysreport) {
                Mage::throwException(
                    Mage::helper('enterprise_support')->__('An error occurred while the system report was being created. Please review the log and try again.'),
                );
            }

            $reportData = $resourceModel->generateReport($types);
            $model->setReportTypes($types);
            $model->setReportData($reportData);
            $model->save();

            Mage::getSingleton('adminhtml/session')->setFormData(false);
            Mage::getSingleton('adminhtml/session')->addSuccess(
                Mage::helper('enterprise_support')->__('The system report has been generated.'),
            );

            $empty = $partial = $completed = [];
            $results = $resourceModel->getReportCreationResults($types);
            foreach ($results as $resultDetails) {
                if ($resultDetails['succeeded'] === $resultDetails['total']) {
                    $completed[] = $resultDetails['title'];
                } elseif ($resultDetails['succeeded'] === 0) {
                    $empty[] = $resultDetails['title'];
                } else {
                    $partial[] = $resultDetails['title'];
                }
            }
            if ($completed) {
                Mage::getSingleton('adminhtml/session')->addSuccess(
                    Mage::helper('enterprise_support')->__('Fully completed: %s', implode(', ', $completed)),
                );
            }
            if ($partial) {
                Mage::getSingleton('adminhtml/session')->addSuccess(
                    Mage::helper('enterprise_support')->__('Partially completed: %s', implode(', ', $partial)),
                );
            }
            if ($empty) {
                Mage::getSingleton('adminhtml/session')->addSuccess(
                    Mage::helper('enterprise_support')->__('Not completed at all: %s', implode(', ', $empty)),
                );
            }
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $this->_getSession()->addError(
                Mage::helper('enterprise_support')->__(
                    'An error occurred while the system report was being created. Please review the log and try again.',
                ),
            );
            Mage::logException($e);
        }
    }

    /**
     * View action
     */
    #[Maho\Config\Route('/admin/support_sysreport/view')]
    public function viewAction(): void
    {
        try {
            $model = $this->_initSysReport();
            if (!$model->getId()) {
                Mage::getSingleton('adminhtml/session')->addError(
                    Mage::helper('enterprise_support')->__('Requested system report no longer exists.'),
                );
                $this->_redirect('*/*/');
                return;
            }

            $this->_initAction();

            $dateString = $model->getCreatedAt() . ' '
                . Mage::helper('enterprise_support')->getSinceTimeString((string) $model->getCreatedAt());
            $this->_title($dateString);
            $this->_addBreadcrumb($dateString, $dateString)
                ->renderLayout();
            return;
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $this->_getSession()->addError(
                Mage::helper('enterprise_support')->__('Unable to read system report data to display.'),
            );
            Mage::logException($e);
        }
        $this->_redirect('*/*/');
    }

    /**
     * Download action
     */
    #[Maho\Config\Route('/admin/support_sysreport/download')]
    public function downloadAction(): void
    {
        try {
            $model = $this->_initSysReport();
            if (!$model->getId()) {
                Mage::getSingleton('adminhtml/session')->addError(
                    Mage::helper('enterprise_support')->__('Requested system report no longer exists.'),
                );
                $this->_redirect('*/*/');
                return;
            }

            $block = $this->getLayout()
                ->createBlock(
                    'enterprise_support/adminhtml_sysreport_export_html',
                    'sysreport_export_html',
                    ['system_report' => $model],
                );
            if (!$block instanceof Enterprise_Support_Block_Adminhtml_Sysreport_Export_Html) {
                Mage::throwException(
                    Mage::helper('enterprise_support')->__('Unable to generate HTML system report.'),
                );
            }
            $content = $block->toHtml();

            $this->_prepareDownloadResponse($model->getFileNameForSysreportDownload(), $content);

            return;
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $this->_getSession()->addError(
                Mage::helper('enterprise_support')->__('Unable to generate HTML system report.'),
            );
            Mage::logException($e);
        }
        $this->_redirect('*/*/');
    }

    /**
     * Delete system report action
     */
    #[Maho\Config\Route('/admin/support_sysreport/delete')]
    public function deleteAction(): void
    {
        try {
            $model = $this->_initSysReport();
            if (!$model->getId()) {
                Mage::throwException(
                    Mage::helper('enterprise_support')->__('Unable to find a system report to delete.'),
                );
            }
            $model->delete();
            $this->_getSession()->addSuccess(
                Mage::helper('enterprise_support')->__('The system report has been deleted.'),
            );
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $this->_getSession()->addError(
                Mage::helper('enterprise_support')->__('An error occurred while deleting the system report. Please review log and try again.'),
            );
            Mage::logException($e);
        }
        $this->_redirect('*/*/');
    }

    /**
     * Delete specified system reports using grid massaction
     */
    #[Maho\Config\Route('/admin/support_sysreport/massDelete')]
    public function massDeleteAction(): void
    {
        $ids = $this->getRequest()->getParam('reports');
        if (!is_array($ids)) {
            $this->_getSession()->addError($this->__('Please select report(s) to delete.'));
        } else {
            try {
                foreach ($ids as $id) {
                    $model = Mage::getModel('enterprise_support/sysreport');
                    if (!$model instanceof Enterprise_Support_Model_Sysreport) {
                        continue;
                    }
                    $model->load($id);
                    $model->delete();
                }

                $this->_getSession()->addSuccess(
                    $this->__('Total of %d system report(s) have been deleted.', count($ids)),
                );
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
            } catch (Exception $e) {
                $this->_getSession()->addError(
                    Mage::helper('enterprise_support')->__('An error occurred while mass deleting the system reports. Please review log and try again.'),
                );
                Mage::logException($e);
            }
        }
        $this->_redirect('*/*/');
    }

    /**
     * Check the permission to run it
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')
            ->isAllowed('admin/system/tools/enterprise_support/support_sysreport');
    }
}
