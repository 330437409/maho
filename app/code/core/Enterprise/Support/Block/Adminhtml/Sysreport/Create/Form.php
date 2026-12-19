<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support sysreport create form
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_Create_Form extends Mage_Adminhtml_Block_Widget_Form
{
    #[\Override]
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_support');
        $form = new Maho\Data\Form();

        $fieldSet = $form->addFieldset('base_fieldset', [
            'legend' => $helper->__('Chose Report Types'),
        ]);

        $fieldSet->addField('select_report_type', 'multiselect', [
            'name' => 'report_types[]',
            'label' => $helper->__('Types'),
            'title' => $helper->__('Types'),
            'required' => true,
            'values' => $helper->getSysReportTypeOptions(),
            'value' => $helper->getSysReportTypeNames(),
        ]);

        $form->setUseContainer(true);
        $form->setId('sysreport_create_form');
        $form->setMethod('post');
        $form->setAction($this->getUrl('*/*/create'));
        $this->setForm($form);

        return $this;
    }
}
