<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Column renderer for customer email
 */
class Enterprise_Reminder_Block_Adminhtml_Widget_Grid_Column_Renderer_Email extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    #[\Override]
    protected function _getValue(Maho\DataObject $row): string
    {
        $customerEmail = (string) $row->getData((string) $this->getColumn()?->getIndex());
        $escaped = $this->escapeHtml($customerEmail);
        return '<a href="mailto:' . $this->escapeHtml($customerEmail) . '">' . $escaped . '</a>';
    }
}
