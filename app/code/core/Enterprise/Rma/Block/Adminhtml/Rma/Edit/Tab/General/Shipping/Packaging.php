<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Shipment packaging
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Shipping_Packaging extends Mage_Adminhtml_Block_Template
{
    /**
     * Variable to store RMA instance
     */
    protected ?Enterprise_Rma_Model_Rma $_rma = null;

    /**
     * Declare rma instance
     */
    public function getRma(): ?Enterprise_Rma_Model_Rma
    {
        if ($this->_rma === null) {
            $rma = Mage::registry('current_rma');
            $this->_rma = $rma instanceof Enterprise_Rma_Model_Rma ? $rma : null;
        }
        return $this->_rma;
    }

    protected function _getMethodParam(): string
    {
        $request = $this->getRequest();
        if (!$request) {
            return '';
        }
        $method = $request->getParam('method');
        return is_scalar($method) ? (string) $method : '';
    }

    /**
     * Retrieve carrier
     */
    public function getCarrier(): Mage_Usa_Model_Shipping_Carrier_Abstract|false
    {
        $rma = $this->getRma();
        return Mage::helper('enterprise_rma')->getCarrier(
            $this->_getMethodParam(),
            $rma ? $rma->getStoreId() : null,
        );
    }

    /**
     * Retrieve carrier method
     */
    public function getCarrierMethod(): ?string
    {
        $code = explode('_', $this->_getMethodParam(), 2);
        return $code[1] ?? null;
    }

    /**
     * Return container types of carrier
     *
     * @return array<string, string>
     */
    public function getContainers(): array
    {
        $rma = $this->getRma();
        if (!$rma) {
            return [];
        }
        $order = $rma->getOrder();
        $storeId = $rma->getStoreId();
        $address = $order->getShippingAddress();
        $carrier = $this->getCarrier();
        $countryRecipient = Mage::helper('enterprise_rma')->getReturnAddressModel($storeId)->getCountryId();
        if ($carrier && $address) {
            $params = new Maho\DataObject([
                'method'            => $this->getCarrierMethod(),
                'country_shipper'   => $address->getCountryId(),
                'country_recipient' => $countryRecipient,
            ]);
            return $carrier->getContainerTypes($params);
        }
        return [];
    }

    /**
     * Can display customs value
     */
    public function displayCustomsValue(): bool
    {
        $rma = $this->getRma();
        if (!$rma) {
            return false;
        }
        $storeId = $rma->getStoreId();
        $order = $rma->getOrder();
        $address = $order->getShippingAddress();
        if (!$address) {
            return false;
        }
        $shipperAddressCountryCode = $address->getCountryId();
        $recipientAddressCountryCode = Mage::helper('enterprise_rma')
            ->getReturnAddressModel($storeId)->getCountryId();

        return $shipperAddressCountryCode != $recipientAddressCountryCode;
    }

    /**
     * Return delivery confirmation types of current carrier
     *
     * @return array<string, string>
     */
    public function getDeliveryConfirmationTypes(): array
    {
        $rma = $this->getRma();
        if (!$rma) {
            return [];
        }
        $storeId = $rma->getStoreId();
        $code = $this->_getMethodParam();
        if (!empty($code)) {
            [$carrierCode] = explode('_', $code, 2);
            $carrier = Mage::helper('enterprise_rma')->getCarrier($carrierCode, $storeId);
            $countryId = Mage::helper('enterprise_rma')->getReturnAddressModel($storeId)->getCountryId();
            $params = new Maho\DataObject(['country_recipient' => $countryId]);
            if ($carrier) {
                return $carrier->getDeliveryConfirmationTypes($params);
            }
        }
        return [];
    }

    /**
     * Check whether girth is allowed for current carrier
     */
    public function isGirthAllowed(): bool
    {
        $rma = $this->getRma();
        if (!$rma) {
            return false;
        }
        $storeId = $rma->getStoreId();
        $code = $this->_getMethodParam();
        if (!empty($code)) {
            [$carrierCode] = explode('_', $code, 2);
            $carrier = Mage::helper('enterprise_rma')->getCarrier($carrierCode, $storeId);
            $countryId = Mage::helper('enterprise_rma')->getReturnAddressModel($storeId)->getCountryId();
            if ($carrier) {
                return (bool) $carrier->isGirthAllowed(is_scalar($countryId) ? (string) $countryId : null);
            }
        }
        return false;
    }

    /**
     * Return girth status
     */
    public function isGirthEnabled(): bool
    {
        $code = $this->_getMethodParam();
        return !empty($code) && Mage::helper('usa')->displayGirthValue($code) && $this->isGirthAllowed();
    }

    /**
     * Return content types of package
     *
     * @return array<string, string>
     */
    public function getContentTypes(): array
    {
        $rma = $this->getRma();
        if (!$rma) {
            return [];
        }
        $storeId = $rma->getStoreId();
        $code = $this->_getMethodParam();
        if (!empty($code)) {
            [$carrierCode, $methodCode] = explode('_', $code, 2);
            $carrier = Mage::helper('enterprise_rma')->getCarrier($carrierCode, $storeId);
            $countryId = Mage::helper('enterprise_rma')->getReturnAddressModel($storeId)->getCountryId();
            $order = $rma->getOrder();
            $shipperAddress = $order->getShippingAddress();
            if ($carrier && $shipperAddress) {
                $params = new Maho\DataObject([
                    'method'            => $methodCode,
                    'country_shipper'   => $shipperAddress->getCountryId(),
                    'country_recipient' => $countryId,
                ]);
                return $carrier->getContentTypes($params);
            }
        }
        return [];
    }

    /**
     * Return customizable containers status
     */
    public function getCustomizableContainersStatus(): bool
    {
        $rma = $this->getRma();
        if (!$rma) {
            return false;
        }
        $carrier = Mage::helper('enterprise_rma')->getCarrier($this->_getMethodParam(), $rma->getStoreId());
        if ($carrier) {
            $containers = $this->getContainers();
            $first = key($containers);
            return $first !== null && in_array($first, $carrier->getCustomizableContainerTypes());
        }
        return false;
    }

    /**
     * Return shipping carrier usps source sizes
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getShippingCarrierUspsSourceSize(): array
    {
        $source = Mage::getModel('usa/shipping_carrier_usps_source_size');
        if ($source instanceof Mage_Usa_Model_Shipping_Carrier_Usps_Source_Size) {
            return $source->toOptionArray();
        }
        return [];
    }

    /**
     * Check size and girth parameter
     *
     * @return array{0: bool, 1: bool}
     */
    public function checkSizeAndGirthParameter(): array
    {
        $rma = $this->getRma();
        if (!$rma) {
            return [false, false];
        }
        $carrier = Mage::helper('enterprise_rma')->getCarrier($this->_getMethodParam(), $rma->getStoreId());
        $girthEnabled = false;
        $sizeEnabled = false;
        $regular = $this->getShippingCarrierUspsSourceSize();
        $containers = $this->getContainers();
        $first = key($containers);
        if ($carrier && isset($regular[0]['value'])) {
            if ($regular[0]['value'] == Mage_Usa_Model_Shipping_Carrier_Usps::SIZE_LARGE
                && in_array($first, [
                    Mage_Usa_Model_Shipping_Carrier_Usps::CONTAINER_NONRECTANGULAR,
                    Mage_Usa_Model_Shipping_Carrier_Usps::CONTAINER_VARIABLE,
                ])
            ) {
                $girthEnabled = true;
            }
            if (in_array($first, [
                Mage_Usa_Model_Shipping_Carrier_Usps::CONTAINER_NONRECTANGULAR,
                Mage_Usa_Model_Shipping_Carrier_Usps::CONTAINER_RECTANGULAR,
                Mage_Usa_Model_Shipping_Carrier_Usps::CONTAINER_VARIABLE,
            ])) {
                $sizeEnabled = true;
            }
        }
        return [$girthEnabled, $sizeEnabled];
    }
}
