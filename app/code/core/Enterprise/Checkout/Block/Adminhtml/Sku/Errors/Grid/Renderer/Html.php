<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Checkout
 */

declare(strict_types=1);

/**
 * Description renderer
 */
class Enterprise_Checkout_Block_Adminhtml_Sku_Errors_Grid_Renderer_Html extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    /**
     * Return data "as is", don't escape HTML
     */
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        $column = $this->getColumn();
        return (string) $row->getData($column?->getIndex());
    }
}
