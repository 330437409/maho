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
class Enterprise_GiftRegistry_IndexController extends Mage_Core_Controller_Front_Action
{
    /**
     * Only logged in users can use this functionality,
     * this function checks if user is logged in before all other actions
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        if (!Mage::helper('enterprise_giftregistry')->isEnabled()) {
            $this->norouteAction();
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
            return $this;
        }

        if (!$this->_getSession()->authenticate($this)) {
            $this->_redirectUrl(Mage::helper('customer')->getLoginUrl());
            $this->setFlag('', self::FLAG_NO_DISPATCH, true);
        }
        return $this;
    }

    /**
     * View gift registry list in 'My Account' section
     */
    #[Maho\Config\Route('/giftregistry', name: 'enterprise.giftregistry.index.index', methods: ['GET'])]
    #[Maho\Config\Route('/giftregistry/index', name: 'enterprise.giftregistry.index.indexAlias', methods: ['GET'])]
    #[Maho\Config\Route('/giftregistry/index/index', name: 'enterprise.giftregistry.index.indexDefault', methods: ['GET'])]
    public function indexAction(): void
    {
        $this->loadLayout();
        $this->_initLayoutMessages('customer/session');
        $block = $this->getLayout()->getBlock('giftregistry_list');
        if ($block && method_exists($block, 'setRefererUrl')) {
            $block->setRefererUrl($this->_getRefererUrl());
        }
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle(Mage::helper('enterprise_giftregistry')->__('Gift Registry'));
        }
        $this->renderLayout();
    }

    /**
     * Add quote items to customer active gift registry
     */
    #[Maho\Config\Route('/giftregistry/index/cart', name: 'enterprise.giftregistry.index.cart', methods: ['GET', 'POST'])]
    public function cartAction(): void
    {
        $count = 0;
        $entity = null;
        try {
            $entity = $this->_initEntity('entity');
            if ($entity->getId()) {
                $skippedItems = 0;
                $request = $this->getRequest();
                if ($request && $request->getParam('product')) { // Adding from product page
                    $entity->addItem(
                        (int) $request->getParam('product'),
                        new Maho\DataObject($request->getParams()),
                    );
                    $count = $request->getParam('qty') ? (float) $request->getParam('qty') : 1;
                } else { // Adding from cart
                    $cart = Mage::getSingleton('checkout/cart');
                    if (!$cart instanceof Mage_Checkout_Model_Cart) {
                        throw new Mage_Core_Exception('Shopping cart is unavailable.');
                    }
                    foreach ($cart->getQuote()->getAllVisibleItems() as $item) {
                        if (!Mage::helper('enterprise_giftregistry')->canAddToGiftRegistry($item)) {
                            $skippedItems++;
                            continue;
                        }
                        $entity->addItem($item);
                        $count += $item->getQty();
                        $cart->removeItem($item->getId());
                    }
                    $cart->save();
                }

                if ($count > 0) {
                    Mage::getSingleton('checkout/session')->addSuccess(
                        Mage::helper('enterprise_giftregistry')
                            ->__('%d item(s) have been added to gift registry.', $count),
                    );
                } else {
                    Mage::getSingleton('checkout/session')->addNotice(
                        Mage::helper('enterprise_giftregistry')->__('Nothing to add to gift registry.'),
                    );
                }
                if (!empty($skippedItems)) {
                    Mage::getSingleton('checkout/session')->addNotice(
                        Mage::helper('enterprise_giftregistry')->__(
                            'Virtual, Downloadable, and virtual Gift Card products cannot be added to gift registries.',
                        ),
                    );
                }
            }
        } catch (Mage_Core_Exception $e) {
            if ($e->getCode() == Enterprise_GiftRegistry_Model_Entity::EXCEPTION_CODE_HAS_REQUIRED_OPTIONS) {
                $this->_getCheckoutSession()->addError($e->getMessage());
                $this->_redirectReferer('*/*');
            } else {
                $this->_getSession()->addError($e->getMessage());
                $this->_redirect('giftregistry');
            }
            return;
        } catch (Exception) {
            Mage::getSingleton('checkout/session')->addError(
                $this->__('Failed to add shopping cart items to gift registry.'),
            );
        }

        if ($entity instanceof Enterprise_GiftRegistry_Model_Entity && $entity->getId()) {
            $this->_redirect('giftregistry/index/items', ['id' => $entity->getId()]);
        } else {
            $this->_redirect('giftregistry');
        }
    }

    /**
     * Add wishlist items to customer active gift registry action
     */
    #[Maho\Config\Route('/giftregistry/index/wishlist', name: 'enterprise.giftregistry.index.wishlist', methods: ['GET', 'POST'])]
    public function wishlistAction(): void
    {
        $itemId = $this->getRequest()->getParam('item');
        $redirectParams = [];
        if ($itemId) {
            $wishlistItem = null;
            try {
                $entity = $this->_initEntity('entity');
                $wishlistItem = Mage::getModel('wishlist/item')
                    ->loadWithOptions((int) $itemId, 'info_buyRequest');
                if (!$wishlistItem instanceof Mage_Wishlist_Model_Item) {
                    throw new Mage_Core_Exception('Wishlist item model is unavailable.');
                }
                $entity->addItem((int) $wishlistItem->getProductId(), $wishlistItem->getBuyRequest());
                $this->_getSession()->addSuccess(
                    Mage::helper('enterprise_giftregistry')
                        ->__('Wishlist item have been added to gift registry.'),
                );
                $redirectParams['wishlist_id'] = $wishlistItem->getWishlistId();
            } catch (Mage_Core_Exception $e) {
                if ($e->getCode() == Enterprise_GiftRegistry_Model_Entity::EXCEPTION_CODE_HAS_REQUIRED_OPTIONS
                    && $wishlistItem instanceof Mage_Wishlist_Model_Item
                ) {
                    $product = Mage::getModel('catalog/product')->load((int) $wishlistItem->getProductId());
                    $query = [
                        'options' => Enterprise_GiftRegistry_Block_Product_View::FLAG,
                        'entity' => $this->getRequest()->getParam('entity'),
                    ];
                    if ($product instanceof Mage_Catalog_Model_Product) {
                        $this->_redirectUrl($product->getUrlModel()->getUrl($product, ['_query' => $query]));
                        return;
                    }
                }
                $this->_getSession()->addError($e->getMessage());
                $this->_redirect('giftregistry');
                return;
            } catch (Exception) {
                $this->_getSession()->addError($this->__('Failed to add wishlist items to gift registry.'));
            }
        }

        $this->_redirect('wishlist', $redirectParams);
    }

    /**
     * Delete selected gift registry entity
     */
    #[Maho\Config\Route('/giftregistry/index/delete', name: 'enterprise.giftregistry.index.delete', methods: ['GET', 'POST'])]
    public function deleteAction(): void
    {
        try {
            $entity = $this->_initEntity();
            if ($entity->getId()) {
                $entity->delete();
                $this->_getSession()->addSuccess(
                    Mage::helper('enterprise_giftregistry')->__('Gift registry has been deleted.'),
                );
            }
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $message = Mage::helper('enterprise_giftregistry')
                ->__('An error occurred while deleting gift registry.');
            $this->_getSession()->addException($e, $message);
        }
        $this->_redirect('*/*/');
    }

    /**
     * Share selected gift registry entity
     */
    #[Maho\Config\Route('/giftregistry/index/share', name: 'enterprise.giftregistry.index.share', methods: ['GET'])]
    public function shareAction(): void
    {
        try {
            $entity = $this->_initEntity();
            $this->loadLayout();
            $this->_initLayoutMessages('customer/session');
            $headBlock = $this->getLayout()->getBlock('head');
            if ($headBlock instanceof Mage_Page_Block_Html_Head) {
                $headBlock->setTitle(Mage::helper('enterprise_giftregistry')->__('Share Gift Registry'));
            }
            $shareBlock = $this->getLayout()->getBlock('giftregistry.customer.share');
            if ($shareBlock instanceof Enterprise_GiftRegistry_Block_Customer_Share) {
                $shareBlock->setEntity($entity);
            }
            $this->renderLayout();
            return;
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $message = Mage::helper('enterprise_giftregistry')
                ->__('An error occurred while sharing gift registry.');
            $this->_getSession()->addException($e, $message);
        }
        $this->_redirect('*/*/');
    }

    /**
     * View items of selected gift registry entity
     */
    #[Maho\Config\Route('/giftregistry/index/items', name: 'enterprise.giftregistry.index.items', methods: ['GET'])]
    public function itemsAction(): void
    {
        try {
            Mage::register('current_entity', $this->_initEntity());
            $this->loadLayout();
            $this->_initLayoutMessages('customer/session');
            $this->_initLayoutMessages('checkout/session');
            $headBlock = $this->getLayout()->getBlock('head');
            if ($headBlock instanceof Mage_Page_Block_Html_Head) {
                $headBlock->setTitle(Mage::helper('enterprise_giftregistry')->__('Gift Registry Items'));
            }
            $this->renderLayout();
            return;
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        }
        $this->_redirect('*/*/');
    }

    /**
     * Update gift registry items
     */
    #[Maho\Config\Route('/giftregistry/index/updateItems', name: 'enterprise.giftregistry.index.updateItems', methods: ['POST'])]
    public function updateItemsAction(): void
    {
        if (!$this->_validateFormKey()) {
            $this->_redirect('*/*/');
            return;
        }

        try {
            $entity = $this->_initEntity();
            if ($entity->getId()) {
                $items = $this->getRequest()->getParam('items');
                $entity->updateItems(is_array($items) ? $items : []);
                $this->_getSession()->addSuccess(
                    Mage::helper('enterprise_giftregistry')->__('The gift registry items have been updated.'),
                );
            }
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
            $this->_redirect('*/*/');
            return;
        } catch (Maho\Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception) {
            $this->_getSession()->addError($this->__('Failed to update gift registry items list.'));
        }
        $this->_redirect('*/*/items', ['_current' => true]);
    }

    /**
     * Share selected gift registry entity
     */
    #[Maho\Config\Route('/giftregistry/index/send', name: 'enterprise.giftregistry.index.send', methods: ['POST'])]
    public function sendAction(): void
    {
        if (!$this->_validateFormKey()) {
            $this->_redirect('*/*/share', ['_current' => true]);
            return;
        }

        $error = false;
        $request = $this->getRequest();
        // Escaped inside an email template
        $senderMessage = $request->getPost('sender_message');
        $senderMessage = is_scalar($senderMessage) ? (string) $senderMessage : '';
        $senderName = htmlspecialchars((string) $request->getPost('sender_name'));
        $senderEmail = htmlspecialchars((string) $request->getPost('sender_email'));

        try {
            if ($senderName !== '' && $senderMessage !== '' && $senderEmail !== '') {
                if (Mage::helper('core')->isValidEmail($senderEmail)) {
                    $emails = [];
                    $recipients = $request->getPost('recipients');
                    if (is_array($recipients)) {
                        foreach ($recipients as $recipient) {
                            if (!is_array($recipient)) {
                                continue;
                            }
                            $recipientEmail = trim((string) ($recipient['email'] ?? ''));
                            if (!Mage::helper('core')->isValidEmail($recipientEmail)) {
                                $error = Mage::helper('enterprise_giftregistry')
                                    ->__('Please input a valid recipient email address.');
                                break;
                            }

                            $recipientName = htmlspecialchars((string) ($recipient['name'] ?? ''));
                            if (empty($recipientName)) {
                                $error = Mage::helper('enterprise_giftregistry')
                                    ->__('Please input a recipient name.');
                                break;
                            }
                            $emails[] = ['email' => $recipientEmail, 'name' => $recipientName];
                        }
                    }

                    $count = 0;
                    if (count($emails) && !$error) {
                        $entity = $this->_initEntity();
                        foreach ($emails as $recipient) {
                            $sender = ['name' => $senderName, 'email' => $senderEmail];
                            if ($entity->sendShareRegistryEmail($recipient, null, $senderMessage, $sender)) {
                                $count++;
                            }
                        }
                        if ($count > 0) {
                            $this->_getSession()->addSuccess(
                                Mage::helper('enterprise_giftregistry')
                                    ->__('The gift registry has been shared for %d emails.', $count),
                            );
                        } else {
                            $this->_getSession()->addError(
                                Mage::helper('enterprise_giftregistry')->__('Failed to share gift registry.'),
                            );
                        }
                    }
                } else {
                    $error = Mage::helper('enterprise_giftregistry')
                        ->__('Please input a valid sender email address.');
                }
            } else {
                $error = Mage::helper('enterprise_giftregistry')->__("Sender data can't be empty.");
            }

            if ($error) {
                $this->_getSession()->addError((string) $error);
                $post = $request->getPost();
                $this->_getSession()->setSharingForm(is_array($post) ? $post : []);
                $this->_redirect('*/*/share', ['_current' => true]);
                return;
            }
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
        } catch (Exception $e) {
            $message = Mage::helper('enterprise_giftregistry')
                ->__('An error occurred while sending email(s).');
            $this->_getSession()->addException($e, $message);
        }
        $this->_redirect('*/*/');
    }

    /**
     * Get customer active gift registry entity
     *
     * @deprecated after 1.9.1.1
     */
    protected function _getActiveEntity(): Enterprise_GiftRegistry_Model_Entity
    {
        $entity = Mage::getModel('enterprise_giftregistry/entity');
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            throw new Mage_Core_Exception('Gift registry entity model is unavailable.');
        }
        $active = $entity->getActiveEntity((int) $this->_getSession()->getCustomerId());
        if (!$active instanceof Enterprise_GiftRegistry_Model_Entity) {
            throw new Mage_Core_Exception(Mage::helper('enterprise_giftregistry')->__('There is no active gift registries.'));
        }
        return $active;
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
     * Get current checkout session
     */
    protected function _getCheckoutSession(): Mage_Checkout_Model_Session
    {
        $session = Mage::getSingleton('checkout/session');
        if (!$session instanceof Mage_Checkout_Model_Session) {
            throw new Mage_Core_Exception('Checkout session is unavailable.');
        }
        return $session;
    }

    /**
     * View gift registry action
     */
    #[Maho\Config\Route('/giftregistry/index/view', name: 'enterprise.giftregistry.index.view', methods: ['GET'])]
    public function viewAction(): void
    {
        $urlKey = $this->getRequest()->getParam('id');
        if (is_scalar($urlKey) && (string) $urlKey !== '') {
            $this->_redirect('giftregistry/view/index', ['id' => (string) $urlKey, '_secure' => $this->getRequest()->isSecure()]);
            return;
        }
        $this->_redirect('giftregistry');
    }

    /**
     * Add select gift registry action
     */
    #[Maho\Config\Route('/giftregistry/index/addselect', name: 'enterprise.giftregistry.index.addselect', methods: ['GET'])]
    public function addSelectAction(): void
    {
        $this->loadLayout();
        $this->_initLayoutMessages('customer/session');
        $block = $this->getLayout()->getBlock('giftregistry_addselect');
        if ($block && method_exists($block, 'setRefererUrl')) {
            $block->setRefererUrl($this->_getRefererUrl());
        }
        $headBlock = $this->getLayout()->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setTitle(Mage::helper('enterprise_giftregistry')->__('Create Gift Registry'));
        }
        $this->renderLayout();
    }

    /**
     * Select gift registry type action
     */
    #[Maho\Config\Route('/giftregistry/index/edit', name: 'enterprise.giftregistry.index.edit', methods: ['GET', 'POST'])]
    public function editAction(): void
    {
        $typeId = $this->getRequest()->getParam('type_id');
        $entityId = $this->getRequest()->getParam('entity_id');
        try {
            $model = null;
            if (!$typeId) {
                if (!$entityId) {
                    $this->_redirect('*/*/');
                    return;
                }
                // editing existing entity
                $model = $this->_initEntity('entity_id');
            }

            if ($typeId && !$entityId) {
                // creating new entity
                $model = Mage::getSingleton('enterprise_giftregistry/entity');
                if (!$model instanceof Enterprise_GiftRegistry_Model_Entity
                    || $model->setTypeById((int) $typeId) === false
                ) {
                    Mage::throwException(Mage::helper('enterprise_giftregistry')->__('Incorrect gift registry type.'));
                }
            }

            if (!$model instanceof Enterprise_GiftRegistry_Model_Entity) {
                throw new Mage_Core_Exception('Gift registry entity model is unavailable.');
            }
            Mage::register('enterprise_giftregistry_entity', $model);
            Mage::register('enterprise_giftregistry_address', $model->exportAddress());

            $this->loadLayout();
            $this->_initLayoutMessages('customer/session');

            if ($model->getId()) {
                $pageTitle = Mage::helper('enterprise_giftregistry')->__('Edit Gift Registry');
            } else {
                $pageTitle = Mage::helper('enterprise_giftregistry')->__('Create Gift Registry');
            }
            $headBlock = $this->getLayout()->getBlock('head');
            if ($headBlock instanceof Mage_Page_Block_Html_Head) {
                $headBlock->setTitle($pageTitle);
            }
            $this->renderLayout();
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
            $this->_redirect('*/*/');
        }
    }

    /**
     * Create gift registry action
     */
    #[Maho\Config\Route('/giftregistry/index/editPost', name: 'enterprise.giftregistry.index.editPost', methods: ['POST'])]
    public function editPostAction(): void
    {
        $typeId = $this->getRequest()->getParam('type_id');
        if (!$typeId) {
            $this->_redirect('*/*/addselect');
            return;
        }

        if (!$this->_validateFormKey()) {
            $this->_redirect('*/*/edit', ['type_id' => $typeId]);
            return;
        }

        $data = $this->getRequest()->getPost();
        if ($this->getRequest()->isPost() && is_array($data)) {
            $entityId = $this->getRequest()->getParam('entity_id');
            $isError = false;
            $isAddAction = true;
            $model = null;
            try {
                if ($entityId) {
                    $isAddAction = false;
                    $model = $this->_initEntity('entity_id');
                }
                if ($isAddAction) {
                    $entityId = null;
                    $model = Mage::getModel('enterprise_giftregistry/entity');
                    if (!$model instanceof Enterprise_GiftRegistry_Model_Entity
                        || $model->setTypeById((int) $typeId) === false
                    ) {
                        Mage::throwException(Mage::helper('enterprise_giftregistry')->__('Incorrect Type.'));
                    }
                }
                if (!$model instanceof Enterprise_GiftRegistry_Model_Entity) {
                    throw new Mage_Core_Exception('Gift registry entity model is unavailable.');
                }

                $data = Mage::helper('enterprise_giftregistry')->filterDatesByFormat(
                    $data,
                    $model->getDateFieldArray(),
                );
                $data = is_array($data) ? $this->_filterPost($data) : [];
                $this->getRequest()->setPost($data);
                $model->importData($data, $isAddAction);

                $registrantsPost = $this->getRequest()->getPost('registrant');
                $persons = [];
                if (is_array($registrantsPost)) {
                    foreach ($registrantsPost as $registrant) {
                        if (!is_array($registrant)) {
                            continue;
                        }
                        /* @var $person Enterprise_GiftRegistry_Model_Person */
                        $person = Mage::getModel('enterprise_giftregistry/person');
                        if (!$person instanceof Enterprise_GiftRegistry_Model_Person) {
                            throw new Mage_Core_Exception('Gift registry person model is unavailable.');
                        }
                        $idField = (string) $person->getIdFieldName();
                        if ($idField !== '' && !empty($registrant[$idField])) {
                            $person->load((int) $registrant[$idField]);
                            if (!$person->getId() || $person->getEntityId() != $model->getId()) {
                                Mage::throwException(
                                    Mage::helper('enterprise_giftregistry')->__('Incorrect recipient data.'),
                                );
                            }
                        } else {
                            unset($registrant['person_id']);
                        }
                        $person->setData($registrant);
                        $errors = $person->validate();
                        if ($errors !== true) {
                            foreach ($errors as $err) {
                                $this->_getSession()->addError($err);
                            }
                            $isError = true;
                        } else {
                            $persons[] = $person;
                        }
                    }
                }
                $addressTypeOrId = $this->getRequest()->getParam('address_type_or_id');
                if (!$addressTypeOrId || $addressTypeOrId == Enterprise_GiftRegistry_Helper_Data::ADDRESS_NEW) {
                    // creating new address
                    if (!empty($data['address']) && is_array($data['address'])) {
                        /* @var $address Mage_Customer_Model_Address */
                        $address = Mage::getModel('customer/address');
                        if (!$address instanceof Mage_Customer_Model_Address) {
                            throw new Mage_Core_Exception('Customer address model is unavailable.');
                        }
                        $address->setData($data['address']);
                        $errors = $address->validate();
                        $model->importAddress($address);
                        if ($errors !== true) {
                            foreach ($errors as $err) {
                                $this->_getSession()->addError($err);
                            }
                            $isError = true;
                        }
                    } else {
                        Mage::throwException(Mage::helper('enterprise_giftregistry')->__('Address is empty.'));
                    }
                } elseif ($addressTypeOrId != Enterprise_GiftRegistry_Helper_Data::ADDRESS_NONE) {
                    // using one of existing Customer addresses
                    $addressId = $addressTypeOrId;
                    $customer = $this->_getSession()->getCustomer();
                    if (!$customer instanceof Mage_Customer_Model_Customer) {
                        throw new Mage_Core_Exception('Customer is unavailable.');
                    }
                    $address = $customer->getAddressItemById($addressId);
                    if (!$address) {
                        Mage::throwException(
                            Mage::helper('enterprise_giftregistry')->__('Incorrect address selected.'),
                        );
                    }
                    $model->importAddress($address);
                }
                $errors = $model->validate();
                if ($errors !== true) {
                    foreach ($errors as $err) {
                        $this->_getSession()->addError($err);
                    }
                    $isError = true;
                }

                if (!$isError) {
                    $model->save();
                    $entityId = $model->getId();
                    $personLeft = [];
                    foreach ($persons as $person) {
                        $person->setEntityId((int) $entityId);
                        $person->save();
                        $personLeft[] = $person->getId();
                    }
                    if (!$isAddAction) {
                        $personModel = Mage::getModel('enterprise_giftregistry/person');
                        if ($personModel instanceof Enterprise_GiftRegistry_Model_Person) {
                            $resource = $personModel->getResource();
                            if ($resource instanceof Enterprise_GiftRegistry_Model_Resource_Person) {
                                $resource->deleteOrphan((int) $entityId, $personLeft);
                            }
                        }
                    }
                    $this->_getSession()->addSuccess(
                        Mage::helper('enterprise_giftregistry')->__('Gift registry has been successfully saved.'),
                    );
                    if ($isAddAction) {
                        $model->sendNewRegistryEmail();
                    }
                }
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
                $isError = true;
            } catch (Exception $e) {
                $this->_getSession()->addError(
                    Mage::helper('enterprise_giftregistry')->__('Failed to save gift registry.'),
                );
                Mage::logException($e);
                $isError = true;
            }

            if ($isError) {
                $post = $this->getRequest()->getPost();
                $this->_getSession()->setGiftRegistryEntityFormData(is_array($post) ? $post : []);
                $params = $isAddAction ? ['type_id' => $typeId] : ['entity_id' => $entityId];
                $this->_redirect('*/*/edit', $params);
                return;
            }
            $this->_redirect('*/*/');
            return;
        }
        $this->_redirect('*/*/');
    }

    /**
     * Load gift registry entity model by request argument
     */
    protected function _initEntity(string $requestParam = 'id'): Enterprise_GiftRegistry_Model_Entity
    {
        $entity = Mage::getModel('enterprise_giftregistry/entity');
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            throw new Mage_Core_Exception('Gift registry entity model is unavailable.');
        }
        $customerId = $this->_getSession()->getCustomerId();

        if ($entityId = $this->getRequest()->getParam($requestParam)) {
            $entity->load((int) $entityId);
            if (!$entity->getId() || $entity->getCustomerId() != $customerId) {
                Mage::throwException(
                    Mage::helper('enterprise_giftregistry')->__('Wrong gift registry ID specified.'),
                );
            }
        }
        return $entity;
    }

    /**
     * Strip tags from received data
     */
    protected function _filterPost(mixed $data): mixed
    {
        if (!is_array($data)) {
            return is_scalar($data) ? strip_tags((string) $data) : $data;
        }
        foreach ($data as &$field) {
            if (!empty($field)) {
                if (!is_array($field)) {
                    if (is_scalar($field)) {
                        $field = strip_tags((string) $field);
                    }
                } else {
                    $field = $this->_filterPost($field);
                }
            }
        }
        unset($field);
        return $data;
    }
}
