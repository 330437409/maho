<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder rules edit form general fields
 */
class Enterprise_Reminder_Block_Adminhtml_Reminder_Edit_Tab_General extends Mage_Adminhtml_Block_Widget_Form
{
    #[\Override]
    protected function _prepareForm(): static
    {
        $model = Mage::registry('current_reminder_rule');
        if (!$model instanceof Enterprise_Reminder_Model_Rule) {
            return parent::_prepareForm();
        }

        $helper = Mage::helper('enterprise_reminder');
        $isEditable = $this->getCanEditReminderRule() !== false;
        $form = new Maho\Data\Form();

        $fieldset = $form->addFieldset('base_fieldset', [
            'legend' => $helper->__('General Information'),
            'comment' => $helper->__(
                'Reminder emails may promote a shopping cart price rule with or without coupon. If a shopping cart price rule defines an auto-generated coupon, this reminder rule will generate a random coupon code for each customer.',
            ),
        ]);

        if ($model->getId()) {
            $fieldset->addField('rule_id', 'hidden', ['name' => 'rule_id']);
        }

        $fieldset->addField('name', 'text', [
            'name' => 'name',
            'label' => $helper->__('Rule Name'),
            'required' => true,
        ]);
        $fieldset->addField('description', 'textarea', [
            'name' => 'description',
            'label' => $helper->__('Description'),
            'style' => 'height: 100px;',
        ]);

        $salesRuleId = $model->getSalesruleId();
        $field = $fieldset->addField('salesrule_id', 'note', [
            'name' => 'salesrule_id',
            'label' => $helper->__('Shopping Cart Price Rule'),
            'class' => 'widget-option',
            'value' => $salesRuleId,
            'note' => $helper->__('Promotion rule this reminder will advertise.'),
            'readonly' => !$isEditable,
        ]);
        $model->unsSalesruleId();

        $helperBlock = $this->getLayout()?->createBlock('adminhtml/promo_widget_chooser');
        if ($helperBlock instanceof Mage_Adminhtml_Block_Promo_Widget_Chooser) {
            $helperBlock->setConfig($this->getChooserConfig())
                ->setFieldsetId($fieldset->getId())
                ->setTranslationHelper(Mage::helper('salesrule'))
                ->prepareElementHtml($field);
        }

        if (Mage::app()->isSingleStoreMode()) {
            $websiteId = Mage::app()->getStore(true)->getWebsiteId();
            $fieldset->addField('website_ids', 'hidden', [
                'name' => 'website_ids',
                'value' => $websiteId,
            ]);
            $model->setWebsiteIds([(int) $websiteId]);
        } else {
            $fieldset->addField('website_ids', 'multiselect', [
                'name' => 'website_ids',
                'label' => $helper->__('Assigned to Website'),
                'title' => $helper->__('Assigned to Website'),
                'required' => true,
                'values' => Mage::getSingleton('adminhtml/system_store')->getWebsiteValuesForForm(),
                'value' => $model->getWebsiteIds(),
            ]);
        }

        $fieldset->addField('is_active', 'select', [
            'label' => $helper->__('Status'),
            'name' => 'is_active',
            'required' => true,
            'options' => [
                '1' => $helper->__('Active'),
                '0' => $helper->__('Inactive'),
            ],
        ]);
        if (!$model->getId()) {
            $model->setData('is_active', '1');
        }

        $dateFormatIso = Mage::app()->getLocale()->getDateFormat(Mage_Core_Model_Locale::FORMAT_TYPE_SHORT);
        $fieldset->addField('from_date', 'date', [
            'name' => 'from_date',
            'label' => $helper->__('From Date'),
            'title' => $helper->__('From Date'),
            'input_format' => Mage_Core_Model_Locale::DATE_FORMAT,
            'format' => $dateFormatIso,
        ]);
        $fieldset->addField('to_date', 'date', [
            'name' => 'to_date',
            'label' => $helper->__('To Date'),
            'title' => $helper->__('To Date'),
            'input_format' => Mage_Core_Model_Locale::DATE_FORMAT,
            'format' => $dateFormatIso,
        ]);
        $fieldset->addField('schedule', 'text', [
            'name' => 'schedule',
            'label' => $helper->__('Repeat Schedule'),
            'note' => $helper->__(
                'In what number of days to repeat reminder email, if the rule condition still matches. Enter days, comma-separated.',
            ),
        ]);

        $form->setValues($model->getData());
        $this->setForm($form);

        if (!$isEditable) {
            $form->setReadonly(true, true);
        }

        return parent::_prepareForm();
    }

    /**
     * Get chooser config data.
     *
     * @return array<string, mixed>
     */
    public function getChooserConfig(): array
    {
        return [
            'button' => ['open' => 'Select Rule...'],
        ];
    }
}
