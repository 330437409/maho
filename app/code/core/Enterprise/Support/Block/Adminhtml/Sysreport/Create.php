<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support sysreport create form container
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_Create extends Mage_Adminhtml_Block_Widget_Form_Container
{
    /**
     * Update buttons, set header, controller, mode and block group
     */
    public function __construct()
    {
        $this->_controller = 'adminhtml_sysreport';
        $this->_blockGroup = 'enterprise_support';
        $this->_mode = 'create';
        parent::__construct();

        $this->removeButton('reset');
        $this->removeButton('back');
        $this->removeButton('save');
        $this->addButton('save', [
            'label' => Mage::helper('enterprise_support')->__('Create'),
            'onclick' => 'SysreportPopupForm.submitForm(\'sysreport_create_form\',\''
                . $this->getUrl('*/*/') . '\')',
            'class' => 'save',
        ]);
    }

    /**
     * Get header text for system report creation page
     */
    #[\Override]
    public function getHeaderText(): string
    {
        return Mage::helper('enterprise_support')->__('Create System Report');
    }
}
