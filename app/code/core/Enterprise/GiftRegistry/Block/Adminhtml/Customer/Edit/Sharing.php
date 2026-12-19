<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Adminhtml customer gift registry sharing form
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Customer_Edit_Sharing extends Mage_Adminhtml_Block_Widget_Form
{
    #[\Override]
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_giftregistry');
        $form = new Maho\Data\Form([
            'id' => 'edit_form',
            'action' => $this->getActionUrl(),
            'method' => 'post',
        ]);

        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => $helper->__('Sharing Information'),
            'class' => 'fieldset-wide',
        ]);

        $fieldset->addField('emails', 'text', [
            'label' => $helper->__('Emails'),
            'required' => true,
            'class' => 'validate-emails',
            'name' => 'emails',
            'note' => 'Enter list of emails, comma-separated.',
        ]);

        if (!Mage::app()->isSingleStoreMode()) {
            $fieldset->addField('store_id', 'select', [
                'label' => $helper->__('Send From'),
                'required' => true,
                'name' => 'store_id',
                'values' => Mage::getSingleton('adminhtml/system_store')->getStoreValuesForForm(),
            ]);
        }

        $fieldset->addField('message', 'textarea', [
            'label' => $helper->__('Message'),
            'name' => 'message',
            'style' => 'height: 50px;',
            'after_element_html' => $this->getShareButton(),
        ]);

        $form->setUseContainer(true);
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * Return sharing form action url
     */
    public function getActionUrl(): string
    {
        return $this->getUrl('*/*/share', ['_current' => true]);
    }

    /**
     * Create button
     */
    public function getShareButton(): string
    {
        $button = $this->getLayout()->createBlock('adminhtml/widget_button');
        if (!$button instanceof Mage_Adminhtml_Block_Widget_Button) {
            return '';
        }
        return $button->addData([
            'id' => '',
            'label' => Mage::helper('enterprise_giftregistry')->__('Share Gift Registry'),
            'type' => 'submit',
        ])->toHtml();
    }
}
