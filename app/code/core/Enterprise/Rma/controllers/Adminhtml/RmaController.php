<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA admin controller
 */
class Enterprise_Rma_Adminhtml_RmaController extends Mage_Adminhtml_Controller_Action
{
    /**
     * Init active menu and set breadcrumb
     */
    protected function _initAction(): static
    {
        $this->loadLayout()
            ->_setActiveMenu('sales/rma');

        $this->_title($this->__('Sales'))->_title($this->__('Manage RMA'));
        return $this;
    }

    /**
     * Initialize model
     */
    protected function _initModel(string $requestParam = 'id'): Enterprise_Rma_Model_Rma
    {
        $model = Mage::getModel('enterprise_rma/rma');
        if (!$model instanceof Enterprise_Rma_Model_Rma) {
            throw new Mage_Core_Exception('Invalid RMA model.');
        }
        $model->setStoreId((int) $this->getRequest()->getParam('store', 0));

        $rmaId = $this->getRequest()->getParam($requestParam);
        if ($rmaId) {
            $model->load($rmaId);
            if (!$model->getId()) {
                Mage::throwException($this->__('Wrong RMA requested.'));
            }
            Mage::register('current_rma', $model);
            $orderId = $model->getOrderId();
        } else {
            $orderId = $this->getRequest()->getParam('order_id');
        }

        if ($orderId) {
            $order = Mage::getModel('sales/order');
            if (!$order instanceof Mage_Sales_Model_Order) {
                throw new Mage_Core_Exception('Invalid order model.');
            }
            $order->load($orderId);
            if (!$order->getId()) {
                Mage::throwException($this->__('Wrong RMA order id.'));
            }
            Mage::register('current_order', $order);
        }

        return $model;
    }

    /**
     * Initialize create model
     */
    protected function _initCreateModel(): Enterprise_Rma_Model_Rma_Create
    {
        $model = Mage::getModel('enterprise_rma/rma_create');
        if (!$model instanceof Enterprise_Rma_Model_Rma_Create) {
            throw new Mage_Core_Exception('Invalid RMA create model.');
        }
        $orderId = (int) $this->getRequest()->getParam('order_id');
        $model->setData('order_id', $orderId);
        if ($orderId) {
            $order = Mage::getModel('sales/order');
            if ($order instanceof Mage_Sales_Model_Order) {
                $order->load($orderId);
                $model->setData('customer_id', $order->getCustomerId());
                $model->setData('store_id', $order->getStoreId());
            }
        }

        Mage::register('rma_create_model', $model);

        return $model;
    }

    /**
     * Default action
     */
    #[Maho\Config\Route('/admin/rma/index')]
    public function indexAction(): void
    {
        $this->_initAction()->renderLayout();
    }

    /**
     * Create new RMA
     */
    #[Maho\Config\Route('/admin/rma/new')]
    public function newAction(): void
    {
        $orderId = $this->getRequest()->getParam('order_id');
        if (!$orderId) {
            $customerId = $this->getRequest()->getParam('customer_id');
            $this->_redirect('*/*/chooseorder', ['customer_id' => $customerId]);
            return;
        }
        try {
            $this->_initCreateModel();
            $this->_initModel();

            if (!Mage::helper('enterprise_rma')->canCreateRmaByAdmin($orderId)) {
                Mage::getSingleton('adminhtml/session')->addError(
                    Mage::helper('enterprise_rma')->__('There are no applicable items for return in this order'),
                );
            }
        } catch (Mage_Core_Exception $e) {
            Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
            $this->_redirect('*/*/');
            return;
        }

        $this->_initAction();
        $this->_title($this->__('Create New RMA'));
        $this->renderLayout();
    }

    /**
     * Choose Order action during new RMA creation
     */
    #[Maho\Config\Route('/admin/rma/chooseorder')]
    public function chooseorderAction(): void
    {
        $this->_initCreateModel();

        $this->_initAction()
            ->_title($this->__('Create New RMA'))
            ->renderLayout();
    }

    /**
     * Edit RMA
     */
    #[Maho\Config\Route('/admin/rma/edit')]
    public function editAction(): void
    {
        try {
            $model = $this->_initModel();
            if (!$model->getId()) {
                Mage::throwException($this->__('Wrong RMA requested.'));
            }
        } catch (Mage_Core_Exception $e) {
            Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
            $this->_redirect('*/*/');
            return;
        }
        $this->_initAction();
        $this->_title(sprintf('#%s', $model->getIncrementId()));
        $this->renderLayout();
    }

    /**
     * Save New RMA
     */
    #[Maho\Config\Route('/admin/rma/saveNew')]
    public function saveNewAction(): void
    {
        $data = $this->getRequest()->getPost();

        if (is_array($data) && $data) {
            if ($this->getRequest()->getParam('back', false)) {
                $this->_redirect('*/*/');
                return;
            }
            $orderId = (int) $this->getRequest()->getParam('order_id');
            try {
                $model = $this->_initModel();
                $order = Mage::registry('current_order');
                if (!$order instanceof Mage_Sales_Model_Order) {
                    Mage::throwException($this->__('Wrong RMA order id.'));
                }
                $now = (string) Mage::app()->getLocale()->formatDateForDb('now');
                $rmaData = [
                    'status'                => Enterprise_Rma_Model_Rma_Source_Status::STATE_PENDING,
                    'date_requested'        => $now,
                    'order_id'              => $order->getId(),
                    'order_increment_id'    => $order->getIncrementId(),
                    'store_id'              => $order->getStoreId(),
                    'customer_id'           => $order->getCustomerId(),
                    'order_date'            => $order->getCreatedAt(),
                    'customer_name'         => $order->getCustomerName(),
                    'customer_custom_email' => $data['contact_email'] ?? '',
                ];
                $model->setData($rmaData);
                $result = $model->saveRmaData($data);

                if ($result && $result->getId()) {
                    $comment = $data['comment'] ?? null;
                    if (is_array($comment) && isset($comment['comment']) && !empty($comment['comment'])) {
                        $visible = isset($comment['is_visible_on_front']);
                        $history = Mage::getModel('enterprise_rma/rma_status_history');
                        if ($history instanceof Enterprise_Rma_Model_Rma_Status_History) {
                            $history->setRmaEntityId($result->getId())
                                ->setComment($comment['comment'])
                                ->setIsVisibleOnFront($visible)
                                ->setStatus($result->getStatus())
                                ->setCreatedAt($now)
                                ->setIsAdmin(1)
                                ->save();
                        }
                    }
                    if (isset($data['rma_confirmation']) && !empty($data['rma_confirmation'])) {
                        $model->sendNewRmaEmail();
                    }
                    Mage::getSingleton('adminhtml/session')->addSuccess(
                        $this->__('The RMA request has been submitted.'),
                    );
                } else {
                    Mage::throwException($this->__('Failed to save RMA.'));
                }
            } catch (Mage_Core_Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
                $errorKeys = Mage::getSingleton('core/session')->getRmaErrorKeys();
                $controllerParams = ['order_id' => $orderId];
                if (is_array($errorKeys) && isset($errorKeys['tabs']) && ($errorKeys['tabs'] == 'items_section')) {
                    $controllerParams['active_tab'] = 'items_section';
                }
                $this->_redirect('*/*/new', $controllerParams);
                return;
            } catch (Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($this->__('Failed to save RMA.'));
                Mage::logException($e);
            }
        }
        $this->_redirect('*/*/');
    }

    /**
     * Save RMA
     */
    #[Maho\Config\Route('/admin/rma/save')]
    public function saveAction(): void
    {
        $data = $this->getRequest()->getPost();
        if (is_array($data) && $data) {
            $rmaId = $this->getRequest()->getParam('rma_id');
            if (!$rmaId) {
                $this->saveNewAction();
                return;
            }
            try {
                $model = $this->_initModel('rma_id');
                $statuses = [];
                if (!isset($data['items']) || !is_array($data['items'])) {
                    Mage::throwException($this->__('Wrong RMA items requested.'));
                }
                $items = $data['items'];
                foreach ($items as $key => $value) {
                    if (!is_array($value)) {
                        continue;
                    }
                    $value['entity_id'] = !str_contains((string) $key, '_') ? $key : false;
                    if (isset($value['status']) && is_scalar($value['status'])) {
                        $statuses[] = (string) $value['status'];
                    }
                    if (!(isset($value['qty_authorized'])
                        || isset($value['qty_returned'])
                        || isset($value['qty_approved']))
                    ) {
                        unset($items[$key]);
                        continue;
                    }
                    $items[$key] = $value;
                }
                $data['items'] = $items;

                /* Merge RMA Items status with POST data */
                $rmaItems = Mage::getResourceModel('enterprise_rma/item_collection');
                if ($rmaItems instanceof Enterprise_Rma_Model_Resource_Item_Collection) {
                    $rmaItems->addAttributeToFilter('rma_entity_id', $rmaId);
                    foreach ($rmaItems as $rmaItem) {
                        if ($rmaItem instanceof Enterprise_Rma_Model_Item
                            && !isset($data['items'][$rmaItem->getId()])
                        ) {
                            $statuses[] = (string) $rmaItem->getStatus();
                        }
                    }
                }

                $this->getRequest()->setPost($data);
                $statusModel = Mage::getModel('enterprise_rma/rma_source_status');
                if (!$statusModel instanceof Enterprise_Rma_Model_Rma_Source_Status) {
                    Mage::throwException($this->__('Wrong RMA item status.'));
                }
                $model->setStatus($statusModel->getStatusByItems($statuses));
                $model->setIsUpdate(1);
                $result = $model->saveRmaData($data);
                if ($result && $result->getId()) {
                    $model->sendAuthorizeEmail();
                    Mage::getSingleton('adminhtml/session')->addSuccess($this->__('The RMA request has been saved.'));
                } else {
                    Mage::throwException($this->__('Failed to save RMA.'));
                }

                if ($this->getRequest()->getParam('back', false)) {
                    $this->_redirect('*/*/edit', ['id' => $model->getId(), 'store' => $model->getStoreId()]);
                    return;
                }
            } catch (Mage_Core_Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($e->getMessage());

                $errorKeys = Mage::getSingleton('core/session')->getRmaErrorKeys();
                $controllerParams = ['id' => (int) $rmaId];
                if (is_array($errorKeys) && isset($errorKeys['tabs']) && ($errorKeys['tabs'] == 'items_section')) {
                    $controllerParams['active_tab'] = 'items_section';
                }
                $this->_redirect('*/*/edit', $controllerParams);
                return;
            } catch (Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($this->__('Failed to save RMA.'));
                Mage::logException($e);
            }
        }
        $this->_redirect('*/*/');
    }

    /**
     * Delete rma
     */
    #[Maho\Config\Route('/admin/rma/delete')]
    public function deleteAction(): void
    {
        $this->_redirect('*/*/');
    }

    /**
     * Close action for rma
     */
    #[Maho\Config\Route('/admin/rma/close')]
    public function closeAction(): void
    {
        $entityId = $this->getRequest()->getParam('entity_id');
        if ($entityId) {
            $entityId = (int) $entityId;
            $entityIds = [$entityId];
            $returnRma = $entityId;
        } else {
            $posted = $this->getRequest()->getPost('entity_ids', []);
            $entityIds = is_array($posted) ? $posted : [];
            $returnRma = null;
        }
        $countCloseRma = 0;
        $countNonCloseRma = 0;
        foreach ($entityIds as $id) {
            $rma = Mage::getModel('enterprise_rma/rma');
            if (!$rma instanceof Enterprise_Rma_Model_Rma) {
                continue;
            }
            $rma->load((int) $id);
            if ($rma->getId() && $rma->canClose()) {
                $rma->close()->save();
                $countCloseRma++;
            } else {
                $countNonCloseRma++;
            }
        }
        if ($countNonCloseRma) {
            if ($countCloseRma) {
                $this->_getSession()->addError($this->__('%s RMA(s) cannot be closed', $countNonCloseRma));
            } else {
                $this->_getSession()->addError($this->__('The RMA request(s) cannot be closed'));
            }
        }
        if ($countCloseRma) {
            $this->_getSession()->addSuccess($this->__('%s RMA (s) have been closed.', $countCloseRma));
        }

        if ($returnRma) {
            $this->_redirect('*/*/edit', ['id' => $returnRma]);
        } else {
            $this->_redirect('*/*/');
        }
    }

    /**
     * Add RMA comment action
     */
    #[Maho\Config\Route('/admin/rma/addComment')]
    public function addCommentAction(): void
    {
        try {
            $this->_initModel();

            $data = $this->getRequest()->getPost('comment');
            if (!is_array($data)) {
                Mage::throwException(Mage::helper('enterprise_rma')->__('Enter valid message.'));
            }
            $notify = $data['is_customer_notified'] ?? false;
            $visible = $data['is_visible_on_front'] ?? false;

            $rma = Mage::registry('current_rma');
            if (!$rma instanceof Enterprise_Rma_Model_Rma) {
                Mage::throwException(Mage::helper('enterprise_rma')->__('Invalid RMA.'));
            }

            $comment = isset($data['comment']) && is_scalar($data['comment'])
                ? trim((string) $data['comment'])
                : '';
            if (!$comment) {
                Mage::throwException(Mage::helper('enterprise_rma')->__('Enter valid message.'));
            }

            $history = Mage::getModel('enterprise_rma/rma_status_history');
            if (!$history instanceof Enterprise_Rma_Model_Rma_Status_History) {
                Mage::throwException(Mage::helper('enterprise_rma')->__('Invalid RMA history model.'));
            }
            $history->setRmaEntityId((int) $rma->getId())
                ->setComment($comment)
                ->setIsVisibleOnFront($visible)
                ->setIsCustomerNotified($notify)
                ->setStatus($rma->getStatus())
                ->setCreatedAt((string) Mage::app()->getLocale()->formatDateForDb('now'))
                ->setIsAdmin(1)
                ->save();

            if ($notify) {
                $history->setData('rma', $rma);
                $history->setData('store_id', $rma->getStoreId());
                $history->sendCommentEmail();
            }

            $this->loadLayout();
            $block = $this->getLayout()->getBlock('comments_history');
            $response = $block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '';
        } catch (Mage_Core_Exception $e) {
            $response = [
                'error'   => true,
                'message' => $e->getMessage(),
            ];
        } catch (Exception) {
            $response = [
                'error'   => true,
                'message' => $this->__('Cannot add RMA history.'),
            ];
        }
        if (is_array($response)) {
            $response = Mage::helper('core')->jsonEncode($response);
        }
        $this->getResponse()->setBody($response);
    }

    /**
     * Generate RMA grid for ajax request from customer page
     */
    #[Maho\Config\Route('/admin/rma/rmaCustomer')]
    public function rmaCustomerAction(): void
    {
        $customerId = (int) $this->getRequest()->getParam('id');
        if ($customerId) {
            $block = $this->getLayout()->createBlock('enterprise_rma/adminhtml_customer_edit_tab_rma');
            if ($block instanceof Enterprise_Rma_Block_Adminhtml_Customer_Edit_Tab_Rma) {
                $block->setData('customer_id', $customerId);
                $this->getResponse()->setBody($block->toHtml());
            }
        }
    }

    /**
     * Generate RMA grid for ajax request from order page
     */
    #[Maho\Config\Route('/admin/rma/rmaOrder')]
    public function rmaOrderAction(): void
    {
        $orderId = (int) $this->getRequest()->getParam('order_id');
        $block = $this->getLayout()->createBlock('enterprise_rma/adminhtml_order_view_tab_rma');
        if ($block instanceof Enterprise_Rma_Block_Adminhtml_Order_View_Tab_Rma) {
            $block->setData('order_id', $orderId);
            $this->getResponse()->setBody($block->toHtml());
        }
    }

    /**
     * Generate RMA items grid for ajax request from selecting product grid during RMA creation
     */
    #[Maho\Config\Route('/admin/rma/addProductGrid')]
    public function addProductGridAction(): void
    {
        try {
            $this->_initModel();
            $order = Mage::registry('current_order');
            if (!$order instanceof Mage_Sales_Model_Order) {
                Mage::throwException(Mage::helper('enterprise_rma')->__('Invalid order.'));
            }
            $this->loadLayout();
            $block = $this->getLayout()->getBlock('add_product_grid');
            $response = $block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '';
        } catch (Mage_Core_Exception $e) {
            $response = [
                'error'   => true,
                'message' => $e->getMessage(),
            ];
        } catch (Exception) {
            $response = [
                'error'   => true,
                'message' => $this->__('Cannot get product list.'),
            ];
        }
        if (is_array($response)) {
            $response = Mage::helper('core')->jsonEncode($response);
        }
        $this->getResponse()->setBody($response);
    }

    /**
     * Generate PDF form of RMA
     */
    #[Maho\Config\Route('/admin/rma/print')]
    public function printAction(): void
    {
        $rmaId = (int) $this->getRequest()->getParam('rma_id');
        if ($rmaId) {
            $rma = Mage::getModel('enterprise_rma/rma');
            if ($rma instanceof Enterprise_Rma_Model_Rma) {
                $rma->load($rmaId);
                if ($rma->getId()) {
                    $pdfModel = Mage::getModel('enterprise_rma/pdf_rma');
                    if (!$pdfModel instanceof Enterprise_Rma_Model_Pdf_Rma) {
                        $this->norouteAction();
                        return;
                    }
                    $pdf = $pdfModel->getPdf([$rma]);
                    $stamp = preg_replace(
                        '/[^0-9A-Za-z_-]/',
                        '-',
                        (string) Mage::app()->getLocale()->formatDateForDb('now'),
                    );
                    $this->_prepareDownloadResponse('rma' . $stamp . '.pdf', $pdf, 'application/pdf');
                    return;
                }
            }
        }
        $this->_forward('noRoute');
    }

    /**
     * Load user-defined attributes of RMA's item
     */
    #[Maho\Config\Route('/admin/rma/loadAttributes')]
    public function loadAttributesAction(): void
    {
        $itemId = $this->getRequest()->getParam('item_id');

        try {
            $model = $this->_initModel();
            if (!$model->getId()) {
                Mage::throwException($this->__('Wrong RMA requested.'));
            }
            $rmaItem = Mage::getModel('enterprise_rma/item');
            if (!$rmaItem instanceof Enterprise_Rma_Model_Item) {
                Mage::throwException($this->__('Wrong RMA item requested.'));
            }

            if ($itemId) {
                $rmaItem->load($itemId);
                if (!$rmaItem->getId()) {
                    Mage::throwException($this->__('Wrong RMA item requested.'));
                }
                Mage::register('current_rma_item', $rmaItem);
            } else {
                Mage::throwException($this->__('Wrong RMA item requested.'));
            }
        } catch (Mage_Core_Exception $e) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error'   => true,
                'message' => $e->getMessage(),
            ]));
            return;
        } catch (Exception) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error'   => true,
                'message' => $this->__('Cannot display item attributes.'),
            ]));
            return;
        }

        $this->loadLayout();
        $block = $this->getLayout()->getBlock('enterprise_rma_edit_item');
        if ($block instanceof Enterprise_Rma_Block_Adminhtml_Rma_Edit_Item) {
            $block->initForm();
            $form = $block->getForm();
            if ($form) {
                $form->setHtmlIdPrefix('_rma' . $itemId);
            }
            $this->getResponse()->setBody($block->toHtml());
        }
    }

    /**
     * Load user-defined attributes for new RMA's item
     */
    #[Maho\Config\Route('/admin/rma/loadNewAttributes')]
    public function loadNewAttributesAction(): void
    {
        $productId = (int) $this->getRequest()->getParam('product_id');

        $rmaItem = Mage::getModel('enterprise_rma/item');
        if ($rmaItem instanceof Enterprise_Rma_Model_Item) {
            Mage::register('current_rma_item', $rmaItem);
        }

        $this->loadLayout();
        $block = $this->getLayout()->getBlock('enterprise_rma_edit_item');
        if (!$block instanceof Enterprise_Rma_Block_Adminhtml_Rma_Edit_Item) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error'   => true,
                'message' => $this->__('Cannot display item attributes.'),
            ]));
            return;
        }
        $block->setData('product_id', $productId);
        $block->initForm();
        $this->getResponse()->setBody($block->toHtml());
    }

    /**
     * Load new row of RMA's item for Split Line functionality
     */
    #[Maho\Config\Route('/admin/rma/loadSplitLine')]
    public function loadSplitLineAction(): void
    {
        $itemId = $this->getRequest()->getParam('item_id');

        try {
            $model = $this->_initModel();
            if (!$model->getId()) {
                Mage::throwException($this->__('Wrong RMA requested.'));
            }
            $rmaItem = Mage::getModel('enterprise_rma/item');
            if (!$rmaItem instanceof Enterprise_Rma_Model_Item) {
                Mage::throwException($this->__('Wrong RMA item requested.'));
            }

            if ($itemId) {
                $rmaItem->load($itemId);
                if (!$rmaItem->getId()) {
                    Mage::throwException($this->__('Wrong RMA item requested.'));
                }
                Mage::register('current_rma_item', $rmaItem);
            } else {
                Mage::throwException($this->__('Wrong RMA item requested.'));
            }
        } catch (Mage_Core_Exception $e) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error'   => true,
                'message' => $e->getMessage(),
            ]));
            return;
        } catch (Exception) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error'   => true,
                'message' => $this->__('Cannot display item attributes.'),
            ]));
            return;
        }

        $this->loadLayout();
        $block = $this->getLayout()->getBlock('enterprise_rma_edit_items_grid');
        if ($block instanceof Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_Items_Grid) {
            $block->setData('item_filter', $itemId);
            $block->setAllFieldsEditable();
            $this->getResponse()->setBody($block->toHtml());
        }
    }

    /**
     * Check the permission
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed('sales/enterprise_rma');
    }

    /**
     * Shows bundle items on rma create
     */
    #[Maho\Config\Route('/admin/rma/showBundleItems')]
    public function showBundleItemsAction(): void
    {
        $orderId = $this->getRequest()->getParam('order_id');
        $itemId = $this->getRequest()->getParam('item_id');

        try {
            if ($orderId && $itemId) {
                $resource = Mage::getResourceModel('enterprise_rma/item');
                if (!$resource instanceof Enterprise_Rma_Model_Resource_Item) {
                    Mage::throwException($this->__('Cannot display item attributes.'));
                }
                $items = $resource->getOrderItems($orderId, $itemId);
                if (!$items->count()) {
                    Mage::throwException($this->__('No items for bundle product.'));
                }
            } else {
                Mage::throwException($this->__('Wrong order id or item id requested.'));
            }

            Mage::register('current_rma_bundle_item', $items);
        } catch (Mage_Core_Exception $e) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error'   => true,
                'message' => $e->getMessage(),
            ]));
            return;
        } catch (Exception) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error'   => true,
                'message' => $this->__('Cannot display item attributes.'),
            ]));
            return;
        }

        $this->loadLayout();
        $block = $this->getLayout()->getBlock('enterprise_rma_bundle');
        $this->getResponse()->setBody($block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '');
    }

    /**
     * Action for view full sized item attribute image
     */
    #[Maho\Config\Route('/admin/rma/viewfile')]
    public function viewfileAction(): void
    {
        $plain = false;
        $fileParam = $this->getRequest()->getParam('file');
        $imageParam = $this->getRequest()->getParam('image');
        if ($fileParam) {
            $file = Mage::helper('core')->urlDecode((string) $fileParam);
        } elseif ($imageParam) {
            $file = Mage::helper('core')->urlDecode((string) $imageParam);
            $plain = true;
        } else {
            $this->norouteAction();
            return;
        }

        $path = Mage::getBaseDir('media') . DS . 'rma_item';

        $ioFile = new Maho\Io\File();
        $ioFile->open(['path' => $path]);
        $fileName = $ioFile->getCleanPath($path . $file);
        $cleanPath = $ioFile->getCleanPath($path);

        if (!$ioFile->fileExists($fileName)
            || !str_starts_with($fileName, rtrim($cleanPath, DS) . DS)
        ) {
            $this->norouteAction();
            return;
        }

        if ($plain) {
            $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $contentType = match ($extension) {
                'gif' => 'image/gif',
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                default => 'application/octet-stream',
            };

            $ioFile->streamOpen($fileName, 'r');
            $contentLength = (int) $ioFile->streamStat('size');
            $contentModify = (int) $ioFile->streamStat('mtime');

            $this->getResponse()
                ->setHttpResponseCode(200)
                ->setHeader('Pragma', 'public', true)
                ->setHeader('Content-type', $contentType, true)
                ->setHeader('Content-Length', (string) $contentLength)
                ->setHeader('Last-Modified', date('r', $contentModify))
                ->clearBody();
            $this->getResponse()->sendHeaders();

            while (false !== ($buffer = $ioFile->streamRead())) {
                echo $buffer;
            }
        } else {
            $name = pathinfo($fileName, PATHINFO_BASENAME);
            $this->_prepareDownloadResponse($name, [
                'type'  => 'filename',
                'value' => $fileName,
            ]);
        }
    }

    /**
     * Shows available shipping methods
     */
    #[Maho\Config\Route('/admin/rma/showShippingMethods')]
    public function showShippingMethodsAction(): void
    {
        try {
            $model = $this->_initModel();
            if (!$model->getId()) {
                Mage::throwException($this->__('Wrong rma id.'));
            }
        } catch (Mage_Core_Exception $e) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error'   => true,
                'message' => $e->getMessage(),
            ]));
            return;
        } catch (Exception) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error'   => true,
                'message' => $this->__('Cannot display available shipping methods.'),
            ]));
            return;
        }

        $this->loadLayout();
        $block = $this->getLayout()->getBlock('enterprise_rma_shipping_available');
        $this->getResponse()->setBody($block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '');
    }

    /**
     * Shows available shipping methods
     */
    #[Maho\Config\Route('/admin/rma/psl')]
    public function pslAction(): void
    {
        $data = $this->getRequest()->getParam('data');

        try {
            $model = $this->_initModel();
            if (!$model->getId()) {
                Mage::throwException($this->__('Wrong rma id.'));
            }
        } catch (Mage_Core_Exception $e) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error'   => true,
                'message' => $e->getMessage(),
            ]));
            return;
        } catch (Exception) {
            $this->getResponse()->setBody(Mage::helper('core')->jsonEncode([
                'error'   => true,
                'message' => $this->__('Cannot display available shipping methods.'),
            ]));
            return;
        }

        if ($data) {
            $this->getResponse()->setBody($this->_getConfigDataJson($model));
            return;
        }

        $this->loadLayout();
        $block = $this->getLayout()->getBlock('enterprise_rma_shipment_packaging');
        $this->getResponse()->setBody($block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '');
    }

    /**
     * Configuration for popup window for packaging
     */
    protected function _getConfigDataJson(Enterprise_Rma_Model_Rma $model): string
    {
        $urlParams = [];
        $itemsQty = [];
        $itemsPrice = [];
        $itemsName = [];
        $itemsWeight = [];
        $itemsProductId = [];
        $itemsOrderItemId = [];

        $urlParams['id'] = $model->getId();
        $items = $model->getShippingMethods(true);
        if (!is_array($items)) {
            $items = [];
        }

        $createLabelUrl = $this->getUrl('*/*/saveShipping', $urlParams);
        $itemsGridUrl = $this->getUrl('*/*/getShippingItemsGrid', $urlParams);
        $thisPage = $this->getUrl('*/*/edit', $urlParams);

        $code = (string) $this->getRequest()->getParam('method');
        $carrier = Mage::helper('enterprise_rma')->getCarrier($code, $model->getStoreId());
        $getCustomizableContainers = $carrier !== false && $carrier ? $carrier->getCustomizableContainerTypes() : [];
        $packagingBlock = $this->getLayout()->createBlock(
            'enterprise_rma/adminhtml_rma_edit_tab_general_shipping_packaging',
        );
        $girthEnabled = $packagingBlock instanceof Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Shipping_Packaging
            && $packagingBlock->isGirthEnabled();

        foreach ($items as $item) {
            if (!$item instanceof Mage_Sales_Model_Quote_Item) {
                continue;
            }
            $itemId = (int) $item->getItemId();
            $itemsQty[$itemId] = $item->getQty();
            $itemsPrice[$itemId] = $item->getPrice();
            $itemsName[$itemId] = $item->getName();
            $itemsWeight[$itemId] = $item->getWeight();
            $itemsProductId[$itemId] = $item->getProductId();
            $itemsOrderItemId[$itemId] = $item->getItemId();
        }

        $shippingInformation = '';
        $infoBlock = $this->getLayout()->createBlock(
            'enterprise_rma/adminhtml_rma_edit_tab_general_shipping_information',
        );
        if ($infoBlock instanceof Mage_Core_Block_Abstract) {
            $infoBlock->setData('index', $this->getRequest()->getParam('index'));
            $shippingInformation = $infoBlock->toHtml();
        }

        $data = [
            'girthEnabled'             => $girthEnabled,
            'createLabelUrl'           => $createLabelUrl,
            'itemsGridUrl'             => $itemsGridUrl,
            'errorQtyOverLimit'        => Mage::helper('enterprise_rma')->__('The quantity you want to add exceeds the total shipped quantity for some of selected Product(s)'),
            'titleDisabledSaveBtn'     => Mage::helper('enterprise_rma')->__('Products should be added to package(s)'),
            'validationErrorMsg'       => Mage::helper('enterprise_rma')->__('The value that you entered is not valid.'),
            'shipmentItemsQty'         => $itemsQty,
            'shipmentItemsPrice'       => $itemsPrice,
            'shipmentItemsName'        => $itemsName,
            'shipmentItemsWeight'      => $itemsWeight,
            'shipmentItemsProductId'   => $itemsProductId,
            'shipmentItemsOrderItemId' => $itemsOrderItemId,
            'shippingInformation'      => $shippingInformation,
            'thisPage'                 => $thisPage,
            'customizable'             => $getCustomizableContainers,
        ];

        return Mage::helper('core')->jsonEncode($data);
    }

    /**
     * Return grid with shipping items for Ajax request
     */
    #[Maho\Config\Route('/admin/rma/getShippingItemsGrid')]
    public function getShippingItemsGridAction(): void
    {
        $this->_initModel();
        $this->_initAction();
        $block = $this->getLayout()->getBlock('enterprise_rma_getshippingitemsgrid');
        $this->getResponse()->setBody($block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '');
    }

    /**
     * Save shipment
     * We can save only new shipment. Existing shipments are not editable
     */
    #[Maho\Config\Route('/admin/rma/saveShipping')]
    public function saveShippingAction(): void
    {
        $responseAjax = new Maho\DataObject();

        try {
            $model = $this->_initModel();
            if ($model->getId()) {
                if ($this->_createShippingLabel($model)) {
                    $this->_getSession()
                        ->addSuccess($this->__('The shipping label has been created.'));
                    $responseAjax->setData('ok', true);
                }
            } else {
                $this->_forward('noRoute');
                return;
            }
        } catch (Mage_Core_Exception $e) {
            $responseAjax->setData('error', true);
            $responseAjax->setData('message', $e->getMessage());
        } catch (Exception $e) {
            Mage::logException($e);
            $responseAjax->setData('error', true);
            $responseAjax->setData(
                'message',
                Mage::helper('enterprise_rma')->__('An error occurred while creating shipping label.'),
            );
        }
        $this->getResponse()->setBody($responseAjax->toJson());
    }

    /**
     * Create shipping label action for specific shipment
     */
    #[Maho\Config\Route('/admin/rma/createLabel')]
    public function createLabelAction(): void
    {
        $response = new Maho\DataObject();
        try {
            $model = $this->_initModel();
            if ($model->getId() && $this->_createShippingLabel($model)) {
                $this->_getSession()->addSuccess(
                    Mage::helper('enterprise_rma')->__('The shipping label has been created.'),
                );
                $response->setData('ok', true);
            }
        } catch (Mage_Core_Exception $e) {
            $response->setData('error', true);
            $response->setData('message', $e->getMessage());
        } catch (Exception $e) {
            Mage::logException($e);
            $response->setData('error', true);
            $response->setData(
                'message',
                Mage::helper('enterprise_rma')->__('An error occurred while creating shipping label.'),
            );
        }

        $this->getResponse()->setBody($response->toJson());
    }

    /**
     * Create shipping label for specific shipment with validation.
     */
    protected function _createShippingLabel(Enterprise_Rma_Model_Rma $model): bool
    {
        $data = $this->getRequest()->getPost();
        if (!is_array($data)
            || !isset($data['packages'])
            || !is_array($data['packages'])
            || empty($data['packages'])
            || empty($data['code'])
        ) {
            return false;
        }

        $shipping = Mage::getModel('enterprise_rma/shipping');
        if (!$shipping instanceof Enterprise_Rma_Model_Shipping) {
            throw new Mage_Core_Exception('Invalid shipping model.');
        }
        $shipment = $shipping->getShippingLabelByRma($model);

        $code = (string) $data['code'];
        $carrier = Mage::helper('enterprise_rma')->getCarrier($code, $model->getStoreId());
        if (!$carrier || !$carrier->isShippingLabelsAvailable()) {
            return false;
        }
        $shipment->setData('packages', $data['packages']);
        $shipment->setData('code', $code);

        [$carrierCode] = explode('_', $code, 2);
        $shipment->setData('carrier_code', $carrierCode);
        $shipment->setData('method_code', $code);
        $shipment->setData('carrier_title', is_scalar($data['carrier_title'] ?? null) ? (string) $data['carrier_title'] : '');
        $shipment->setData('method_title', is_scalar($data['method_title'] ?? null) ? (string) $data['method_title'] : '');
        $shipment->setData('price', $data['price'] ?? 0);
        $shipment->setRma($model);
        $shipment->setData('increment_id', $model->getIncrementId());
        $weight = 0.0;
        foreach ($data['packages'] as $package) {
            if (is_array($package) && isset($package['params']['weight'])) {
                $weight += (float) $package['params']['weight'];
            }
        }
        $shipment->setData('weight', $weight);

        $response = $shipment->requestToShipment();
        $errors = $response->getData('errors');
        if (!$errors) {
            $info = $response->getData('info');
            $labelsContent = [];
            $trackingNumbers = [];
            if (is_array($info)) {
                foreach ($info as $inf) {
                    if (is_array($inf)
                        && !empty($inf['tracking_number'])
                        && !empty($inf['label_content'])
                    ) {
                        $labelsContent[] = (string) $inf['label_content'];
                        $trackingNumbers[] = (string) $inf['tracking_number'];
                    }
                }
            }
            $outputPdf = $this->_combineLabelsPdf($labelsContent);
            $shipment->setData('packages', serialize($data['packages']));
            $shipment->setData('shipping_label', $outputPdf);
            $shipment->setData('is_admin', Enterprise_Rma_Model_Shipping::IS_ADMIN_STATUS_ADMIN_LABEL);
            $shipment->setData('rma_entity_id', $model->getId());
            $shipment->save();

            $carrierCode = (string) $carrier->getCarrierCode();
            $carrierTitle = Mage::getStoreConfig('carriers/' . $carrierCode . '/title', $shipment->getStoreId());
            if ($trackingNumbers !== []) {
                $resource = Mage::getResourceModel('enterprise_rma/shipping');
                if ($resource instanceof Enterprise_Rma_Model_Resource_Shipping) {
                    $resource->deleteTrackingNumbers($model);
                }
                foreach ($trackingNumbers as $trackingNumber) {
                    $trackModel = Mage::getModel('enterprise_rma/shipping');
                    if (!$trackModel instanceof Enterprise_Rma_Model_Shipping) {
                        continue;
                    }
                    $trackModel->setData('track_number', $trackingNumber)
                        ->setData('carrier_code', $carrierCode)
                        ->setData('carrier_title', is_scalar($carrierTitle) ? (string) $carrierTitle : '')
                        ->setData('rma_entity_id', $model->getId())
                        ->setData(
                            'is_admin',
                            Enterprise_Rma_Model_Shipping::IS_ADMIN_STATUS_ADMIN_LABEL_TRACKING_NUMBER,
                        )
                        ->save();
                }
            }
            return true;
        }

        if (is_array($errors)) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[] = is_scalar($error) ? (string) $error : (string) Mage::helper('core')->jsonEncode($error);
            }
            $errors = implode("\n", $messages);
        }
        Mage::throwException(is_scalar($errors) ? (string) $errors : (string) $this->__('An error occurred while creating shipping label.'));
    }

    /**
     * Print label for one specific shipment
     */
    #[Maho\Config\Route('/admin/rma/printLabel')]
    public function printLabelAction(): void
    {
        try {
            $model = $this->_initModel();
            $shipping = Mage::getModel('enterprise_rma/shipping');
            if (!$shipping instanceof Enterprise_Rma_Model_Shipping) {
                throw new Mage_Core_Exception('Invalid shipping model.');
            }
            $label = $shipping->getShippingLabelByRma($model);
            $labelContent = $label->getData('shipping_label');
            if (is_string($labelContent) && $labelContent !== '') {
                if (stripos($labelContent, '%PDF-') !== false) {
                    $pdfContent = $labelContent;
                } else {
                    $pdfContent = $label->createPdfFromImageString($labelContent);
                }
                if (!$pdfContent) {
                    $this->_getSession()->addError(
                        Mage::helper('enterprise_rma')->__(
                            'File extension not known or unsupported type in the following shipment: %s',
                            $model->getIncrementId(),
                        ),
                    );
                    $this->_redirect('*/*/edit', ['id' => $this->getRequest()->getParam('id')]);
                    return;
                }

                $this->_prepareDownloadResponse(
                    'ShippingLabel(' . $model->getIncrementId() . ').pdf',
                    $pdfContent,
                    'application/pdf',
                );
                return;
            }
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            Mage::logException($e);
            $this->_getSession()
                ->addError(Mage::helper('enterprise_rma')->__('An error occurred while creating shipping label.'));
        }
        $this->_redirect('*/*/edit', [
            'id' => $this->getRequest()->getParam('id'),
        ]);
    }

    /**
     * Create pdf document with information about packages
     */
    #[Maho\Config\Route('/admin/rma/printPackage')]
    public function printPackageAction(): void
    {
        $model = $this->_initModel();
        $shipping = Mage::getModel('enterprise_rma/shipping');
        if (!$shipping instanceof Enterprise_Rma_Model_Shipping) {
            $this->_forward('noRoute');
            return;
        }
        $shipment = $shipping->getShippingLabelByRma($model);

        if ($shipment->getId()) {
            $pdfModel = Mage::getModel('enterprise_rma/pdf_package');
            if (!$pdfModel instanceof Enterprise_Rma_Model_Pdf_Package) {
                $this->_forward('noRoute');
                return;
            }
            $pdf = $pdfModel->getPdf([$shipment]);
            $stamp = preg_replace(
                '/[^0-9A-Za-z_-]/',
                '-',
                (string) Mage::app()->getLocale()->formatDateForDb('now'),
            );
            $this->_prepareDownloadResponse('packingslip' . $stamp . '.pdf', $pdf, 'application/pdf');
            return;
        }
        $this->_forward('noRoute');
    }

    /**
     * Combine labels into one PDF document
     *
     * @param list<string> $labelsContent
     */
    protected function _combineLabelsPdf(array $labelsContent): string
    {
        if (count($labelsContent) === 1 && stripos($labelsContent[0], '%PDF-') !== false) {
            return $labelsContent[0];
        }

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            . '@page { margin: 0; } body { margin: 0; padding: 0; }'
            . '.label-page { page-break-after: always; text-align: center; }'
            . '.label-page:last-child { page-break-after: auto; }'
            . '.label-page img { max-width: 100%; height: auto; }'
            . '</style></head><body>';
        $hasImage = false;
        foreach ($labelsContent as $content) {
            if (stripos($content, '%PDF-') !== false) {
                continue;
            }
            $image = @imagecreatefromstring($content);
            if (!$image) {
                continue;
            }
            ob_start();
            imagepng($image);
            $imageData = ob_get_clean();
            if ($imageData === false) {
                continue;
            }
            $html .= '<div class="label-page"><img src="data:image/png;base64,'
                . base64_encode($imageData)
                . '" alt="Shipping Label"></div>';
            $hasImage = true;
        }
        $html .= '</body></html>';

        if (!$hasImage) {
            foreach ($labelsContent as $content) {
                if (stripos($content, '%PDF-') !== false) {
                    return $content;
                }
            }
            return '';
        }

        $pdfModel = Mage::getModel('sales/order_pdf_invoice');
        if (!$pdfModel instanceof Mage_Sales_Model_Order_Pdf_Invoice) {
            return '';
        }
        return $pdfModel->generatePdfFromHtml($html);
    }

    /**
     * Add new tracking number action
     */
    #[Maho\Config\Route('/admin/rma/addTrack')]
    public function addTrackAction(): void
    {
        try {
            $carrier = $this->getRequest()->getPost('carrier');
            $carrier = is_scalar($carrier) ? (string) $carrier : '';
            $number = $this->getRequest()->getPost('number');
            $number = is_scalar($number) ? (string) $number : '';
            $title = $this->getRequest()->getPost('title');
            $title = is_scalar($title) ? (string) $title : '';
            if (empty($carrier)) {
                Mage::throwException($this->__('The carrier needs to be specified.'));
            }
            if (empty($number)) {
                Mage::throwException($this->__('Tracking number cannot be empty.'));
            }

            $model = $this->_initModel();
            if ($model->getId()) {
                $shipping = Mage::getModel('enterprise_rma/shipping');
                if (!$shipping instanceof Enterprise_Rma_Model_Shipping) {
                    throw new Mage_Core_Exception('Invalid shipping model.');
                }
                $shipping->setData('track_number', $number)
                    ->setData('carrier_code', $carrier)
                    ->setData('carrier_title', $title)
                    ->setData('rma_entity_id', $model->getId())
                    ->setData('is_admin', Enterprise_Rma_Model_Shipping::IS_ADMIN_STATUS_ADMIN_TRACKING_NUMBER)
                    ->save();

                $this->loadLayout();
                $block = $this->getLayout()->getBlock('shipment_tracking');
                $response = $block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '';
            } else {
                $response = [
                    'error'   => true,
                    'message' => $this->__('Cannot initialize rma for adding tracking number.'),
                ];
            }
        } catch (Mage_Core_Exception $e) {
            $response = [
                'error'   => true,
                'message' => $e->getMessage(),
            ];
        } catch (Exception) {
            $response = [
                'error'   => true,
                'message' => $this->__('Cannot add tracking number.'),
            ];
        }
        if (is_array($response)) {
            $response = Mage::helper('core')->jsonEncode($response);
        }
        $this->getResponse()->setBody($response);
    }

    /**
     * Remove tracking number from shipment
     */
    #[Maho\Config\Route('/admin/rma/removeTrack')]
    public function removeTrackAction(): void
    {
        $trackId = (int) $this->getRequest()->getParam('track_id');
        $track = Mage::getModel('enterprise_rma/shipping');
        if ($track instanceof Enterprise_Rma_Model_Shipping) {
            $track->load($trackId);
        }
        if ($track instanceof Enterprise_Rma_Model_Shipping && $track->getId()) {
            try {
                $model = $this->_initModel();
                if ($model->getId()) {
                    $track->delete();

                    $this->loadLayout();
                    $block = $this->getLayout()->getBlock('shipment_tracking');
                    $response = $block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '';
                } else {
                    $response = [
                        'error'   => true,
                        'message' => $this->__('Cannot initialize rma for delete tracking number.'),
                    ];
                }
            } catch (Exception) {
                $response = [
                    'error'   => true,
                    'message' => $this->__('Cannot delete tracking number.'),
                ];
            }
        } else {
            $response = [
                'error'   => true,
                'message' => $this->__('Cannot load track with retrieving identifier.'),
            ];
        }
        if (is_array($response)) {
            $response = Mage::helper('core')->jsonEncode($response);
        }
        $this->getResponse()->setBody($response);
    }
}
