<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Invitation
 */

declare(strict_types=1);

/**
 * Invitation status history model
 */
class Enterprise_Invitation_Model_Invitation_History extends Mage_Core_Model_Abstract
{
    /**
     * @var array<string, string>
     */
    #[\Override]
    protected array $_oldFieldsMap = ['invitation_date' => 'date'];

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_invitation/invitation_history');
    }

    public function getStatusText(): string
    {
        $source = Mage::getSingleton('enterprise_invitation/source_invitation_status');
        if ($source instanceof Enterprise_Invitation_Model_Source_Invitation_Status) {
            return (string) $source->getOptionText($this->getStatus());
        }
        return '';
    }

    #[\Override]
    protected function _beforeSave(): static
    {
        $this->setData('date', Mage::app()->getLocale()->formatDateForDb('now'));
        return parent::_beforeSave();
    }
}
