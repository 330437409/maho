<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift Wrapping Controller
 */
class Enterprise_GiftWrapping_Adminhtml_GiftwrappingController extends Mage_Adminhtml_Controller_Action
{
    /**
     * Init active menu
     */
    protected function _initAction(): static
    {
        $helper = $this->_getGiftWrappingHelper();
        $this->loadLayout()
            ->_setActiveMenu('sales/giftwrapping');

        $this->_title($helper->__('Sales'))
            ->_title($helper->__('Manage Gift Wrapping'));
        return $this;
    }

    /**
     * Init model
     */
    protected function _initModel(string $requestParam = 'id'): Enterprise_GiftWrapping_Model_Wrapping
    {
        $model = Mage::registry('current_giftwrapping_model');
        if ($model instanceof Enterprise_GiftWrapping_Model_Wrapping) {
            return $model;
        }
        $model = Mage::getModel('enterprise_giftwrapping/wrapping');
        if (!$model instanceof Enterprise_GiftWrapping_Model_Wrapping) {
            throw new Mage_Core_Exception('Gift wrapping model is unavailable.');
        }
        $request = $this->getRequest();
        $storeParam = $request ? $request->getParam('store', 0) : 0;
        $model->setStoreId(is_int($storeParam) || is_string($storeParam) ? $storeParam : 0);

        $wrappingId = $request ? $request->getParam($requestParam) : null;
        if ($wrappingId) {
            $model->load($wrappingId);
            if (!$model->getId()) {
                Mage::throwException($this->_getGiftWrappingHelper()->__('Wrong gift wrapping requested.'));
            }
        }
        Mage::register('current_giftwrapping_model', $model);

        return $model;
    }

    /**
     * List of gift wrappings
     */
    #[Maho\Config\Route('/admin/giftwrapping/index')]
    public function indexAction(): void
    {
        $this->_initAction()->renderLayout();
    }

    /**
     * Create new gift wrapping
     */
    #[Maho\Config\Route('/admin/giftwrapping/new')]
    public function newAction(): void
    {
        $this->_initModel();
        $this->_initAction();
        $this->_title($this->_getGiftWrappingHelper()->__('New Gift Wrapping'));
        $this->renderLayout();
    }

    /**
     * Edit gift wrapping
     */
    #[Maho\Config\Route('/admin/giftwrapping/edit')]
    public function editAction(): void
    {
        $model = $this->_initModel();
        $this->_initAction();
        $session = Mage::getSingleton('adminhtml/session');
        if ($session instanceof Mage_Adminhtml_Model_Session) {
            $formData = $session->getFormData();
            if (is_array($formData)) {
                $model->addData($formData);
            }
        }
        $this->_title($this->_getGiftWrappingHelper()->__('Edit Gift Wrapping "%s"', (string) $model->getDesign()));
        $this->renderLayout();
    }

    /**
     * Save gift wrapping
     */
    #[Maho\Config\Route('/admin/giftwrapping/save')]
    public function saveAction(): void
    {
        $request = $this->getRequest();
        if (!$request) {
            return;
        }
        $helper = $this->_getGiftWrappingHelper();
        $wrappingRawData = $this->_prepareGiftWrappingRawData($request->getPost('wrapping'));
        if ($wrappingRawData) {
            $modelId = null;
            try {
                $model = $this->_initModel();
                $modelId = $model->getId();
                $model->addData($wrappingRawData);

                $data = new Maho\DataObject($wrappingRawData);
                if ($data->getData('image_name/delete')) {
                    $model->setImage('');
                    // Delete temporary image if exists
                    $model->unsTmpImage();
                } else {
                    try {
                        $model->attachUploadedImage('image_name');
                    } catch (Exception) {
                        Mage::throwException($helper->__('Image has not been uploaded.'));
                    }
                }

                $model->save();
                Mage::getSingleton('adminhtml/session')->addSuccess(
                    $helper->__('The gift wrapping has been saved.'),
                );

                $redirectBack = $request->getParam('back', false);
                if ($redirectBack) {
                    $this->_redirect('*/*/edit', ['id' => $model->getId(), 'store' => $model->getStoreId()]);
                    return;
                }
            } catch (Mage_Core_Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
                $this->_redirect('*/*/edit', ['id' => $modelId]);
                return;
            } catch (Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError(
                    $helper->__('Failed to save gift wrapping.'),
                );
                Mage::logException($e);
            }
        }
        $this->_redirect('*/*/');
    }

    /**
     * Upload temporary gift wrapping image
     */
    #[Maho\Config\Route('/admin/giftwrapping/upload')]
    public function uploadAction(): void
    {
        $request = $this->getRequest();
        $helper = $this->_getGiftWrappingHelper();
        $wrappingRawData = $this->_prepareGiftWrappingRawData(
            $request ? $request->getPost('wrapping') : [],
        );
        $model = null;
        $modelId = null;
        if ($wrappingRawData) {
            try {
                $model = $this->_initModel();
                $modelId = $model->getId();
                $model->addData($wrappingRawData);
                try {
                    $model->attachUploadedImage('image_name', true);
                } catch (Exception) {
                    Mage::throwException($helper->__('Image was not uploaded.'));
                }
            } catch (Mage_Core_Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
                $session = Mage::getSingleton('adminhtml/session');
                if ($session instanceof Mage_Adminhtml_Model_Session) {
                    $session->setFormData($wrappingRawData);
                }
                $this->_redirect('*/*/edit', ['id' => $modelId]);
                return;
            } catch (Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError(
                    $helper->__('Failed to save gift wrapping.'),
                );
                Mage::logException($e);
            }
        }

        if ($model instanceof Enterprise_GiftWrapping_Model_Wrapping && $model->getId()) {
            $this->_forward('edit');
        } else {
            $this->_forward('new');
        }
    }

    /**
     * Change gift wrapping(s) status action
     */
    #[Maho\Config\Route('/admin/giftwrapping/changeStatus')]
    public function changeStatusAction(): void
    {
        $request = $this->getRequest();
        $wrappingIds = $request ? (array) $request->getParam('wrapping_ids') : [];
        $status = $request ? (int) (bool) $request->getParam('status') : 0;
        $helper = $this->_getGiftWrappingHelper();
        try {
            $model = Mage::getModel('enterprise_giftwrapping/wrapping');
            if (!$model instanceof Enterprise_GiftWrapping_Model_Wrapping) {
                throw new Mage_Core_Exception('Gift wrapping model is unavailable.');
            }
            $wrappingCollection = $model->getCollection();
            if ($wrappingCollection instanceof Enterprise_GiftWrapping_Model_Resource_Wrapping_Collection) {
                $wrappingCollection->addFieldToFilter('wrapping_id', ['in' => $wrappingIds]);
                foreach ($wrappingCollection as $wrapping) {
                    $wrapping->setStatus($status);
                }
                $wrappingCollection->save();
            }
            $this->_getSession()->addSuccess(
                $helper->__('Total of %d record(s) have been updated.', count($wrappingIds)),
            );
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $this->_getSession()->addException(
                $e,
                $helper->__('An error occurred while updating the wrapping(s) status.'),
            );
        }

        $this->_redirect('*/*/index');
    }

    /**
     * Delete specified gift wrapping(s)
     * This action can be performed on 'Manage Gift Wrappings' page
     */
    #[Maho\Config\Route('/admin/giftwrapping/massDelete')]
    public function massDeleteAction(): void
    {
        $request = $this->getRequest();
        $wrappingIds = $request ? $request->getParam('wrapping_ids') : null;
        $helper = $this->_getGiftWrappingHelper();
        if (!is_array($wrappingIds)) {
            $this->_getSession()->addError($helper->__('Please select items.'));
        } else {
            $wrappingIds = array_values(array_filter(
                array_map(intval(...), $wrappingIds),
                static fn(int $id): bool => $id > 0,
            ));
            try {
                $model = Mage::getModel('enterprise_giftwrapping/wrapping');
                if ($model instanceof Enterprise_GiftWrapping_Model_Wrapping) {
                    $wrappingCollection = $model->getCollection();
                    if ($wrappingCollection instanceof Enterprise_GiftWrapping_Model_Resource_Wrapping_Collection) {
                        $wrappingCollection->addFieldToFilter('wrapping_id', ['in' => $wrappingIds]);
                        foreach ($wrappingCollection as $wrapping) {
                            $wrapping->delete();
                        }
                    }
                }
                $this->_getSession()->addSuccess(
                    $helper->__('Total of %d record(s) have been deleted.', count($wrappingIds)),
                );
            } catch (Exception $e) {
                $this->_getSession()->addError($e->getMessage());
            }
        }

        $this->_redirect('*/*/index');
    }

    /**
     * Delete current gift wrapping
     * This action can be performed on 'Edit Gift Wrapping' page
     */
    #[Maho\Config\Route('/admin/giftwrapping/delete')]
    public function deleteAction(): void
    {
        $request = $this->getRequest();
        $wrapping = Mage::getModel('enterprise_giftwrapping/wrapping');
        $helper = $this->_getGiftWrappingHelper();
        if ($wrapping instanceof Enterprise_GiftWrapping_Model_Wrapping) {
            $wrapping->load($request ? $request->getParam('id', false) : false);
            if ($wrapping->getId()) {
                try {
                    $wrapping->delete();
                    $this->_getSession()->addSuccess(
                        $helper->__('The gift wrapping has been deleted.'),
                    );
                } catch (Exception $e) {
                    $this->_getSession()->addError($e->getMessage());
                    $this->_redirect('*/*/edit', ['_current' => true]);
                    return;
                }
            }
        }
        $this->_redirect('*/*/');
    }

    /**
     * Check admin permissions for this controller
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        $session = Mage::getSingleton('admin/session');
        return $session instanceof Mage_Admin_Model_Session
            && (bool) $session->isAllowed('sales/enterprise_giftwrapping');
    }

    /**
     * Prepare Gift Wrapping Raw data
     *
     * @return array<string, mixed>
     */
    protected function _prepareGiftWrappingRawData(mixed $wrappingRawData): array
    {
        if (!is_array($wrappingRawData)) {
            return [];
        }
        if (isset($wrappingRawData['tmp_image']) && is_string($wrappingRawData['tmp_image'])) {
            $wrappingRawData['tmp_image'] = basename($wrappingRawData['tmp_image']);
        }
        if (isset($wrappingRawData['image_name']) && is_array($wrappingRawData['image_name'])
            && isset($wrappingRawData['image_name']['value'])
            && is_string($wrappingRawData['image_name']['value'])
        ) {
            $wrappingRawData['image_name']['value'] = basename($wrappingRawData['image_name']['value']);
        }
        return $wrappingRawData;
    }

    /**
     * Ajax action for GiftWrapping content in backend order creation
     *
     * @deprecated since 1.12.0.0
     */
    #[Maho\Config\Route('/admin/giftwrapping/orderOptions')]
    public function orderOptionsAction(): void
    {
        $this->loadLayout();
        $this->renderLayout();
    }

    protected function _getGiftWrappingHelper(): Enterprise_GiftWrapping_Helper_Data
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        if (!$helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            throw new Mage_Core_Exception('Gift wrapping helper is unavailable.');
        }
        return $helper;
    }
}
