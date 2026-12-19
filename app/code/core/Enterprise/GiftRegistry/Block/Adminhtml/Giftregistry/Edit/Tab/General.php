<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry type general tab
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry_Edit_Tab_General extends Mage_Adminhtml_Block_Widget_Form
{
    /**
     * Return current gift registry type instance
     */
    public function getType(): Enterprise_GiftRegistry_Model_Type
    {
        $type = Mage::registry('current_giftregistry_type');
        if (!$type instanceof Enterprise_GiftRegistry_Model_Type) {
            throw new Mage_Core_Exception('Gift registry type is unavailable.');
        }
        return $type;
    }

    /**
     * Prepares layout and set element renderer
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        parent::_prepareLayout();

        $renderer = $this->getLayout()->createBlock(
            'enterprise_giftregistry/adminhtml_giftregistry_form_renderer_element',
        );
        if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
            Maho\Data\Form::setFieldsetElementRenderer($renderer);
        }
        return $this;
    }

    /**
     * Prepare general properties form
     */
    #[\Override]
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_giftregistry');
        $form = new Maho\Data\Form();
        $form->setFieldNameSuffix('type');

        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => $helper->__('General Information'),
        ]);

        if ($this->getType()->getId()) {
            $fieldset->addField('type_id', 'hidden', [
                'name' => 'type_id',
            ]);
        }

        $fieldset->addField('code', 'text', [
            'name' => 'code',
            'label' => $helper->__('Code'),
            'required' => true,
            'class' => 'validate-code',
        ]);

        $fieldset->addField('label', 'text', [
            'name' => 'label',
            'label' => $helper->__('Label'),
            'required' => true,
            'scope' => 'store',
        ]);

        $fieldset->addField('sort_order', 'text', [
            'name' => 'sort_order',
            'label' => $helper->__('Sort Order'),
            'scope' => 'store',
        ]);

        $fieldset->addField('is_listed', 'select', [
            'label' => $helper->__('Is Listed'),
            'name' => 'is_listed',
            'values' => Mage::getSingleton('adminhtml/system_config_source_yesno')->toOptionArray(),
            'scope' => 'store',
        ]);

        $form->setValues($this->getType()->getData());
        $this->setForm($form);
        $form->setDataObject($this->getType());

        return parent::_prepareForm();
    }
}
