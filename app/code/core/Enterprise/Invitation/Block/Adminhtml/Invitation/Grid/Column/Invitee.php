<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Column renderer for invitee in invitations grid
 */
class Enterprise_Invitation_Block_Adminhtml_Invitation_Grid_Column_Invitee extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    #[\Override]
    public function render(Maho\DataObject $row): string
    {
        if (!$row->getData('referral_id')) {
            return '';
        }
        $url = Mage::getSingleton('adminhtml/url')->getUrl('*/customer/edit', [
            'id' => $row->getData('referral_id'),
        ]);
        return '<a href="' . $url . '">'
            . $this->escapeHtml((string) $row->getData($this->getColumn()->getIndex())) . '</a>';
    }
}
