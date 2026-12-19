<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Abstract Fieldset block for RMA view
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General_Abstract extends Mage_Adminhtml_Block_Widget_Form
{
    /**
     * Form, created in parent block
     */
    protected ?Maho\Data\Form $_parentForm = null;

    /**
     * Get Form Object Which is Parent to this block
     */
    public function getParentForm(): ?Maho\Data\Form
    {
        if ($this->_parentForm === null && $this->getParentBlock() instanceof Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General) {
            $this->_parentForm = $this->getParentBlock()->getForm();
        }
        return $this->_parentForm;
    }

    /**
     * Add specific fieldset block to parent block form
     */
    #[\Override]
    protected function _prepareForm(): static
    {
        $model = Mage::registry('current_rma');
        $form = $this->getParentForm();

        $this->_addFieldset();

        if ($form && $model instanceof Enterprise_Rma_Model_Rma) {
            $form->setValues(is_array($model->getData()) ? $model->getData() : []);
        }
        if ($form) {
            $this->setForm($form);
        }

        return $this;
    }

    /**
     * Add fieldset with required fields
     */
    protected function _addFieldset(): void {}

    /**
     * Getter of model's data
     */
    public function getRmaData(string $field): mixed
    {
        $model = Mage::registry('current_rma');
        if ($model instanceof Enterprise_Rma_Model_Rma) {
            return $model->getData($field);
        }
        return null;
    }

    /**
     * Get Order, RMA Attached to
     */
    public function getOrder(): ?Mage_Sales_Model_Order
    {
        $order = Mage::registry('current_order');
        return $order instanceof Mage_Sales_Model_Order ? $order : null;
    }

    /**
     * Get Customer Name (billing name)
     */
    public function getCustomerName(): string
    {
        $order = $this->getOrder();
        return (string) $this->escapeHtml($order ? $order->getCustomerName() : '');
    }
}
