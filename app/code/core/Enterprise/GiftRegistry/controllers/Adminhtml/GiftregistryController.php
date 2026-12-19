<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry type admin controller
 */
class Enterprise_GiftRegistry_Adminhtml_GiftregistryController extends Mage_Adminhtml_Controller_Action
{
    /**
     * Init active menu and set breadcrumb
     */
    protected function _initAction(): static
    {
        $helper = Mage::helper('enterprise_giftregistry');
        $this->loadLayout()
            ->_setActiveMenu('customer/giftregistry')
            ->_addBreadcrumb($helper->__('Gift Registry'), $helper->__('Gift Registry'));

        $this->_title($this->__('Customers'))->_title($this->__('Manage Gift Registry Types'));
        return $this;
    }

    /**
     * Initialize model
     */
    protected function _initType(string $requestParam = 'id'): Enterprise_GiftRegistry_Model_Type
    {
        $type = Mage::getModel('enterprise_giftregistry/type');
        if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
            throw new Mage_Core_Exception('Gift registry type model is unavailable.');
        }
        $type->setStoreId((int) $this->getRequest()->getParam('store', 0));

        if ($typeId = $this->getRequest()->getParam($requestParam)) {
            $type->load((int) $typeId);
            if (!$type->getId()) {
                Mage::throwException($this->__('Wrong gift registry type requested.'));
            }
        }
        Mage::register('current_giftregistry_type', $type);
        return $type;
    }

    /**
     * Default action
     */
    #[Maho\Config\Route('/admin/giftregistry/index')]
    public function indexAction(): void
    {
        $this->_initAction()->renderLayout();
    }

    /**
     * Create new gift registry type
     */
    #[Maho\Config\Route('/admin/giftregistry/new')]
    public function newAction(): void
    {
        try {
            $this->_initType();
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
            $this->_redirect('*/*/');
            return;
        }

        $this->_initAction();
        $this->_title($this->__('New Gift Registry Type'));

        $block = $this->getLayout()->createBlock('enterprise_giftregistry/adminhtml_giftregistry_edit');
        if ($block instanceof Mage_Core_Block_Abstract) {
            $block->setData('form_action_url', $this->getUrl('*/*/save'));
        }
        $tabs = $this->getLayout()->createBlock('enterprise_giftregistry/adminhtml_giftregistry_edit_tabs');

        $this->_addBreadcrumb($this->__('New Type'), $this->__('New Type'));
        if ($block instanceof Mage_Core_Block_Abstract) {
            $this->_addContent($block);
        }
        if ($tabs instanceof Mage_Core_Block_Abstract) {
            $this->_addLeft($tabs);
        }
        $this->renderLayout();
    }

    /**
     * Edit gift registry type
     */
    #[Maho\Config\Route('/admin/giftregistry/edit')]
    public function editAction(): void
    {
        try {
            $model = $this->_initType();
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
            $this->_redirect('*/*/');
            return;
        }

        $this->_initAction();
        $this->_title($this->__("Edit '%s' Gift Registry Type", $model->getLabel()));

        $block = $this->getLayout()->createBlock('enterprise_giftregistry/adminhtml_giftregistry_edit');
        if ($block instanceof Mage_Core_Block_Abstract) {
            $block->setData('form_action_url', $this->getUrl('*/*/save'));
        }
        $tabs = $this->getLayout()->createBlock('enterprise_giftregistry/adminhtml_giftregistry_edit_tabs');

        $this->_addBreadcrumb($this->__('Edit Type'), $this->__('Edit Type'));
        if ($block instanceof Mage_Core_Block_Abstract) {
            $this->_addContent($block);
        }
        if ($tabs instanceof Mage_Core_Block_Abstract) {
            $this->_addLeft($tabs);
        }
        $this->renderLayout();
    }

    /**
     * Filter post data
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function _filterPostData(array $data): array
    {
        $helper = Mage::helper('enterprise_giftregistry');
        if (is_array($data['type'] ?? null) && !empty($data['type']['label'])) {
            $data['type']['label'] = $helper->stripTags($data['type']['label']);
        }
        if (!empty($data['attributes']['registry']) && is_array($data['attributes']['registry'])) {
            foreach ($data['attributes']['registry'] as &$regItem) {
                if (!is_array($regItem)) {
                    continue;
                }
                if (!empty($regItem['label'])) {
                    $regItem['label'] = $helper->stripTags($regItem['label']);
                }
                if (!empty($regItem['options']) && is_array($regItem['options'])) {
                    foreach ($regItem['options'] as &$option) {
                        if (is_array($option) && isset($option['label'])) {
                            $option['label'] = $helper->stripTags($option['label']);
                        }
                    }
                    unset($option);
                }
            }
            unset($regItem);
        }
        return $data;
    }

    /**
     * Save gift registry type
     */
    #[Maho\Config\Route('/admin/giftregistry/save')]
    public function saveAction(): void
    {
        $post = $this->getRequest()->getPost();
        if (is_array($post) && $post !== []) {
            // filtering
            $data = $this->_filterPostData($post);
            $modelId = null;
            try {
                $model = $this->_initType();
                $model->loadPost($data);
                $model->save();
                $modelId = $model->getId();
                $this->_getSession()->addSuccess($this->__('The gift registry type has been saved.'));

                if ($this->getRequest()->getParam('back', false)) {
                    $this->_redirect('*/*/edit', ['id' => $model->getId(), 'store' => $model->getStoreId()]);
                    return;
                }
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
                $this->_redirect('*/*/edit', ['id' => $modelId]);
                return;
            } catch (Exception $e) {
                $this->_getSession()->addError($this->__('Failed to save gift registry type.'));
                Mage::logException($e);
            }
        }
        $this->_redirect('*/*/');
    }

    /**
     * Delete gift registry type
     */
    #[Maho\Config\Route('/admin/giftregistry/delete')]
    public function deleteAction(): void
    {
        $typeId = null;
        try {
            $model = $this->_initType();
            $typeId = $model->getId();
            $model->delete();
            $this->_getSession()->addSuccess($this->__('The gift registry type has been deleted.'));
        } catch (Mage_Core_Exception $e) {
            $this->_getSession()->addError($e->getMessage());
            $this->_redirect('*/*/edit', ['id' => $typeId]);
            return;
        } catch (Exception $e) {
            $this->_getSession()->addError($this->__('Failed to delete gift registry type.'));
            Mage::logException($e);
        }
        $this->_redirect('*/*/');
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
