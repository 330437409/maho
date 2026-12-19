<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * General Tab in New RMA form
 */
class Enterprise_Rma_Block_Adminhtml_Rma_New_Tab_General extends Enterprise_Rma_Block_Adminhtml_Rma_Edit_Tab_General
{
    /**
     * Create form. Fieldsets are being added in child blocks
     */
    #[\Override]
    protected function _prepareForm(): static
    {
        $form = new Maho\Data\Form();
        $form->setHtmlIdPrefix('rma_properties_');

        $this->setForm($form);
        return $this;
    }
}
