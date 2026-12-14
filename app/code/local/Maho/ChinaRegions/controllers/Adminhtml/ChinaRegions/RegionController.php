<?php

/**
 * Admin CRUD and import for China administrative regions.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Adminhtml_ChinaRegions_RegionController extends Mage_Adminhtml_Controller_Action
{
    public const string ADMIN_RESOURCE = 'system/directory/china_regions';

    protected function _initRegion(): Maho_ChinaRegions_Model_Region|false
    {
        $id = (int) $this->getRequest()->getParam('id');
        /** @var Maho_ChinaRegions_Model_Region $model */
        $model = Mage::getModel('chinaregions/region');
        if ($id > 0) {
            $model->load($id);
            if (!$model->getRegionNodeId()) {
                return false;
            }
        }

        Mage::register('china_region', $model);
        return $model;
    }

    protected function initAction(): static
    {
        $this->loadLayout()
            ->_setActiveMenu('system/directory/china_regions')
            ->_addBreadcrumb(
                Mage::helper('chinaregions')->__('System'),
                Mage::helper('chinaregions')->__('System'),
            )
            ->_addBreadcrumb(
                Mage::helper('chinaregions')->__('Manage Directory'),
                Mage::helper('chinaregions')->__('Manage Directory'),
            );

        return $this;
    }

    #[Maho\Config\Route('/admin/china_regions_region/index', methods: ['GET'])]
    public function indexAction(): void
    {
        $this->_title($this->__('System'))
            ->_title($this->__('Manage Directory'))
            ->_title($this->__('China Administrative Regions'));

        $this->initAction()
            ->_addBreadcrumb(
                Mage::helper('chinaregions')->__('China Administrative Regions'),
                Mage::helper('chinaregions')->__('China Administrative Regions'),
            );
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/china_regions_region/grid', methods: ['GET'])]
    public function gridAction(): void
    {
        $this->loadLayout(false);
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/china_regions_region/new', methods: ['GET'])]
    public function newAction(): void
    {
        $this->_forward('edit');
    }

    #[Maho\Config\Route('/admin/china_regions_region/edit', methods: ['GET'])]
    public function editAction(): void
    {
        $model = $this->_initRegion();
        if ($model === false) {
            Mage::getSingleton('adminhtml/session')->addError(
                Mage::helper('chinaregions')->__('This region no longer exists.'),
            );
            $this->_redirect('*/*/');
            return;
        }

        $this->initAction();
        if ($model->getRegionNodeId()) {
            $this->_title($model->getName())
                ->_addBreadcrumb(
                    Mage::helper('chinaregions')->__('Edit Region'),
                    Mage::helper('chinaregions')->__('Edit Region'),
                );
        } else {
            $this->_title($this->__('New Region'))
                ->_addBreadcrumb(
                    Mage::helper('chinaregions')->__('New Region'),
                    Mage::helper('chinaregions')->__('New Region'),
                );
        }

        $this->_addContent($this->getLayout()->createBlock('chinaregions/adminhtml_region_edit'));
        $this->renderLayout();
    }

    #[Maho\Config\Route('/admin/china_regions_region/save', methods: ['POST'])]
    public function saveAction(): void
    {
        $data = $this->getRequest()->getPost();
        $model = $this->_initRegion();

        try {
            if (empty($data)) {
                Mage::throwException(Mage::helper('adminhtml')->__('Unable to complete this request.'));
            }
            if ($model === false) {
                Mage::throwException(Mage::helper('chinaregions')->__('This region no longer exists.'));
            }

            $model->setLevel((int) ($data['level'] ?? 0))
                ->setParentId(isset($data['parent_id']) && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null)
                ->setAdcode(trim((string) ($data['adcode'] ?? '')))
                ->setName(trim((string) ($data['name'] ?? '')))
                ->setShortName(trim((string) ($data['short_name'] ?? '')) ?: null)
                ->setStatus((int) ($data['status'] ?? 0) === 1)
                ->setSortOrder((int) ($data['sort_order'] ?? 0));

            Mage::getService('chinaregions/region')->save($model);

            Mage::getSingleton('adminhtml/session')->addSuccess(
                Mage::helper('chinaregions')->__('The region has been saved.'),
            );
            Mage::getSingleton('adminhtml/session')->setFormData(false);

            if ($this->getRequest()->getParam('back')) {
                $this->_redirect('*/*/edit', ['id' => $model->getRegionNodeId()]);
                return;
            }
            $this->_redirect('*/*/');
            return;
        } catch (Mage_Core_Exception $e) {
            foreach (explode("\n", $e->getMessage()) as $message) {
                Mage::getSingleton('adminhtml/session')->addError($message);
            }
        } catch (Throwable $e) {
            Mage::getSingleton('adminhtml/session')->addError(
                Mage::helper('adminhtml')->__('Internal Error'),
            );
            Mage::logException($e);
        }

        Mage::getSingleton('adminhtml/session')->setFormData($data);
        if ($model !== false && $model->getRegionNodeId()) {
            $this->_redirect('*/*/edit', ['id' => $model->getRegionNodeId()]);
        } else {
            $this->_redirect('*/*/new');
        }
    }

    #[Maho\Config\Route('/admin/china_regions_region/delete')]
    public function deleteAction(): void
    {
        $model = $this->_initRegion();

        try {
            if ($model === false || !$model->getRegionNodeId()) {
                Mage::throwException(Mage::helper('chinaregions')->__('This region no longer exists.'));
            }
            Mage::getService('chinaregions/region')->delete($model);
            Mage::getSingleton('adminhtml/session')->addSuccess(
                Mage::helper('chinaregions')->__('The region has been deleted.'),
            );
        } catch (Mage_Core_Exception $e) {
            Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
        } catch (Throwable $e) {
            Mage::getSingleton('adminhtml/session')->addError(
                Mage::helper('adminhtml')->__('Internal Error'),
            );
            Mage::logException($e);
        }

        $this->_redirect('*/*/');
    }

    #[Maho\Config\Route('/admin/china_regions_region/massDelete', methods: ['POST'])]
    public function massDeleteAction(): void
    {
        $ids = $this->getRequest()->getPost('region_ids');
        if (!is_array($ids)) {
            Mage::getSingleton('adminhtml/session')->addError(
                Mage::helper('chinaregions')->__('Please select region(s).'),
            );
            $this->_redirect('*/*/');
            return;
        }

        $deleted = 0;
        $skipped = 0;
        foreach ($ids as $id) {
            try {
                $region = Mage::getService('chinaregions/region')->getById((int) $id);
                Mage::getService('chinaregions/region')->delete($region);
                $deleted++;
            } catch (Mage_Core_Exception) {
                $skipped++;
            }
        }

        if ($deleted > 0) {
            Mage::getSingleton('adminhtml/session')->addSuccess(
                Mage::helper('chinaregions')->__('Total of %d region(s) were deleted.', $deleted),
            );
        }
        if ($skipped > 0) {
            Mage::getSingleton('adminhtml/session')->addWarning(
                Mage::helper('chinaregions')->__('%d region(s) were skipped because they have children.', $skipped),
            );
        }

        $this->_redirect('*/*/');
    }

    #[Maho\Config\Route('/admin/china_regions_region/import')]
    public function importAction(): void
    {
        if ($this->getRequest()->isPost()) {
            $this->importPost();
            return;
        }

        $this->_title($this->__('System'))
            ->_title($this->__('Manage Directory'))
            ->_title($this->__('Import China Administrative Regions'));

        $this->initAction()
            ->_addBreadcrumb(
                Mage::helper('chinaregions')->__('Import Regions'),
                Mage::helper('chinaregions')->__('Import Regions'),
            );
        $this->_addContent($this->getLayout()->createBlock('chinaregions/adminhtml_region_import'));
        $this->renderLayout();
    }

    private function importPost(): void
    {
        $data = trim((string) $this->getRequest()->getPost('import_data'));
        if ($data === '') {
            Mage::getSingleton('adminhtml/session')->addError(
                Mage::helper('chinaregions')->__('Paste JSON or CSV data first.'),
            );
            $this->_redirect('*/*/import');
            return;
        }

        $dryRun = (bool) $this->getRequest()->getPost('dry_run');
        $update = (bool) $this->getRequest()->getPost('update_existing');
        $isJson = str_starts_with($data, '[') || str_starts_with($data, '{');
        $file = tempnam(sys_get_temp_dir(), 'cn_regions_');
        if ($file === false) {
            Mage::getSingleton('adminhtml/session')->addError(
                Mage::helper('chinaregions')->__('The temporary file cannot be created.'),
            );
            $this->_redirect('*/*/import');
            return;
        }
        $path = $file . ($isJson ? '.json' : '.csv');

        try {
            file_put_contents($path, $data);
            $result = Mage::getService('chinaregions/region')->importFile($path, $dryRun, $update);

            $message = Mage::helper('chinaregions')->__(
                'Created: %1$d, updated: %2$d, skipped: %3$d.',
                $result['created'],
                $result['updated'],
                $result['skipped'],
            );
            if ($dryRun) {
                $message = Mage::helper('chinaregions')->__('Dry run. ') . $message;
            }
            Mage::getSingleton('adminhtml/session')->addSuccess($message);

            foreach (array_slice($result['errors'], 0, 20) as $error) {
                Mage::getSingleton('adminhtml/session')->addError(
                    $error['adcode'] . ': ' . $error['message'],
                );
            }
            if (count($result['errors']) > 20) {
                Mage::getSingleton('adminhtml/session')->addError(
                    Mage::helper('chinaregions')->__('More errors were omitted. Use the CLI for the full report.'),
                );
            }
        } catch (Throwable $e) {
            Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
            Mage::logException($e);
        } finally {
            @unlink($path);
            if ($file !== $path) {
                @unlink($file);
            }
        }

        $this->_redirect('*/*/import');
    }
}
