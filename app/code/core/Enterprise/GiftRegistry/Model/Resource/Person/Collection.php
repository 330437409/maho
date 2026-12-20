<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry entity registrants collection
 */
class Enterprise_GiftRegistry_Model_Resource_Person_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/person');
    }

    /**
     * Apply entity filter to collection
     */
    public function addRegistryFilter(int|string|null $entityId): static
    {
        if ($entityId === null || $entityId === '') {
            $this->getSelect()->where('1 = 0');
            return $this;
        }
        $this->getSelect()->where('main_table.entity_id = ?', (int) $entityId);
        return $this;
    }
}
