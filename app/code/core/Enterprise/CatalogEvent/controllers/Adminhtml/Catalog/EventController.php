<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Events Adminhtml controller
 */
class Enterprise_CatalogEvent_Adminhtml_Catalog_EventController extends Mage_Adminhtml_Controller_Action
{
    /**
     * Check is enabled module in config
     */
    #[\Override]
    public function preDispatch(): static
    {
        parent::preDispatch();
        if (!Mage::helper('enterprise_catalogevent')->isEnabled()) {
            if ($this->getRequest()->getActionName() != 'noroute') {
                $this->_forward('noroute');
            }
        }
        return $this;
    }

    /**
     * Init action breadcrumbs and active menu
     */
    protected function _initAction(): static
    {
        $this->loadLayout()
            ->_addBreadcrumb(
                Mage::helper('catalog')->__('Catalog'),
                Mage::helper('catalog')->__('Catalog'),
            )
            ->_addBreadcrumb(
                Mage::helper('enterprise_catalogevent')->__('Events'),
                Mage::helper('enterprise_catalogevent')->__('Events'),
            )
            ->_setActiveMenu('catalog/enterprise_catalogevent');
        return $this;
    }

    /**
     * Events list action
     */
    #[Maho\Config\Route('/admin/catalog_event/index')]
    public function indexAction(): void
    {
        $this->_title($this->__('Catalog'))
             ->_title($this->__('Categories'))
             ->_title($this->__('Catalog Events'));

        $this->_initAction();
        $this->renderLayout();
    }

    /**
     * New event action
     */
    #[Maho\Config\Route('/admin/catalog_event/new')]
    public function newAction(): void
    {
        $this->_forward('edit');
    }

    /**
     * Edit event action
     */
    #[Maho\Config\Route('/admin/catalog_event/edit')]
    public function editAction(): void
    {
        $this->_title($this->__('Catalog'))
             ->_title($this->__('Categories'))
             ->_title($this->__('Catalog Events'));

        $request = $this->getRequest();
        $event = Mage::getModel('enterprise_catalogevent/event')
            ->setStoreId((int) $request->getParam('store', 0));
        $eventId = $request->getParam('id', false);
        if ($eventId) {
            $event->load((int) $eventId);
        } else {
            $event->setData('category_id', (int) $request->getParam('category_id'));
        }

        $this->_title($event->getId() ? sprintf('#%s', $event->getId()) : $this->__('New Event'));

        $sessionData = Mage::getSingleton('adminhtml/session')->getEventData(true);
        if (!empty($sessionData) && is_array($sessionData)) {
            $event->addData($sessionData);
        }

        Mage::register('enterprise_catalogevent_event', $event);

        $this->_initAction();
        $layout = $this->getLayout();
        $headBlock = $layout->getBlock('head');
        if ($headBlock instanceof Mage_Page_Block_Html_Head) {
            $headBlock->setCanLoadExtJs(true);
        }
        $switchBlock = $layout->getBlock('store_switcher');
        if ($switchBlock) {
            if (!$event->getId() || Mage::app()->isSingleStoreMode()) {
                $parentBlock = $switchBlock->getParentBlock();
                if ($parentBlock) {
                    $parentBlock->unsetChild('store_switcher');
                }
            } else {
                if ($switchBlock instanceof Mage_Adminhtml_Block_Store_Switcher) {
                    $switchBlock->setDefaultStoreName(
                        Mage::helper('enterprise_catalogevent')->__('Default Values'),
                    )->setSwitchUrl(
                        $this->getUrl('*/*/*', ['_current' => true, 'store' => null]),
                    );
                }
            }
        }
        $this->renderLayout();
    }

    /**
     * Save action
     */
    #[Maho\Config\Route('/admin/catalog_event/save')]
    public function saveAction(): void
    {
        $request = $this->getRequest();
        $event = Mage::getModel('enterprise_catalogevent/event')
            ->setStoreId((int) $request->getParam('store', 0));
        $eventId = $request->getParam('id', false);
        if ($eventId) {
            $event->load((int) $eventId);
        } else {
            $event->setData('category_id', (int) $request->getParam('category_id'));
        }

        $post = $request->getPost();
        $postData = $this->_filterPostData(is_array($post) ? $post : []);

        if (!isset($postData['catalogevent']) || !is_array($postData['catalogevent'])) {
            $this->_getSession()->addError(
                Mage::helper('enterprise_catalogevent')->__('An error occurred while saving this event.'),
            );
            $this->_redirect('*/*/edit', ['_current' => true]);
            return;
        }

        $data = new Maho\DataObject($postData['catalogevent']);

        $displayState = $data->getDisplayState();
        if ($displayState !== null && !is_int($displayState) && !is_array($displayState)) {
            $displayState = (int) $displayState;
        }
        $event->setDisplayState($displayState)
            ->setStoreDateStart((string) $data->getDateStart())
            ->setStoreDateEnd((string) $data->getDateEnd())
            ->setData('sort_order', $data->getSortOrder());

        $isUploaded = false;
        $uploader = null;
        try {
            $imageFile = $_FILES['image'] ?? null;
            if (is_array($imageFile)
                && (int) ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
                && !empty($imageFile['tmp_name'])
                && is_string($imageFile['tmp_name'])
                && is_file($imageFile['tmp_name'])
            ) {
                $uploader = new Mage_Core_Model_File_Uploader('image');
                $uploader->setAllowedExtensions(['jpg', 'jpeg', 'gif', 'png']);
                $uploader->setAllowRenameFiles(true);
                $uploader->setAllowCreateFolders(true);
                $uploader->setFilesDispersion(false);
                $validator = Mage::getModel('core/file_validator_image');
                if ($validator instanceof Mage_Core_Model_File_Validator_Image) {
                    $uploader->addValidateCallback(
                        Mage_Core_Model_File_Validator_Image::NAME,
                        $validator,
                        'validate',
                    );
                }
                $isUploaded = true;
            }
        } catch (Exception) {
            // Image uploader could not be initialized; validation below reports missing fields.
        }

        $validateResult = $event->validate();
        if ($validateResult !== true) {
            foreach ($validateResult as $errorMessage) {
                $this->_getSession()->addError($errorMessage);
            }
            $this->_getSession()->setEventData($event->getData());
            $this->_redirect('*/*/edit', ['_current' => true]);
            return;
        }

        try {
            if ($data->getData('image/is_default')) {
                $event->setImage(null);
            } elseif ($data->getData('image/delete')) {
                $event->setImage('');
            } elseif ($isUploaded && $uploader !== null) {
                try {
                    $event->setImage($uploader);
                } catch (Exception) {
                    Mage::throwException(
                        Mage::helper('enterprise_catalogevent')->__('Image was not uploaded.'),
                    );
                }
            }
            $event->save();

            $this->_getSession()->addSuccess(
                Mage::helper('enterprise_catalogevent')->__('Event has been saved.'),
            );
            if ($request->getParam('_continue')) {
                $this->_redirect('*/*/edit', ['_current' => true, 'id' => $event->getId()]);
            } else {
                $this->_redirect('*/*/');
            }
        } catch (Exception $e) {
            $this->_getSession()->addError($e->getMessage());
            $this->_getSession()->setEventData($event->getData());
            $this->_redirect('*/*/edit', ['_current' => true]);
        }
    }

    /**
     * Delete action
     */
    #[Maho\Config\Route('/admin/catalog_event/delete')]
    public function deleteAction(): void
    {
        $request = $this->getRequest();
        /** @var Enterprise_CatalogEvent_Model_Event $event */
        $event = Mage::getModel('enterprise_catalogevent/event');
        $event->load((int) $request->getParam('id', false));
        if ($event->getId()) {
            try {
                $event->delete();
                $this->_getSession()->addSuccess(
                    Mage::helper('enterprise_catalogevent')->__('Event has been deleted.'),
                );
                if ($request->getParam('category')) {
                    $this->_redirect('*/catalog_category/edit', [
                        'id' => $event->getData('category_id'),
                        'clear' => 1,
                    ]);
                } else {
                    $this->_redirect('*/*/');
                }
            } catch (Exception $e) {
                $this->_getSession()->addError($e->getMessage());
                $this->_redirect('*/*/edit', ['_current' => true]);
            }
        }
    }

    /**
     * Ajax categories tree loader action
     */
    #[Maho\Config\Route('/admin/catalog_event/categoriesJson')]
    public function categoriesJsonAction(): void
    {
        $id = $this->getRequest()->getParam('id', null);
        $layout = $this->getLayout();
        $response = $this->getResponse();
        if (!$response) {
            return;
        }
        $block = $layout->createBlock('enterprise_catalogevent/adminhtml_event_edit_category');
        if ($block instanceof Enterprise_CatalogEvent_Block_Adminhtml_Event_Edit_Category) {
            $response->setBody((string) $block->getTreeArray(
                is_scalar($id) ? (int) $id : null,
                true,
                1,
            ));
        }
    }

    /**
     * Acl check for admin
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed('catalog/events');
    }

    /**
     * Filtering posted data. Converting localized data if needed
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function _filterPostData(array $data): array
    {
        if (isset($data['catalogevent']) && is_array($data['catalogevent'])) {
            $_data = $data['catalogevent'];
            $_data = $this->_filterDateTime($_data, ['date_start', 'date_end']);
            $data['catalogevent'] = $_data;
        }
        return $data;
    }
}
