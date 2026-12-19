<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry type data resource model
 */
class Enterprise_GiftRegistry_Model_Resource_Type extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Info table name
     */
    protected string $_infoTable;

    /**
     * Label table name
     */
    protected string $_labelTable;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/type', 'type_id');
        $this->_infoTable = $this->getTable('enterprise_giftregistry/info');
        $this->_labelTable = $this->getTable('enterprise_giftregistry/label');
    }

    /**
     * Add store data to registry type data
     */
    #[\Override]
    protected function _afterLoad(Mage_Core_Model_Abstract $object): static
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter || !$object instanceof Enterprise_GiftRegistry_Model_Type) {
            return parent::_afterLoad($object);
        }

        $scopeCheckExpr = $adapter->getCheckSql(
            'store_id = 0',
            $adapter->quote('default'),
            $adapter->quote('store'),
        );
        $storeIds = [Mage_Core_Model_App::ADMIN_STORE_ID];
        if ($object->getStoreId()) {
            $storeIds[] = (int) $object->getStoreId();
        }
        $select = $adapter->select()
            ->from($this->_infoTable, [
                'scope' => $scopeCheckExpr,
                'label',
                'is_listed',
                'sort_order',
            ])
            ->where('type_id = ?', (int) $object->getId())
            ->where('store_id IN (?)', $storeIds);

        $data = $adapter->fetchAssoc($select);

        if (isset($data['store']) && is_array($data['store'])) {
            foreach ($data['store'] as $key => $value) {
                $object->setData($key, $value ?? ($data['default'][$key] ?? null));
                $object->setData($key . '_store', $value);
            }
        } elseif (isset($data['default']) && is_array($data['default'])) {
            foreach ($data['default'] as $key => $value) {
                $object->setData($key, $value);
            }
        }

        return parent::_afterLoad($object);
    }

    /**
     * Save registry type per store view data
     */
    public function saveTypeStoreData(Enterprise_GiftRegistry_Model_Type $type): static
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        $adapter->delete($this->_infoTable, [
            'type_id = ?' => (int) $type->getId(),
            'store_id = ?' => (int) $type->getStoreId(),
        ]);

        $adapter->insert($this->_infoTable, [
            'type_id' => (int) $type->getId(),
            'store_id' => (int) $type->getStoreId(),
            'label' => $type->getLabel(),
            'is_listed' => (int) $type->getIsListed(),
            'sort_order' => (int) $type->getSortOrder(),
        ]);

        return $this;
    }

    /**
     * Save store data
     *
     * @param array<string, mixed> $data
     */
    public function saveStoreData(Enterprise_GiftRegistry_Model_Type $type, array $data, string $optionCode = ''): static
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        if (isset($data['use_default'])) {
            $adapter->delete($this->_labelTable, [
                'type_id = ?' => (int) $type->getId(),
                'attribute_code = ?' => (string) $data['code'],
                'store_id = ?' => (int) $type->getStoreId(),
                'option_code = ?' => $optionCode,
            ]);
        } else {
            $values = [
                'type_id' => (int) $type->getId(),
                'attribute_code' => (string) $data['code'],
                'store_id' => (int) $type->getStoreId(),
                'option_code' => $optionCode,
                'label' => (string) ($data['label'] ?? ''),
            ];
            $adapter->insertOnDuplicate($this->_labelTable, $values, ['label']);
        }

        return $this;
    }

    /**
     * Get attribute store data
     *
     * @return list<array<string, mixed>>
     */
    public function getAttributesStoreData(Enterprise_GiftRegistry_Model_Type $type): array
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return [];
        }
        $select = $adapter->select()
            ->from($this->_labelTable, ['attribute_code', 'option_code', 'label'])
            ->where('type_id = :type_id')
            ->where('store_id = :store_id');
        $bind = [
            ':type_id' => (int) $type->getId(),
            ':store_id' => (int) $type->getStoreId(),
        ];
        return $adapter->fetchAll($select, $bind);
    }

    /**
     * Delete attribute store data
     */
    public function deleteAttributeStoreData(int $typeId, string $attributeCode, ?string $optionCode = null): static
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        $where = [
            'type_id = ?' => $typeId,
            'attribute_code = ?' => $attributeCode,
        ];

        if ($optionCode !== null) {
            $where['option_code = ?'] = $optionCode;
        }

        $adapter->delete($this->_labelTable, $where);
        return $this;
    }

    /**
     * Delete attribute values
     */
    public function deleteAttributeValues(int $typeId, string $attributeCode, bool $personValue = false): static
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return $this;
        }
        $entityTable = $this->getTable('enterprise_giftregistry/entity');
        $select = $adapter->select();
        $select->from(['e' => $entityTable], ['entity_id'])
            ->where('type_id = ?', $typeId);

        if ($personValue) {
            $table = $this->getTable('enterprise_giftregistry/person');
        } else {
            $table = $this->getTable('enterprise_giftregistry/data');
        }

        $adapter->update(
            $table,
            [$attributeCode => new Maho\Db\Expr('NULL')],
            ['entity_id IN (?)' => $select],
        );

        return $this;
    }
}
