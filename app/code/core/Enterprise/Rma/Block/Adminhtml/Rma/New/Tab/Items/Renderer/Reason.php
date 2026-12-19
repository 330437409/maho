<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Reason field renderer
 */
class Enterprise_Rma_Block_Adminhtml_Rma_New_Tab_Items_Renderer_Reason extends Mage_Adminhtml_Block_Widget_Form_Renderer_Fieldset_Element
{
    /**
     * Internal constructor
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->setTemplate('enterprise/rma/new/items/renderer/reason.phtml');
    }
}
