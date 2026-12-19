<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftWrapping
 */

declare(strict_types=1);

/**
 * Gift Wrapping Resource Model
 */
class Enterprise_GiftWrapping_Model_Resource_Wrapping extends Mage_Core_Model_Resource_Db_Abstract
{
    protected string $_websiteTable;
    protected string $_storeAttributesTable;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftwrapping/wrapping', 'wrapping_id');
        $this->_websiteTable = $this->getTable('enterprise_giftwrapping/website');
        $this->_storeAttributesTable = $this->getTable('enterprise_giftwrapping/attribute');
    }

    #[\Override]
    protected function _afterLoad(Mage_Core_Model_Abstract $object): static
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return parent::_afterLoad($object);
        }
        $storeId = $object instanceof Enterprise_GiftWrapping_Model_Wrapping
            ? $object->getStoreId()
            : (int) $object->getData('store_id');
        $select = $adapter->select()
            ->from($this->_storeAttributesTable, [
                'scope' => $adapter->getCheckSql(
                    'store_id = 0',
                    $adapter->quote('default'),
                    $adapter->quote('store'),
                ),
                'design',
            ])
            ->where('wrapping_id = ?', $object->getId())
            ->where('store_id IN (0,?)', $storeId);

        $data = $adapter->fetchAssoc($select);

        if (isset($data['store']) && is_array($data['store'])) {
            foreach ($data['store'] as $key => $value) {
                $defaultValue = $data['default'][$key] ?? null;
                $object->setData($key, $value ?? $defaultValue);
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
     * Get website ids associated to the gift wrapping
     *
     * @return list<int>
     */
    public function getWebsiteIds(int|string|null $wrappingId): array
    {
        $adapter = $this->_getReadAdapter();
        if (!$adapter) {
            return [];
        }
        $select = $adapter->select()
            ->from($this->_websiteTable, 'website_id')
            ->where('wrapping_id = ?', $wrappingId);
        /** @var list<int|string> $ids */
        $ids = $adapter->fetchCol($select);
        return array_map(intval(...), $ids);
    }

    /**
     * Save wrapping per store view data
     */
    public function saveWrappingStoreData(Enterprise_GiftWrapping_Model_Wrapping $wrapping): void
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return;
        }
        $initialDesign = $wrapping->getDesign();
        // This check prevents saving default data from store view
        if ($wrapping->hasData('is_default') && is_array($wrapping->getData('is_default'))) {
            foreach ($wrapping->getData('is_default') as $key => $value) {
                if ($value) {
                    $wrapping->setData($key);
                }
            }
        }

        if ($initialDesign !== null) {
            $adapter->delete($this->_storeAttributesTable, [
                'wrapping_id = ?' => $wrapping->getId(),
                'store_id = ?' => $wrapping->getStoreId(),
            ]);

            if ($wrapping->getDesign()) {
                $adapter->insert($this->_storeAttributesTable, [
                    'wrapping_id' => $wrapping->getId(),
                    'store_id' => $wrapping->getStoreId(),
                    'design' => $wrapping->getDesign(),
                ]);
            }
        }
    }

    /**
     * Save attached websites
     */
    public function saveWrappingWebsiteData(Enterprise_GiftWrapping_Model_Wrapping $wrapping): void
    {
        $adapter = $this->_getWriteAdapter();
        if (!$adapter) {
            return;
        }
        $websiteIds = $wrapping->getWebsiteIds();
        $adapter->delete($this->_websiteTable, [
            'wrapping_id = ?' => $wrapping->getId(),
        ]);

        foreach ($websiteIds as $value) {
            $adapter->insert($this->_websiteTable, [
                'wrapping_id' => $wrapping->getId(),
                'website_id' => $value,
            ]);
        }
    }
}
