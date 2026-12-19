<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * User-attributes block for RMA Item in Admin RMA edit
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Item extends Mage_Adminhtml_Block_Widget_Form
{
    /**
     * Preparing form - container, which contains all attributes
     */
    public function initForm(): static
    {
        $form = new Maho\Data\Form();
        $form->setHtmlIdPrefix('_rma');
        $form->setFieldNameSuffix(null);

        $item = Mage::registry('current_rma_item');
        if (!$item instanceof Enterprise_Rma_Model_Item) {
            $item = Mage::getModel('enterprise_rma/item');
            if (!$item instanceof Enterprise_Rma_Model_Item) {
                throw new Mage_Core_Exception('Invalid RMA item model.');
            }
        }

        if (!$item->getId()) {
            $this->_populateItemWithProductData($item);
        }

        $customerForm = Mage::getModel('enterprise_rma/item_form');
        if (!$customerForm instanceof Enterprise_Rma_Model_Item_Form) {
            throw new Mage_Core_Exception('Invalid RMA item form model.');
        }
        $customerForm->setEntity($item)
            ->setFormCode('default')
            ->initDefaultValues();

        $fieldset = $form->addFieldset(
            'base_fieldset',
            ['legend' => Mage::helper('enterprise_rma')->__('RMA Item Details')],
        );

        $fieldset->setData('product_name', $this->escapeHtml($item->getData('product_admin_name')));
        $okButton = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if ($okButton instanceof Mage_Core_Block_Abstract) {
            $okButton->setData([
                'label' => Mage::helper('enterprise_rma')->__('OK'),
                'class' => 'ok_button',
            ]);
            $fieldset->setData('ok_button', $okButton->toHtml());
        }

        $cancelButton = $this->getLayout()?->createBlock('adminhtml/widget_button');
        if ($cancelButton instanceof Mage_Core_Block_Abstract) {
            $cancelButton->setData([
                'label' => Mage::helper('enterprise_rma')->__('Cancel'),
                'class' => 'cancel_button',
            ]);
            $fieldset->setData('cancel_button', $cancelButton->toHtml());
        }

        $attributes = $customerForm->getUserAttributes() ?? [];
        foreach ($attributes as $attribute) {
            if ($attribute instanceof Mage_Eav_Model_Attribute) {
                $attribute->unsetData('is_visible');
            }
        }
        $this->_setFieldset($attributes, $fieldset);

        $form->setValues(is_array($item->getData()) ? $item->getData() : []);
        $this->setForm($form);
        return $this;
    }

    /**
     * Preparing global layout
     */
    #[\Override]
    protected function _prepareLayout(): static
    {
        $layout = $this->getLayout();
        if ($layout) {
            $renderer = $layout->createBlock('adminhtml/widget_form_renderer_element');
            if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
                Maho\Data\Form::setElementRenderer($renderer);
            }
            $renderer = $layout->createBlock('enterprise_rma/adminhtml_rma_edit_item_renderer_fieldset');
            if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
                Maho\Data\Form::setFieldsetRenderer($renderer);
            }
            $renderer = $layout->createBlock('adminhtml/widget_form_renderer_fieldset_element');
            if ($renderer instanceof Maho\Data\Form\Element\Renderer\RendererInterface) {
                Maho\Data\Form::setFieldsetElementRenderer($renderer);
            }
        }
        return $this;
    }

    /**
     * Return predefined additional element types
     */
    #[\Override]
    protected function _getAdditionalElementTypes(): array
    {
        return [
            'image' => Mage::getConfig()->getBlockClassName('enterprise_rma/adminhtml_rma_edit_item_form_element_image'),
        ];
    }

    /**
     * Add needed data (Product name) to RMA item during create process
     */
    protected function _populateItemWithProductData(Enterprise_Rma_Model_Item $item): void
    {
        $productId = $this->getData('product_id');
        if ($productId) {
            $orderItem = Mage::getModel('sales/order_item');
            if ($orderItem instanceof Mage_Sales_Model_Order_Item) {
                $orderItem->load((int) $productId);
                if ($orderItem->getId()) {
                    $item->setData('product_admin_name', Mage::helper('enterprise_rma')->getAdminProductName($orderItem));
                }
            }
        }
    }
}
