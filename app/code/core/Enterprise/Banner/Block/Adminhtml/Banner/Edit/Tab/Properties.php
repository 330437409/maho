<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner properties edit tab
 */
class Enterprise_Banner_Block_Adminhtml_Banner_Edit_Tab_Properties extends Mage_Adminhtml_Block_Widget_Form implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    #[\Override]
    protected function _prepareForm(): static
    {
        $form = new Maho\Data\Form();
        $htmlIdPrefix = 'banner_properties_';
        $form->setHtmlIdPrefix($htmlIdPrefix);

        $model = Mage::registry('current_banner');
        if (!$model instanceof Enterprise_Banner_Model_Banner) {
            return $this;
        }
        $helper = Mage::helper('enterprise_banner');

        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => $helper->__('Banner Properties'),
        ]);

        if ($model->getBannerId()) {
            $fieldset->addField('banner_id', 'hidden', [
                'name' => 'banner_id',
            ]);
        }

        $isReadonly = (bool) $model->getData('is_readonly');

        $fieldset->addField('name', 'text', [
            'label' => $helper->__('Banner Name'),
            'name' => 'name',
            'required' => true,
            'disabled' => $isReadonly,
        ]);

        $fieldset->addField('is_enabled', 'select', [
            'label' => $helper->__('Active'),
            'name' => 'is_enabled',
            'required' => true,
            'disabled' => $isReadonly,
            'options' => [
                Enterprise_Banner_Model_Banner::STATUS_ENABLED => $helper->__('Yes'),
                Enterprise_Banner_Model_Banner::STATUS_DISABLED => $helper->__('No'),
            ],
        ]);
        if (!$model->getId()) {
            $model->setData('is_enabled', Enterprise_Banner_Model_Banner::STATUS_ENABLED);
        }

        // whether to specify banner types - for UI design purposes only
        $fieldset->addField('is_types', 'select', [
            'label' => $helper->__('Applies To'),
            'options' => [
                '0' => $helper->__('Any Banner Type'),
                '1' => $helper->__('Specified Banner Types'),
            ],
            'disabled' => $isReadonly,
        ]);
        $model->setData('is_types', $model->getTypes() ? '1' : '0');

        $config = Mage::getSingleton('enterprise_banner/config');
        $configOptions = $config instanceof Enterprise_Banner_Model_Config
            ? $config->toOptionArray(false, false)
            : [];

        $fieldset->addField('types', 'multiselect', [
            'label' => $helper->__('Specify Types'),
            'name' => 'types',
            'disabled' => $isReadonly,
            'values' => $configOptions,
            'can_be_empty' => true,
        ]);

        $afterFormBlock = $this->getLayout()->createBlock('adminhtml/widget_form_element_dependence');
        if ($afterFormBlock instanceof Mage_Adminhtml_Block_Widget_Form_Element_Dependence) {
            $afterFormBlock->addFieldMap("{$htmlIdPrefix}is_types", 'is_types')
                ->addFieldMap("{$htmlIdPrefix}types", 'types')
                ->addFieldDependence('types', 'is_types', '1');
            $this->setChild('form_after', $afterFormBlock);
        }

        Mage::dispatchEvent('banner_edit_tab_properties_after_prepare_form', [
            'model' => $model,
            'form' => $form,
            'block' => $this,
            'after_form_block' => $afterFormBlock,
        ]);

        $form->setValues($model->getData());
        $this->setForm($form);

        return $this;
    }

    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_banner')->__('Banner Properties');
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return $this->getTabLabel();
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
