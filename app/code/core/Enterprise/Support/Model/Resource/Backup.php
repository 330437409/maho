<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Support
 */

declare(strict_types=1);

/**
 * Support backup resource model
 */
class Enterprise_Support_Model_Resource_Backup extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Resource initialization
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_support/backup', 'backup_id');
    }

    #[\Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object): static
    {
        $object->setData('last_update', Mage::app()->getLocale()->formatDateForDb('now'));
        return parent::_beforeSave($object);
    }
}
