<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry observer model
 */
class Enterprise_GiftRegistry_Model_Observer
{
    /**
     * Module enabled flag
     */
    protected bool $_isEnabled;

    /**
     * Class constructor
     */
    public function __construct()
    {
        $this->_isEnabled = Mage::helper('enterprise_giftregistry')->isEnabled();
    }

    /**
     * Check if giftregistry is enabled
     */
    public function isGiftregistryEnabled(): bool
    {
        return $this->_isEnabled;
    }

    /**
     * Retrieve customer session model object
     */
    protected function _getSession(): Mage_Customer_Model_Session
    {
        $session = Mage::getSingleton('customer/session');
        if (!$session instanceof Mage_Customer_Model_Session) {
            throw new Mage_Core_Exception('Customer session is unavailable.');
        }
        return $session;
    }

    /**
     * Customer address data object before load processing
     * Set gift registry item id flag
     */
    #[Maho\Config\Observer(
        'customer_address_load_before',
        type: 'singleton',
        id: 'enterprise_giftregistry_address_data_before_load',
    )]
    public function addressDataBeforeLoad(Maho\Event\Observer $observer): void
    {
        $event = $observer->getEvent();
        if (!$event) {
            return;
        }
        $addressId = $event->getValue();

        if (!is_numeric($addressId) && is_string($addressId)) {
            $prefix = Mage::helper('enterprise_giftregistry')->getAddressIdPrefix();
            $registryItemId = str_replace($prefix, '', $addressId);
            $object = $event->getDataObject();
            if ($object instanceof Maho\DataObject) {
                $object->setGiftregistryItemId($registryItemId);
                $object->setCustomerAddressId($addressId);
            }
        }
    }

    /**
     * Customer address data object after load
     * Check gift registry item id flag and set shipping address data to object
     */
    #[Maho\Config\Observer(
        'customer_address_load_after',
        type: 'singleton',
        id: 'enterprise_giftregistry_address_data_after_load',
    )]
    public function addressDataAfterLoad(Maho\Event\Observer $observer): void
    {
        $object = $observer->getEvent()?->getDataObject();
        if (!$object instanceof Maho\DataObject) {
            return;
        }

        if ($registryItemId = $object->getGiftregistryItemId()) {
            $model = Mage::getModel('enterprise_giftregistry/entity');
            if (!$model instanceof Enterprise_GiftRegistry_Model_Entity) {
                return;
            }
            $model->loadByEntityItem((int) $registryItemId);
            if ($model->getId()) {
                $customerId = (int) $this->_getSession()->getCustomerId();
                $object->setId(Mage::helper('enterprise_giftregistry')->getAddressIdPrefix() . $model->getId());
                if (!$model->getCustomerId() || $model->getCustomerId() == $customerId) {
                    $object->setCustomerId($customerId);
                }
                $object->addData($model->exportAddress()->getData());
            }
        }
    }

    /**
     * Replace the posted shipping address with the gift registry shipping address when requested.
     *
     * Maho casts shipping_address_id to int in the checkout controller, so the legacy pseudo customer address
     * identifier cannot be loaded through the customer address model. The checkout request is normalized here
     * before saveShipping() imports the address form data.
     */
    #[Maho\Config\Observer(
        'controller_action_predispatch_checkout_onepage_saveshipping',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_giftregistry_prepare_shipping_address',
    )]
    public function prepareGiftRegistryShippingAddress(Maho\Event\Observer $observer): void
    {
        $action = $observer->getEvent()?->getControllerAction();
        if (!$action instanceof Mage_Core_Controller_Varien_Action) {
            return;
        }
        $request = $action->getRequest();
        $addressId = $request->getPost('shipping_address_id');
        if (!is_string($addressId)) {
            return;
        }

        $prefix = Mage::helper('enterprise_giftregistry')->getAddressIdPrefix();
        if ($prefix === '' || !str_starts_with($addressId, $prefix)) {
            return;
        }
        $registryItemId = (int) substr($addressId, strlen($prefix));
        if ($registryItemId <= 0) {
            return;
        }

        $session = Mage::getSingleton('checkout/session');
        $quote = $session instanceof Mage_Checkout_Model_Session ? $session->getQuote() : null;
        if (!$quote instanceof Mage_Sales_Model_Quote) {
            return;
        }
        $isQuoteItem = array_any($quote->getAllItems(), fn($quoteItem) => $quoteItem instanceof Mage_Sales_Model_Quote_Item
            && (int) $quoteItem->getGiftregistryItemId() === $registryItemId);
        if (!$isQuoteItem) {
            return;
        }

        $entity = Mage::getModel('enterprise_giftregistry/entity');
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            return;
        }
        $entity->loadByEntityItem($registryItemId);
        if (!$entity->getId()) {
            return;
        }

        $address = $entity->exportAddress();
        $addressData = $address->getData();
        $addressData['street'] = $address->getStreet();
        unset(
            $addressData['entity_id'],
            $addressData['parent_id'],
            $addressData['created_at'],
            $addressData['updated_at'],
            $addressData['is_active'],
        );

        $shipping = $request->getPost('shipping');
        if (!is_array($shipping)) {
            $shipping = [];
        }
        $shipping = array_merge($shipping, $addressData);
        $shipping['save_in_address_book'] = 0;
        $shipping['same_as_billing'] = 0;
        $request->setPost('shipping', $shipping);
        $request->setPost('shipping_address_id', 0);

        $quote->getShippingAddress()->setGiftregistryItemId($registryItemId);
    }

    /**
     * Hide customer address on the frontend if it is gift registry shipping address
     */
    #[Maho\Config\Observer(
        'customer_address_format',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_giftregistry_address_format_front',
    )]
    public function addressFormatFront(Maho\Event\Observer $observer): void
    {
        $this->_addressFormat($observer);
    }

    /**
     * Hide customer address in admin panel if it is gift registry shipping address
     */
    #[Maho\Config\Observer(
        'customer_address_format',
        area: 'adminhtml',
        type: 'singleton',
        id: 'enterprise_giftregistry_address_format_admin',
    )]
    public function addressFormatAdmin(Maho\Event\Observer $observer): void
    {
        if (Mage::getDesign()->getArea() == 'frontend') {
            $this->_addressFormat($observer);
        }
    }

    /**
     * Hide customer address if it is gift registry shipping address
     */
    protected function _addressFormat(Maho\Event\Observer $observer): void
    {
        $event = $observer->getEvent();
        if (!$event) {
            return;
        }
        $type = $event->getType();
        $address = $event->getAddress();

        if (!$type instanceof Maho\DataObject) {
            return;
        }
        if ($address instanceof Maho\DataObject && $address->getGiftregistryItemId()) {
            if (!$type->getPrevFormat()) {
                $type->setPrevFormat($type->getDefaultFormat());
            }
            $type->setDefaultFormat(
                Mage::helper('enterprise_giftregistry')->__("Ship to recipient's address."),
            );
        } elseif ($type->getPrevFormat()) {
            $type->setDefaultFormat($type->getPrevFormat());
        }
    }

    /**
     * Copy gift registry item id flag from quote item to order item
     */
    #[Maho\Config\Observer(
        'sales_convert_quote_item_to_order_item',
        type: 'singleton',
        id: 'enterprise_giftregistry_convert_items',
    )]
    public function convertItems(Maho\Event\Observer $observer): void
    {
        $event = $observer->getEvent();
        if (!$event) {
            return;
        }
        $orderItem = $event->getOrderItem();
        $item = $event->getItem();
        if (!$orderItem instanceof Maho\DataObject) {
            return;
        }

        if ($item instanceof Maho\DataObject) {
            if (method_exists($item, 'getQuoteItem')) {
                $quoteItem = $item->getQuoteItem();
                $registryItemId = $quoteItem instanceof Maho\DataObject ? $quoteItem->getGiftregistryItemId() : null;
            } else {
                $registryItemId = $item->getGiftregistryItemId();
            }
        } else {
            $registryItemId = null;
        }

        if ($registryItemId) {
            $orderItem->setGiftregistryItemId($registryItemId);
        }
    }

    /**
     * After place order processing, update gift registry items fulfilled qty
     */
    #[Maho\Config\Observer(
        'sales_order_place_after',
        type: 'singleton',
        id: 'enterprise_giftregistry_order_placed',
    )]
    public function orderPlaced(Maho\Event\Observer $observer): void
    {
        $order = $observer->getEvent()?->getOrder();
        if (!$order instanceof Mage_Sales_Model_Order) {
            return;
        }
        $giftRegistries = [];
        $updatedQty = [];

        foreach ($order->getAllVisibleItems() as $orderItem) {
            if (!$orderItem instanceof Mage_Sales_Model_Order_Item) {
                continue;
            }
            $registryItemId = $orderItem->getGiftregistryItemId();
            if (!$registryItemId) {
                continue;
            }
            $item = Mage::getModel('enterprise_giftregistry/item')->load($registryItemId);
            if (!$item instanceof Enterprise_GiftRegistry_Model_Item || !$item->getId()) {
                continue;
            }
            $newQty = (float) $item->getQtyFulfilled() + (float) $orderItem->getQtyOrdered();
            $item->setQtyFulfilled($newQty)->save();
            $giftRegistries[] = (int) $item->getEntityId();

            $updatedQty[$registryItemId] = [
                'ordered' => $orderItem->getQtyOrdered(),
                'fulfilled' => $newQty,
            ];
        }

        $giftRegistries = array_unique($giftRegistries);
        if ($giftRegistries !== []) {
            foreach ($giftRegistries as $registryId) {
                $entity = Mage::getModel('enterprise_giftregistry/entity')->load($registryId);
                if ($entity instanceof Enterprise_GiftRegistry_Model_Entity && $entity->getId()) {
                    $entity->sendUpdateRegistryEmail($updatedQty);
                }
            }
        }
    }

    /**
     * Save page body to cache storage
     */
    #[Maho\Config\Observer(
        'checkout_cart_product_add_after',
        area: 'frontend',
        type: 'singleton',
        id: 'enterprise_giftregistry_add_giftregistry_quote_flag',
    )]
    public function addGiftRegistryQuoteFlag(Maho\Event\Observer $observer): void
    {
        if (!$this->isGiftregistryEnabled()) {
            return;
        }
        $event = $observer->getEvent();
        if (!$event) {
            return;
        }
        $product = $event->getProduct();
        $quoteItem = $event->getQuoteItem();

        if (!$product instanceof Maho\DataObject || !$quoteItem instanceof Maho\DataObject) {
            return;
        }
        $giftregistryItemId = $product->getGiftregistryItemId();
        if (!$giftregistryItemId && $quoteItem instanceof Mage_Sales_Model_Quote_Item) {
            $buyRequestOption = $quoteItem->getOptionByCode('info_buyRequest');
            if ($buyRequestOption) {
                $buyRequestData = Mage::helper('core/string')->unserialize($buyRequestOption->getValue());
                if (is_array($buyRequestData) && !empty($buyRequestData['giftregistry_item_id'])) {
                    $giftregistryItemId = $buyRequestData['giftregistry_item_id'];
                }
            }
        }
        if ($giftregistryItemId) {
            $quoteItem->setGiftregistryItemId($giftregistryItemId);

            if ($quoteItem instanceof Mage_Sales_Model_Quote_Item) {
                $parent = $quoteItem->getParentItem();
                if ($parent) {
                    $parent->setGiftregistryItemId($giftregistryItemId);
                }
            }
        }
    }

    /**
     * Clean up gift registry items that belong to the product
     */
    #[Maho\Config\Observer(
        'catalog_product_delete_after',
        type: 'singleton',
        id: 'enterprise_giftregistry_delete_product',
    )]
    public function deleteProduct(Maho\Event\Observer $observer): void
    {
        $product = $observer->getEvent()?->getProduct();
        if (!$product instanceof Mage_Catalog_Model_Product) {
            return;
        }

        if ($product->getParentId()) {
            $productId = (int) $product->getParentId();
        } else {
            $productId = (int) $product->getId();
        }

        /** @var Enterprise_GiftRegistry_Model_Item $grItem */
        $grItem = Mage::getModel('Enterprise_GiftRegistry_Model_Item');
        if (!$grItem instanceof Enterprise_GiftRegistry_Model_Item) {
            return;
        }
        $collection = $grItem->getCollection();
        if ($collection instanceof Enterprise_GiftRegistry_Model_Resource_Item_Collection) {
            $collection->addProductFilter($productId);
            foreach ($collection->getItems() as $item) {
                if ($item instanceof Enterprise_GiftRegistry_Model_Item) {
                    $item->delete();
                }
            }
        }

        /** @var Enterprise_GiftRegistry_Model_Item_Option $options */
        $options = Mage::getModel('Enterprise_GiftRegistry_Model_Item_Option');
        if (!$options instanceof Enterprise_GiftRegistry_Model_Item_Option) {
            return;
        }
        $optionCollection = $options->getCollection();
        if (!$optionCollection instanceof Enterprise_GiftRegistry_Model_Resource_Item_Option_Collection) {
            return;
        }
        $optionCollection = $optionCollection->addProductFilter($productId);

        $itemsArray = [];
        foreach ($optionCollection->getItems() as $optionItem) {
            if ($optionItem instanceof Enterprise_GiftRegistry_Model_Item_Option) {
                $itemsArray[$optionItem->getItemId()] = $optionItem->getItemId();
            }
        }

        $collection = $grItem->getCollection();
        if (!$collection instanceof Enterprise_GiftRegistry_Model_Resource_Item_Collection) {
            return;
        }
        $collection->addItemFilter(array_keys($itemsArray));
        foreach ($collection->getItems() as $item) {
            if ($item instanceof Enterprise_GiftRegistry_Model_Item) {
                $item->delete();
            }
        }
    }
}
