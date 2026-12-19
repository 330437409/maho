<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reward
 */

declare(strict_types=1);

/**
 * Column renderer for messages in reward history grid
 */
class Enterprise_Reward_Block_Adminhtml_Customer_Edit_Tab_Reward_History_Grid_Column_Renderer_Reason extends Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Abstract
{
    /**
     * Render "Expired / not expired" reward "Reason" field.
     */
    #[\Override]
    protected function _getValue(Maho\DataObject $row): mixed
    {
        $expired = '';
        if ($row->getData('is_duplicate_of') !== null) {
            $expired = '<em>' . Mage::helper('enterprise_reward')->__('Expired reward.') . '</em> ';
        }
        $value = parent::_getValue($row);
        return $expired . (string) $this->escapeHtml(
            is_scalar($value) || $value === null ? (string) $value : '',
        );
    }
}
