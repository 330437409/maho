<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support system backup admin controller
 */
class Enterprise_Support_Adminhtml_Support_BackupController extends Mage_Adminhtml_Controller_Action
{
    /**
     * Init Action
     */
    protected function _initAction(): static
    {
        $helper = Mage::helper('enterprise_support');
        $this->loadLayout()
            ->_setActiveMenu('system/tools/enterprise_support/support_backup')
            ->_addBreadcrumb(
                $helper->__('Support'),
                $helper->__('Support'),
            )
            ->_addBreadcrumb(
                $helper->__('System Backups'),
                $helper->__('System Backups'),
            );

        $this->_title($this->__('Support'))
            ->_title($this->__('System Backups'));
        return $this;
    }

    /**
     * Default Action
     */
    #[Maho\Config\Route('/admin/support_backup/index')]
    public function indexAction(): void
    {
        Mage::dispatchEvent('enterprise_support_backups_controller_index_action');

        $backup = Mage::getModel('enterprise_support/backup');
        if ($backup instanceof Enterprise_Support_Model_Backup) {
            $errors = $backup->validate();
            if ($errors) {
                foreach ($errors as $error) {
                    $this->_getSession()->addError($error);
                }
            }
        }

        $this->_initAction();
        $this->_title($this->__('Manage Backups'));
        $this->renderLayout();
    }

    /**
     * Grid Action
     */
    #[Maho\Config\Route('/admin/support_backup/grid')]
    public function gridAction(): void
    {
        $this->loadLayout();
        $this->renderLayout();
    }

    /**
     * Create Action
     */
    #[Maho\Config\Route('/admin/support_backup/new')]
    public function newAction(): void
    {
        $backup = Mage::getModel('enterprise_support/backup');
        if (!$backup instanceof Enterprise_Support_Model_Backup) {
            $this->_getSession()->addError($this->__('Cannot save backup'));
            $this->_redirect('*/*/index');
            return;
        }
        $collection = Mage::getResourceModel('enterprise_support/backup_collection');
        if (!$collection instanceof Enterprise_Support_Model_Resource_Backup_Collection) {
            $this->_getSession()->addError($this->__('Cannot save backup'));
            $this->_redirect('*/*/index');
            return;
        }

        try {
            $this->_issetProcessingBackups($collection);
            $backup->run();
            $backup->save();
            $this->_getSession()->addSuccess($this->__('The backup has been saved.'));
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $this->_getSession()->addException($e, $this->__('Cannot save backup'));
        }

        $this->_redirect('*/*/index');
    }

    /**
     * Check if isset processing backups
     */
    protected function _issetProcessingBackups(
        Enterprise_Support_Model_Resource_Backup_Collection $collection,
    ): static {
        $collection->addProcessingStatusFilter();

        if ($collection->count() > 0) {
            throw new Mage_Core_Exception($this->__('All processes should be complete'));
        }

        return $this;
    }

    /**
     * Delete Action
     */
    #[Maho\Config\Route('/admin/support_backup/delete')]
    public function deleteAction(): void
    {
        $id = (int) $this->getRequest()->getParam('id', 0);

        $backup = Mage::getModel('enterprise_support/backup');
        if (!$backup instanceof Enterprise_Support_Model_Backup) {
            $this->_getSession()->addError($this->__('Wrong param id'));
            $this->_redirect('*/*/index');
            return;
        }
        $backup->load($id);

        if (!$backup->getId()) {
            $this->_getSession()->addError($this->__('Wrong param id'));
            $this->_redirect('*/*/index');
            return;
        }

        try {
            $backup->delete();
            $this->_getSession()->addSuccess($this->__('The backup has been deleted.'));
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $this->_getSession()->addException($e, $this->__('Cannot delete backup'));
        }
        $this->_redirect('*/*/index');
    }

    /**
     * Log Detail Action Page
     */
    #[Maho\Config\Route('/admin/support_backup/log')]
    public function logAction(): void
    {
        $this->_initAction();
        $this->_title($this->__('Log Details'));
        $this->_addBreadcrumb(
            Mage::helper('enterprise_support')->__('Log Details'),
            Mage::helper('enterprise_support')->__('Log Details'),
        );
        $this->renderLayout();
    }

    /**
     * Download Action
     */
    #[Maho\Config\Route('/admin/support_backup/download')]
    public function downloadAction(): void
    {
        $backupId = $this->getRequest()->getParam('backup_id', 0);
        $type = (int) $this->getRequest()->getParam('type', 0);
        $backup = Mage::getModel('enterprise_support/backup');
        if (!$backup instanceof Enterprise_Support_Model_Backup) {
            $this->_getSession()->addError($this->__('File does not exist'));
            $this->_redirect('*/*/index');
            return;
        }
        $backup->load($backupId);
        $item = array_find($backup->getItems(), fn($itemVal) => $itemVal->getType() === $type);

        $file = '';
        if ($item) {
            $file = Mage::helper('enterprise_support')->getFilePath($item->getName());
        }

        if ($file === '' || !file_exists($file)) {
            $this->_getSession()->addError($this->__('File does not exist'));
            $this->_redirect('*/*/index');
            return;
        }

        $this->_prepareDownloadResponse($item->getName(), [
            'value' => $file,
            'type' => 'filename',
        ]);
    }

    /**
     * Check the permission to run it
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')
            ->isAllowed('admin/system/tools/enterprise_support/support_backup')
            && Mage::getStoreConfigFlag('enterprise_support/backups/enabled');
    }
}
