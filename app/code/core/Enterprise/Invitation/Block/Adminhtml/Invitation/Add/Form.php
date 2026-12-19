<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation create form
 */
class Enterprise_Invitation_Block_Adminhtml_Invitation_Add_Form extends Mage_Adminhtml_Block_Widget_Form
{
    public function getActionUrl(): string
    {
        return $this->getUrl('*/*/save', ['_current' => true]);
    }

    #[\Override]
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_invitation');
        $form = new Maho\Data\Form([
            'id' => 'edit_form',
            'action' => $this->getActionUrl(),
            'method' => 'post',
        ]);

        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => $helper->__('Invitations Information'),
            'class' => 'fieldset-wide',
        ]);

        $fieldset->addField('email', 'textarea', [
            'label' => $helper->__('Enter Each Email on New Line'),
            'required' => true,
            'class' => 'validate-emails',
            'name' => 'email',
        ]);

        $fieldset->addField('message', 'textarea', [
            'label' => $helper->__('Message'),
            'name' => 'message',
        ]);

        if (!Mage::app()->isSingleStoreMode()) {
            $field = $fieldset->addField('store_id', 'select', [
                'label' => $helper->__('Send From'),
                'required' => true,
                'name' => 'store_id',
                'values' => Mage::getSingleton('adminhtml/system_store')->getStoreValuesForForm(),
            ]);
            $renderer = $this->getLayout()->createBlock('adminhtml/store_switcher_form_renderer_fieldset_element');
            if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
                $field->setRenderer($renderer);
            }
        }

        $groups = Mage::getModel('customer/group')->getCollection()
            ->addFieldToFilter('customer_group_id', ['gt' => 0])
            ->load()
            ->toOptionHash();

        $fieldset->addField('group_id', 'select', [
            'label' => $helper->__('Invitee Group'),
            'required' => true,
            'name' => 'group_id',
            'values' => $groups,
        ]);

        $form->setUseContainer(true);
        $this->setForm($form);
        $session = $this->_getSession();
        $values = $session->getInvitationFormData();
        $form->setValues(is_array($values) ? $values : []);

        return parent::_prepareForm();
    }

    protected function _getSession(): Mage_Adminhtml_Model_Session
    {
        $session = Mage::getSingleton('adminhtml/session');
        if (!$session instanceof Mage_Adminhtml_Model_Session) {
            throw new Mage_Core_Exception('Admin session is unavailable.');
        }
        return $session;
    }
}
