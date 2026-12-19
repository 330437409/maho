<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Adminhtml grid percent column renderer
 */
class Enterprise_Invitation_Block_Adminhtml_Grid_Column_Renderer_Percent extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Number
{
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        if ($this->getColumn()?->getEditable()) {
            return parent::render($row);
        }

        $value = round((float) $this->_getValue($row), 2);
        return $value . ' %';
    }
}
