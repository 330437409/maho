<?php

/**
 * CMS page tree edit form container block.
 *
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Cms
 */

declare(strict_types=1);

class Enterprise_Cms_Block_Adminhtml_Cms_Hierarchy_Edit extends Mage_Adminhtml_Block_Widget_Form_Container
{
    public function __construct()
    {
        $this->_objectId = 'node_id';
        $this->_blockGroup = 'enterprise_cms';
        $this->_controller = 'adminhtml_cms_hierarchy';

        parent::__construct();

        $helper = Mage::helper('enterprise_cms');
        $this->_updateButton('save', 'onclick', 'hierarchyNodes.save()');
        $this->_removeButton('back');
        $this->_addButton('delete', [
            'label' => $helper->__('Delete Current Hierarchy'),
            'class' => 'delete',
            'onclick' => 'deleteCurrentHierarchy()',
        ], -1, 1);

        if (!Mage::app()->isSingleStoreMode()) {
            $this->_addButton('delete_multiple', [
                'label' => $helper->getDeleteMultipleHierarchiesText(),
                'class' => 'delete',
                'onclick' => "openHierarchyDialog('delete')",
            ], -1, 7);
            $this->_addButton('copy', [
                'label' => $helper->__('Copy'),
                'class' => 'add',
                'onclick' => "openHierarchyDialog('copy')",
            ], -1, 14);
        }
    }

    #[\Override]
    public function getHeaderText(): string
    {
        return Mage::helper('enterprise_cms')->__('Manage Pages Hierarchy');
    }
}
