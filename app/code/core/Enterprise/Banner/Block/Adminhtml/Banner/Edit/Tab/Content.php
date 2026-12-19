<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Banner
 */

declare(strict_types=1);

/**
 * Banner content per store view edit tab
 */
class Enterprise_Banner_Block_Adminhtml_Banner_Edit_Tab_Content extends Mage_Adminhtml_Block_Widget_Form implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_banner')->__('Content');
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

    /**
     * Prepare Banners Content Tab form, define Editor settings
     */
    #[\Override]
    protected function _prepareForm(): static
    {
        $banner = Mage::registry('current_banner');
        if (!$banner instanceof Enterprise_Banner_Model_Banner) {
            return $this;
        }
        $helper = Mage::helper('enterprise_banner');
        $form = new Maho\Data\Form();
        $form->setHtmlIdPrefix('banner_content_');

        $wysiwygConfigModel = Mage::getSingleton('cms/wysiwyg_config');
        $wysiwygConfig = $wysiwygConfigModel instanceof Mage_Cms_Model_Wysiwyg_Config
            ? $wysiwygConfigModel->getConfig([
                'tab_id' => $this->getTabId(),
                'skip_widgets' => ['enterprise_banner/widget_banner'],
            ])
            : new Maho\DataObject();

        $fieldsetHtmlClass = 'fieldset-wide';
        $storeContents = $banner->getStoreContents();
        $model = $banner;
        $isReadonly = (bool) $model->getData('is_readonly');
        $canSaveAll = $model->getData('can_save_all_store_views_content') !== false;

        Mage::dispatchEvent('adminhtml_banner_edit_tab_content_before_prepare_form', [
            'model' => $model,
            'form' => $form,
        ]);

        // add default content fieldset
        $fieldset = $form->addFieldset('default_fieldset', [
            'legend' => $helper->__('Default Content'),
            'class' => $fieldsetHtmlClass,
        ]);

        $defaultFieldId = $form->getHtmlIdPrefix() . 'store_default_content';
        $defaultRowId = 'store_default_content_row';
        $defaultCheckboxRowId = 'store_0_content_use_row';
        $defaultUseNoContent = !isset($storeContents[0]) && $model->getId();
        $defaultToggle = 'var cb=this;'
            . "var row=document.getElementById('{$defaultRowId}');"
            . "var field=document.getElementById('{$defaultFieldId}');"
            . "if(row){row.style.display=cb.checked?'none':'';}"
            . 'if(field){field.disabled=cb.checked;}';

        $fieldset->addField('store_0_content_use', 'checkbox', [
            'name' => 'store_contents_not_use[0]',
            'required' => false,
            'label' => $helper->__('Banner Default Content for All Store Views'),
            'onclick' => $defaultToggle,
            'checked' => $defaultUseNoContent,
            'after_element_html' => '<label for="' . $form->getHtmlIdPrefix()
                . 'store_0_content_use">' . $helper->__('No Default Content') . '</label>',
            'value' => 0,
            'fieldset_html_class' => 'store',
            'container_id' => $defaultCheckboxRowId,
            'disabled' => $isReadonly || !$canSaveAll,
        ]);

        $defaultDisabled = $isReadonly || !$canSaveAll || $defaultUseNoContent;
        $fieldset->addField('store_default_content', 'editor', [
            'name' => 'store_contents[0]',
            'value' => $storeContents[0] ?? '',
            'disabled' => $defaultDisabled,
            'config' => $wysiwygConfig,
            'wysiwyg' => false,
            'container_id' => $defaultRowId,
            'after_element_html' => '<script>(function(){'
                . 'var row=document.getElementById(' . json_encode($defaultRowId) . ');'
                . 'var field=document.getElementById(' . json_encode($defaultFieldId) . ');'
                . 'if(row){row.style.display=' . ($defaultUseNoContent ? 'true' : 'false') . '?\'none\':\'\';}'
                . 'if(field){field.disabled=' . ($defaultDisabled ? 'true' : 'false') . ';}'
                . 'var buttons=document.getElementById(' . json_encode('buttons' . $defaultFieldId) . ');'
                . 'if(buttons && ' . ($isReadonly || !$canSaveAll ? 'true' : 'false') . '){buttons.style.display=\'none\';}'
                . '})();</script>',
        ]);

        // fieldset and content areas per store views
        $fieldset = $form->addFieldset('scopes_fieldset', [
            'legend' => $helper->__('Store View Specific Content'),
            'class' => $fieldsetHtmlClass,
            'table_class' => 'form-list stores-tree',
        ]);
        $renderer = $this->getLayout()->createBlock('adminhtml/store_switcher_form_renderer_fieldset');
        if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
            $fieldset->setRenderer($renderer);
        }

        $wysiwygConfig->setData('use_container', true);
        foreach (Mage::app()->getWebsites() as $website) {
            $fieldset->addField("w_{$website->getId()}_label", 'note', [
                'label' => $website->getName(),
                'fieldset_html_class' => 'website',
            ]);
            foreach ($website->getGroups() as $group) {
                $stores = $group->getStores();
                if (count($stores) == 0) {
                    continue;
                }
                $fieldset->addField("sg_{$group->getId()}_label", 'note', [
                    'label' => $group->getName(),
                    'fieldset_html_class' => 'store-group',
                ]);
                foreach ($stores as $store) {
                    $storeId = (int) $store->getId();
                    $storeContent = $storeContents[$storeId] ?? '';
                    $useDefault = $storeContent === '';
                    $contentFieldId = 'store_' . $storeId . '_content';
                    $contentFieldHtmlId = $form->getHtmlIdPrefix() . $contentFieldId;
                    $contentRowId = $contentFieldId . '_row';
                    $checkboxRowId = $contentFieldId . '_use_row';
                    $storeToggle = 'var cb=this;'
                        . "var row=document.getElementById('{$contentRowId}');"
                        . "var field=document.getElementById('{$contentFieldHtmlId}');"
                        . "if(row){row.style.display=cb.checked?'none':'';}"
                        . 'if(field){field.disabled=cb.checked;}';
                    $storeWysiwygConfig = clone $wysiwygConfig;

                    $fieldset->addField($contentFieldId . '_use', 'checkbox', [
                        'name' => 'store_contents_not_use[' . $storeId . ']',
                        'required' => false,
                        'label' => $store->getName(),
                        'onclick' => $storeToggle,
                        'checked' => $useDefault,
                        'after_element_html' => '<label for="' . $form->getHtmlIdPrefix()
                            . 'store_' . $storeId . '_content_use">'
                            . $helper->__('Use Default') . '</label>',
                        'value' => $storeId,
                        'fieldset_html_class' => 'store',
                        'container_id' => $checkboxRowId,
                        'disabled' => $isReadonly,
                    ]);

                    $fieldset->addField($contentFieldId, 'editor', [
                        'name' => 'store_contents[' . $storeId . ']',
                        'required' => false,
                        'disabled' => $isReadonly || $useDefault,
                        'value' => $storeContent,
                        'configured_container_id' => $contentFieldId,
                        'container_id' => $contentRowId,
                        'config' => $storeWysiwygConfig,
                        'wysiwyg' => false,
                        'after_element_html' => '<script>(function(){'
                            . 'var row=document.getElementById(' . json_encode($contentRowId) . ');'
                            . 'var field=document.getElementById(' . json_encode($contentFieldHtmlId) . ');'
                            . 'if(row){row.style.display=' . ($useDefault ? 'true' : 'false') . '?\'none\':\'\';}'
                            . 'if(field){field.disabled=' . ($isReadonly || $useDefault ? 'true' : 'false') . ';}'
                            . 'var buttons=document.getElementById(' . json_encode('buttons' . $contentFieldHtmlId) . ');'
                            . 'if(buttons && ' . ($isReadonly ? 'true' : 'false') . '){buttons.style.display=\'none\';}'
                            . '})();</script>',
                    ]);
                }
            }
        }

        $this->setForm($form);
        return parent::_prepareForm();
    }
}
