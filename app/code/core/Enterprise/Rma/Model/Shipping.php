<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Shipping Model
 */
class Enterprise_Rma_Model_Shipping extends Mage_Core_Model_Abstract
{
    /**
     * Store address
     */
    public const string XML_PATH_ADDRESS1 = 'sales/enterprise_rma/address';
    public const string XML_PATH_ADDRESS2 = 'sales/enterprise_rma/address1';
    public const string XML_PATH_CITY = 'sales/enterprise_rma/city';
    public const string XML_PATH_REGION_ID = 'sales/enterprise_rma/region_id';
    public const string XML_PATH_ZIP = 'sales/enterprise_rma/zip';
    public const string XML_PATH_COUNTRY_ID = 'sales/enterprise_rma/country_id';
    public const string XML_PATH_CONTACT_NAME = 'sales/enterprise_rma/store_name';

    /**
     * Constants - value of is_admin field in table
     */
    public const int IS_ADMIN_STATUS_USER_TRACKING_NUMBER = 0;
    public const int IS_ADMIN_STATUS_ADMIN_TRACKING_NUMBER = 1;
    public const int IS_ADMIN_STATUS_ADMIN_LABEL = 2;
    public const int IS_ADMIN_STATUS_ADMIN_LABEL_TRACKING_NUMBER = 3;

    /**
     * Tracking info
     *
     * @var array<int|string, mixed>
     */
    protected array $_trackingInfo = [];

    /**
     * Init resource model
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_rma/shipping');
    }

    /**
     * Processing object before save data
     */
    #[\Override]
    protected function _beforeSave(): static
    {
        if ($this->getData('is_admin') === null) {
            $this->setData('is_admin', self::IS_ADMIN_STATUS_USER_TRACKING_NUMBER);
        }
        return parent::_beforeSave();
    }

    /**
     * Retrieve RMA model
     */
    public function getRma(): ?Enterprise_Rma_Model_Rma
    {
        $rma = $this->getData('rma');
        if (!$rma instanceof Enterprise_Rma_Model_Rma && $this->getData('rma_entity_id')) {
            $model = Mage::getModel('enterprise_rma/rma');
            if ($model instanceof Enterprise_Rma_Model_Rma) {
                $model->load((int) $this->getData('rma_entity_id'));
                if ($model->getId()) {
                    $rma = $model;
                    $this->setData('rma', $rma);
                }
            }
        }
        return $rma instanceof Enterprise_Rma_Model_Rma ? $rma : null;
    }

    /**
     * Prepare and do return of shipment
     */
    public function requestToShipment(): Maho\DataObject
    {
        $rma = $this->getRma();
        if (!$rma) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Invalid RMA.'));
        }

        $shipmentStoreId = (int) $rma->getStoreId();
        $storeInfoData = Mage::getStoreConfig('general/store_information', $shipmentStoreId);
        $storeInfo = new Maho\DataObject(is_array($storeInfoData) ? $storeInfoData : []);

        $order = Mage::getModel('sales/order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Invalid order.'));
        }
        $order->load((int) $rma->getOrderId());
        $shipperAddress = $order->getShippingAddress();
        $recipientAddress = Mage::helper('enterprise_rma')->getReturnAddressModel($shipmentStoreId);
        if (!$shipperAddress || !$recipientAddress) {
            Mage::throwException(
                Mage::helper('enterprise_rma')->__('Insufficient information to create shipping label(s). Please verify your Store Information and Shipping Settings.'),
            );
        }

        [$carrierCode, $shippingMethod] = explode('_', (string) $this->getData('code'), 2);

        $shipmentCarrier = Mage::helper('enterprise_rma')->getCarrier(
            (string) $this->getData('code'),
            $shipmentStoreId,
        );
        $baseCurrencyCode = Mage::app()->getStore($shipmentStoreId)->getBaseCurrencyCode();

        if (!$shipmentCarrier) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Invalid carrier: %s.', $carrierCode));
        }

        $region = Mage::getModel('directory/region');
        $shipperRegionCode = $region instanceof Mage_Directory_Model_Region
            ? $region->load($shipperAddress->getRegionId())->getCode()
            : null;

        $regionId = $recipientAddress->getRegionId();
        $recipientRegionCode = is_scalar($regionId) ? (string) $regionId : null;
        $recipientContactName = Mage::helper('enterprise_rma')->getReturnContactName($shipmentStoreId);

        if (!$recipientContactName->getData('name')
            || !$recipientContactName->getData('last_name')
            || !$recipientAddress->getCompany()
            || !$storeInfo->getData('phone')
            || !$recipientAddress->getStreet(-1)
            || !$recipientAddress->getCity()
            || !$shipperRegionCode
            || !$recipientAddress->getPostcode()
            || !$recipientAddress->getCountryId()
        ) {
            Mage::throwException(
                Mage::helper('enterprise_rma')->__('Insufficient information to create shipping label(s). Please verify your Store Information and Shipping Settings.'),
            );
        }

        $request = Mage::getModel('shipping/shipment_request');
        if (!$request instanceof Mage_Shipping_Model_Shipment_Request) {
            Mage::throwException(Mage::helper('enterprise_rma')->__('Invalid shipment request.'));
        }
        $orderShipment = Mage::getModel('sales/order_shipment');
        if ($orderShipment instanceof Mage_Sales_Model_Order_Shipment) {
            $orderShipment->setOrder($order);
            $orderShipment->setStoreId($order->getStoreId());
            $request->setOrderShipment($orderShipment);
        }

        $request->setShipperContactPersonName((string) $order->getCustomerName());
        $request->setShipperContactPersonFirstName((string) $order->getCustomerFirstname());
        $request->setShipperContactPersonLastName((string) $order->getCustomerLastname());

        $companyName = $shipperAddress->getCompany();
        if (empty($companyName)) {
            $companyName = $order->getCustomerName();
        }
        $request->setShipperContactCompanyName($companyName);
        $request->setShipperContactPhoneNumber($shipperAddress->getTelephone());
        $request->setData('shipper_email', $shipperAddress->getEmail());
        $request->setShipperAddressStreet($shipperAddress->getStreetFull());
        $request->setShipperAddressStreet1($shipperAddress->getStreet1());
        $request->setShipperAddressStreet2($shipperAddress->getStreet2());
        $request->setShipperAddressCity($shipperAddress->getCity());
        $request->setShipperAddressStateOrProvinceCode($shipperRegionCode);
        $request->setShipperAddressPostalCode($shipperAddress->getPostcode());
        $request->setShipperAddressCountryCode($shipperAddress->getCountryId());

        $request->setRecipientContactPersonName((string) $recipientContactName->getData('name'));
        $request->setRecipientContactPersonFirstName((string) $recipientContactName->getData('first_name'));
        $request->setRecipientContactPersonLastName((string) $recipientContactName->getData('last_name'));
        $request->setRecipientContactCompanyName($recipientAddress->getCompany());
        $request->setRecipientContactPhoneNumber((string) $storeInfo->getData('phone'));
        $request->setData('recipient_email', $recipientAddress->getEmail());
        $request->setRecipientAddressStreet($recipientAddress->getStreet(-1));
        $request->setRecipientAddressStreet1($recipientAddress->getStreet(1));
        $request->setRecipientAddressStreet2($recipientAddress->getStreet(2));
        $request->setRecipientAddressCity($recipientAddress->getCity());
        $request->setRecipientAddressStateOrProvinceCode($recipientRegionCode);
        $request->setData('recipient_address_region_code', $recipientRegionCode);
        $request->setRecipientAddressPostalCode($recipientAddress->getPostcode());
        $request->setRecipientAddressCountryCode($recipientAddress->getCountryId());

        $request->setShippingMethod($shippingMethod);
        $request->setPackageWeight($this->getData('weight') !== null ? (float) $this->getData('weight') : null);
        $packages = $this->getData('packages');
        $request->setPackages(is_array($packages) ? $packages : null);
        $request->setBaseCurrencyCode($baseCurrencyCode);
        $request->setStoreId($shipmentStoreId);

        $referenceData = 'RMA #' . $rma->getIncrementId() . ' P';
        $request->setData('reference_data', $referenceData);

        return $shipmentCarrier->returnOfShipment($request);
    }

    /**
     * Retrieve order related to RMA
     */
    public function getOrder(): ?Mage_Sales_Model_Order
    {
        $rma = $this->getRma();
        return $rma ? $rma->getOrder() : null;
    }

    /**
     * Retrieve store id of related RMA
     */
    public function getStoreId(): int
    {
        $rma = $this->getRma();
        return $rma ? (int) $rma->getStoreId() : 0;
    }

    /**
     * Retrieve detail for shipment track
     *
     * @return array<int|string, mixed>|string
     */
    public function getNumberDetail(): array|string
    {
        $carrierInstance = Mage::getSingleton('shipping/config')->getCarrierInstance((string) $this->getData('carrier_code'));
        if (!$carrierInstance) {
            return [
                'title'  => $this->getData('carier_title'),
                'number' => $this->getData('track_number'),
            ];
        }
        $rma = $this->getRma();
        if ($rma) {
            $carrierInstance->setStore($rma->getStoreId());
        }

        $trackingInfo = $carrierInstance->getTrackingInfo((string) $this->getData('track_number'));
        if (!$trackingInfo) {
            return Mage::helper('enterprise_rma')->__('No detail for number "%s"', (string) $this->getData('track_number'));
        }

        return $trackingInfo;
    }

    /**
     * Retrieve hash code of current order
     */
    public function getProtectCode(): string
    {
        $rma = $this->getRma();
        return $rma ? (string) $rma->getProtectCode() : '';
    }

    /**
     * Retrieves shipping label for current rma
     */
    public function getShippingLabelByRma(Enterprise_Rma_Model_Rma|int $rma): Enterprise_Rma_Model_Shipping
    {
        if ($rma instanceof Enterprise_Rma_Model_Rma) {
            $rma = (int) $rma->getId();
        }
        $collection = $this->getCollection();
        if (!$collection instanceof Enterprise_Rma_Model_Resource_Shipping_Collection) {
            throw new Mage_Core_Exception('Invalid shipping collection.');
        }
        $label = $collection
            ->addFieldToFilter('rma_entity_id', $rma)
            ->addFieldToFilter('is_admin', self::IS_ADMIN_STATUS_ADMIN_LABEL)
            ->getFirstItem();

        if ($label instanceof Enterprise_Rma_Model_Shipping && $label->getData('shipping_label')) {
            $resource = $this->getResource();
            if ($resource instanceof Enterprise_Rma_Model_Resource_Shipping) {
                $connection = $resource->getReadConnection();
                if ($connection) {
                    $label->setData(
                        'shipping_label',
                        $connection->decodeVarbinary((string) $label->getData('shipping_label')),
                    );
                }
            }
        }

        if (!$label instanceof Enterprise_Rma_Model_Shipping) {
            $label = Mage::getModel('enterprise_rma/shipping');
            if (!$label instanceof Enterprise_Rma_Model_Shipping) {
                throw new Mage_Core_Exception('Invalid shipping model.');
            }
        }
        return $label;
    }

    /**
     * Create PDF document from image string
     */
    public function createPdfFromImageString(string $imageString, ?string $filename = 'label'): string|false
    {
        $html = $this->createHtmlFromImageString($imageString);
        if (!$html) {
            return false;
        }

        $pdfModel = Mage::getModel('sales/order_pdf_invoice');
        if (!$pdfModel instanceof Mage_Sales_Model_Order_Pdf_Invoice) {
            return false;
        }
        return $pdfModel->generatePdfFromHtml($html);
    }

    /**
     * Create HTML document with embedded image
     */
    public function createHtmlFromImageString(string $imageString): string|false
    {
        $image = @imagecreatefromstring($imageString);
        if (!$image) {
            return false;
        }

        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        if ($imageData === false) {
            return false;
        }

        $dataUri = 'data:image/png;base64,' . base64_encode($imageData);

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        body { margin: 0; padding: 0; }
        .shipping-label {
            width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <img src="' . $dataUri . '" class="shipping-label" alt="Shipping Label">
</body>
</html>';
    }
}
