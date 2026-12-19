<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA tracking controller
 */
class Enterprise_Rma_TrackingController extends Mage_Core_Controller_Front_Action
{
    /**
     * Popup action
     * Shows tracking info if it's present, otherwise redirects to 404
     */
    #[Maho\Config\Route('/rma/tracking/popup')]
    public function popupAction(): void
    {
        $hash = (string) $this->getRequest()->getParam('hash');
        $shippingInfoModel = Mage::getModel('enterprise_rma/shipping_info');
        if (!$shippingInfoModel instanceof Enterprise_Rma_Model_Shipping_Info) {
            $this->norouteAction();
            return;
        }
        $shippingInfoModel->loadByHash($hash);

        Mage::register('rma_current_shipping', $shippingInfoModel);
        $trackingInfo = $shippingInfoModel->getTrackingInfo();
        if (empty($trackingInfo)) {
            $this->norouteAction();
            return;
        }
        $this->loadLayout();
        $this->renderLayout();
    }

    /**
     * Popup package action
     * Shows package info if it's present, otherwise redirects to 404
     */
    #[Maho\Config\Route('/rma/tracking/package')]
    public function packageAction(): void
    {
        $hash = (string) $this->getRequest()->getParam('hash');
        $shippingInfoModel = Mage::getModel('enterprise_rma/shipping_info');
        if (!$shippingInfoModel instanceof Enterprise_Rma_Model_Shipping_Info) {
            $this->norouteAction();
            return;
        }
        $shipping = $shippingInfoModel->loadPackage($hash);

        if (!$shipping instanceof Enterprise_Rma_Model_Shipping || !$shipping->getData('packages')) {
            $this->norouteAction();
            return;
        }
        Mage::register('rma_package_shipping', $shipping);
        $this->loadLayout();
        $this->renderLayout();
    }

    /**
     * Check order view availability
     */
    protected function _canViewRma(Enterprise_Rma_Model_Rma $rma): bool
    {
        if (!Mage::getSingleton('customer/session')->isLoggedIn()) {
            $currentOrder = Mage::registry('current_order');
            if ($rma->getOrderId() && $currentOrder instanceof Mage_Sales_Model_Order
                && ($rma->getOrderId() === $currentOrder->getId())
            ) {
                return true;
            }
            return false;
        }
        return true;
    }

    /**
     * Try to load valid rma by entity_id and register it
     */
    protected function _loadValidRma(?int $entityId = null): bool
    {
        if (!Mage::getSingleton('customer/session')->isLoggedIn()
            && !Mage::helper('sales/guest')->loadValidOrder()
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
     * Print label for one specific shipment
     */
    #[Maho\Config\Route('/rma/tracking/printLabel')]
    public function printLabelAction(): void
    {
        try {
            $hash = (string) $this->getRequest()->getParam('hash');
            $data = Mage::helper('enterprise_rma')->decodeTrackingHash($hash);

            $rmaIncrementId = '';
            if (($data['key'] ?? null) === 'rma_id' && isset($data['id'])) {
                $this->_loadValidRma((int) $data['id']);
                $rma = Mage::registry('current_rma');
                if ($rma instanceof Enterprise_Rma_Model_Rma) {
                    $rmaIncrementId = (string) $rma->getIncrementId();
                }
            }
            $shippingInfo = Mage::getModel('enterprise_rma/shipping_info');
            if (!$shippingInfo instanceof Enterprise_Rma_Model_Shipping_Info) {
                throw new Mage_Core_Exception('Invalid shipping info model.');
            }
            $shipping = $shippingInfo->loadPackage($hash);
            if (!$shipping instanceof Enterprise_Rma_Model_Shipping) {
                throw new Mage_Core_Exception('Invalid shipping label.');
            }
            $labelContent = $shipping->getData('shipping_label');
            if (is_string($labelContent) && $labelContent !== '') {
                if (stripos($labelContent, '%PDF-') !== false) {
                    $pdfContent = $labelContent;
                } else {
                    $pdfContent = $shipping->createPdfFromImageString($labelContent);
                }
                if (!$pdfContent) {
                    Mage::getSingleton('core/session')->addError(
                        Mage::helper('sales')->__(
                            'File extension not known or unsupported type in the following shipment: %s',
                            $shipping->getIncrementId(),
                        ),
                    );
                    $this->norouteAction();
                    return;
                }

                $this->_prepareDownloadResponse(
                    'ShippingLabel(' . $rmaIncrementId . ').pdf',
                    $pdfContent,
                    'application/pdf',
                );
                return;
            }
        } catch (Mage_Core_Exception $e) {
            Mage::getSingleton('core/session')->addError($e->getMessage());
        } catch (Exception $e) {
            Mage::logException($e);
            Mage::getSingleton('core/session')
                ->addError(Mage::helper('sales')->__('An error occurred while creating shipping label.'));
        }
        $this->norouteAction();
    }

    /**
     * Create pdf document with information about packages
     */
    #[Maho\Config\Route('/rma/tracking/packagePrint')]
    public function packagePrintAction(): void
    {
        $hash = (string) $this->getRequest()->getParam('hash');
        $data = Mage::helper('enterprise_rma')->decodeTrackingHash($hash);

        if (($data['key'] ?? null) === 'rma_id' && isset($data['id'])) {
            $this->_loadValidRma((int) $data['id']);
        }
        $shippingInfo = Mage::getModel('enterprise_rma/shipping_info');
        if (!$shippingInfo instanceof Enterprise_Rma_Model_Shipping_Info) {
            $this->norouteAction();
            return;
        }
        $shipping = $shippingInfo->loadPackage($hash);

        if ($shipping instanceof Enterprise_Rma_Model_Shipping) {
            $pdf = Mage::getModel('enterprise_rma/pdf_package');
            if (!$pdf instanceof Enterprise_Rma_Model_Pdf_Package) {
                $this->norouteAction();
                return;
            }
            $pdfContent = $pdf->getPdf([$shipping]);
            if ($pdfContent === '') {
                $this->norouteAction();
                return;
            }
            $filename = 'packingslip'
                . preg_replace('/[^0-9A-Za-z_-]/', '-', (string) Mage::app()->getLocale()->formatDateForDb('now'))
                . '.pdf';
            $this->_prepareDownloadResponse($filename, $pdfContent, 'application/pdf');
            return;
        }
        $this->norouteAction();
    }
}
