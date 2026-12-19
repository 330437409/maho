<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder Adminhtml Block
 */
class Enterprise_Reminder_Block_Adminhtml_Reminder extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_blockGroup = 'enterprise_reminder';
        $this->_controller = 'adminhtml_reminder';
        $this->_headerText = Mage::helper('enterprise_reminder')->__('Automated Email Marketing Reminder Rules');
        $this->_addButtonLabel = Mage::helper('enterprise_reminder')->__('Add New Rule');
        parent::_construct();
    }
}
