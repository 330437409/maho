<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Select attribute type renderer block
 */
class Enterprise_GiftRegistry_Block_Adminhtml_Giftregistry_Edit_Attribute_Type_Select extends Mage_Adminhtml_Block_Widget_Form
{
    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('enterprise/giftregistry/edit/type/select.phtml');
    }

    #[\Override]
    protected function _prepareLayout(): static
    {
        $helper = Mage::helper('enterprise_giftregistry');
        $this->setChild(
            'add_select_row_button',
            $this->getLayout()->createBlock('adminhtml/widget_button')->setData([
                'label' => $helper->__('Add New Option'),
                'class' => 'add add-select-row',
                'id' => '{{prefix}}_add_select_row_button_{{id}}',
            ]),
        );

        $this->setChild(
            'delete_select_row_button',
            $this->getLayout()->createBlock('adminhtml/widget_button')->setData([
                'label' => $helper->__('Delete Option'),
                'class' => 'delete delete-select-row icon-btn',
            ]),
        );

        return parent::_prepareLayout();
    }

    /**
     * Retrieve add button html
     */
    public function getAddButtonHtml(): string
    {
        return (string) $this->getChildHtml('add_select_row_button');
    }

    /**
     * Retrieve delete button html
     */
    public function getDeleteButtonHtml(): string
    {
        return (string) $this->getChildHtml('delete_select_row_button');
    }
}
