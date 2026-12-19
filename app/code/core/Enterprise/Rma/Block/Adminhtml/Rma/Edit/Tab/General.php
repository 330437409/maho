<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * General Tab in Edit RMA form
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General extends Mage_Adminhtml_Block_Widget_Form implements Mage_Adminhtml_Block_Widget_Tab_Interface
{
    /**
     * Create form. Fieldsets are being added in child blocks
     */
    #[\Override]
    protected function _prepareForm(): static
    {
        $form = new Maho\Data\Form();
        $form->setHtmlIdPrefix('rma_properties_');

        $model = Mage::registry('current_rma');
        if ($model instanceof Enterprise_Rma_Model_Rma) {
            $form->setValues(is_array($model->getData()) ? $model->getData() : []);
        }
        $this->setForm($form);
        return $this;
    }

    #[\Override]
    public function getTabLabel(): string
    {
        return Mage::helper('enterprise_rma')->__('General Information');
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
