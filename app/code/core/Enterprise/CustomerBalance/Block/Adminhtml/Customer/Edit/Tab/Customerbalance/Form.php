<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_CustomerBalance
 */

declare(strict_types=1);

/**
 * Customer balance update form
 */
class Enterprise_CustomerBalance_Block_Adminhtml_Customer_Edit_Tab_Customerbalance_Form extends Mage_Adminhtml_Block_Widget_Form
{
    #[\Override]
    protected function _prepareForm(): static
    {
        $form = new Maho\Data\Form();
        $prefix = '_customerbalance';
        $form->setHtmlIdPrefix($prefix);
        $form->setFieldNameSuffix('customerbalance');

        $customer = Mage::getModel('customer/customer');
        if (!$customer instanceof Mage_Customer_Model_Customer) {
            return $this;
        }
        $customer->load((int) $this->getRequest()?->getParam('id'));

        $helper = Mage::helper('enterprise_customerbalance');
        $fieldset = $form->addFieldset('storecreidt_fieldset', [
            'legend' => $helper->__('Update Balance'),
        ]);

        $store = Mage::getSingleton('adminhtml/system_store');
        $fieldset->addField('website_id', 'select', [
            'name'     => 'website_id',
            'label'    => $helper->__('Website'),
            'title'    => $helper->__('Website'),
            'values'   => $store instanceof Mage_Adminhtml_Model_System_Store
                ? $store->getWebsiteValuesForForm()
                : [],
            'onchange' => 'updateEmailWebsites()',
        ]);

        $fieldset->addField('amount_delta', 'text', [
            'name'    => 'amount_delta',
            'label'   => $helper->__('Update Balance'),
            'title'   => $helper->__('Update Balance'),
            'note'    => $helper->__('An amount on which to change the balance'),
        ]);

        $notifyFieldId = $prefix . 'notify_by_email';
        $storeFieldId = $prefix . 'store_id';
        $notifyHtml = '<script>(function(){'
            . 'var notify=document.getElementById(' . Mage::helper('core')->jsonEncode($notifyFieldId) . ');'
            . 'var store=document.getElementById(' . Mage::helper('core')->jsonEncode($storeFieldId) . ');'
            . 'if(!notify||!store){return;}'
            . 'var toggle=function(){store.disabled=!notify.checked;};'
            . 'notify.addEventListener("change",toggle);'
            . 'notify.addEventListener("click",toggle);'
            . 'toggle();'
            . 'if(typeof window.updateEmailWebsites==="function"){window.updateEmailWebsites();}'
            . '})();</script>';

        $fieldset->addField('notify_by_email', 'checkbox', [
            'name'               => 'notify_by_email',
            'label'              => $helper->__('Notify Customer by Email'),
            'title'              => $helper->__('Notify Customer by Email'),
            'after_element_html' => $notifyHtml,
        ]);

        $storeValues = [];
        $systemStore = Mage::getSingleton('adminhtml/system_store');
        if ($systemStore instanceof Mage_Adminhtml_Model_System_Store) {
            $storeValues = $systemStore->getStoreValuesForForm();
        }
        $field = $fieldset->addField('store_id', 'select', [
            'name'   => 'store_id',
            'label'  => $helper->__('Send Email Notification From the Following Store View'),
            'title'  => $helper->__('Send Email Notification From the Following Store View'),
            'values' => $storeValues,
        ]);
        $renderer = $this->getLayout()?->createBlock(
            'adminhtml/store_switcher_form_renderer_fieldset_element',
        );
        if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
            $field->setRenderer($renderer);
        }

        $fieldset->addField('comment', 'text', [
            'name'    => 'comment',
            'label'   => $helper->__('Comment'),
            'title'   => $helper->__('Comment'),
            'comment' => $helper->__('Comment'),
        ]);

        if ($customer->isReadonly()) {
            foreach (['website_id', 'store_id', 'amount_delta', 'notify_by_email'] as $elementId) {
                $element = $form->getElement($elementId);
                if ($element) {
                    $element->setReadonly(true, true);
                }
            }
        }

        $form->setValues($customer->getData());
        $this->setForm($form);

        return $this;
    }
}
