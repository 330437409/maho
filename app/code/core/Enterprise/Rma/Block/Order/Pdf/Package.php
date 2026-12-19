<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA package PDF block
 */
class Enterprise_Rma_Block_Order_Pdf_Package extends Mage_Sales_Block_Order_Pdf_Abstract
{
    /**
     * Current RMA shipping model
     */
    protected ?Enterprise_Rma_Model_Shipping $_shipping = null;

    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('enterprise/rma/pdf/package.phtml');
    }

    public function setDocument(Enterprise_Rma_Model_Shipping $shipping): self
    {
        $this->_shipping = $shipping;
        $order = $shipping->getOrder();
        if ($order) {
            $this->_order = $order;
        }
        return $this;
    }

    public function setOrder(Mage_Sales_Model_Order $order): self
    {
        $this->_order = $order;
        return $this;
    }

    public function getOrder(): ?Mage_Sales_Model_Order
    {
        return $this->_order;
    }

    public function getRma(): ?Enterprise_Rma_Model_Rma
    {
        return $this->_shipping?->getRma();
    }

    public function getShipmentNumber(): string
    {
        $rma = $this->getRma();
        return $rma ? (string) $rma->getIncrementId() : '';
    }

    public function getShipmentDate(): string
    {
        $rma = $this->getRma();
        if (!$rma) {
            return '';
        }
        $date = $rma->getData('date_requested');
        return Mage::helper('core')->formatDate(is_scalar($date) ? (string) $date : null, 'medium', false);
    }

    public function getOrderNumber(): string
    {
        return $this->_order ? (string) $this->_order->getRealOrderId() : '';
    }

    public function getOrderDate(): string
    {
        return $this->_order
            ? Mage::helper('core')->formatDate($this->_order->getCreatedAtStoreDate(), 'medium', false)
            : '';
    }

    public function getBillingAddress(): ?Mage_Sales_Model_Order_Address
    {
        return $this->_order ? $this->_order->getBillingAddress() : null;
    }

    public function getShippingAddress(): ?Mage_Sales_Model_Order_Address
    {
        return $this->_order ? $this->_order->getShippingAddress() : null;
    }

    public function getShippingMethod(): string
    {
        return $this->_order ? (string) $this->_order->getShippingDescription() : '';
    }

    /**
     * Return packages stored in RMA shipping label
     *
     * @return array<int|string, mixed>
     */
    public function getPackages(): array
    {
        if (!$this->_shipping) {
            return [];
        }
        $raw = $this->_shipping->getData('packages');
        if (is_array($raw)) {
            return $raw;
        }
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $packages = @unserialize($raw, ['allowed_classes' => false]);
        return is_array($packages) ? $packages : [];
    }

    /**
     * Render package details as HTML
     */
    public function getPackageHtml(mixed $package): string
    {
        if (!is_array($package)) {
            return '';
        }
        $params = isset($package['params']) && is_array($package['params']) ? $package['params'] : [];
        $packageObj = new Maho\DataObject($params);
        $html = '<div class="package-details">';

        $container = $packageObj->getData('container');
        if ($container) {
            $html .= '<div class="package-type">' . $this->escapeHtml((string) $container) . '</div>';
        }

        $weight = $packageObj->getData('weight');
        if ($weight) {
            $html .= '<div class="package-weight">'
                . $this->__('Weight: %s', $this->escapeHtml((string) $weight))
                . '</div>';
        }

        $dimensions = [];
        foreach (['length', 'width', 'height'] as $dimension) {
            $value = $packageObj->getData($dimension);
            if ($value) {
                $dimensions[] = (string) $value;
            }
        }
        if ($dimensions !== []) {
            $html .= '<div class="package-dimensions">'
                . $this->__('Dimensions: %s', $this->escapeHtml(implode(' x ', $dimensions)))
                . '</div>';
        }

        $customsValue = $packageObj->getData('customs_value');
        if ($customsValue) {
            $html .= '<div class="package-value">'
                . $this->__('Value: %s', $this->formatPrice((float) $customsValue))
                . '</div>';
        }

        $html .= '</div>';
        return $html;
    }

    #[\Override]
    public function formatPrice(float $price, ?string $currency = null): string
    {
        return $this->_order ? $this->_order->formatPriceTxt($price) : Mage::helper('core')->currency($price);
    }
}
