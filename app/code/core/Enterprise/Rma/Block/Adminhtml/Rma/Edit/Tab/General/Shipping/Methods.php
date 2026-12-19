<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Shipping methods block
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Shipping_Methods extends Mage_Core_Block_Template
{
    private Enterprise_Rma_Helper_Data $rmaHelperData;

    /**
     * @var array<string, Mage_Usa_Model_Shipping_Carrier_Abstract|false>
     */
    private array $carriers = [];

    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $helper = Mage::helper('enterprise_rma');
        if (!$helper instanceof Enterprise_Rma_Helper_Data) {
            throw new Mage_Core_Exception('Invalid RMA helper.');
        }
        $this->rmaHelperData = $helper;
        $this->setData('shipping_methods', $this->getAvailableShippingMethods());
    }

    public function getShippingPrice(float|int|string|null $price): string
    {
        $rma = Mage::registry('current_rma');
        if (!$rma instanceof Enterprise_Rma_Model_Rma) {
            return '';
        }
        $taxPrice = Mage::helper('tax')->getShippingPrice(
            $price !== null ? (float) $price : null,
            null,
            null,
            null,
            $rma->getStoreId(),
        );
        return (string) $rma->getStore()->convertPrice($taxPrice, true, false);
    }

    public function jsonData(Mage_Sales_Model_Quote_Address_Rate $method): string
    {
        $data = [
            'CarrierTitle'  => $method->getCarrierTitle(),
            'MethodTitle'   => $method->getMethodTitle(),
            'Price'         => $this->getShippingPrice($method->getPrice()),
            'PriceOriginal' => $method->getPrice(),
            'Code'          => $method->getCode(),
        ];

        return Mage::helper('core')->jsonEncode($data);
    }

    /**
     * Gets shipping method carrier by shipping method code.
     */
    private function getCarrier(string $code, int $storeId): Mage_Usa_Model_Shipping_Carrier_Abstract|false
    {
        $this->carriers[$code] ??= $this->rmaHelperData->getCarrier($code, $storeId);

        return $this->carriers[$code];
    }

    /**
     * Gets list of shipping methods which provide possibility to create shipping labels.
     *
     * @return array<int|string, Mage_Sales_Model_Quote_Address_Rate>
     */
    private function getAvailableShippingMethods(): array
    {
        $rmaModel = Mage::registry('current_rma');
        if (!$rmaModel instanceof Enterprise_Rma_Model_Rma) {
            return [];
        }
        $methods = $rmaModel->getShippingMethods();
        if (!is_array($methods)) {
            return [];
        }
        $storeId = (int) $rmaModel->getStoreId();

        $allowed = array_filter($methods, function (mixed $method) use ($storeId): bool {
            if (!$method instanceof Mage_Sales_Model_Quote_Address_Rate) {
                return false;
            }
            $carrier = $this->getCarrier((string) $method->getCode(), $storeId);
            return $carrier && $carrier->isShippingLabelsAvailable();
        });

        return $allowed;
    }
}
