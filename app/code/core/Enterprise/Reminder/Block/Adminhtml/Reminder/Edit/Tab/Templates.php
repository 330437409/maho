<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder rules edit form email templates and labels fields
 */
class Enterprise_Reminder_Block_Adminhtml_Reminder_Edit_Tab_Templates extends Mage_Adminhtml_Block_Widget_Form
{
    #[\Override]
    protected function _prepareForm(): static
    {
        $model = Mage::registry('current_reminder_rule');
        if (!$model instanceof Enterprise_Reminder_Model_Rule) {
            return parent::_prepareForm();
        }

        $helper = Mage::helper('enterprise_reminder');
        $form = new Maho\Data\Form();
        $templatesOptions = $this->getTemplatesOptionsArray();

        $fieldset = $form->addFieldset('email_fieldset', [
            'legend' => $helper->__('Email Templates'),
            'table_class' => 'form-list stores-tree',
            'comment' => $helper->__(
                'Emails will be sent only for specified store views. Email store view matches the store view customer was registered on.',
            ),
        ]);

        foreach (Mage::app()->getWebsites() as $website) {
            $fieldset->addField("website_template_{$website->getId()}", 'note', [
                'label' => $website->getName(),
                'fieldset_html_class' => 'website',
            ]);
            foreach ($website->getGroups() as $group) {
                $stores = $group->getStores();
                if ($stores === []) {
                    continue;
                }
                $fieldset->addField("group_template_{$group->getId()}", 'note', [
                    'label' => $group->getName(),
                    'fieldset_html_class' => 'store-group',
                ]);
                foreach ($stores as $store) {
                    $fieldset->addField('store_template_' . $store->getId(), 'select', [
                        'name' => 'store_templates[' . $store->getId() . ']',
                        'required' => false,
                        'label' => $store->getName(),
                        'values' => $templatesOptions,
                        'fieldset_html_class' => 'store',
                    ]);
                }
            }
        }

        $fieldset = $form->addFieldset('default_label_fieldset', [
            'legend' => $helper->__('Default Titles and Description'),
            'comment' => $helper->__(
                'Rule label and descriptions are accessible in email templates as variables, may be defined per store view.',
            ),
        ]);
        $fieldset->addField('default_label', 'text', [
            'name' => 'default_label',
            'required' => false,
            'label' => $helper->__('Rule Title for All Store Views'),
        ]);
        $fieldset->addField('default_description', 'textarea', [
            'name' => 'default_description',
            'required' => false,
            'label' => $helper->__('Rule Description for All Store Views'),
            'style' => 'height: 50px;',
        ]);

        $fieldset = $form->addFieldset('labels_fieldset', [
            'legend' => $helper->__('Titles and Descriptions Per Store View'),
            'comment' => $helper->__(
                'Overrides default titles and descriptions. Note that if email an template is not specified for this store view, the respective variable values will be deleted.',
            ),
            'table_class' => 'form-list stores-tree',
        ]);

        foreach (Mage::app()->getWebsites() as $website) {
            $fieldset->addField("website_label_{$website->getId()}", 'note', [
                'label' => $website->getName(),
                'fieldset_html_class' => 'website',
            ]);
            foreach ($website->getGroups() as $group) {
                $stores = $group->getStores();
                if ($stores === []) {
                    continue;
                }
                $fieldset->addField("group_label_{$group->getId()}", 'note', [
                    'label' => $group->getName(),
                    'fieldset_html_class' => 'store-group',
                ]);
                foreach ($stores as $store) {
                    $fieldset->addField('store_label_' . $store->getId(), 'text', [
                        'name' => 'store_labels[' . $store->getId() . ']',
                        'label' => $store->getName(),
                        'required' => false,
                        'fieldset_html_class' => 'store',
                    ]);
                    $fieldset->addField('store_description_' . $store->getId(), 'textarea', [
                        'name' => 'store_descriptions[' . $store->getId() . ']',
                        'required' => false,
                        'fieldset_html_class' => 'store',
                        'style' => 'height: 50px;',
                    ]);
                }
            }
        }

        $form->setValues($model->getData());
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * Retrieve array of available email templates.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getTemplatesOptionsArray(): array
    {
        $template = Mage::getModel('adminhtml/system_config_source_email_template');
        if (!$template instanceof Mage_Adminhtml_Model_System_Config_Source_Email_Template) {
            return [];
        }
        $template->setPath(Enterprise_Reminder_Model_Rule::XML_PATH_EMAIL_TEMPLATE);
        $options = $template->toOptionArray();
        array_unshift($options, [
            'value' => '',
            'label' => Mage::helper('enterprise_reminder')->__('-- Not Selected --'),
        ]);
        return $options;
    }
}
