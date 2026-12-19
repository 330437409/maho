<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CatalogEvent
 */

declare(strict_types=1);

/**
 * Catalog Events edit form
 */
class Enterprise_CatalogEvent_Block_Adminhtml_Event_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    /**
     * Return form action url
     */
    public function getActionUrl(): string
    {
        return $this->getUrl('*/*/save', ['_current' => true]);
    }

    /**
     * Prepares layout, set custom renderers
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        parent::_prepareLayout();

        $renderer = $this->getLayout()->createBlock(
            'enterprise_catalogevent/adminhtml_form_renderer_fieldset_element',
        );
        if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
            Maho\Data\Form::setFieldsetElementRenderer($renderer);
        }
        return $this;
    }

    /**
     * Prepares event edit form
     */
    #[\Override]
    protected function _prepareForm(): static
    {
        $event = $this->getEvent();
        if (!$event) {
            return parent::_prepareForm();
        }

        $form = new Maho\Data\Form([
            'id' => 'edit_form',
            'action' => $this->getActionUrl(),
            'method' => 'post',
            'field_name_suffix' => 'catalogevent',
            'enctype' => 'multipart/form-data',
        ]);

        $form->setHtmlIdPrefix('event_edit_');

        $fieldset = $form->addFieldset('general_fieldset', [
            'legend' => Mage::helper('enterprise_catalogevent')->__('Catalog Event Information'),
            'class' => 'fieldset-wide',
        ]);

        $this->_addElementTypes($fieldset);

        /** @var Mage_Catalog_Model_Category $currentCategory */
        $currentCategory = Mage::getModel('catalog/category')
            ->load((int) $event->getData('category_id'));

        $fieldset->addField('category_name', 'note', [
            'id' => 'category_span',
            'label' => Mage::helper('enterprise_catalogevent')->__('Category'),
        ]);

        $dateFormatIso = Mage::app()->getLocale()->getDateTimeFormat(
            Mage_Core_Model_Locale::FORMAT_TYPE_SHORT,
        );

        $fieldset->addField('date_start', 'date', [
            'label' => Mage::helper('enterprise_catalogevent')->__('Start Date'),
            'name' => 'date_start',
            'required' => true,
            'time' => true,
            'image' => $this->getSkinUrl('images/grid-cal.gif'),
            'format' => $dateFormatIso,
        ]);

        $fieldset->addField('date_end', 'date', [
            'label' => Mage::helper('enterprise_catalogevent')->__('End Date'),
            'name' => 'date_end',
            'required' => true,
            'time' => true,
            'image' => $this->getSkinUrl('images/grid-cal.gif'),
            'format' => $dateFormatIso,
        ]);

        $fieldset->addField('image', 'image', [
            'label' => Mage::helper('enterprise_catalogevent')->__('Image'),
            'scope' => 'store',
            'name' => 'image',
        ]);

        $fieldset->addField('sort_order', 'text', [
            'label' => Mage::helper('enterprise_catalogevent')->__('Sort Order'),
            'name' => 'sort_order',
            'class' => 'validate-num qty',
        ]);

        $statuses = [
            Enterprise_CatalogEvent_Model_Event::STATUS_UPCOMING => Mage::helper('enterprise_catalogevent')->__('Upcoming'),
            Enterprise_CatalogEvent_Model_Event::STATUS_OPEN => Mage::helper('enterprise_catalogevent')->__('Open'),
            Enterprise_CatalogEvent_Model_Event::STATUS_CLOSED => Mage::helper('enterprise_catalogevent')->__('Closed'),
        ];

        $fieldset->addField('display_state_array', 'checkboxes', [
            'label' => Mage::helper('enterprise_catalogevent')->__('Display Countdown Ticker On'),
            'name' => 'display_state[]',
            'values' => [
                Enterprise_CatalogEvent_Model_Event::DISPLAY_CATEGORY_PAGE => Mage::helper('enterprise_catalogevent')->__('Category Page'),
                Enterprise_CatalogEvent_Model_Event::DISPLAY_PRODUCT_PAGE => Mage::helper('enterprise_catalogevent')->__('Product Page'),
            ],
        ]);

        if ($event->getId()) {
            $status = $event->getStatus();
            $fieldset->addField('status', 'note', [
                'label' => Mage::helper('enterprise_catalogevent')->__('Status'),
                'text' => $status && isset($statuses[$status])
                    ? $statuses[$status]
                    : $statuses[Enterprise_CatalogEvent_Model_Event::STATUS_UPCOMING],
            ]);
        }

        $eventData = $event->getData();
        if (is_array($eventData)) {
            $form->setValues($eventData);
        }

        $categoryNameElement = $form->getElement('category_name');
        if ($categoryNameElement) {
            if ($currentCategory && $event->getId()) {
                $categoryNameElement->setData(
                    'text',
                    '<a href="' . $this->getUrl('*/catalog_category/edit', [
                        'clear' => 1,
                        'id' => $currentCategory->getId(),
                    ]) . '">' . $this->escapeHtml((string) $currentCategory->getName()) . '</a>',
                );
            } else {
                $parentBlock = $this->getParentBlock();
                $backUrl = $parentBlock instanceof Enterprise_CatalogEvent_Block_Adminhtml_Event_Edit
                    ? $parentBlock->getBackUrl()
                    : '';
                $categoryNameElement->setData(
                    'text',
                    '<a href="' . $backUrl . '">' . $this->escapeHtml((string) $currentCategory->getName()) . '</a>',
                );
            }
        }

        $dateStartElement = $form->getElement('date_start');
        if ($dateStartElement) {
            $dateStartElement->setValue($event->getStoreDateStart());
        }
        $dateEndElement = $form->getElement('date_end');
        if ($dateEndElement) {
            $dateEndElement->setValue($event->getStoreDateEnd());
        }

        $displayState = $event->getData('display_state');
        if ($displayState) {
            $displayStateElement = $form->getElement('display_state_array');
            if ($displayStateElement) {
                $displayStateElement->setData('checked', $displayState);
            }
        }

        $form->setUseContainer(true);
        $form->setDataObject($event);
        $this->setForm($form);

        if ($event->isReadonly()) {
            foreach ($fieldset->getElements() as $element) {
                if ($element->getId() !== 'image') {
                    $element->setReadonly(true, true);
                }
            }
        }

        if ($event->getData('image_readonly')) {
            $imageElement = $form->getElement('image');
            if ($imageElement) {
                $imageElement->setReadonly(true, true);
            }
        }
        return parent::_prepareForm();
    }

    /**
     * Retrieve catalog event model
     */
    public function getEvent(): ?Enterprise_CatalogEvent_Model_Event
    {
        $event = Mage::registry('enterprise_catalogevent_event');
        return $event instanceof Enterprise_CatalogEvent_Model_Event ? $event : null;
    }

    /**
     * Retrieve Additional Element Types
     *
     * @return array<string, string>
     */
    #[\Override]
    protected function _getAdditionalElementTypes(): array
    {
        return [
            'image' => Enterprise_CatalogEvent_Block_Adminhtml_Event_Helper_Image::class,
        ];
    }
}
