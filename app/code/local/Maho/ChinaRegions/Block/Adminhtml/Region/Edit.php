<?php

/**
 * Edit page container for a China region node.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Maho_ChinaRegions
 */

declare(strict_types=1);

class Maho_ChinaRegions_Block_Adminhtml_Region_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'id';
        $this->_blockGroup = 'chinaregions';
        $this->_controller = 'adminhtml_region';
        $this->_mode = 'edit';
        $this->_headerText = Mage::helper('chinaregions')->__('China Administrative Region');

        parent::__construct();
    }

    #[\Override]
    public function getFormActionUrl(): ?string
    {
        return $this->getUrl('*/*/save');
    }

    #[\Override]
    public function getDeleteUrl(): string
    {
        return $this->getUrl('*/*/delete', ['id' => $this->getRequest()->getParam('id')]);
    }
}
