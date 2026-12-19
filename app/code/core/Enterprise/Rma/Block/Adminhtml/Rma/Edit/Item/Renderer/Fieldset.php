<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Rma
 */

declare(strict_types=1);

/**
 * Form fieldset default renderer
 */
class Enterprise_Rma_Block_Adminhtml_Rma_Edit_Item_Renderer_Fieldset extends Mage_Adminhtml_Block_Widget_Form_Renderer_Fieldset
{
    #[\Override]
    protected function _construct(): void
    {
        $this->setTemplate('enterprise/rma/edit/item/renderer/fieldset.phtml');
    }
}
