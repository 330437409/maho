<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * RMA edit form
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Form extends Mage_Adminhtml_Block_Widget_Form
{
    /**
     * Prepare form before rendering HTML
     */
    #[\Override]
    protected function _prepareForm(): static
    {
        $action = $this->getData('action');
        $form = new Maho\Data\Form([
            'id'      => 'edit_form',
            'action'  => is_string($action) ? $action : '',
            'method'  => 'post',
            'enctype' => 'multipart/form-data',
        ]);

        $model = Mage::registry('current_rma');
        if ($model instanceof Enterprise_Rma_Model_Rma) {
            if ($model->getId()) {
                $form->addField('entity_id', 'hidden', ['name' => 'entity_id']);
                $form->setValues(is_array($model->getData()) ? $model->getData() : []);
            }
        }

        $form->setUseContainer(true);
        $this->setForm($form);
        return parent::_prepareForm();
    }
}
