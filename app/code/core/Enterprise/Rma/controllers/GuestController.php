<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA guest returns controller
 */
class Enterprise_Rma_GuestController extends Mage_Core_Controller_Front_Action
{
    /**
     * View all returns
     */
    #[Maho\Config\Route('/rma/guest/returns')]
    public function returnsAction(): void
    {
        if (!Mage::helper('enterprise_rma')->isEnabled()
            || !Mage::helper('sales/guest')->loadValidOrder()
        ) {
            $this->_forward('noRoute');
            return;
        }
        $this->loadLayout();
        Mage::helper('sales/guest')->getBreadcrumbs($this);
        $this->renderLayout();
    }

    /**
     * Check order view availability
     */
    protected function _canViewRma(Enterprise_Rma_Model_Rma $rma): bool
    {
        $currentOrder = Mage::registry('current_order');
        return $currentOrder instanceof Mage_Sales_Model_Order
            && $rma->getOrderId()
            && ((int) $rma->getOrderId() === (int) $currentOrder->getId());
    }

    /**
     * View concrete rma
     */
    #[Maho\Config\Route('/rma/guest/view')]
    public function viewAction(): void
    {
        if (!$this->_loadValidRma()) {
            $this->_redirect('*/*/returns');
            return;
        }

        $this->loadLayout();
        Mage::helper('sales/guest')->getBreadcrumbs($this);
        $head = $this->getLayout()->getBlock('head');
        $rma = Mage::registry('current_rma');
        if ($head instanceof Mage_Page_Block_Html_Head && $rma instanceof Enterprise_Rma_Model_Rma) {
            $head->setTitle(Mage::helper('enterprise_rma')->__('RMA #%s', $rma->getIncrementId()));
        }
        $this->renderLayout();
    }

    /**
     * Try to load valid rma by entity_id and register it
     */
    protected function _loadValidRma(?int $entityId = null): bool
    {
        if (!Mage::helper('enterprise_rma')->isEnabled()
            || !Mage::helper('sales/guest')->loadValidOrder()
        ) {
            return false;
        }

        $entityId ??= (int) $this->getRequest()->getParam('entity_id');

        if (!$entityId) {
            $this->_forward('noRoute');
            return false;
        }

        $rma = Mage::getModel('enterprise_rma/rma');
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return false;
        }
        $rma->load($entityId);

        if ($this->_canViewRma($rma)) {
            Mage::register('current_rma', $rma);
            return true;
        }
        $this->_redirect('*/*/returns');
        return false;
    }

    /**
     * Customer create new return
     */
    #[Maho\Config\Route('/rma/guest/create')]
    public function createAction(): void
    {
        if (!Mage::helper('sales/guest')->loadValidOrder()) {
            return;
        }
        $order = Mage::registry('current_order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            $this->_forward('noRoute');
            return;
        }
        $orderId = (int) $order->getId();
        if (!$this->_loadOrderItems($orderId)) {
            return;
        }

        $postData = $this->getRequest()->getPost();
        if (is_array($postData) && $postData && !empty($postData['items'])) {
            try {
                $rmaModel = Mage::getModel('enterprise_rma/rma');
                if (!$rmaModel instanceof Enterprise_Rma_Model_Rma) {
                    throw new Mage_Core_Exception('Invalid RMA model.');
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
                    'customer_custom_email' => $postData['customer_custom_email'] ?? '',
                ];
                $result = $rmaModel->setData($rmaData)->saveRmaData($postData);
                if (!$result) {
                    $this->_redirectError(Mage::getUrl('*/*/create', ['order_id' => $orderId]));
                    return;
                }
                $result->sendNewRmaEmail();
                if (isset($postData['rma_comment']) && !empty($postData['rma_comment'])) {
                    $history = Mage::getModel('enterprise_rma/rma_status_history');
                    if ($history instanceof Enterprise_Rma_Model_Rma_Status_History) {
                        $history->setRmaEntityId($rmaModel->getId())
                            ->setComment($postData['rma_comment'])
                            ->setIsVisibleOnFront(true)
                            ->setStatus($rmaModel->getStatus())
                            ->setCreatedAt($now)
                            ->save();
                    }
                }
                Mage::getSingleton('core/session')->addSuccess(
                    Mage::helper('enterprise_rma')->__('Return #%s has been submitted successfully', $rmaModel->getIncrementId()),
                );
                $this->_redirectSuccess(Mage::getUrl('*/*/returns'));
                return;
            } catch (Exception $e) {
                Mage::getSingleton('core/session')->addError(
                    Mage::helper('enterprise_rma')->__('Cannot create New Return, try again later'),
                );
                Mage::logException($e);
            }
        }
        $this->loadLayout();
        $this->_initLayoutMessages('core/session');
        $head = $this->getLayout()->getBlock('head');
        if ($head instanceof Mage_Page_Block_Html_Head) {
            $head->setTitle(Mage::helper('enterprise_rma')->__('Create New Return'));
        }
        $block = $this->getLayout()->getBlock('customer.account.link.back');
        if ($block && method_exists($block, 'setRefererUrl')) {
            $block->setRefererUrl($this->_getRefererUrl());
        }
        $this->renderLayout();
    }

    /**
     * Try to load valid collection of ordered items
     */
    protected function _loadOrderItems(int $orderId): bool
    {
        if (Mage::helper('enterprise_rma')->canCreateRma($orderId)) {
            return true;
        }

        $order = Mage::registry('current_order');
        $incrementId = $order instanceof Mage_Sales_Model_Order ? $order->getIncrementId() : '';
        $message = Mage::helper('enterprise_rma')->__('Cannot create rma for order #%s.', $incrementId);
        Mage::getSingleton('core/session')->addError($message);
        $this->_redirect('sales/order/history');
        return false;
    }

    /**
     * Add RMA comment action
     */
    #[Maho\Config\Route('/rma/guest/addComment')]
    public function addCommentAction(): void
    {
        if ($this->_loadValidRma()) {
            try {
                $response = false;
                $comment = $this->getRequest()->getPost('comment');
                $comment = is_scalar($comment) ? trim(strip_tags((string) $comment)) : '';

                if (!empty($comment)) {
                    $rma = Mage::registry('current_rma');
                    if (!$rma instanceof Enterprise_Rma_Model_Rma) {
                        throw new Mage_Core_Exception('Invalid RMA.');
                    }
                    $history = Mage::getModel('enterprise_rma/rma_status_history');
                    if (!$history instanceof Enterprise_Rma_Model_Rma_Status_History) {
                        throw new Mage_Core_Exception('Invalid RMA history model.');
                    }
                    $result = $history->setRmaEntityId($rma->getEntityId())
                        ->setComment($comment)
                        ->setIsVisibleOnFront(true)
                        ->setStatus($rma->getStatus())
                        ->setCreatedAt((string) Mage::app()->getLocale()->formatDateForDb('now'))
                        ->save();
                    $result->setStoreId($rma->getStoreId());
                    $result->sendCustomerCommentEmail();
                } else {
                    Mage::throwException(Mage::helper('enterprise_rma')->__('Enter valid message.'));
                }
            } catch (Mage_Core_Exception $e) {
                $response = [
                    'error'   => true,
                    'message' => $e->getMessage(),
                ];
            } catch (Exception) {
                $response = [
                    'error'   => true,
                    'message' => Mage::helper('enterprise_rma')->__('Cannot add message.'),
                ];
            }
            if (is_array($response)) {
                Mage::getSingleton('core/session')->addError($response['message']);
            }
            $this->_redirect('*/*/view', ['entity_id' => (int) $this->getRequest()->getParam('entity_id')]);
            return;
        }
    }

    /**
     * Add Tracking Number action
     */
    #[Maho\Config\Route('/rma/guest/addLabel')]
    public function addLabelAction(): void
    {
        $response = false;
        if ($this->_loadValidRma()) {
            try {
                $rma = Mage::registry('current_rma');
                if (!$rma instanceof Enterprise_Rma_Model_Rma) {
                    throw new Mage_Core_Exception('Invalid RMA.');
                }

                if (!$rma->isAvailableForPrintLabel()) {
                    Mage::throwException(Mage::helper('enterprise_rma')->__('Shipping Labels are not allowed.'));
                }

                $number = $this->getRequest()->getPost('number');
                $number = is_scalar($number) ? trim(strip_tags((string) $number)) : '';
                $carrier = $this->getRequest()->getPost('carrier');
                $carrier = is_scalar($carrier) ? (string) $carrier : '';
                $carriers = Mage::helper('enterprise_rma')->getShippingCarriers($rma->getStoreId());

                if (!isset($carriers[$carrier])) {
                    Mage::throwException(Mage::helper('enterprise_rma')->__('Select valid carrier.'));
                }

                if (empty($number)) {
                    Mage::throwException(Mage::helper('enterprise_rma')->__('Enter valid Tracking Number.'));
                }

                $shipping = Mage::getModel('enterprise_rma/shipping');
                if (!$shipping instanceof Enterprise_Rma_Model_Shipping) {
                    throw new Mage_Core_Exception('Invalid shipping model.');
                }
                $shipping->setRmaEntityId($rma->getEntityId())
                    ->setTrackNumber($number)
                    ->setCarrierCode($carrier)
                    ->setCarrierTitle($carriers[$carrier])
                    ->save();
            } catch (Mage_Core_Exception $e) {
                $response = [
                    'error'   => true,
                    'message' => $e->getMessage(),
                ];
            } catch (Exception) {
                $response = [
                    'error'   => true,
                    'message' => Mage::helper('enterprise_rma')->__('Cannot add label.'),
                ];
            }
        } else {
            $response = [
                'error'   => true,
                'message' => Mage::helper('enterprise_rma')->__('Wrong RMA Selected.'),
            ];
        }
        if (is_array($response)) {
            Mage::getSingleton('core/session')->setErrorMessage($response['message']);
        }

        $this->loadLayout();
        $block = $this->getLayout()->getBlock('enterprise_rma_return_tracking');
        $this->getResponse()->setBody($block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '');
    }

    /**
     * Delete Tracking Number action
     */
    #[Maho\Config\Route('/rma/guest/delLabel')]
    public function delLabelAction(): void
    {
        $response = false;
        if ($this->_loadValidRma()) {
            try {
                $rma = Mage::registry('current_rma');
                if (!$rma instanceof Enterprise_Rma_Model_Rma) {
                    throw new Mage_Core_Exception('Invalid RMA.');
                }

                if (!$rma->isAvailableForPrintLabel()) {
                    Mage::throwException(Mage::helper('enterprise_rma')->__('Shipping Labels are not allowed.'));
                }

                $number = (int) $this->getRequest()->getPost('number');
                if (empty($number)) {
                    Mage::throwException(Mage::helper('enterprise_rma')->__('Enter valid Tracking Number.'));
                }

                $trackingNumber = Mage::getModel('enterprise_rma/shipping');
                if (!$trackingNumber instanceof Enterprise_Rma_Model_Shipping) {
                    throw new Mage_Core_Exception('Invalid shipping model.');
                }
                $trackingNumber->load($number);
                if ((int) $trackingNumber->getRmaEntityId() !== (int) $rma->getId()) {
                    Mage::throwException(Mage::helper('enterprise_rma')->__('Wrong RMA Selected.'));
                }
                $trackingNumber->delete();
            } catch (Mage_Core_Exception $e) {
                $response = [
                    'error'   => true,
                    'message' => $e->getMessage(),
                ];
            } catch (Exception) {
                $response = [
                    'error'   => true,
                    'message' => Mage::helper('enterprise_rma')->__('Cannot delete label.'),
                ];
            }
        } else {
            $response = [
                'error'   => true,
                'message' => Mage::helper('enterprise_rma')->__('Wrong RMA Selected.'),
            ];
        }
        if (is_array($response)) {
            Mage::getSingleton('core/session')->setErrorMessage($response['message']);
        }

        $this->loadLayout();
        $block = $this->getLayout()->getBlock('enterprise_rma_return_tracking');
        $this->getResponse()->setBody($block instanceof Mage_Core_Block_Abstract ? $block->toHtml() : '');
    }
}
