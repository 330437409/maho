<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Column renderer for customer id
 */
class Enterprise_Reminder_Block_Adminhtml_Widget_Grid_Column_Renderer_Id extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    #[\Override]
    protected function _getValue(Maho\DataObject $row): string
    {
        $customerId = (string) $row->getData((string) $this->getColumn()?->getIndex());
        $url = Mage::getSingleton('adminhtml/url')->getUrl('*/customer/edit', ['id' => $customerId]);
        return '<a href="' . $this->escapeUrl($url) . '">' . $this->escapeHtml($customerId) . '</a>';
    }
}
