<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Items Tab in New RMA form
 */
class Enterprise_Rma_Block_Adminhtml_Rma_New_Tab_Items extends Mage_Adminhtml_Block_Widget_Form implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    /**
     * Class constructor
     */
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();
        $this->setId('rma_items_grid');
    }

    /**
     * Get "Add Products" button
     */
    public function getAddButtonHtml(): string
    {
        $block = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return '';
        }
        return $block->setData([
            'label'   => Mage::helper('enterprise_rma')->__('Add Products'),
            'onclick' => 'rma.addProduct()',
            'class'   => 'add',
        ])->toHtml();
    }

    /**
     * Get "Add products to RMA" button
     */
    public function getAddProductButtonHtml(): string
    {
        $block = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if (!$block instanceof Mage_Core_Block_Abstract) {
            return '';
        }
        return $block->setData([
            'label'   => Mage::helper('enterprise_rma')->__('Add Selected Product(s) to RMA'),
            'onclick' => 'rma.addSelectedProduct()',
            'class'   => 'add',
        ])->toHtml();
    }

    /**
     * Prepare form before rendering HTML
     */
    #[\Override]
    protected function _prepareForm(): static
    {
        $helper = Mage::helper('enterprise_rma');
        $eavHelper = Mage::helper('enterprise_rma/eav');
        $form = new Maho\Data\Form();
        $form->setHtmlIdPrefix('rma_properties_');

        $fieldset = $form->addFieldset('rma_item_fields', []);

        $fieldset->addField('product_name', 'text', [
            'label'    => $helper->__('Product Name'),
            'name'     => 'product_name',
            'required' => false,
        ]);

        $fieldset->addField('product_sku', 'text', [
            'label'    => $helper->__('SKU'),
            'name'     => 'product_sku',
            'required' => false,
        ]);

        $fieldset->addField('qty_ordered', 'text', [
            'label'    => $helper->__('Remaining Qty'),
            'name'     => 'qty_ordered',
            'required' => false,
        ]);

        $fieldset->addField('qty_requested', 'text', [
            'label'    => $helper->__('Requested Qty'),
            'name'     => 'qty_requested',
            'required' => false,
            'class'    => 'validate-greater-than-zero',
        ]);

        $itemForm = Mage::getModel('enterprise_rma/item_form');
        $reasonOtherAttribute = $itemForm instanceof Enterprise_Rma_Model_Item_Form
            ? $itemForm->setFormCode('default')->getAttribute('reason_other')
            : false;
        $reasonOtherLabel = $reasonOtherAttribute instanceof Enterprise_Rma_Model_Item_Attribute
            ? (string) $reasonOtherAttribute->getStoreLabel()
            : '';

        $fieldset->addField('reason_other', 'text', [
            'label'     => $reasonOtherLabel,
            'name'      => 'reason_other',
            'maxlength' => 255,
            'required'  => false,
        ]);

        $reasonField = $fieldset->addField('reason', 'select', [
            'label'    => $helper->__('Reason to Return'),
            'options'  => ['' => '']
                + $eavHelper->getAttributeOptionValues('reason')
                + ['other' => $reasonOtherLabel],
            'name'     => 'reason',
            'required' => false,
        ]);
        $renderer = $this->getLayout()?->createBlock('enterprise_rma/adminhtml_rma_new_tab_items_renderer_reason');
        if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
            $reasonField->setRenderer($renderer);
        }

        $fieldset->addField('condition', 'select', [
            'label'    => $helper->__('Item Condition'),
            'options'  => ['' => ''] + $eavHelper->getAttributeOptionValues('condition'),
            'name'     => 'condition',
            'required' => false,
            'class'    => 'action-select',
        ]);

        $fieldset->addField('resolution', 'select', [
            'label'    => $helper->__('Resolution'),
            'options'  => ['' => ''] + $eavHelper->getAttributeOptionValues('resolution'),
            'name'     => 'resolution',
            'required' => false,
            'class'    => 'action-select',
        ]);

        $fieldset->addField('delete_link', 'label', [
            'label'    => $helper->__('Delete'),
            'name'     => 'delete_link',
            'required' => false,
        ]);

        $fieldset->addField('add_details_link', 'label', [
            'label'    => $helper->__('Add Details'),
            'name'     => 'add_details_link',
            'required' => false,
        ]);

        $this->setForm($form);
        return $this;
    }

    /**
     * Get Header Text for Order Selection
     */
    public function getHeaderText(): string
    {
        return Mage::helper('enterprise_rma')->__('Items');
    }

    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_rma')->__('RMA Items');
    }

    #[\Override]
    public function getTabTitle(): string
    {
        return $this->getTabLabel();
    }

    #[\Override]
    public function canShowTab(): bool
    {
        return true;
    }

    #[\Override]
    public function isHidden(): bool
    {
        return false;
    }
}
