<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry entity items resource model
 */
class Enterprise_GiftRegistry_Model_Resource_Item extends Mage_Core_Model_Resource_Db_Abstract
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/item', 'item_id');
    }

    /**
     * Add creation date to object
     */
    #[\Override]
    protected function _beforeSave(Mage_Core_Model_Abstract $object): static
    {
        if (!$object->getAddedAt()) {
            $object->setAddedAt(Mage::app()->getLocale()->formatDateForDb('now'));
        }
        return parent::_beforeSave($object);
    }

    /**
     * Load item by registry id and product id
     */
    public function loadByProductRegistry(
        Enterprise_GiftRegistry_Model_Item $object,
        int $registryId,
        int $productId,
    ): static {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return $this;
        }
        $select = $adapter->select()
            ->from($this->getMainTable())
            ->where('entity_id = :entity_id')
            ->where('product_id = :product_id');
        $bind = [
            ':entity_id' => $registryId,
            ':product_id' => $productId,
        ];
        $data = $adapter->fetchRow($select, $bind);
        if ($data) {
            $object->setData($data);
        }

        $this->_afterLoad($object);
        return $this;
    }
}
