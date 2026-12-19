<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA Item Attributes Edit Form
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Item_Attribute_Edit_Tab_Main extends Mage_Eav_Block_Adminhtml_Attribute_Edit_Main_Abstract implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    /**
     * Preparing global layout
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $result = parent::_prepareLayout();
        $renderer = $this->getLayout()?->getBlock('fieldset_element_renderer');
        if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
            Maho\Data\Form::setFieldsetElementRenderer($renderer);
        }
        return $result;
    }

    /**
     * Adding RMA item form elements for edit form
     */
    #[\Override]
    protected function _prepareForm(): static
    {
        parent::_prepareForm();

        $helper = Mage::helper('enterprise_rma/eav');
        $rmaHelper = Mage::helper('enterprise_rma');
        $attribute = $this->getAttributeObject();
        $form = $this->getForm();
        if (!$attribute || !$form) {
            return $this;
        }
        $fieldset = $form->getElement('base_fieldset');
        if (!$fieldset instanceof Maho\Data\Form\Element\Fieldset) {
            return $this;
        }

        $fieldset->removeField('frontend_class');
        $fieldset->removeField('is_unique');

        $element = $form->getElement('frontend_input');
        if ($element) {
            $element->setValues($helper->getFrontendInputOptions());
            $element->setLabel($rmaHelper->__('Input Type'));
            $element->setRequired(true);
        }

        $element = $form->getElement('attribute_code');
        if ($element) {
            $element->setNote(
                Mage::helper('eav')->__(
                    'For internal use. Must be unique with no spaces. Maximum length of attribute code must be less then %s symbols',
                    Mage_Eav_Model_Entity_Attribute::ATTRIBUTE_CODE_MAX_LENGTH,
                ),
            );
        }

        $fieldset->addField('multiline_count', 'text', [
            'name'     => 'multiline_count',
            'label'    => $rmaHelper->__('Lines Count'),
            'title'    => $rmaHelper->__('Lines Count'),
            'required' => true,
            'class'    => 'validate-digits-range digits-range-2-20',
            'note'     => $rmaHelper->__('Valid range 2-20'),
        ], 'frontend_input');

        $fieldset->addField('input_validation', 'select', [
            'name'   => 'input_validation',
            'label'  => $rmaHelper->__('Input Validation'),
            'title'  => $rmaHelper->__('Input Validation'),
            'values' => ['' => $rmaHelper->__('None')],
        ], 'default_value_textarea');

        $fieldset->addField('min_text_length', 'text', [
            'name'  => 'min_text_length',
            'label' => $rmaHelper->__('Minimum Text Length'),
            'title' => $rmaHelper->__('Minimum Text Length'),
            'class' => 'validate-digits',
        ], 'input_validation');

        $fieldset->addField('max_text_length', 'text', [
            'name'  => 'max_text_length',
            'label' => $rmaHelper->__('Maximum Text Length'),
            'title' => $rmaHelper->__('Maximum Text Length'),
            'class' => 'validate-digits',
        ], 'min_text_length');

        $fieldset->addField('max_file_size', 'text', [
            'name'  => 'max_file_size',
            'label' => $rmaHelper->__('Maximum File Size (bytes)'),
            'title' => $rmaHelper->__('Maximum File Size (bytes)'),
            'class' => 'validate-digits',
        ], 'max_text_length');

        $fieldset->addField('file_extensions', 'text', [
            'name'  => 'file_extensions',
            'label' => $rmaHelper->__('File Extensions'),
            'title' => $rmaHelper->__('File Extensions'),
            'note'  => $rmaHelper->__('Comma separated'),
        ], 'max_file_size');

        $fieldset->addField('max_image_width', 'text', [
            'name'  => 'max_image_width',
            'label' => $rmaHelper->__('Maximum Image Width (px)'),
            'title' => $rmaHelper->__('Maximum Image Width (px)'),
            'class' => 'validate-digits',
        ], 'file_extensions');

        $fieldset->addField('max_image_heght', 'text', [
            'name'  => 'max_image_heght',
            'label' => $rmaHelper->__('Maximum Image Height (px)'),
            'title' => $rmaHelper->__('Maximum Image Height (px)'),
            'class' => 'validate-digits',
        ], 'max_image_width');

        $fieldset->addField('input_filter', 'select', [
            'name'   => 'input_filter',
            'label'  => $rmaHelper->__('Input/Output Filter'),
            'title'  => $rmaHelper->__('Input/Output Filter'),
            'values' => ['' => $rmaHelper->__('None')],
        ]);

        $yesnoModel = Mage::getModel('adminhtml/system_config_source_yesno');
        $yesnoSource = $yesnoModel instanceof Mage_Adminhtml_Model_System_Config_Source_Yesno
            ? $yesnoModel->toOptionArray()
            : [];

        $frontFieldset = $form->addFieldset('front_fieldset', [
            'legend' => $rmaHelper->__('Frontend Properties'),
        ]);

        $frontFieldset->addField('is_visible', 'select', [
            'name'   => 'is_visible',
            'label'  => $rmaHelper->__('Show on Frontend'),
            'title'  => $rmaHelper->__('Show on Frontend'),
            'values' => $yesnoSource,
        ]);

        $frontFieldset->addField('sort_order', 'text', [
            'name'     => 'sort_order',
            'label'    => $rmaHelper->__('Sort Order'),
            'title'    => $rmaHelper->__('Sort Order'),
            'required' => true,
            'class'    => 'validate-digits',
        ]);

        $usedInForms = $frontFieldset->addField('used_in_forms', 'multiselect', [
            'name'         => 'used_in_forms',
            'label'        => $rmaHelper->__('Forms to Use In'),
            'title'        => $rmaHelper->__('Forms to Use In'),
            'values'       => $helper->getAttributeFormOptions(),
            'value'        => $attribute->getUsedInForms(),
            'can_be_empty' => true,
        ]);
        if ($usedInForms instanceof Maho\Data\Form\Element\Multiselect) {
            $usedInForms->setSize(5);
        }

        if ($attribute->getId()) {
            $elements = [];
            if ($attribute->getIsSystem()) {
                $elements = ['sort_order', 'is_visible', 'is_required'];
            }
            if (!$attribute->getIsUserDefined() && !$attribute->getIsSystem()) {
                $elements = ['sort_order'];
            }
            foreach ($elements as $elementId) {
                $form->getElement($elementId)?->setDisabled(true);
            }

            $inputTypeProp = $helper->getAttributeInputTypes($attribute->getFrontendInput());
            if (!empty($inputTypeProp['filter_types'])) {
                $filterTypes = $helper->getAttributeFilterTypes();
                $inputFilter = $form->getElement('input_filter');
                if ($inputFilter) {
                    $values = $inputFilter->getValues() ?? [];
                    foreach ($inputTypeProp['filter_types'] as $filterTypeCode) {
                        $values[$filterTypeCode] = $filterTypes[$filterTypeCode];
                    }
                    $inputFilter->setValues($values);
                }
            }

            if (!empty($inputTypeProp['validate_filters'])) {
                $filterTypes = $helper->getAttributeValidateFilters();
                $inputValidation = $form->getElement('input_validation');
                if ($inputValidation) {
                    $values = $inputValidation->getValues() ?? [];
                    foreach ($inputTypeProp['validate_filters'] as $filterTypeCode) {
                        $values[$filterTypeCode] = $filterTypes[$filterTypeCode];
                    }
                    $inputValidation->setValues($values);
                }
            }
        }

        foreach ($helper->getAttributeElementScopes() as $elementId => $scope) {
            $element = $form->getElement($elementId);
            if ($element) {
                $element->setScope($scope);
                if ($attribute instanceof Mage_Eav_Model_Attribute && $attribute->getWebsite()->getId()) {
                    $element->setName('scope_' . $element->getName());
                }
            }
        }

        $form->setDataObject($attribute);

        return $this;
    }

    /**
     * Initialize form fields values
     */
    #[\Override]
    protected function _initFormValues(): static
    {
        $attribute = $this->getAttributeObject();
        $form = $this->getForm();
        if (!$attribute || !$form) {
            return parent::_initFormValues();
        }
        if ($attribute->getId() && $attribute->getValidateRules()) {
            $form->addValues($attribute->getValidateRules());
        }
        $result = parent::_initFormValues();

        $formValues = $attribute->getData();
        if (is_array($formValues)) {
            foreach (array_keys($formValues) as $idx) {
                $formValues[$idx] = $attribute->getDataUsingMethod($idx);
            }
            $form->addValues($formValues);
        }

        return $result;
    }

    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_rma')->__('Properties');
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return Mage::helper('enterprise_rma')->__('Properties');
    }

    #[\Override]
    public function canShowTab(): bool
    {
        return true;
    }

    #[\Override]
    public function isHidden(): bool
    {
        return false;
    }
}
