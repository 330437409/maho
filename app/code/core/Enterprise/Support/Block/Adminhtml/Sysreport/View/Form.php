<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support sysreport view form block
 */
class Enterprise_Support_Block_Adminhtml_Sysreport_View_Form extends Mage_Adminhtml_Block_Widget_Form
{
    /**
     * Prepare form before rendering HTML
     */
    #[\Override]
    protected function _prepareForm(): static
    {
        $form = new Maho\Data\Form(['id' => 'view_form']);
        $form->setUseContainer(true);
        $this->setForm($form);
        parent::_prepareForm();

        return $this;
    }
}
