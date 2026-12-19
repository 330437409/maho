<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder rules edit form conditions
 */
class Enterprise_Reminder_Block_Adminhtml_Reminder_Edit_Tab_Conditions extends Mage_Adminhtml_Block_Widget_Form
{
    #[\Override]
    protected function _prepareForm(): static
    {
        $model = Mage::registry('current_reminder_rule');
        if (!$model instanceof Enterprise_Reminder_Model_Rule) {
            return parent::_prepareForm();
        }

        $form = new Maho\Data\Form();
        $renderer = Mage::getBlockSingleton('adminhtml/widget_form_renderer_fieldset');
        if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
            $renderer->setTemplate('promo/fieldset.phtml')
                ->setNewChildUrl($this->getUrl('*/*/newConditionHtml', ['form' => 'rule_conditions_fieldset']));
        }

        $fieldset = $form->addFieldset('rule_conditions_fieldset', [
            'legend' => Mage::helper('enterprise_reminder')->__('Conditions'),
            'comment' => Mage::helper('enterprise_reminder')->__('Rule will work only if at least one condition is specified.'),
        ]);
        if ($renderer instanceof Mage_Core_Block_Abstract) {
            $fieldset->setRenderer($renderer);
        }

        $field = $fieldset->addField('conditions', 'text', [
            'name' => 'conditions',
            'required' => true,
        ]);
        $field->setRule($model);
        $conditionsRenderer = Mage::getBlockSingleton('rule/conditions');
        if ($conditionsRenderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
            $field->setRenderer($conditionsRenderer);
        }

        $form->setValues($model->getData());
        $this->setForm($form);

        return parent::_prepareForm();
    }
}
