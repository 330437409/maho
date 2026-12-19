<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Shipping Method Block at RMA page
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Shippingmethod extends Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Abstract
{
    /**
     * PSL Button statuses
     */
    public const int PSL_DISALLOWED = 0;
    public const int PSL_ALLOWED = 1;
    public const int PSL_DISABLED = 2;

    /**
     * Variable to store RMA instance
     */
    protected ?Enterprise_Rma_Model_Rma $_rma = null;

    #[\Override]
    protected function _construct(): void
    {
        $buttonStatus = self::PSL_DISALLOWED;
        $rma = $this->getRma();
        if ($rma && $this->_getShippingAvailability() && $rma->isAvailableForPrintLabel()) {
            $buttonStatus = self::PSL_ALLOWED;
        } elseif ($rma && $rma->getButtonDisabledStatus()) {
            $buttonStatus = self::PSL_DISABLED;
        }

        $this->setData('is_psl', $buttonStatus);
    }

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

    /**
     * Defines whether Shipping method settings allow to create shipping label
     */
    protected function _getShippingAvailability(): bool
    {
        $rma = $this->getRma();
        if (!$rma) {
            return false;
        }
        $carriers = Mage::helper('enterprise_rma')->getAllowedShippingCarriers($rma->getStoreId());
        return !empty($carriers);
    }

    /**
     * Retrieve shipment model instance
     */
    public function getShipment(): Enterprise_Rma_Model_Shipping
    {
        $shipping = Mage::getModel('enterprise_rma/shipping');
        $rma = $this->getRma();
        if (!$shipping instanceof Enterprise_Rma_Model_Shipping || !$rma) {
            throw new Mage_Core_Exception('Invalid RMA shipping model.');
        }
        return $shipping->getShippingLabelByRma($rma);
    }

    /**
     * Return price according to store
     */
    public function getShippingPrice(float|int|string|null $price): string
    {
        $rma = $this->getRma();
        if (!$rma) {
            return '';
        }
        $taxPrice = Mage::helper('tax')->getShippingPrice(
            $price !== null ? (float) $price : null,
            null,
            null,
            null,
            $rma->getStoreId(),
        );
        return (string) Mage::app()
            ->getStore($rma->getStoreId())
            ->convertPrice($taxPrice, true, false);
    }

    /**
     * Get packed products in packages
     *
     * @return array<int|string, mixed>
     */
    public function getPackages(): array
    {
        $packages = $this->getShipment()->getData('packages');
        if (is_string($packages) && $packages !== '') {
            $unserialized = @unserialize($packages, ['allowed_classes' => false]);
            return is_array($unserialized) ? $unserialized : [];
        }
        return is_array($packages) ? $packages : [];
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
        $carrierCode = $this->getShipment()->getData('carrier_code');
        if (!$carrierCode) {
            return false;
        }
        $address = $order->getShippingAddress();
        if (!$address) {
            return false;
        }
        $shipperAddressCountryCode = $address->getCountryId();
        $recipientAddressCountryCode = Mage::helper('enterprise_rma')->getReturnAddressModel($storeId)->getCountryId();

        return ($carrierCode === 'fedex' || $carrierCode === 'dhl')
            && $shipperAddressCountryCode != $recipientAddressCountryCode;
    }

    /**
     * Get print label button html
     */
    public function getPrintLabelButton(): string
    {
        $rma = $this->getRma();
        $url = $this->getUrl('*/rma/printLabel', ['id' => $rma ? $rma->getId() : null]);

        $block = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return '';
        }
        return $block->setData([
            'label'   => Mage::helper('enterprise_rma')->__('Print Shipping Label'),
            'onclick' => 'setLocation(\'' . $url . '\')',
        ])->toHtml();
    }

    /**
     * Show packages button html
     */
    public function getShowPackagesButton(): string
    {
        $block = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return '';
        }
        return $block->setData([
            'label'   => Mage::helper('enterprise_rma')->__('Show Packages'),
            'onclick' => 'showPackedWindow();',
        ])->toHtml();
    }

    /**
     * Print button for creating pdf
     */
    public function getPrintButton(): string
    {
        $rma = $this->getRma();
        $url = $this->getUrl('*/rma/printPackage', ['id' => $rma ? $rma->getId() : null]);

        $block = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return '';
        }
        return $block->setData([
            'label'   => Mage::helper('enterprise_rma')->__('Print'),
            'onclick' => 'setLocation(\'' . $url . '\')',
        ])->toHtml();
    }

    /**
     * Return name of container type by its code
     */
    public function getContainerTypeByCode(string $code): string
    {
        $rma = $this->getRma();
        $carrierCode = (string) $this->getShipment()->getData('carrier_code');
        $carrier = Mage::helper('enterprise_rma')->getCarrier($carrierCode, $rma ? $rma->getStoreId() : null);
        if ($carrier) {
            $containerTypes = $carrier->getContainerTypes();
            return isset($containerTypes[$code]) ? (string) $containerTypes[$code] : '';
        }
        return '';
    }

    /**
     * Return name of delivery confirmation type by its code
     */
    public function getDeliveryConfirmationTypeByCode(string $code): string
    {
        $rma = $this->getRma();
        if (!$rma) {
            return '';
        }
        $storeId = $rma->getStoreId();
        $countryId = Mage::helper('enterprise_rma')->getReturnAddressModel($storeId)->getCountryId();
        $carrierCode = (string) $this->getShipment()->getData('carrier_code');
        $carrier = Mage::helper('enterprise_rma')->getCarrier($carrierCode, $storeId);
        if ($carrier) {
            $params = new Maho\DataObject(['country_recipient' => $countryId]);
            $confirmationTypes = $carrier->getDeliveryConfirmationTypes($params);
            return isset($confirmationTypes[$code]) ? (string) $confirmationTypes[$code] : '';
        }
        return '';
    }

    /**
     * Display formatted price
     */
    public function displayPrice(float $price): string
    {
        $rma = $this->getRma();
        return $rma ? $rma->getOrder()->formatPriceTxt($price) : '';
    }

    /**
     * Get ordered qty of item
     */
    public function getQtyOrderedItem(int $itemId): ?int
    {
        $rma = $this->getRma();
        if (!$rma || !$itemId) {
            return null;
        }
        $item = $rma->getOrder()->getItemById($itemId);
        return $item ? (int) $item->getQtyOrdered() : null;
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
        $order = $rma->getOrder();
        $storeId = $rma->getStoreId();
        $address = $order->getShippingAddress();
        $carrierCode = (string) $this->getShipment()->getData('carrier_code');
        $carrier = Mage::helper('enterprise_rma')->getCarrier($carrierCode, $storeId);
        $countryShipper = Mage::getStoreConfig(Mage_Shipping_Model_Shipping::XML_PATH_STORE_COUNTRY_ID, $storeId);
        if ($carrier && $address) {
            $params = new Maho\DataObject([
                'method'            => $address->getCountryId(),
                'country_shipper'   => $countryShipper,
                'country_recipient' => $address->getCountryId(),
            ]);
            return $carrier->getContentTypes($params);
        }
        return [];
    }

    /**
     * Return name of content type by its code
     */
    public function getContentTypeByCode(string $code): string
    {
        $contentTypes = $this->getContentTypes();
        return isset($contentTypes[$code]) ? (string) $contentTypes[$code] : '';
    }

    public function getIsPsl(): int
    {
        return (int) $this->getData('is_psl');
    }
}
