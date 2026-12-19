<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA return order info block
 */
class Enterprise_Rma_Block_Return_Info extends Mage_Core_Block_Template
{
    /**
     * @var array<string, Maho\DataObject>
     */
    protected array $_links = [];

    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setTemplate('rma/return/info.phtml');
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        parent::_prepareLayout();
        $headBlock = $this->getLayout()?->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle($this->__('Order # %s', $this->getOrder()->getRealOrderId()));
        }
        $paymentBlock = Mage::helper('payment')->getInfoBlock($this->getOrder()->getPayment());
        $this->setChild('payment_info', $paymentBlock);
        return $this;
    }

    public function getPaymentInfoHtml(): string
    {
        return $this->getChildHtml('payment_info');
    }

    public function getOrder(): Mage_Sales_Model_Order
    {
        $order = Mage::registry('current_order');
        if (!$order instanceof Mage_Sales_Model_Order) {
            throw new Mage_Core_Exception('Current order is not defined.');
        }
        return $order;
    }

    public function addLink(string $name, string $path, string $label): static
    {
        $this->_links[$name] = new Maho\DataObject([
            'name'  => $name,
            'label' => $label,
            'url'   => empty($path) ? '' : Mage::getUrl($path, ['order_id' => $this->getOrder()->getId()]),
        ]);
        return $this;
    }

    /**
     * @return array<string, Maho\DataObject>
     */
    public function getLinks(): array
    {
        $this->checkLinks();
        return $this->_links;
    }

    private function checkLinks(): void
    {
        $order = $this->getOrder();
        if (!$order->hasInvoices()) {
            unset($this->_links['invoice']);
        }
        if (!$order->hasShipments()) {
            unset($this->_links['shipment']);
        }
        if (!$order->hasCreditmemos()) {
            unset($this->_links['creditmemo']);
        }
    }

    public function getReorderUrl(Mage_Sales_Model_Order $order): string
    {
        $currentOrder = $this->getOrder();
        return $this->getUrl('sales/guest/reorder', ['order_id' => $currentOrder->getId()]);
    }

    public function getPrintUrl(Mage_Sales_Model_Order $order): string
    {
        $currentOrder = $this->getOrder();
        return $this->getUrl('sales/guest/print', ['order_id' => $currentOrder->getId()]);
    }
}
