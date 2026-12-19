<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift wrapping edit form
 */
class Enterprise_GiftWrapping_Block_Adminhtml_Giftwrapping_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    public function __construct()
    {
        parent::__construct();
        $this->setId('enterprise_giftwrapping_form');
        $this->setTitle(Mage::helper('enterprise_giftwrapping')->__('Gift Wrapping Information'));
    }

    /**
     * Prepare layout and set element renderer
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        parent::_prepareLayout();

        $layout = $this->getLayout();
        if ($layout) {
            $renderer = $layout->createBlock(
                'enterprise_giftwrapping/adminhtml_giftwrapping_form_renderer_element',
            );
            if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
                Maho\Data\Form::setFieldsetElementRenderer($renderer);
            }
        }
        return $this;
    }

    /**
     * Prepare edit form
     */
    #[\Override]
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_giftwrapping');
        $model = Mage::registry('current_giftwrapping_model');
        if (!$model instanceof Enterprise_GiftWrapping_Model_Wrapping) {
            return parent::_prepareForm();
        }

        $actionParams = ['store' => $model->getStoreId()];
        if ($model->getId()) {
            $actionParams['id'] = $model->getId();
        }
        $form = new Maho\Data\Form([
            'id' => 'edit_form',
            'action' => $this->getUrl('*/*/save', $actionParams),
            'method' => 'post',
            'field_name_suffix' => 'wrapping',
            'enctype' => 'multipart/form-data',
        ]);

        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => $helper->__('Gift Wrapping Information'),
        ]);
        $this->_addElementTypes($fieldset);

        $fieldset->addField('design', 'text', [
            'label' => $helper->__('Gift Wrapping Design'),
            'name' => 'design',
            'required' => true,
            'value' => $model->getDesign(),
            'scope' => 'store',
        ]);

        if (!Mage::app()->isSingleStoreMode()) {
            $systemStore = Mage::getSingleton('adminhtml/system_store');
            $websiteValues = $systemStore instanceof Mage_Adminhtml_Model_System_Store
                ? $systemStore->getWebsiteValuesForForm()
                : [];
            $field = $fieldset->addField('website_ids', 'multiselect', [
                'name' => 'website_ids',
                'required' => true,
                'label' => $helper->__('Websites'),
                'values' => $websiteValues,
                'value' => $model->getWebsiteIds(),
            ]);
            $layout = $this->getLayout();
            $renderer = $layout
                ? $layout->createBlock('adminhtml/store_switcher_form_renderer_fieldset_element')
                : false;
            if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
                $field->setRenderer($renderer);
            }
        }

        $fieldset->addField('status', 'select', [
            'label' => $helper->__('Status'),
            'name' => 'status',
            'required' => true,
            'options' => [
                '1' => $helper->__('Enabled'),
                '0' => $helper->__('Disabled'),
            ],
        ]);

        $fieldset->addType('price', Mage_Adminhtml_Block_Catalog_Product_Helper_Form_Price::class);
        $fieldset->addField('base_price', 'price', [
            'label' => $helper->__('Price'),
            'name' => 'base_price',
            'required' => true,
            'class' => 'validate-not-negative-number',
            'after_element_html' => '<br /><strong>[' . Mage::app()->getBaseCurrencyCode() . ']</strong>',
        ]);

        $afterElementHtml = '';
        $layout = $this->getLayout();
        if ($layout) {
            $uploadButton = $layout->createBlock('adminhtml/widget_button');
            if ($uploadButton instanceof Mage_Core_Block_Abstract) {
                $uploadButton->setData([
                    'label' => $helper->__('Upload File'),
                    'id' => 'upload_image_button',
                    'onclick' => 'uploadImagesForPreview()',
                ]);
                $afterElementHtml = $uploadButton->toHtml();
            }
        }

        $fieldset->addField('image', 'image', [
            'label' => $helper->__('Image'),
            'name' => 'image_name',
            'after_element_html' => $afterElementHtml,
        ]);

        if (!$model->getId()) {
            $model->setData('status', '1');
        }

        if ($model->hasTmpImage()) {
            $fieldset->addField('tmp_image', 'hidden', [
                'name' => 'tmp_image',
            ]);
        }
        $this->setForm($form);
        $form->setValues($model->getData());
        $form->setDataObject($model);
        $form->setUseContainer(true);
        return parent::_prepareForm();
    }

    /**
     * Retrieve additional element types
     *
     * @return array<string, string>
     */
    #[\Override]
    protected function _getAdditionalElementTypes(): array
    {
        return [
            'image' => Enterprise_GiftWrapping_Block_Adminhtml_Giftwrapping_Helper_Image::class,
        ];
    }
}
