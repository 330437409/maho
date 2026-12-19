<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA customer returns controller
 */
class Enterprise_Rma_ReturnController extends Mage_Core_Controller_Front_Action
{
    /**
     * Action predispatch
     *
     * Check customer authentication for some actions
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        $loginUrl = Mage::helper('customer')->getLoginUrl();

        if (!Mage::getSingleton('customer/session')->authenticate($this, $loginUrl)) {
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        return $this;
    }

    /**
     * Customer returns history
     */
    #[Maho\Config\Route('/rma/return/history')]
    public function historyAction(): void
    {
        if (!$this->_isEnabledOnFront()) {
            $this->_forward('noRoute');
            return;
        }

        $this->loadLayout();
        $this->_initLayoutMessages('catalog/session');

        $head = $this->getLayout()->getBlock('head');
        if ($head instanceof Mage_Page_Block_Html_Head) {
            $head->setTitle(Mage::helper('enterprise_rma')->__('My Returns'));
        }

        $block = $this->getLayout()->getBlock('customer.account.link.back');
        if ($block && method_exists($block, 'setRefererUrl')) {
            $block->setRefererUrl($this->_getRefererUrl());
        }
        $this->renderLayout();
    }

    /**
     * Customer create new return
     */
    #[Maho\Config\Route('/rma/return/create')]
    public function createAction(): void
    {
        $orderId = (int) $this->getRequest()->getParam('order_id');
        if (empty($orderId)) {
            $this->_redirect('sales/order/history');
            return;
        }
        $order = Mage::getModel('sales/order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            $this->_redirect('sales/order/history');
            return;
        }
        $order->load($orderId);
        Mage::register('current_order', $order);

        if (!$this->_loadOrderItems($orderId)) {
            return;
        }

        if ($this->_canViewOrder($order)) {
            $postData = $this->getRequest()->getPost();
            if (is_array($postData) && !empty($postData['items'])) {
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
                    $this->_redirectSuccess(Mage::getUrl('*/*/history'));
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
        } else {
            $this->_redirect('sales/order/history');
        }
    }

    /**
     * Check order view availability
     */
    protected function _canViewOrder(Enterprise_Rma_Model_Rma|Mage_Sales_Model_Order $item): bool
    {
        $customerId = Mage::getSingleton('customer/session')->getCustomerId();
        return (bool) ($item->getId() && $item->getCustomerId() && ($item->getCustomerId() == $customerId));
    }

    /**
     * Try to load valid rma by entity_id and register it
     */
    protected function _loadValidRma(?int $entityId = null): bool
    {
        $entityId ??= (int) $this->getRequest()->getParam('entity_id');
        if (!$entityId || !$this->_isEnabledOnFront()) {
            $this->_forward('noRoute');
            return false;
        }

        $rma = Mage::getModel('enterprise_rma/rma');
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return false;
        }
        $rma->load($entityId);

        if ($this->_canViewOrder($rma)) {
            Mage::register('current_rma', $rma);
            return true;
        }
        $this->_redirect('*/*/history');
        return false;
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
     * RMA view page
     */
    #[Maho\Config\Route('/rma/return/view')]
    public function viewAction(): void
    {
        if (!$this->_loadValidRma()) {
            $this->_redirect('*/*/history');
            return;
        }

        $rma = Mage::registry('current_rma');
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            $this->_redirect('*/*/history');
            return;
        }
        $order = Mage::getModel('sales/order');
        if ($order instanceof Mage_Sales_Model_Order) {
            $order->load((int) $rma->getOrderId());
            Mage::register('current_order', $order);
        }

        $this->loadLayout();
        $this->_initLayoutMessages('catalog/session');
        $head = $this->getLayout()->getBlock('head');
        if ($head instanceof Mage_Page_Block_Html_Head) {
            $head->setTitle(Mage::helper('enterprise_rma')->__('RMA #%s', $rma->getIncrementId()));
        }

        $this->renderLayout();
    }

    /**
     * View RMA for Order
     */
    #[Maho\Config\Route('/rma/return/returns')]
    public function returnsAction(): void
    {
        $orderId = (int) $this->getRequest()->getParam('order_id');
        $customerId = Mage::getSingleton('customer/session')->getCustomerId();

        if (!$orderId || !$this->_isEnabledOnFront()) {
            $this->_forward('noRoute');
            return;
        }

        $order = Mage::getModel('sales/order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            $this->_redirect('*/*/history');
            return;
        }
        $order->load($orderId);

        $availableStates = Mage::getSingleton('sales/order_config')->getVisibleOnFrontStates();
        if ($order->getId() && $order->getCustomerId() && ($order->getCustomerId() == $customerId)
            && in_array($order->getState(), $availableStates, true)
        ) {
            Mage::register('current_order', $order);
        } else {
            $this->_redirect('*/*/history');
            return;
        }

        $this->loadLayout();
        $this->_initLayoutMessages('catalog/session');

        $navigationBlock = $this->getLayout()->getBlock('customer_account_navigation');
        if ($navigationBlock && method_exists($navigationBlock, 'setActive')) {
            $navigationBlock->setActive('sales/order/history');
        }
        $this->renderLayout();
    }

    /**
     * Add RMA comment action
     */
    #[Maho\Config\Route('/rma/return/addComment')]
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
    #[Maho\Config\Route('/rma/return/addLabel')]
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
    #[Maho\Config\Route('/rma/return/delLabel')]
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

    /**
     * Checks whether RMA module is enabled in system config
     */
    protected function _isEnabledOnFront(): bool
    {
        return Mage::helper('enterprise_rma')->isEnabled();
    }
}
