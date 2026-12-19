<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry entity registrants resource model
 */
class Enterprise_GiftRegistry_Model_Resource_Person extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/person', 'person_id');
    }

    /**
     * Serialization for custom attributes
     */
    #[\Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object): static
    {
        $object->setCustomValues(serialize($object->getCustom()));
        return parent::_beforeSave($object);
    }

    /**
     * De-serialization for custom attributes
     */
    #[\Override]
    protected function _afterLoad(Mage_Core_Model_Abstract $object): static
    {
        $raw = $object->getCustomValues();
        $object->setCustom(is_string($raw) && $raw !== ''
            ? unserialize($raw, ['allowed_classes' => false])
            : []);
        return parent::_afterLoad($object);
    }

    /**
     * Delete orphan persons
     *
     * @param list<int|string> $personLeft records which should not be deleted
     */
    public function deleteOrphan(int $entityId, array $personLeft = []): static
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        $condition = ['entity_id = ?' => $entityId];
        if (!empty($personLeft)) {
            $condition['person_id NOT IN (?)'] = $personLeft;
        }
        $adapter->delete($this->getMainTable(), $condition);

        return $this;
    }
}
