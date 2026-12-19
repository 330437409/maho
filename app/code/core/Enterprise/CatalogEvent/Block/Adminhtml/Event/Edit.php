<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Events edit page
 */
class Enterprise_CatalogEvent_Block_Adminhtml_Event_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    #[\Override]
    protected string $_objectId = 'id';
    #[\Override]
    protected ?string $_blockGroup = 'enterprise_catalogevent';
    #[\Override]
    protected string $_controller = 'adminhtml_event';

    /**
     * Prepare catalog event form or category selector
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $event = $this->getEvent();
        if (!$event) {
            return parent::_prepareLayout();
        }
        $isNewWithoutCategory = !$event->getId() && !$event->getData('category_id');
        if ($isNewWithoutCategory) {
            $this->_removeButton('save');
            $this->_removeButton('reset');
        } else {
            $this->_addButton(
                'save_and_continue',
                [
                    'label' => $this->helper('enterprise_catalogevent')->__('Save and Continue Edit'),
                    'class' => 'save',
                    'onclick' => 'saveAndContinue()',
                ],
                1,
            );

            $this->_formScripts[] = '
                function saveAndContinue() {
                    if (editForm.validator.validate()) {
                        const form = document.getElementById(editForm.formId || "edit_form");
                        if (form) {
                            const input = document.createElement("input");
                            input.type = "hidden";
                            input.name = "_continue";
                            input.value = "1";
                            form.appendChild(input);
                        }
                        editForm.submit();
                    }
                }
            ';
        }

        parent::_prepareLayout();

        if ($isNewWithoutCategory) {
            $formBlock = $this->getLayout()->createBlock(
                $this->_blockGroup . '/' . $this->_controller . '_' . $this->_mode . '_category',
            );
            if ($formBlock) {
                $this->setChild('form', $formBlock);
            }
        }

        $request = $this->getRequest();
        if ($request && $request->getParam('category')) {
            $this->_updateButton(
                'back',
                'label',
                (string) Mage::helper('enterprise_catalogevent')->__('Back to Category'),
            );
        }

        if ($event->isReadonly() && $event->getData('image_readonly')) {
            $this->_removeButton('save');
            $this->_removeButton('reset');
            $this->_removeButton('save_and_continue');
        }

        if (!$event->isDeleteable()) {
            $this->_removeButton('delete');
        }

        return $this;
    }

    /**
     * Retrieve form back url
     */
    #[\Override]
    public function getBackUrl(): string
    {
        $request = $this->getRequest();
        $event = $this->getEvent();
        if ($request && $request->getParam('category')) {
            return $this->getUrl('*/catalog_category/edit', [
                'clear' => 1,
                'id' => $event?->getData('category_id'),
            ]);
        }
        if ($event && !$event->getId() && $event->getData('category_id')) {
            return $this->getUrl('*/*/new', [
                '_current' => true,
                'category_id' => null,
            ]);
        }

        return parent::getBackUrl();
    }

    /**
     * Retrieve form container header
     */
    #[\Override]
    public function getHeaderText(): string
    {
        $event = $this->getEvent();
        if ($event && $event->getId()) {
            return (string) Mage::helper('enterprise_catalogevent')->__('Edit Catalog Event');
        }
        return (string) Mage::helper('enterprise_catalogevent')->__('Add Catalog Event');
    }

    /**
     * Retrieve catalog event model
     */
    public function getEvent(): ?Enterprise_CatalogEvent_Model_Event
    {
        $event = Mage::registry('enterprise_catalogevent_event');
        return $event instanceof Enterprise_CatalogEvent_Model_Event ? $event : null;
    }
}
