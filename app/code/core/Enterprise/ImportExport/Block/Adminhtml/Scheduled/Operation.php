<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_ImportExport
 */

declare(strict_types=1);

/**
 * Scheduled operation grid container
 */
class Enterprise_ImportExport_Block_Adminhtml_Scheduled_Operation extends Mage_Adminhtml_Block_Widget_Grid_Container
{
    public function __construct()
    {
        $this->_blockGroup = 'enterprise_importexport';
        $this->_controller = 'adminhtml_scheduled_operation';
        $this->_addButtonLabel = Mage::helper('enterprise_importexport')->__('Add Scheduled Export');
        $this->_headerText = Mage::helper('enterprise_importexport')->__('Scheduled Import/Export');
        parent::__construct();

        $this->_addButton('add_new_import', [
            'label' => Mage::helper('enterprise_importexport')->__('Add Scheduled Import'),
            'onclick' => "setLocation('" . $this->getUrl('*/*/new', ['type' => 'import']) . "')",
            'class' => 'add',
        ]);
    }

    #[\Override]
    public function getCreateUrl(): string
    {
        return $this->getUrl('*/*/new', ['type' => 'export']);
    }
}
