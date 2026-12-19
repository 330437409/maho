<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift Registry customer admin controller
 */
class Enterprise_GiftRegistry_Adminhtml_Giftregistry_CustomerController extends Mage_Adminhtml_Controller_Action
{
    protected function _initEntity(string $requestParam = 'id'): Enterprise_GiftRegistry_Model_Entity
    {
        $entity = Mage::getModel('enterprise_giftregistry/entity');
        if (!$entity instanceof Enterprise_GiftRegistry_Model_Entity) {
            throw new Mage_Core_Exception('Gift registry entity model is unavailable.');
        }
        if ($entityId = $this->getRequest()->getParam($requestParam)) {
            $entity->load((int) $entityId);
            if (!$entity->getId()) {
                Mage::throwException($this->__('Wrong gift registry entity requested.'));
            }
        }
        Mage::register('current_giftregistry_entity', $entity);
        return $entity;
    }

    /**
     * Get customer gift registry grid
     */
    #[Maho\Config\Route('/admin/giftregistry_customer/grid')]
    public function gridAction(): void
    {
        $this->loadLayout();
        $this->renderLayout();
    }

    /**
     * Get customer gift registry info block
     */
    #[Maho\Config\Route('/admin/giftregistry_customer/edit')]
    public function editAction(): void
    {
        try {
            $model = $this->_initEntity();
            $customer = Mage::getModel('customer/customer')->load($model->getCustomerId());

            $this->_title($this->__('Customers'))
                ->_title($this->__('Manage Customers'))
                ->_title($customer instanceof Mage_Customer_Model_Customer ? $customer->getName() : '')
                ->_title($this->__("Edit '%s' Gift Registry", $model->getTitle()));

            $this->loadLayout()->renderLayout();
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
            $this->_redirect('*/customer/edit', [
                'id' => $this->getRequest()->getParam('customer'),
                'active_tab' => 'giftregistry',
            ]);
        } catch (Exception $e) {
            $this->_getSession()->addError($this->__('An error occurred while editing gift registry.'));
            Mage::logException($e);
            $this->_redirect('*/customer/edit', [
                'id' => $this->getRequest()->getParam('customer'),
                'active_tab' => 'giftregistry',
            ]);
        }
    }

    /**
     * Add quote items to gift registry
     */
    #[Maho\Config\Route('/admin/giftregistry_customer/add')]
    public function addAction(): void
    {
        $quoteIds = $this->getRequest()->getParam('products');
        if (!empty($quoteIds)) {
            $model = $this->_initEntity();
            try {
                $ids = is_array($quoteIds) ? $quoteIds : [$quoteIds];
                $skippedItems = $model->addQuoteItems($ids);
                if (count($ids) - $skippedItems > 0) {
                    $this->_getSession()->addSuccess(
                        $this->__('Shopping cart items have been added to gift registry.'),
                    );
                }
                if ($skippedItems) {
                    $this->_getSession()->addNotice(
                        $this->__('Virtual, Downloadable, and virtual Gift Card products cannot be added to gift registries.'),
                    );
                }
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
                $this->_redirect('*/*/edit', ['id' => $model->getId()]);
                return;
            } catch (Exception $e) {
                $this->_getSession()->addError($this->__('Failed to add shopping cart items to gift registry.'));
                Mage::logException($e);
            }
            $this->_redirect('*/*/edit', ['id' => $model->getId()]);
            return;
        }
        $this->_redirect('*/*/edit');
    }

    /**
     * Update gift registry items qty
     */
    #[Maho\Config\Route('/admin/giftregistry_customer/update')]
    public function updateAction(): void
    {
        $items = $this->getRequest()->getParam('items');
        $entity = $this->_initEntity();
        $updatedCount = 0;

        if (is_array($items)) {
            try {
                $model = Mage::getModel('enterprise_giftregistry/item');
                if (!$model instanceof Enterprise_GiftRegistry_Model_Item) {
                    throw new Mage_Core_Exception('Gift registry item model is unavailable.');
                }
                foreach ($items as $itemId => $data) {
                    if (!is_array($data) || empty($data['action'])) {
                        continue;
                    }
                    $model->load((int) $itemId);
                    if ($model->getId() && $model->getEntityId() == $entity->getId()) {
                        if ($data['action'] === 'remove') {
                            $model->delete();
                        } else {
                            $model->setQty($data['qty'] ?? 0);
                            $model->save();
                        }
                    }
                    $updatedCount++;
                }
                if ($updatedCount) {
                    $this->_getSession()->addSuccess($this->__('Gift registry items have been updated.'));
                }
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
                $this->_redirect('*/*/edit', ['id' => $entity->getId()]);
                return;
            } catch (Exception $e) {
                $this->_getSession()->addError($this->__('Failed to update gift registry items.'));
                Mage::logException($e);
            }
        }
        $this->_redirect('*/*/edit', ['id' => $entity->getId()]);
    }

    /**
     * Share gift registry action
     */
    #[Maho\Config\Route('/admin/giftregistry_customer/share')]
    public function shareAction(): void
    {
        $model = $this->_initEntity();
        $data = $this->getRequest()->getParam('emails');

        if (is_string($data) && $data !== '') {
            $emails = explode(',', $data);
            $emailsForSend = [];

            if (Mage::app()->isSingleStoreMode()) {
                $storeId = (int) Mage::app()->getStore(true)->getId();
            } else {
                $storeId = $this->getRequest()->getParam('store_id');
                $storeId = $storeId !== null ? (int) $storeId : null;
            }
            $model->setData('store_id', $storeId);

            $sentCount = 0;
            $failedCount = 0;
            try {
                foreach ($emails as $email) {
                    $email = trim($email);
                    if ($email !== '') {
                        if ($model->sendShareRegistryEmail(
                            $email,
                            $storeId,
                            (string) $this->getRequest()->getParam('message'),
                        )) {
                            $sentCount++;
                        } else {
                            $failedCount++;
                        }
                        $emailsForSend[] = $email;
                    }
                }
                if (empty($emailsForSend)) {
                    Mage::throwException($this->__('Please specify at least one email.'));
                }
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
            }

            if ($sentCount) {
                $this->_getSession()->addSuccess($this->__('%d email(s) were sent.', $sentCount));
            }
            if ($failedCount) {
                $this->_getSession()->addError(
                    $this->__('Failed to send %1$d of %2$d email(s).', $failedCount, count($emailsForSend)),
                );
            }
        }
        $this->_redirect('*/*/edit', ['id' => $model->getId()]);
    }

    /**
     * Delete gift registry action
     */
    #[Maho\Config\Route('/admin/giftregistry_customer/delete')]
    public function deleteAction(): void
    {
        $customerId = null;
        $entityId = null;
        try {
            $model = $this->_initEntity();
            $customerId = $model->getCustomerId();
            $entityId = $model->getId();
            $model->delete();
            $this->_getSession()->addSuccess($this->__('The gift registry entity has been deleted.'));
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
            $this->_redirect('*/*/edit', ['id' => $entityId]);
            return;
        } catch (Exception $e) {
            $this->_getSession()->addError($this->__('Failed to delete gift registry entity.'));
            Mage::logException($e);
        }
        $this->_redirect('*/customer/edit', ['id' => $customerId, 'active_tab' => 'giftregistry']);
    }

    /**
     * Check the permission
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        $session = Mage::getSingleton('admin/session');
        return $session instanceof Mage_Admin_Model_Session
            && $session->isAllowed('customer/enterprise_giftregistry');
    }
}
