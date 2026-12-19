<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry frontend controller
 */
class Enterprise_GiftRegistry_ViewController extends Mage_Core_Controller_Front_Action
{
    /**
     * Check if gift registry is enabled on current store before all other actions
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        if (!Mage::helper('enterprise_giftregistry')->isEnabled()) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        return $this;
    }

    /**
     * View giftregistry list in 'My Account' section
     */
    #[Maho\Config\Route('/giftregistry/view/index', name: 'enterprise.giftregistry.view.index', methods: ['GET'])]
    public function indexAction(): void
    {
        $entity = Mage::getModel('enterprise_giftregistry/entity');
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            $this->_forward('noroute');
            return;
        }
        $entity->loadByUrlKey((string) $this->getRequest()->getParam('id'));
        if (!$entity->getId() || !$entity->getCustomerId() || !$entity->getTypeId() || !$entity->getIsActive()) {
            $this->_forward('noroute');
            return;
        }

        /** @var Mage_Customer_Model_Customer $customer */
        $customer = Mage::getModel('customer/customer');
        $customer->load($entity->getCustomerId());
        $entity->setCustomer($customer);
        Mage::register('current_entity', $entity);

        $this->loadLayout();
        $this->_initLayoutMessages('customer/session');
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle(Mage::helper('enterprise_giftregistry')->__('Gift Registry Info'));
        }
        $this->renderLayout();
    }

    /**
     * Add specified gift registry items to quote
     */
    #[Maho\Config\Route('/giftregistry/view/addToCart', name: 'enterprise.giftregistry.view.addToCart', methods: ['POST'])]
    public function addToCartAction(): void
    {
        $items = $this->getRequest()->getParam('items');

        if (!$items || !$this->_validateFormKey()) {
            $this->_redirect('*/*', ['_current' => true]);
            return;
        }
        /** @var Mage_Checkout_Model_Cart $cart */
        $cart = Mage::getSingleton('checkout/cart');
        /** @var Mage_Customer_Model_Session $session */
        $session = Mage::getSingleton('customer/session');
        $success = false;

        try {
            if (!$cart instanceof Mage_Checkout_Model_Cart) {
                throw new Mage_Core_Exception('Shopping cart is unavailable.');
            }
            if (!is_array($items)) {
                $items = [];
            }
            $count = 0;
            foreach ($items as $itemId => $itemInfo) {
                if (!is_array($itemInfo)) {
                    continue;
                }
                $item = Mage::getModel('enterprise_giftregistry/item')->load((int) $itemId);
                if (!$item instanceof Enterprise_GiftRegistry_Model_Item) {
                    continue;
                }
                $optionModel = Mage::getModel('enterprise_giftregistry/item_option');
                if (!$optionModel instanceof Enterprise_GiftRegistry_Model_Item_Option) {
                    continue;
                }
                $optionCollection = $optionModel->getCollection();
                if (!$optionCollection instanceof Enterprise_GiftRegistry_Model_Resource_Item_Option_Collection) {
                    continue;
                }
                $optionCollection->addItemFilter((int) $itemId);
                $item->setOptions($optionCollection->getOptionsByItem($item));
                $qty = (float) ($itemInfo['qty'] ?? 0);
                if (!$item->getId() || $qty < 1 || ((float) $item->getQty() <= (float) $item->getQtyFulfilled())) {
                    continue;
                }
                $item->addToCart($cart, $qty);
                $count += $qty;
            }
            $cart->save()->getQuote()->collectTotals();
            $success = true;
            if (!$count) {
                $success = false;
                $session->addError(
                    Mage::helper('enterprise_giftregistry')
                        ->__('Please specify the quantity of items that you want to add to cart.'),
                );
            }
        } catch (Mage_Core_Exception $e) {
            $session->addError($e->getMessage());
        } catch (Exception $e) {
            $session->addException(
                $e,
                Mage::helper('enterprise_giftregistry')->__('Cannot add item to shopping cart'),
            );
            Mage::logException($e);
        }
        if (!$success) {
            $this->_redirect('*/*', ['_current' => true]);
        } else {
            $this->_redirect('checkout/cart');
        }
    }
}
