<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support system reports grid container
 */
class Enterprise_Support_Block_Adminhtml_Sysreport extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    /**
     * Initialize sysreport grid container
     */
    public function __construct()
    {
        $this->_controller = 'adminhtml_sysreport';
        $this->_blockGroup = 'enterprise_support';
        parent::__construct();

        $this->removeButton('add');
        $this->addButton('add', [
            'label' => Mage::helper('enterprise_support')->__('New Report'),
            'onclick' => 'SysreportPopupForm.openDialog(\'' . $this->getCreateUrl() . '\')',
            'class' => 'add',
        ]);
    }

    /**
     * Get header text for system reports manage page
     */
    #[\Override]
    public function getHeaderText(): string
    {
        return Mage::helper('enterprise_support')->__('Manage System Reports');
    }
}
