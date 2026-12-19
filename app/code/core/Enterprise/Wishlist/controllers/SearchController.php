<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Multiple wishlist frontend search controller
 */
class Enterprise_Wishlist_SearchController extends Mage_Core_Controller_Front_Action
{
    /**
     * Processes localized qty (entered by user at frontend) into internal php format
     */
    protected function _processLocalizedQty(?string $qty): ?float
    {
        if ($qty === null || $qty === '') {
            return null;
        }
        $normalized = Mage::app()->getLocale()->normalizeNumber($qty);
        if ($normalized === false) {
            return null;
        }
        return $normalized < 0 ? null : $normalized;
    }

    /**
     * Check if multiple wishlist is enabled on current store before all other actions
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        if (!Mage::helper('enterprise_wishlist')->isModuleEnabled()) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        return $this;
    }

    /**
     * Get current customer session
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
     * Index action
     */
    #[Maho\Config\Route('/wishlist/search', name: 'wishlist.search.index', methods: ['GET'])]
    #[Maho\Config\Route('/wishlist/search/index', name: 'wishlist.search.indexAlias', methods: ['GET'])]
    #[Maho\Config\Route('/wishlists/search', name: 'wishlists.search.index', methods: ['GET'])]
    #[Maho\Config\Route('/wishlists/search/index', name: 'wishlists.search.indexAlias', methods: ['GET'])]
    public function indexAction(): void
    {
        $this->loadLayout();
        $this->_initLayoutMessages('customer/session');
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle(Mage::helper('enterprise_wishlist')->__('Wishlist Search'));
        }
        $this->renderLayout();
    }

    /**
     * Wishlist search action
     */
    #[Maho\Config\Route('/wishlist/search/results', name: 'wishlist.search.results', methods: ['GET'])]
    #[Maho\Config\Route('/wishlists/search/results', name: 'wishlists.search.results', methods: ['GET'])]
    public function resultsAction(): void
    {
        $this->loadLayout();

        try {
            $params = $this->getRequest()->getParam('params');
            if (!is_array($params) || empty($params['search'])) {
                Mage::throwException(
                    Mage::helper('enterprise_wishlist')->__('Please specify correct search options.'),
                );
            }

            $strategy = match ((string) $params['search']) {
                'type' => Mage::getModel('enterprise_wishlist/search_strategy_name'),
                'email' => Mage::getModel('enterprise_wishlist/search_strategy_email'),
                default => throw new Mage_Core_Exception(
                    Mage::helper('enterprise_wishlist')->__('Please specify correct search options.'),
                ),
            };
            if (!$strategy instanceof Enterprise_Wishlist_Model_Search_Strategy_Interface) {
                throw new Mage_Core_Exception(
                    Mage::helper('enterprise_wishlist')->__('Please specify correct search options.'),
                );
            }
            $strategy->setSearchParams($params);

            $search = Mage::getModel('enterprise_wishlist/search');
            if (!$search instanceof Enterprise_Wishlist_Model_Search) {
                throw new Mage_Core_Exception(
                    Mage::helper('enterprise_wishlist')->__('Could not perform search'),
                );
            }
            Mage::register('search_results', $search->getResults($strategy));
            $this->_getSession()->setData('last_wishlist_search_params', $params);
        } catch (InvalidArgumentException $e) {
            $this->_getSession()->addNotice($e->getMessage());
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception) {
            $this->_getSession()->addError(
                Mage::helper('enterprise_wishlist')->__('Could not perform search'),
            );
        }

        $this->_initLayoutMessages('customer/session');
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle(Mage::helper('enterprise_wishlist')->__('Wishlist Search'));
        }
        $this->renderLayout();
    }

    /**
     * View customer wishlist
     */
    #[Maho\Config\Route('/wishlist/search/view', name: 'wishlist.search.view', methods: ['GET'])]
    #[Maho\Config\Route('/wishlists/search/view', name: 'wishlists.search.view', methods: ['GET'])]
    public function viewAction(): void
    {
        $wishlistId = (int) $this->getRequest()->getParam('wishlist_id');
        if (!$wishlistId) {
            $this->norouteAction();
            return;
        }
        $wishlist = Mage::getModel('wishlist/wishlist');
        if (!$wishlist instanceof Mage_Wishlist_Model_Wishlist) {
            $this->norouteAction();
            return;
        }
        $wishlist->load($wishlistId);
        if (!$wishlist->getId()
            || (!$wishlist->getVisibility()
                && (int) $wishlist->getCustomerId() !== (int) $this->_getSession()->getCustomerId())
        ) {
            $this->norouteAction();
            return;
        }
        Mage::register('wishlist', $wishlist);
        $this->loadLayout();
        $block = $this->getLayout()->getBlock('customer.wishlist.info');
        if ($block) {
            $block->setData('referer_url', $this->_getRefererUrl());
        }

        $this->_initLayoutMessages(['customer/session', 'checkout/session', 'wishlist/session']);
        $this->renderLayout();
    }

    /**
     * Add wishlist item to cart
     */
    #[Maho\Config\Route('/wishlist/search/addtocart', name: 'wishlist.search.addtocart', methods: ['POST'])]
    #[Maho\Config\Route('/wishlists/search/addtocart', name: 'wishlists.search.addtocart', methods: ['POST'])]
    public function addtocartAction(): void
    {
        if (!$this->_validateFormKey()) {
            $this->_redirect('*/*');
            return;
        }

        $messages = [];
        $addedItems = [];
        $notSalable = [];
        $hasOptions = [];

        /** @var Mage_Checkout_Model_Cart $cart */
        $cart = Mage::getSingleton('checkout/cart');
        $service = Mage::getService('wishlist/wishlist');
        $request = $this->getRequest();
        $qtys = $request->getParam('qty');
        $selected = $request->getParam('selected');
        $qtys = is_array($qtys) ? $qtys : [];
        $selected = is_array($selected) ? $selected : [];

        foreach ($qtys as $itemId => $qty) {
            if (!$qty || !isset($selected[$itemId])) {
                continue;
            }
            $item = Mage::getModel('wishlist/item');
            if (!$item instanceof Mage_Wishlist_Model_Item) {
                continue;
            }
            try {
                $item->loadWithOptions((int) $itemId);
                $item->unsProduct();
                $localizedQty = $this->_processLocalizedQty(is_scalar($qty) ? (string) $qty : null);
                if ($localizedQty) {
                    $item->setQty($localizedQty);
                }

                $wishlist = Mage::getModel('wishlist/wishlist');
                if (!$wishlist instanceof Mage_Wishlist_Model_Wishlist || !$item->getWishlistId()) {
                    throw new Mage_Core_Exception('Wishlist item not found');
                }
                $wishlist->load($item->getWishlistId());
                $quote = $cart->getQuote();
                if (!$quote instanceof Mage_Sales_Model_Quote) {
                    throw new Mage_Core_Exception('Shopping cart is unavailable.');
                }
                $service->moveToCart($wishlist, $item, $quote, keepItem: true);
                $addedItems[] = $item->getProduct();
            } catch (Mage_Core_Exception $e) {
                if ($e->getCode() == Mage_Wishlist_Model_Item::EXCEPTION_CODE_NOT_SALABLE) {
                    $notSalable[] = $item;
                } elseif ($e->getCode() == Mage_Wishlist_Model_Item::EXCEPTION_CODE_HAS_REQUIRED_OPTIONS
                    || $e->getMessages(Mage_Core_Model_Message::NOTICE)
                ) {
                    $hasOptions[] = $item;
                } else {
                    $productName = $item->getProduct()->getName();
                    $messages[] = $this->__('%s for "%s".', trim($e->getMessage(), '.'), $productName);
                }
            } catch (Exception $e) {
                Mage::logException($e);
                $messages[] = Mage::helper('enterprise_wishlist')->__('Could not add item to shopping cart.');
            }
        }

        if (Mage::helper('checkout/cart')->getShouldRedirectToCart()) {
            $redirectUrl = Mage::helper('checkout/cart')->getCartUrl();
        } else {
            $redirectUrl = $this->_getRefererUrl() ?: Mage::getUrl('wishlist/index/index');
        }

        if ($notSalable) {
            $products = [];
            foreach ($notSalable as $item) {
                $products[] = '"' . $item->getProduct()->getName() . '"';
            }
            $messages[] = Mage::helper('wishlist')->__(
                'Cannot add the following product(s) to shopping cart: %s.',
                implode(', ', $products),
            );
        }

        if ($hasOptions) {
            $products = [];
            foreach ($hasOptions as $item) {
                $products[] = '"' . $item->getProduct()->getName() . '"';
            }
            $messages[] = Mage::helper('wishlist')->__(
                'Product(s) %s have required options. Each product can only be added individually.',
                implode(', ', $products),
            );
        }

        if ($messages) {
            if (count($messages) == 1 && count($hasOptions) == 1) {
                $item = $hasOptions[0];
                $redirectUrl = $item->getProductUrl();
            } else {
                $wishlistSession = Mage::getSingleton('checkout/session');
                foreach ($messages as $message) {
                    $wishlistSession->addError($message);
                }
            }
        }

        if ($addedItems) {
            $products = [];
            foreach ($addedItems as $product) {
                $products[] = '"' . $product->getName() . '"';
            }
            Mage::getSingleton('checkout/session')->addSuccess(
                Mage::helper('wishlist')->__(
                    '%d product(s) have been added to shopping cart: %s.',
                    count($addedItems),
                    implode(', ', $products),
                ),
            );
        }

        $cart->save();
        $quote = $cart->getQuote();
        if ($quote instanceof Mage_Sales_Model_Quote) {
            $quote->collectTotals();
        }

        $this->_redirectUrl($redirectUrl);
    }
}
