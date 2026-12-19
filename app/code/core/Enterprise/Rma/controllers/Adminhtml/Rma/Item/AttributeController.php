<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA item attributes admin controller
 */
class Enterprise_Rma_Adminhtml_Rma_Item_AttributeController extends Mage_Adminhtml_Controller_Action
{
    /**
     * RMA Item Entity Type instance
     */
    protected ?Mage_Eav_Model_Entity_Type $_entityType = null;

    /**
     * Return RMA Item Entity Type instance
     */
    protected function _getEntityType(): Mage_Eav_Model_Entity_Type
    {
        if ($this->_entityType === null) {
            $entityType = Mage::getSingleton('eav/config')->getEntityType('rma_item');
            if (!$entityType instanceof Mage_Eav_Model_Entity_Type) {
                throw new Mage_Core_Exception('Invalid RMA item entity type.');
            }
            $this->_entityType = $entityType;
        }
        return $this->_entityType;
    }

    /**
     * Load layout, set breadcrumbs
     */
    protected function _initAction(): static
    {
        $this->loadLayout()
            ->_setActiveMenu('sales/rma')
            ->_addBreadcrumb(
                Mage::helper('enterprise_rma')->__('RMA'),
                Mage::helper('enterprise_rma')->__('RMA'),
            )
            ->_addBreadcrumb(
                Mage::helper('enterprise_rma')->__('Manage RMA Item Attributes'),
                Mage::helper('enterprise_rma')->__('Manage RMA Item Attributes'),
            );
        return $this;
    }

    /**
     * Retrieve RMA item attribute object
     */
    protected function _initAttribute(): Enterprise_Rma_Model_Item_Attribute
    {
        $attribute = Mage::getModel('enterprise_rma/item_attribute');
        if (!$attribute instanceof Enterprise_Rma_Model_Item_Attribute) {
            throw new Mage_Core_Exception('Invalid RMA item attribute model.');
        }
        $websiteId = $this->getRequest()->getParam('website');
        if ($websiteId) {
            $attribute->setWebsite($websiteId);
        }
        return $attribute;
    }

    /**
     * Attributes grid
     */
    #[Maho\Config\Route('/admin/rma_item_attribute/index')]
    public function indexAction(): void
    {
        $this->_title($this->__('Manage RMA Item Attributes'));
        $this->_initAction()->renderLayout();
    }

    /**
     * Create new attribute action
     */
    #[Maho\Config\Route('/admin/rma_item_attribute/new')]
    public function newAction(): void
    {
        $this->addActionLayoutHandles();
        $this->_forward('edit');
    }

    /**
     * Edit attribute action
     */
    #[Maho\Config\Route('/admin/rma_item_attribute/edit')]
    public function editAction(): void
    {
        $attributeId = $this->getRequest()->getParam('attribute_id');
        $attributeObject = $this->_initAttribute()
            ->setEntityTypeId($this->_getEntityType()->getId());

        $this->_title($this->__('Manage RMA Item Attributes'));

        if ($attributeId) {
            $attributeObject->load($attributeId);
            if (!$attributeObject->getId()) {
                $this->_getSession()
                    ->addError(Mage::helper('enterprise_rma')->__('Attribute is no longer exists.'));
                $this->_redirect('*/*/');
                return;
            }
            if ($attributeObject->getEntityTypeId() != $this->_getEntityType()->getId()) {
                $this->_getSession()->addError(Mage::helper('enterprise_rma')->__('You cannot edit this attribute.'));
                $this->_redirect('*/*/');
                return;
            }

            $label = $attributeObject->getFrontendLabel();
            if (is_array($label)) {
                $label = $label[0] ?? null;
            }
            $this->_title(is_scalar($label) ? (string) $label : null);
        } else {
            $this->_title($this->__('New Attribute'));
        }

        $attributeData = $this->_getSession()->getData('attribute_data', true);
        if (!empty($attributeData) && is_array($attributeData)) {
            $attributeObject->setData($attributeData);
        }
        Mage::register('entity_attribute', $attributeObject);

        $crumbLabel = $attributeObject->getId()
            ? Mage::helper('enterprise_rma')->__('Edit RMA Item Attribute')
            : Mage::helper('enterprise_rma')->__('New RMA Item Attribute');

        $this->_initAction()
            ->_addBreadcrumb($crumbLabel, $crumbLabel)
            ->renderLayout();
    }

    /**
     * Validate attribute action
     */
    #[Maho\Config\Route('/admin/rma_item_attribute/validate')]
    public function validateAction(): void
    {
        $response = new Maho\DataObject();
        $response->setError(false);
        $attributeId = $this->getRequest()->getParam('attribute_id');
        if (!$attributeId) {
            $attributeCode = (string) $this->getRequest()->getParam('attribute_code');
            $attributeObject = $this->_initAttribute()
                ->loadByCode($this->_getEntityType()->getId(), $attributeCode);
            if ($attributeObject->getId()) {
                $this->_getSession()->addError(
                    Mage::helper('enterprise_rma')->__('Attribute with the same code already exists'),
                );

                $this->_initLayoutMessages('adminhtml/session');
                $messages = $this->getLayout()->getMessagesBlock();
                $response->setError(true);
                $response->setMessage($messages->getGroupedHtml());
            }
        }
        $this->getResponse()->setBody($response->toJson());
    }

    /**
     * Save attribute action
     */
    #[Maho\Config\Route('/admin/rma_item_attribute/save')]
    public function saveAction(): void
    {
        $data = $this->getRequest()->getPost();
        if ($this->getRequest()->isPost() && is_array($data) && $data) {
            $attributeObject = $this->_initAttribute();
            $helper = Mage::helper('enterprise_rma/eav');

            try {
                $data = $helper->filterPostData($data);
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
                if (isset($data['attribute_id'])) {
                    $this->_redirect('*/*/edit', ['_current' => true]);
                } else {
                    $this->_redirect('*/*/new', ['_current' => true]);
                }
                return;
            }

            $attributeId = $this->getRequest()->getParam('attribute_id');
            if ($attributeId) {
                $attributeObject->load($attributeId);
                if ($attributeObject->getEntityTypeId() != $this->_getEntityType()->getId()) {
                    $this->_getSession()->addError(
                        Mage::helper('enterprise_rma')->__('You cannot edit this attribute.'),
                    );
                    $this->_getSession()->setAttributeData($data);
                    $this->_redirect('*/*/');
                    return;
                }

                $data['attribute_code'] = $attributeObject->getAttributeCode();
                $data['is_user_defined'] = $attributeObject->getIsUserDefined();
                $data['frontend_input'] = $attributeObject->getFrontendInput();
                $data['is_system'] = $attributeObject->getIsSystem();
            } else {
                $frontendInput = (string) ($data['frontend_input'] ?? '');
                $data['backend_model'] = $helper->getAttributeBackendModelByInputType($frontendInput);
                $data['source_model'] = $helper->getAttributeSourceModelByInputType($frontendInput);
                $data['backend_type'] = $helper->getAttributeBackendTypeByInputType($frontendInput);
                $data['is_user_defined'] = 1;
                $data['is_system'] = 0;

                // add set and group info
                $data['attribute_set_id'] = $this->_getEntityType()->getDefaultAttributeSetId();
                $attributeSet = Mage::getModel('eav/entity_attribute_set');
                $data['attribute_group_id'] = $attributeSet instanceof Mage_Eav_Model_Entity_Attribute_Set
                    ? $attributeSet->getDefaultGroupId($data['attribute_set_id'])
                    : 0;
            }

            if (!isset($data['used_in_forms'])) {
                $data['used_in_forms'][] = 'default';
            }

            $frontendInput = (string) ($data['frontend_input'] ?? '');
            $defaultValueField = $helper->getAttributeDefaultValueByInput($frontendInput);
            if ($defaultValueField) {
                $scopeKeyPrefix = $this->getRequest()->getParam('website') ? 'scope_' : '';
                $data[$scopeKeyPrefix . 'default_value'] = $this->getRequest()
                    ->getParam($scopeKeyPrefix . $defaultValueField);
            }

            $data['entity_type_id'] = $this->_getEntityType()->getId();
            $data['validate_rules'] = $helper->getAttributeValidateRules($frontendInput, $data);

            $attributeObject->addData($data);

            /**
             * Check "Use Default Value" checkboxes values
             */
            $useDefaults = $this->getRequest()->getPost('use_default');
            if (is_array($useDefaults)) {
                foreach ($useDefaults as $key) {
                    $attributeObject->setData('scope_' . $key);
                }
            }

            try {
                Mage::dispatchEvent('enterprise_rma_item_attribute_before_save', [
                    'attribute' => $attributeObject,
                ]);

                $attributeObject->save();

                $this->_getSession()->addSuccess(
                    Mage::helper('enterprise_rma')->__('The RMA item attribute has been saved.'),
                );
                $this->_getSession()->setAttributeData(false);
                if ($this->getRequest()->getParam('back', false)) {
                    $this->_redirect('*/*/edit', [
                        'attribute_id' => $attributeObject->getId(),
                        '_current'     => true,
                    ]);
                } else {
                    $this->_redirect('*/*/');
                }
                return;
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
                $this->_getSession()->setAttributeData($data);
                $this->_redirect('*/*/edit', ['_current' => true]);
                return;
            } catch (Exception $e) {
                $this->_getSession()->addException(
                    $e,
                    Mage::helper('enterprise_rma')->__('An error occurred while saving the RMA item attribute.'),
                );
                $this->_getSession()->setAttributeData($data);
                $this->_redirect('*/*/edit', ['_current' => true]);
                return;
            }
        }
        $this->_redirect('*/*/');
    }

    /**
     * Delete attribute action
     */
    #[Maho\Config\Route('/admin/rma_item_attribute/delete')]
    public function deleteAction(): void
    {
        $attributeId = $this->getRequest()->getParam('attribute_id');
        if ($attributeId) {
            $attributeObject = $this->_initAttribute()->load($attributeId);
            if ($attributeObject->getEntityTypeId() != $this->_getEntityType()->getId()
                || !$attributeObject->getIsUserDefined()
            ) {
                $this->_getSession()->addError(
                    Mage::helper('enterprise_rma')->__('You cannot delete this attribute.'),
                );
                $this->_redirect('*/*/');
                return;
            }
            try {
                $attributeObject->delete();

                $this->_getSession()->addSuccess(
                    Mage::helper('enterprise_rma')->__('The RMA item attribute has been deleted.'),
                );
                $this->_redirect('*/*/');
                return;
            } catch (Mage_Core_Exception $e) {
                $this->_getSession()->addError($e->getMessage());
                $this->_redirect('*/*/edit', ['attribute_id' => $attributeId, '_current' => true]);
                return;
            } catch (Exception $e) {
                $this->_getSession()->addException(
                    $e,
                    Mage::helper('enterprise_rma')->__('An error occurred while deleting the RMA item attribute.'),
                );
                $this->_redirect('*/*/edit', ['attribute_id' => $attributeId, '_current' => true]);
                return;
            }
        }

        $this->_redirect('*/*/');
    }

    /**
     * Check the permission
     */
    #[\Override]
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed('sales/enterprise_rma/rma_attribute');
    }
}
