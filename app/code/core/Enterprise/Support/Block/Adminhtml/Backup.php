<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support system backups grid container
 */
class Enterprise_Support_Block_Adminhtml_Backup extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    /**
     * Initialize backup grid container
     */
    public function __construct()
    {
        $this->_controller = 'adminhtml_backup';
        $this->_blockGroup = 'enterprise_support';
        $this->_headerText = Mage::helper('enterprise_support')->__('Manage System Backups');
        $this->_addButtonLabel = Mage::helper('enterprise_support')->__('New Backup');
        parent::__construct();
        $this->_addButton('refresh', [
            'label' => Mage::helper('enterprise_support')->__('Refresh Status'),
            'onclick' => 'setLocation(\'' . $this->getUrl('*/*/index') . '\')',
        ], 0);
    }
}
