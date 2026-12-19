<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled operation controller
 */
class Enterprise_ImportExport_Adminhtml_Scheduled_OperationController extends Mage_Adminhtml_Controller_Action
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setUsedModuleName('Enterprise_ImportExport');
    }

    protected function _initAction(): static
    {
        try {
            $this->_title($this->__('Scheduled Imports/Exports'))
                ->loadLayout()
                ->_setActiveMenu('system/enterprise_importexport');
        } catch (Mage_Core_Exception $e) {
            Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
            $this->_redirect('*/scheduled_operation/index');
        }
        return $this;
    }

    #[\Override]
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')
            ->isAllowed('system/convert/enterprise_scheduled_operation');
    }

    #[Maho\Config\Route('/admin/scheduled_operation/index')]
    public function indexAction(): void
    {
        $this->_initAction();
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/scheduled_operation/new')]
    public function newAction(): void
    {
        $operationType = (string) $this->getRequest()->getParam('type');
        $this->_initAction()
            ->_title(Mage::helper('enterprise_importexport')->getOperationHeaderText($operationType, 'new'));
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/scheduled_operation/edit')]
    public function editAction(): void
    {
        $this->_initAction();
        $operation = Mage::registry('current_operation');
        if (!$operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
            $this->_redirect('*/scheduled_operation/index');
            return;
        }
        $operationType = (string) $operation->getData('operation_type');
        $this->_title(Mage::helper('enterprise_importexport')->getOperationHeaderText($operationType, 'edit'));
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/scheduled_operation/save')]
    public function saveAction(): void
    {
        $request = $this->getRequest();
        if ($request && $request->isPost()) {
            $data = $request->getPost();
            if (!is_array($data)) {
                $data = [];
            }
            $hasInvalidId = isset($data['id']) && !is_numeric($data['id']);
            $missingType = !isset($data['id']) && empty($data['operation_type']);
            $invalidStartTime = !isset($data['start_time']) || !is_array($data['start_time']);
            if ($hasInvalidId || $missingType || $invalidStartTime) {
                Mage::getSingleton('adminhtml/session')
                    ->addError($this->__('Unable to save scheduled operation'));
                $this->_redirect('*/*/*', ['_current' => true]);
                return;
            }
            $data['start_time'] = implode(':', $data['start_time']);
            if (isset($data['export_filter']) && is_array($data['export_filter'])) {
                if (!isset($data['entity_attributes']) || !is_array($data['entity_attributes'])) {
                    $data['entity_attributes'] = [];
                }
                $data['entity_attributes']['export_filter'] = $data['export_filter'];
                if (isset($data['skip_attr']) && is_array($data['skip_attr'])) {
                    $data['entity_attributes']['skip_attr'] = array_filter($data['skip_attr'], static fn(mixed $value): bool => (int) $value > 0);
                }
            }

            try {
                $operation = Mage::getModel('enterprise_importexport/scheduled_operation');
                if (!$operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
                    Mage::throwException($this->__('Unable to save scheduled operation'));
                }
                $operation->setData($data);
                $operation->save();
                Mage::getSingleton('adminhtml/session')->addSuccess(
                    Mage::helper('enterprise_importexport')
                        ->getSuccessSaveMessage((string) $operation->getData('operation_type')),
                );
            } catch (Mage_Core_Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
            } catch (Exception $e) {
                Mage::logException($e);
                Mage::getSingleton('adminhtml/session')
                    ->addError($this->__('Unable to save scheduled operation'));
            }
        }
        $this->_redirect('*/scheduled_operation/index');
    }

    #[Maho\Config\Route('/admin/scheduled_operation/delete')]
    public function deleteAction(): void
    {
        $request = $this->getRequest();
        $id = $request ? (int) $request->getParam('id') : 0;
        if ($id) {
            try {
                $operation = Mage::getModel('enterprise_importexport/scheduled_operation');
                if ($operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
                    $operation->setId($id)->delete();
                }
                Mage::getSingleton('adminhtml/session')->addSuccess(
                    Mage::helper('enterprise_importexport')
                        ->getSuccessDeleteMessage((string) ($request ? $request->getParam('type') : '')),
                );
            } catch (Mage_Core_Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
            } catch (Exception $e) {
                Mage::logException($e);
                Mage::getSingleton('adminhtml/session')
                    ->addError($this->__('Unable to delete scheduled operation'));
            }
        }
        $this->_redirect('*/scheduled_operation/index');
    }

    #[Maho\Config\Route('/admin/scheduled_operation/grid')]
    public function gridAction(): void
    {
        $this->loadLayout();
        $block = $this->getLayout()->createBlock('enterprise_importexport/adminhtml_scheduled_operation_grid');
        $response = $this->getResponse();
        if ($block instanceof Enterprise_ImportExport_Block_Adminhtml_Scheduled_Operation_Grid && $response) {
            $response->setBody($block->toHtml());
        }
    }

    #[Maho\Config\Route('/admin/scheduled_operation/massDelete')]
    public function massDeleteAction(): void
    {
        $request = $this->getRequest();
        $ids = $request ? $request->getParam('operation') : null;
        if (is_array($ids)) {
            $ids = array_filter($ids, static fn(mixed $value): bool => (int) $value > 0);
            try {
                /** @var Enterprise_ImportExport_Model_Resource_Scheduled_Operation_Collection $operations */
                $operations = Mage::getResourceModel('enterprise_importexport/scheduled_operation_collection');
                $operations->addFieldToFilter($operations->getResource()->getIdFieldName(), ['in' => $ids]);
                $count = 0;
                foreach ($operations as $operation) {
                    if ($operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
                        $operation->delete();
                        $count++;
                    }
                }
                Mage::getSingleton('adminhtml/session')
                    ->addSuccess($this->__('Total of %s record(s) have been deleted', $count));
            } catch (Mage_Core_Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
            } catch (Exception $e) {
                Mage::logException($e);
                Mage::getSingleton('adminhtml/session')->addError($this->__('Can not delete all items'));
            }
        }
        $this->_redirect('*/scheduled_operation/index');
    }

    #[Maho\Config\Route('/admin/scheduled_operation/massChangeStatus')]
    public function massChangeStatusAction(): void
    {
        $request = $this->getRequest();
        $ids = $request ? $request->getParam('operation') : null;
        $status = $request ? (bool) $request->getParam('status') : false;
        if (is_array($ids)) {
            $ids = array_filter($ids, static fn(mixed $value): bool => (int) $value > 0);
            try {
                /** @var Enterprise_ImportExport_Model_Resource_Scheduled_Operation_Collection $operations */
                $operations = Mage::getResourceModel('enterprise_importexport/scheduled_operation_collection');
                $operations->addFieldToFilter($operations->getResource()->getIdFieldName(), ['in' => $ids]);
                $count = 0;
                foreach ($operations as $operation) {
                    if ($operation instanceof Enterprise_ImportExport_Model_Scheduled_Operation) {
                        $operation->setData('status', $status ? 1 : 0)->save();
                        $count++;
                    }
                }
                Mage::getSingleton('adminhtml/session')
                    ->addSuccess($this->__('Total of %s record(s) have been updated', $count));
            } catch (Mage_Core_Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
            } catch (Exception $e) {
                Mage::logException($e);
                Mage::getSingleton('adminhtml/session')
                    ->addError($this->__('Can not change status for all items'));
            }
        }
        $this->_redirect('*/scheduled_operation/index');
    }

    #[Maho\Config\Route('/admin/scheduled_operation/getFilter')]
    public function getFilterAction(): void
    {
        $request = $this->getRequest();
        $data = $request ? $request->getParams() : [];
        if ($request && $request->isXmlHttpRequest() && $data) {
            try {
                $this->loadLayout();
                $export = Mage::getModel('enterprise_importexport/export');
                if (!$export instanceof Enterprise_ImportExport_Model_Export) {
                    Mage::throwException($this->__('Unable to load export model'));
                }
                $export->setData($data);

                $attrFilterBlock = $this->getLayout()->getBlock('export.filter');
                if (!$attrFilterBlock instanceof Enterprise_ImportExport_Block_Adminhtml_Export_Filter) {
                    Mage::throwException($this->__('Unable to load export filter'));
                }
                $attrFilterBlock->setData('operation', $export);
                $export->filterAttributeCollection(
                    $attrFilterBlock->prepareCollection($export->getEntityAttributeCollection()),
                );
                $this->renderLayout();
                return;
            } catch (Exception $e) {
                $this->_getSession()->addError($e->getMessage());
            }
        } else {
            $this->_getSession()->addError($this->__('No valid data sent'));
        }
        $this->_redirect('*/*/index');
    }

    #[Maho\Config\Route('/admin/scheduled_operation/cron')]
    public function cronAction(): void
    {
        $result = false;
        try {
            $operationId = (int) $this->getRequest()->getParam('operation');
            $schedule = new Maho\DataObject([
                'job_code' => Enterprise_ImportExport_Model_Scheduled_Operation::CRON_JOB_NAME_PREFIX . $operationId,
            ]);
            $observer = Mage::getModel('enterprise_importexport/observer');
            if ($observer instanceof Enterprise_ImportExport_Model_Observer) {
                $result = $observer->processScheduledOperation($schedule, true);
            }
        } catch (Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        }

        if ($result) {
            $this->_getSession()
                ->addSuccess(Mage::helper('enterprise_importexport')->__('Operation has been successfully run'));
        } else {
            $this->_getSession()
                ->addError(Mage::helper('enterprise_importexport')->__('Unable to run operation'));
        }
        $this->_redirect('*/*/index');
    }

    #[Maho\Config\Route('/admin/scheduled_operation/logClean')]
    public function logCleanAction(): void
    {
        $result = false;
        $observer = Mage::getModel('enterprise_importexport/observer');
        if ($observer instanceof Enterprise_ImportExport_Model_Observer) {
            $result = $observer->scheduledLogClean(new Maho\DataObject(), true);
        }
        if ($result) {
            $this->_getSession()
                ->addSuccess(Mage::helper('enterprise_importexport')->__('History files have been deleted'));
        } else {
            $this->_getSession()
                ->addError(Mage::helper('enterprise_importexport')->__('Unable to delete history files'));
        }
        $request = $this->getRequest();
        $this->_redirect('*/system_config/edit', [
            'section' => $request ? $request->getParam('section') : null,
        ]);
    }
}
