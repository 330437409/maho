<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Wishlist
 */

declare(strict_types=1);

/**
 * Multiple wishlist frontend controller
 */
class Enterprise_Wishlist_IndexController extends Mage_Wishlist_IndexController
{
    /**
     * Retrieve current wishlist instance, honoring the requested wishlist id of a multi-wishlist customer.
     */
    #[\Override]
    protected function _getWishlist(?int $wishlistId = null): Mage_Wishlist_Model_Wishlist|false
    {
        $wishlist = Mage::registry('wishlist');
        if ($wishlist instanceof Mage_Wishlist_Model_Wishlist) {
            return $wishlist;
        }

        try {
            $customerId = (int) $this->_getSession()->getCustomerId();
            $storeId = (int) Mage::app()->getStore()->getId();
            $service = $this->wishlistService();
            if (!$customerId || !$service->isEnabled($storeId)) {
                throw new Mage_Core_Exception_NoSuchEntity(
                    Mage::helper('wishlist')->__('The wishlist is not available.'),
                );
            }

            $wishlistId = $wishlistId ?: $this->getRequest()->getParam('wishlist_id');
            if ($wishlistId) {
                $wishlist = Mage::getModel('wishlist/wishlist');
                if (!$wishlist instanceof Mage_Wishlist_Model_Wishlist) {
                    throw new Mage_Core_Exception('Wishlist model is unavailable.');
                }
                $wishlist->load((int) $wishlistId);
                if (!$wishlist->getId() || (int) $wishlist->getCustomerId() !== $customerId) {
                    throw new Mage_Core_Exception_NoSuchEntity(
                        Mage::helper('wishlist')->__("Requested wishlist doesn't exist"),
                    );
                }
            } else {
                $wishlist = $service->getForCustomer($customerId, $storeId);
            }

            Mage::register('wishlist', $wishlist);
        } catch (Mage_Core_Exception $e) {
            Mage::getSingleton('wishlist/session')->addError($e->getMessage());
            return false;
        } catch (Exception $e) {
            Mage::getSingleton('wishlist/session')->addException(
                $e,
                Mage::helper('wishlist')->__('Wishlist could not be created.'),
            );
            return false;
        }

        return $wishlist;
    }

    /**
     * Check if multiple wishlist is enabled on current store before all other actions
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();

        $action = strtolower((string) $this->getRequest()->getActionName());
        $protectedActions = [
            'createwishlist',
            'editwishlist',
            'deletewishlist',
            'copyitem',
            'copyitems',
            'moveitem',
            'moveitems',
        ];
        if (!Mage::helper('enterprise_wishlist')->isMultipleEnabled() && in_array($action, $protectedActions, true)) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }

        return $this;
    }

    /**
     * Retrieve customer session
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
     * Add item to wishlist.
     * Create new wishlist if wishlist params (name, visibility) are provided.
     */
    #[Maho\Config\Route('/wishlists/index/add', name: 'wishlists.index.add', methods: ['POST'])]
    #[\Override]
    public function addAction(): void
    {
        $customerId = $this->_getSession()->getCustomerId();
        $name = $this->getRequest()->getParam('name');
        $visibility = in_array(
            $this->getRequest()->getParam('visibility', 0),
            ['on', '1', 1, true],
            true,
        ) ? 1 : 0;
        if ($name !== null) {
            try {
                $wishlist = $this->_editWishlist(
                    (int) $customerId,
                    is_string($name) ? $name : '',
                    (bool) $visibility,
                );
                $this->_getSession()->addSuccess(
                    Mage::helper('enterprise_wishlist')->__(
                        'Wishlist "%s" was successfully saved',
                        Mage::helper('core')->escapeHtml($wishlist->getName()),
                    ),
                );
                $this->getRequest()->setParam('wishlist_id', $wishlist->getId());
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
            } catch (Exception $e) {
                $this->_getSession()->addException(
                    $e,
                    Mage::helper('enterprise_wishlist')->__('Error happened during wishlist creation'),
                );
            }
        }
        parent::addAction();
    }

    /**
     * Display customer wishlist
     */
    #[Maho\Config\Route('/wishlists/index', name: 'wishlists.index.index', methods: ['GET'])]
    #[Maho\Config\Route('/wishlists/index/index', name: 'wishlists.index.indexAlias', methods: ['GET'])]
    #[\Override]
    public function indexAction(): void
    {
        /** @var Enterprise_Wishlist_Helper_Data $helper */
        $helper = Mage::helper('enterprise_wishlist');
        if (!$helper->isMultipleEnabled()) {
            $wishlistId = $this->getRequest()->getParam('wishlist_id');
            if ($wishlistId && (int) $wishlistId !== (int) $helper->getDefaultWishlist()->getId()) {
                $this->_redirectUrl($helper->getListUrl());
                return;
            }
        }
        parent::indexAction();
    }

    /**
     * Create new customer wishlist
     */
    #[Maho\Config\Route('/wishlist/index/createwishlist', name: 'wishlist.index.createwishlist', methods: ['POST'])]
    #[Maho\Config\Route('/wishlists/index/createwishlist', name: 'wishlists.index.createwishlist', methods: ['POST'])]
    public function createwishlistAction(): void
    {
        $this->_forward('editwishlist');
    }

    /**
     * Edit wishlist
     */
    protected function _editWishlist(
        int $customerId,
        string $wishlistName,
        bool $visibility = false,
        ?int $wishlistId = null,
    ): Mage_Wishlist_Model_Wishlist {
        $wishlist = Mage::getModel('wishlist/wishlist');
        if (!$wishlist instanceof Mage_Wishlist_Model_Wishlist) {
            throw new Mage_Core_Exception('Wishlist model is unavailable.');
        }

        if (!$customerId) {
            Mage::throwException(Mage::helper('enterprise_wishlist')->__('Log in to edit wishlists.'));
        }
        if ($wishlistName === '') {
            Mage::throwException(Mage::helper('enterprise_wishlist')->__('Provide wishlist name'));
        }
        if ($wishlistId) {
            $wishlist->load($wishlistId);
            if ((int) $wishlist->getCustomerId() !== $customerId) {
                Mage::throwException(
                    Mage::helper('enterprise_wishlist')->__(
                        'The wishlist is not assigned to your account and cannot be edited ',
                    ),
                );
            }
        } else {
            /** @var Enterprise_Wishlist_Helper_Data $helper */
            $helper = Mage::helper('enterprise_wishlist');
            /** @var Mage_Wishlist_Model_Resource_Wishlist_Collection $wishlistCollection */
            $wishlistCollection = Mage::getModel('wishlist/wishlist')->getCollection()
                ->filterByCustomerId($customerId);
            $limit = $helper->getWishlistLimit();
            if ($helper->isWishlistLimitReached($wishlistCollection)) {
                Mage::throwException(
                    $helper->__('Only %d wishlists can be created.', $limit),
                );
            }
            $wishlist->setCustomerId($customerId);
        }
        $wishlist->setName($wishlistName)
            ->setVisibility($visibility ? 1 : 0)
            ->generateSharingCode()
            ->save();
        return $wishlist;
    }

    /**
     * Edit wishlist properties
     */
    #[Maho\Config\Route('/wishlist/index/editwishlist', name: 'wishlist.index.editwishlist', methods: ['POST'])]
    #[Maho\Config\Route('/wishlists/index/editwishlist', name: 'wishlists.index.editwishlist', methods: ['POST'])]
    public function editwishlistAction(): void
    {
        $session = $this->_getSession();
        $customerId = (int) $session->getCustomerId();
        $nameParam = $this->getRequest()->getParam('name');
        $wishlistName = is_string($nameParam) ? $nameParam : '';
        $visibility = in_array(
            $this->getRequest()->getParam('visibility', 0),
            ['on', '1', 1, true],
            true,
        ) ? 1 : 0;
        $wishlistIdParam = $this->getRequest()->getParam('wishlist_id');
        $wishlistId = $wishlistIdParam !== null && $wishlistIdParam !== ''
            ? (int) $wishlistIdParam
            : null;
        $wishlist = null;

        try {
            $wishlist = $this->_editWishlist(
                $customerId,
                $wishlistName,
                (bool) $visibility,
                $wishlistId,
            );
            $session->addSuccess(
                Mage::helper('enterprise_wishlist')->__(
                    'Wishlist "%s" was successfully saved',
                    Mage::helper('core')->escapeHtml($wishlist->getName()),
                ),
            );
        } catch (Mage_Core_Exception $e) {
            $session->addError($e->getMessage());
        } catch (Exception $e) {
            $session->addException(
                $e,
                Mage::helper('enterprise_wishlist')->__('Error happened during wishlist creation'),
            );
        }

        if (!$wishlist || !$wishlist->getId()) {
            $session->addError('Could not create wishlist');
        }

        if ($this->getRequest()->isAjax()) {
            if (!$wishlist || !$wishlist->getId()) {
                $params = ['redirect' => Mage::getUrl('*/*')];
            } else {
                $params = ['wishlist_id' => (int) $wishlist->getId()];
            }
            $this->getResponse()->setBodyJson($params);
            return;
        }

        if (!$wishlist || !$wishlist->getId()) {
            $this->_redirect('*/*');
            return;
        }
        $this->_redirect('wishlist/index/index', ['wishlist_id' => $wishlist->getId()]);
    }

    /**
     * Delete wishlist by id
     */
    #[Maho\Config\Route('/wishlist/index/deletewishlist', name: 'wishlist.index.deletewishlist', methods: ['POST'])]
    #[Maho\Config\Route('/wishlists/index/deletewishlist', name: 'wishlists.index.deletewishlist', methods: ['POST'])]
    public function deletewishlistAction(): void
    {
        try {
            $wishlist = $this->_getWishlist();
            if (!$wishlist) {
                $this->norouteAction();
                return;
            }
            /** @var Enterprise_Wishlist_Helper_Data $helper */
            $helper = Mage::helper('enterprise_wishlist');
            if ($helper->isWishlistDefault($wishlist)) {
                Mage::throwException($helper->__('Default wishlist cannot be deleted'));
            }
            $wishlist->delete();
            Mage::helper('wishlist')->calculate();
            Mage::getSingleton('wishlist/session')->addSuccess(
                $helper->__(
                    'Wishlist "%s" has been deleted.',
                    Mage::helper('core')->escapeHtml($wishlist->getName()),
                ),
            );
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $message = Mage::helper('enterprise_wishlist')->__('An error occurred during wishlist deletion.');
            $this->_getSession()->addException($e, $message);
        }
    }

    /**
     * Build wishlist product name list string
     *
     * @param iterable<Mage_Wishlist_Model_Item> $items
     */
    protected function _joinProductNames(iterable $items): string
    {
        $names = [];
        foreach ($items as $item) {
            $names[] = '"' . $item->getProduct()->getName() . '"';
        }
        return implode(', ', $names);
    }

    /**
     * Copy item to given wishlist
     *
     * @throws InvalidArgumentException|DomainException
     */
    protected function _copyItem(
        Mage_Wishlist_Model_Item $item,
        Mage_Wishlist_Model_Wishlist $wishlist,
        ?float $qty = null,
    ): void {
        if (!$item->getId()) {
            throw new InvalidArgumentException();
        }
        if ((int) $item->getWishlistId() === (int) $wishlist->getId()) {
            throw new DomainException();
        }
        $buyRequest = $item->getBuyRequest();
        if ($qty) {
            $buyRequest->setQty($qty);
        }
        $result = $wishlist->addNewItem($item->getProduct(), $buyRequest);
        if (is_string($result)) {
            throw new Mage_Core_Exception($result);
        }
        Mage::dispatchEvent('wishlist_add_product', [
            'wishlist' => $wishlist,
            'product' => $item->getProduct(),
            'item' => $item,
        ]);
    }

    /**
     * Copy wishlist item to given wishlist
     */
    #[Maho\Config\Route('/wishlist/index/copyitem', name: 'wishlist.index.copyitem', methods: ['POST'])]
    #[Maho\Config\Route('/wishlists/index/copyitem', name: 'wishlists.index.copyitem', methods: ['POST'])]
    public function copyitemAction(): void
    {
        $session = $this->_getSession();
        $requestParams = $this->getRequest()->getParams();
        $beforeRequest = $session->getBeforeWishlistRequest();
        if ($beforeRequest) {
            $requestParams = $beforeRequest;
            $session->setBeforeWishlistRequest(null);
        }

        $wishlistId = isset($requestParams['wishlist_id']) ? (int) $requestParams['wishlist_id'] : null;
        $wishlist = $this->_getWishlist($wishlistId);
        if (!$wishlist) {
            $this->norouteAction();
            return;
        }
        $itemId = isset($requestParams['item_id']) ? (int) $requestParams['item_id'] : null;
        $qty = isset($requestParams['qty']) && is_scalar($requestParams['qty'])
            ? $this->_processLocalizedQty((string) $requestParams['qty'])
            : null;
        if ($itemId) {
            $productName = '';
            $wishlistName = (string) Mage::helper('core')->escapeHtml($wishlist->getName());
            try {
                $item = Mage::getModel('wishlist/item');
                if (!$item instanceof Mage_Wishlist_Model_Item) {
                    throw new Mage_Core_Exception('Wishlist item model is unavailable.');
                }
                $item->loadWithOptions($itemId);
                $productName = (string) Mage::helper('core')->escapeHtml($item->getProduct()->getName());

                $this->_copyItem($item, $wishlist, $qty);
                $session->addSuccess(
                    Mage::helper('enterprise_wishlist')->__(
                        '"%s" was successfully copied to %s.',
                        $productName,
                        $wishlistName,
                    ),
                );
                Mage::helper('wishlist')->calculate();
            } catch (InvalidArgumentException) {
                $session->addError(
                    Mage::helper('enterprise_wishlist')->__('Item was not found.'),
                );
            } catch (DomainException) {
                $session->addError(
                    Mage::helper('enterprise_wishlist')->__(
                        '"%s" is already present in %s.',
                        $productName,
                        $wishlistName,
                    ),
                );
            } catch (Mage_Core_Exception $e) {
                $session->addError($e->getMessage());
            } catch (Exception $e) {
                Mage::logException($e);
                if ($productName !== '') {
                    $message = Mage::helper('enterprise_wishlist')->__('Could not copy "%s".', $productName);
                } else {
                    $message = Mage::helper('enterprise_wishlist')->__('Could not copy wishlist item.');
                }
                $session->addError($message);
            }
        }
        $wishlist->save();
        $beforeUrl = $session->getBeforeWishlistUrl();
        if ($beforeUrl) {
            $this->_redirectUrl($beforeUrl);
            $session->setBeforeWishlistUrl(null);
        } else {
            $this->_redirectReferer();
        }
    }

    /**
     * Copy wishlist items to given wishlist
     */
    #[Maho\Config\Route('/wishlist/index/copyitems', name: 'wishlist.index.copyitems', methods: ['POST'])]
    #[Maho\Config\Route('/wishlists/index/copyitems', name: 'wishlists.index.copyitems', methods: ['POST'])]
    public function copyitemsAction(): void
    {
        $wishlist = $this->_getWishlist();
        if (!$wishlist) {
            $this->norouteAction();
            return;
        }
        $session = $this->_getSession();
        $itemIds = $this->getRequest()->getParam('selected', []);
        $itemIds = is_array($itemIds) ? $itemIds : [];
        $notFound = [];
        $alreadyPresent = [];
        $failed = [];
        $copied = [];
        if ($itemIds) {
            $qtys = $this->getRequest()->getParam('qty', []);
            $qtys = is_array($qtys) ? $qtys : [];
            foreach (array_keys($itemIds) as $id) {
                $item = null;
                try {
                    $item = Mage::getModel('wishlist/item');
                    if (!$item instanceof Mage_Wishlist_Model_Item) {
                        throw new Mage_Core_Exception('Wishlist item model is unavailable.');
                    }
                    $item->loadWithOptions((int) $id);

                    $qty = isset($qtys[$id]) && is_scalar($qtys[$id]) && $qtys[$id] !== ''
                        ? $this->_processLocalizedQty((string) $qtys[$id])
                        : null;
                    $this->_copyItem($item, $wishlist, $qty);
                    $copied[$id] = $item;
                } catch (InvalidArgumentException) {
                    $notFound[] = $id;
                } catch (DomainException) {
                    $alreadyPresent[$id] = $item;
                } catch (Exception $e) {
                    Mage::logException($e);
                    $failed[] = $id;
                }
            }
        }
        $wishlistName = (string) Mage::helper('core')->escapeHtml($wishlist->getName());

        $wishlist->save();

        $helper = Mage::helper('enterprise_wishlist');
        if ($notFound) {
            $session->addError($helper->__('%d items were not found.', count($notFound)));
        }
        if ($failed) {
            $session->addError($helper->__('%d items could not be copied.', count($failed)));
        }
        if ($alreadyPresent) {
            $names = (string) Mage::helper('core')->escapeHtml($this->_joinProductNames($alreadyPresent));
            $session->addError(
                $helper->__(
                    '%d items are already present in %s: %s.',
                    count($alreadyPresent),
                    $wishlistName,
                    $names,
                ),
            );
        }
        if ($copied) {
            Mage::helper('wishlist')->calculate();
            $names = (string) Mage::helper('core')->escapeHtml($this->_joinProductNames($copied));
            $session->addSuccess(
                $helper->__(
                    '%d items were copied to %s: %s.',
                    count($copied),
                    $wishlistName,
                    $names,
                ),
            );
        }
        $this->_redirectReferer();
    }

    /**
     * Move item to given wishlist.
     * Check whether item belongs to one of customer's wishlists.
     *
     * @throws InvalidArgumentException|DomainException
     */
    protected function _moveItem(
        Mage_Wishlist_Model_Item $item,
        Mage_Wishlist_Model_Wishlist $wishlist,
        Mage_Wishlist_Model_Resource_Wishlist_Collection $customerWishlists,
        ?float $qty = null,
    ): void {
        if (!$item->getId()) {
            throw new InvalidArgumentException();
        }
        if ((int) $item->getWishlistId() === (int) $wishlist->getId()) {
            throw new DomainException('', 1);
        }
        if (!$customerWishlists->getItemById((int) $item->getWishlistId())) {
            throw new DomainException('', 2);
        }

        $buyRequest = $item->getBuyRequest();
        if ($qty) {
            $buyRequest->setQty($qty);
        }
        $result = $wishlist->addNewItem($item->getProduct(), $buyRequest);
        if (is_string($result)) {
            throw new Mage_Core_Exception($result);
        }

        $qtyDiff = (float) $item->getQty() - (float) $qty;
        if ($qty && $qtyDiff > 0) {
            $item->setQty($qtyDiff);
            $item->save();
        } else {
            $item->delete();
        }
    }

    /**
     * Move wishlist item to given wishlist
     */
    #[Maho\Config\Route('/wishlist/index/moveitem', name: 'wishlist.index.moveitem', methods: ['POST'])]
    #[Maho\Config\Route('/wishlists/index/moveitem', name: 'wishlists.index.moveitem', methods: ['POST'])]
    public function moveitemAction(): void
    {
        $wishlist = $this->_getWishlist();
        if (!$wishlist) {
            $this->norouteAction();
            return;
        }
        $session = $this->_getSession();
        $itemId = $this->getRequest()->getParam('item_id');

        if ($itemId) {
            $productName = '';
            $wishlistName = (string) Mage::helper('core')->escapeHtml($wishlist->getName());
            try {
                /** @var Mage_Wishlist_Model_Resource_Wishlist_Collection $wishlists */
                $wishlists = Mage::getModel('wishlist/wishlist')->getCollection()
                    ->filterByCustomerId((int) $session->getCustomerId());

                $item = Mage::getModel('wishlist/item');
                if (!$item instanceof Mage_Wishlist_Model_Item) {
                    throw new Mage_Core_Exception('Wishlist item model is unavailable.');
                }
                $item->loadWithOptions((int) $itemId);

                $productName = (string) Mage::helper('core')->escapeHtml($item->getProduct()->getName());

                $qtyParam = $this->getRequest()->getParam('qty', null);
                $qty = is_scalar($qtyParam) && $qtyParam !== ''
                    ? $this->_processLocalizedQty((string) $qtyParam)
                    : null;
                $this->_moveItem($item, $wishlist, $wishlists, $qty);
                $session->addSuccess(
                    Mage::helper('enterprise_wishlist')->__(
                        '"%s" was successfully moved to %s.',
                        $productName,
                        $wishlistName,
                    ),
                );
                Mage::helper('wishlist')->calculate();
            } catch (InvalidArgumentException) {
                $session->addError(
                    Mage::helper('enterprise_wishlist')->__("Item with specified ID doesn't exist."),
                );
            } catch (DomainException $e) {
                if ($e->getCode() == 1) {
                    $session->addError(
                        Mage::helper('enterprise_wishlist')->__(
                            '"%s" is already present in %s.',
                            $productName,
                            $wishlistName,
                        ),
                    );
                } else {
                    $session->addError(
                        Mage::helper('enterprise_wishlist')->__('"%s" cannot be moved.', $productName),
                    );
                }
            } catch (Mage_Core_Exception $e) {
                $session->addError($e->getMessage());
            } catch (Exception $e) {
                $session->addException(
                    $e,
                    Mage::helper('enterprise_wishlist')->__('Could not move wishlist item.'),
                );
            }
        }
        $wishlist->save();
        $this->_redirectReferer();
    }

    /**
     * Move wishlist items to given wishlist
     */
    #[Maho\Config\Route('/wishlist/index/moveitems', name: 'wishlist.index.moveitems', methods: ['POST'])]
    #[Maho\Config\Route('/wishlists/index/moveitems', name: 'wishlists.index.moveitems', methods: ['POST'])]
    public function moveitemsAction(): void
    {
        $wishlist = $this->_getWishlist();
        if (!$wishlist) {
            $this->norouteAction();
            return;
        }
        $session = $this->_getSession();
        $itemIds = $this->getRequest()->getParam('selected', []);
        $itemIds = is_array($itemIds) ? $itemIds : [];
        $moved = [];
        $failed = [];
        $notFound = [];
        $notAllowed = [];
        $alreadyPresent = [];
        if ($itemIds) {
            /** @var Mage_Wishlist_Model_Resource_Wishlist_Collection $wishlists */
            $wishlists = Mage::getModel('wishlist/wishlist')->getCollection()
                ->filterByCustomerId((int) $session->getCustomerId());
            $qtys = $this->getRequest()->getParam('qty', []);
            $qtys = is_array($qtys) ? $qtys : [];

            foreach (array_keys($itemIds) as $id) {
                $item = null;
                try {
                    $item = Mage::getModel('wishlist/item');
                    if (!$item instanceof Mage_Wishlist_Model_Item) {
                        throw new Mage_Core_Exception('Wishlist item model is unavailable.');
                    }
                    $item->loadWithOptions((int) $id);

                    $qty = isset($qtys[$id]) && is_scalar($qtys[$id]) && $qtys[$id] !== ''
                        ? $this->_processLocalizedQty((string) $qtys[$id])
                        : null;
                    $this->_moveItem($item, $wishlist, $wishlists, $qty);
                    $moved[$id] = $item;
                } catch (InvalidArgumentException) {
                    $notFound[] = $id;
                } catch (DomainException $e) {
                    if ($e->getCode() == 1) {
                        $alreadyPresent[$id] = $item;
                    } else {
                        $notAllowed[$id] = $item;
                    }
                } catch (Exception $e) {
                    Mage::logException($e);
                    $failed[] = $id;
                }
            }
        }

        $wishlistName = (string) Mage::helper('core')->escapeHtml($wishlist->getName());
        $helper = Mage::helper('enterprise_wishlist');

        if ($notFound) {
            $session->addError($helper->__('%d items were not found.', count($notFound)));
        }
        if ($notAllowed) {
            $names = (string) Mage::helper('core')->escapeHtml($this->_joinProductNames($notAllowed));
            $session->addError(
                $helper->__('%d items cannot be moved: %s.', count($notAllowed), $names),
            );
        }
        if ($alreadyPresent) {
            $names = (string) Mage::helper('core')->escapeHtml($this->_joinProductNames($alreadyPresent));
            $session->addError(
                $helper->__(
                    '%d items are already present in %s: %s.',
                    count($alreadyPresent),
                    $wishlistName,
                    $names,
                ),
            );
        }
        if ($failed) {
            $session->addError($helper->__('%d items could not be moved.', count($failed)));
        }
        if ($moved) {
            Mage::helper('wishlist')->calculate();
            $names = (string) Mage::helper('core')->escapeHtml($this->_joinProductNames($moved));
            $session->addSuccess(
                $helper->__(
                    '%d items were successfully moved to %s: %s.',
                    count($moved),
                    $wishlistName,
                    $names,
                ),
            );
        }
        $this->_redirectReferer();
    }
    /**
     * Action to reconfigure wishlist item
     */
    #[Maho\Config\Route('/wishlists/index/configure/{id}', name: 'wishlists.index.configure', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[\Override]
    public function configureAction(): void
    {
        parent::configureAction();
    }

    /**
     * Action to accept new configuration for a wishlist item
     */
    #[Maho\Config\Route('/wishlists/index/updateItemOptions', name: 'wishlists.index.updateItemOptions', methods: ['POST'])]
    #[\Override]
    public function updateItemOptionsAction(): void
    {
        parent::updateItemOptionsAction();
    }

    /**
     * Update wishlist item comments
     */
    #[Maho\Config\Route('/wishlists/index/update', name: 'wishlists.index.update', methods: ['POST'])]
    #[\Override]
    public function updateAction(): void
    {
        parent::updateAction();
    }

    /**
     * Add every wishlist item to the shopping cart
     */
    #[Maho\Config\Route('/wishlists/index/allcart', name: 'wishlists.index.allcart', methods: ['POST'])]
    #[\Override]
    public function allcartAction(): void
    {
        parent::allcartAction();
    }

    /**
     * Remove item
     */
    #[Maho\Config\Route('/wishlists/index/remove', name: 'wishlists.index.remove', methods: ['POST'])]
    #[\Override]
    public function removeAction(): void
    {
        parent::removeAction();
    }

    /**
     * Add wishlist item to shopping cart and remove from wishlist
     */
    #[Maho\Config\Route('/wishlists/index/cart', name: 'wishlists.index.cart', methods: ['POST'])]
    #[\Override]
    public function cartAction(): static
    {
        return parent::cartAction();
    }

    /**
     * Add cart item to wishlist and remove from cart
     */
    #[Maho\Config\Route('/wishlists/index/fromcart', name: 'wishlists.index.fromcart', methods: ['POST'])]
    #[\Override]
    public function fromcartAction(): void
    {
        parent::fromcartAction();
    }

    /**
     * Prepare wishlist for share
     */
    #[Maho\Config\Route('/wishlists/index/share', name: 'wishlists.index.share', methods: ['GET'])]
    #[\Override]
    public function shareAction(): void
    {
        parent::shareAction();
    }

    /**
     * Share wishlist
     */
    #[Maho\Config\Route('/wishlists/index/send', name: 'wishlists.index.send', methods: ['POST'])]
    #[\Override]
    public function sendAction(): void
    {
        parent::sendAction();
    }

    /**
     * Download custom option file
     */
    #[Maho\Config\Route('/wishlists/index/downloadCustomOption', name: 'wishlists.index.downloadCustomOption', methods: ['GET'])]
    #[\Override]
    public function downloadCustomOptionAction(): void
    {
        parent::downloadCustomOptionAction();
    }
}
