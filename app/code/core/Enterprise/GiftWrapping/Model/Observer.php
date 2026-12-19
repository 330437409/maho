<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping observer model
 */
class Enterprise_GiftWrapping_Model_Observer
{
    /**
     * Prepare quote item info about gift wrapping
     *
     * @param array<string, mixed> $data
     */
    protected function _saveItemInfo(mixed $entity, array $data): static
    {
        if (!$entity instanceof Maho\DataObject) {
            return $this;
        }
        $wrappingInfo = $this->_getGiftWrappingInfo($data);
        if (isset($wrappingInfo['gw_id'])) {
            $entity->setData('gw_id', $wrappingInfo['gw_id']);
            if (method_exists($entity, 'save')) {
                $entity->save();
            }
        }
        $quote = $entity->getQuote();

        if ($quote instanceof Mage_Sales_Model_Quote) {
            $quote->getShippingAddress()->addData($wrappingInfo);
            $quote->addData($wrappingInfo);
        }
        return $this;
    }

    /**
     * Prepare entire order info about gift wrapping
     *
     * @param array<string, mixed> $data
     */
    protected function _saveOrderInfo(mixed $entity, array $data): static
    {
        if (!$entity instanceof Maho\DataObject) {
            return $this;
        }
        $wrappingInfo = $this->_getGiftWrappingInfo($data);

        $shippingAddress = $entity->getShippingAddress();
        if ($shippingAddress instanceof Maho\DataObject) {
            $shippingAddress->addData($wrappingInfo);
        }
        $entity->addData($wrappingInfo);
        if (method_exists($entity, 'save')) {
            $entity->save();
        }
        return $this;
    }

    /**
     * Get gift wrapping info
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function _getGiftWrappingInfo(array $data): array
    {
        $wrappingInfo = [];

        if (isset($data['design'])) {
            $wrapping = Mage::getModel('enterprise_giftwrapping/wrapping');
            if ($wrapping instanceof Enterprise_GiftWrapping_Model_Wrapping) {
                $wrapping->load($data['design']);
                $wrappingInfo['gw_id'] = $wrapping->getId();
            }
        }
        $wrappingInfo['gw_allow_gift_receipt'] = isset($data['allow_gift_receipt']);
        $wrappingInfo['gw_add_card'] = isset($data['add_printed_card']);

        return $wrappingInfo;
    }

    /**
     * Process gift wrapping options on checkout process
     */
    #[Maho\Config\Observer('checkout_controller_onepage_save_shipping_method', area: 'frontend', type: 'singleton', id: 'enterprise_giftwrapping_checkout_onepage_save_shipping_method')]
    #[Maho\Config\Observer('checkout_controller_multishipping_shipping_post', area: 'frontend', type: 'singleton', id: 'enterprise_giftwrapping_checkout_multishipping_shipping_post')]
    public function checkoutProcessWrappingInfo(Maho\Event\Observer $observer): static
    {
        $event = $observer->getEvent();
        if (!$event) {
            return $this;
        }
        $request = $event->getRequest();
        if (!$request instanceof Mage_Core_Controller_Request_Http) {
            return $this;
        }
        $quote = $event->getQuote();
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return $this;
        }
        $giftWrappingInfo = $request->getParam('giftwrapping');
        $giftOptionsInfo = $request->getParam('giftoptions');

        if (is_array($giftOptionsInfo)) {
            if (is_array($giftWrappingInfo)) {
                foreach ($giftWrappingInfo as $entityId => $data) {
                    if (isset($giftOptionsInfo[$entityId]) && is_array($data)) {
                        $giftOptions = $giftOptionsInfo[$entityId];
                        if (is_array($giftOptions)) {
                            $this->_setWrappingInfo($giftOptions, (int) $entityId, $quote, $data);
                        }
                    }
                }
            } else {
                foreach ($giftOptionsInfo as $entityId => $data) {
                    if (is_array($data)) {
                        $this->_setWrappingInfo($data, (int) $entityId, $quote, []);
                    }
                }
            }
        }
        return $this;
    }

    /**
     * Set wrapping info
     *
     * @param array<string, mixed> $giftOptionsInfo
     * @param array<string, mixed> $data
     */
    protected function _setWrappingInfo(
        array $giftOptionsInfo,
        int $entityId,
        Mage_Sales_Model_Quote $quote,
        array $data,
    ): void {
        if (!isset($giftOptionsInfo['type'])) {
            return;
        }
        switch ($giftOptionsInfo['type']) {
            case 'quote':
                $this->_saveOrderInfo($quote, $data);
                break;
            case 'quote_item':
                $entity = $quote->getItemById($entityId);
                if ($entity) {
                    $this->_saveItemInfo($entity, $data);
                }
                break;
            case 'quote_address':
                $entity = $quote->getAddressById($entityId);
                if ($entity) {
                    $this->_saveOrderInfo($entity, $data);
                }
                break;
            case 'quote_address_item':
                if (isset($giftOptionsInfo['address'])) {
                    $address = $quote->getAddressById((int) $giftOptionsInfo['address']);
                    if ($address) {
                        $entity = $address->getValidItemById($entityId);
                        if ($entity) {
                            $this->_saveItemInfo($entity, $data);
                        }
                    }
                }
                break;
            default:
                break;
        }
    }

    /**
     * Process admin order creation
     */
    #[Maho\Config\Observer('adminhtml_sales_order_create_process_data', area: 'adminhtml', type: 'singleton', id: 'enterprise_giftwrapping_adminhtml_sales_order_create_process_data')]
    public function processOrderCreationData(Maho\Event\Observer $observer): void
    {
        $event = $observer->getEvent();
        if (!$event) {
            return;
        }
        $orderCreateModel = $event->getOrderCreateModel();
        if (!$orderCreateModel instanceof Mage_Adminhtml_Model_Sales_Order_Create) {
            return;
        }
        $quote = $orderCreateModel->getQuote();
        $request = $event->getRequest();
        if (!is_array($request) || !isset($request['giftwrapping']) || !is_array($request['giftwrapping'])) {
            return;
        }
        foreach ($request['giftwrapping'] as $entityId => $data) {
            if (!is_array($data) || !isset($data['type'])) {
                continue;
            }
            switch ($data['type']) {
                case 'quote':
                    $this->_saveOrderInfo($quote, $data);
                    break;
                case 'quote_item':
                    $entity = $quote->getItemById((int) $entityId);
                    if ($entity) {
                        $this->_saveItemInfo($entity, $data);
                    }
                    break;
                default:
                    break;
            }
        }
    }

    /**
     * Set the flag is it new collecting totals
     */
    #[Maho\Config\Observer('sales_quote_collect_totals_before', type: 'singleton', id: 'enterprise_giftwrapping_quote_collect_totals_before')]
    public function quoteCollectTotalsBefore(Maho\Event\Observer $observer): void
    {
        $quote = $observer->getEvent()?->getQuote();
        if ($quote instanceof Mage_Sales_Model_Quote) {
            $quote->setIsNewGiftWrappingCollecting(true);
            $quote->setIsNewGiftWrappingTaxCollecting(true);
        }
    }

    /**
     * Add gift wrapping items into PayPal checkout
     */
    #[Maho\Config\Observer('paypal_prepare_line_items', type: 'singleton', id: 'enterprise_giftwrapping_paypal_prepare_line_items')]
    public function addPaypalGiftWrappingItem(Maho\Event\Observer $observer): void
    {
        $paypalCart = $observer->getEvent()?->getPaypalCart();
        if (!$paypalCart instanceof Maho\DataObject) {
            return;
        }
        $totalWrapping = 0.0;
        $totalCard = 0.0;
        $salesEntity = $paypalCart->getSalesEntity();
        if ($salesEntity instanceof Maho\DataObject) {
            foreach ($salesEntity->getAllItems() as $_item) {
                if ($_item instanceof Maho\DataObject
                    && !$_item->getParentItem()
                    && $_item->getGwId()
                    && $_item->getGwBasePrice()
                ) {
                    $totalWrapping += (float) $_item->getGwBasePrice();
                }
            }
            if ($salesEntity->getGwId() && $salesEntity->getGwBasePrice()) {
                $totalWrapping += (float) $salesEntity->getGwBasePrice();
            }
            if ($salesEntity->getGwAddCard() && $salesEntity->getGwCardBasePrice()) {
                $totalCard += (float) $salesEntity->getGwCardBasePrice();
            }
        }
        $helper = Mage::helper('enterprise_giftwrapping');
        if ($helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            $addItem = 'addItem';
            if ($totalWrapping && method_exists($paypalCart, $addItem)) {
                $paypalCart->{$addItem}($helper->__('Gift Wrapping'), 1, $totalWrapping);
            }
            if ($totalCard && method_exists($paypalCart, $addItem)) {
                $paypalCart->{$addItem}($helper->__('Printed Card'), 1, $totalCard);
            }
        }
    }

    /**
     * Set gift options available flag for items
     */
    #[Maho\Config\Observer('gift_options_prepare_items', area: 'frontend', type: 'singleton', id: 'enterprise_giftwrapping_gift_options_prepare_items')]
    public function prepareGiftOptpionsItems(Maho\Event\Observer $observer): static
    {
        $items = $observer->getEvent()?->getItems();
        if (!is_iterable($items)) {
            return $this;
        }
        $helper = Mage::helper('enterprise_giftwrapping');
        if (!$helper instanceof Enterprise_GiftWrapping_Helper_Data) {
            return $this;
        }
        foreach ($items as $item) {
            if (!$item instanceof Maho\DataObject) {
                continue;
            }
            $product = $item->getProduct();
            if (!$product instanceof Mage_Catalog_Model_Product) {
                continue;
            }
            $allowed = $product->getGiftWrappingAvailable();
            if ($helper->isGiftWrappingAvailableForProduct($allowed)
                && !$item->getIsVirtual()
            ) {
                $item->setIsGiftOptionsAvailable(true);
            }
        }
        return $this;
    }

    /**
     * Import giftwrapping data from order to quote
     */
    #[Maho\Config\Observer('sales_convert_order_to_quote', area: 'adminhtml', type: 'singleton', id: 'enterprise_giftwrapping_sales_convert_order_to_quote')]
    public function salesEventOrderToQuote(Maho\Event\Observer $observer): static
    {
        $order = $observer->getEvent()?->getOrder();
        if (!$order instanceof Mage_Sales_Model_Order) {
            return $this;
        }
        $storeId = $order->getStore()->getId();
        // Do not import giftwrapping data if order is reordered or GW is not available for order
        $giftWrappingHelper = Mage::helper('enterprise_giftwrapping');
        if (!$giftWrappingHelper instanceof Enterprise_GiftWrapping_Helper_Data
            || $order->getReordered()
            || !$giftWrappingHelper->isGiftWrappingAvailableForOrder($storeId)
        ) {
            return $this;
        }
        $quote = $observer->getEvent()?->getQuote();
        if ($quote instanceof Mage_Sales_Model_Quote) {
            $quote->setGwId($order->getGwId())
                ->setGwAllowGiftReceipt($order->getGwAllowGiftReceipt())
                ->setGwAddCard($order->getGwAddCard());
        }
        return $this;
    }

    /**
     * Import giftwrapping data from order item to quote item
     */
    #[Maho\Config\Observer('sales_convert_order_item_to_quote_item', area: 'adminhtml', type: 'singleton', id: 'enterprise_giftwrapping_sales_convert_order_item_to_quote_item')]
    public function salesEventOrderItemToQuoteItem(Maho\Event\Observer $observer): static
    {
        $orderItem = $observer->getEvent()?->getOrderItem();
        if (!$orderItem instanceof Mage_Sales_Model_Order_Item) {
            return $this;
        }
        // Do not import giftwrapping data if order is reordered or GW is not available for items
        $order = $orderItem->getOrder();
        $giftWrappingHelper = Mage::helper('enterprise_giftwrapping');
        if (!$giftWrappingHelper instanceof Enterprise_GiftWrapping_Helper_Data) {
            return $this;
        }
        if ($order instanceof Mage_Sales_Model_Order
            && ($order->getReordered()
                || !$giftWrappingHelper->isGiftWrappingAvailableForItems($order->getStore()->getId()))
        ) {
            return $this;
        }
        $quoteItem = $observer->getEvent()?->getQuoteItem();
        if ($quoteItem instanceof Maho\DataObject) {
            $quoteItem->setGwId($orderItem->getGwId())
                ->setGwBasePrice($orderItem->getGwBasePrice())
                ->setGwPrice($orderItem->getGwPrice())
                ->setGwBaseTaxAmount($orderItem->getGwBaseTaxAmount())
                ->setGwTaxAmount($orderItem->getGwTaxAmount());
        }
        return $this;
    }

    /**
     * Add gift wrapping info for item to pdf (invoice, creditmemo)
     */
    #[Maho\Config\Observer('pdf_item_draw_after', type: 'singleton', id: 'enterprise_giftwrapping_pdf_item_draw_after')]
    public function addGiftWrappingInfoForItemToPdf(Maho\Event\Observer $observer): void
    {
        $entityItem = $observer->getEvent()?->getEntityItem();
        if (!$entityItem instanceof Maho\DataObject) {
            return;
        }
        $orderItem = $entityItem->getOrderItem();
        if (!$orderItem instanceof Maho\DataObject || !$orderItem->getGwPrice()) {
            return;
        }

        $transportObject = $observer->getEvent()?->getTransportObject();
        if (!$transportObject instanceof Maho\DataObject) {
            return;
        }
        $rendererTypeList = $transportObject->getRendererTypeList();
        if (!is_array($rendererTypeList)) {
            $rendererTypeList = [];
        }
        $rendererTypeList['giftwrapping'] = 'giftwrapping';
        $transportObject->setRendererTypeList($rendererTypeList);
    }
}
