<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA PDF block
 */
class Enterprise_Rma_Block_Order_Pdf_Rma extends Mage_Sales_Block_Order_Pdf_Abstract
{
    /**
     * Current RMA model
     */
    protected ?Enterprise_Rma_Model_Rma $_rma = null;

    /**
     * Store-depended string values of option attributes
     *
     * @var array<int|string, mixed>|null
     */
    protected ?array $_attributeOptionValues = null;

    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('enterprise/rma/pdf/rma.phtml');
    }

    public function setDocument(Enterprise_Rma_Model_Rma $rma): self
    {
        $this->_rma = $rma;
        return $this;
    }

    public function setOrder(Mage_Sales_Model_Order $order): self
    {
        $this->_order = $order;
        return $this;
    }

    public function getRma(): ?Enterprise_Rma_Model_Rma
    {
        return $this->_rma;
    }

    public function getOrder(): ?Mage_Sales_Model_Order
    {
        return $this->_order;
    }

    public function getRmaNumber(): string
    {
        return $this->_rma ? (string) $this->_rma->getIncrementId() : '';
    }

    public function getRmaStatus(): string
    {
        return $this->_rma ? $this->_rma->getStatusLabel() : '';
    }

    public function getRmaDate(): string
    {
        if (!$this->_rma) {
            return '';
        }
        $date = $this->_rma->getData('date_requested');
        return Mage::helper('core')->formatDate(is_scalar($date) ? (string) $date : null, 'medium', false);
    }

    public function getOrderNumber(): string
    {
        return $this->_order ? (string) $this->_order->getIncrementId() : '';
    }

    public function getOrderDate(): string
    {
        return $this->_order
            ? Mage::helper('core')->formatDate($this->_order->getCreatedAtStoreDate(), 'medium', false)
            : '';
    }

    public function getShippingAddress(): ?Mage_Sales_Model_Order_Address
    {
        return $this->_order ? $this->_order->getShippingAddress() : null;
    }

    public function getReturnAddress(): string
    {
        $storeId = $this->_rma ? $this->_rma->getStoreId() : null;
        return Mage::helper('enterprise_rma')->getReturnAddress('html', [], $storeId);
    }

    /**
     * @return list<Enterprise_Rma_Model_Item>
     */
    public function getItems(): array
    {
        if (!$this->_rma) {
            return [];
        }
        $items = [];
        foreach ($this->_rma->getItemsForDisplay() as $item) {
            if ($item instanceof Enterprise_Rma_Model_Item) {
                $items[] = $item;
            }
        }
        return $items;
    }

    public function getOptionAttributeStringValue(mixed $attributeValue): string
    {
        $this->_attributeOptionValues ??= Mage::helper('enterprise_rma/eav')->getAttributeOptionStringValues();
        $value = '';
        if (is_scalar($attributeValue)) {
            $value = $this->_attributeOptionValues[$attributeValue]
                ?? $this->_attributeOptionValues[(int) $attributeValue]
                ?? '';
        }
        return is_scalar($value) ? (string) $value : '';
    }

    public function getRmaQty(Enterprise_Rma_Model_Item $item): string
    {
        return (string) Mage::helper('enterprise_rma')->getQty($item);
    }

    public function getRequestedQty(Enterprise_Rma_Model_Item $item): string
    {
        $qty = $item->getData('qty_requested');
        return (string) Mage::helper('enterprise_rma')->parseQuantity(is_scalar($qty) ? $qty : null, $item);
    }

    /**
     * @return array<int|string, mixed>|false
     */
    public function getProductOptions(Enterprise_Rma_Model_Item $item): array|false
    {
        return $item->getOptions();
    }
}
