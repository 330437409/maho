<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_GiftRegistry
 */

declare(strict_types=1);

/**
 * Gift registry type resource collection
 */
class Enterprise_GiftRegistry_Model_Resource_Type_Collection extends Mage_Core_Model_Resource_Db_Collection_Abstract
{
    /**
     * If the table was joined flag
     */
    protected bool $_isTableJoined = false;

    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_giftregistry/type');
    }

    /**
     * Add store data to collection
     */
    public function addStoreData(int $storeId = Mage_Core_Model_App::ADMIN_STORE_ID): static
    {
        $infoTable = $this->getTable('enterprise_giftregistry/info');
        $adapter = $this->getConnection();
        if (!$adapter) {
            return $this;
        }

        $select = $adapter->select();
        $select->from(['m' => $this->getMainTable()])
            ->joinInner(
                ['d' => $infoTable],
                $adapter->quoteInto(
                    'm.type_id = d.type_id AND d.store_id = ?',
                    Mage_Core_Model_App::ADMIN_STORE_ID,
                ),
                [],
            )
            ->joinLeft(
                ['s' => $infoTable],
                $adapter->quoteInto('s.type_id = m.type_id AND s.store_id = ?', $storeId),
                [
                    'label' => $adapter->getCheckSql('s.label IS NULL', 'd.label', 's.label'),
                    'is_listed' => $adapter->getCheckSql('s.is_listed IS NULL', 'd.is_listed', 's.is_listed'),
                    'sort_order' => $adapter->getCheckSql(
                        's.sort_order IS NULL',
                        'd.sort_order',
                        's.sort_order',
                    ),
                ],
            );

        $this->getSelect()->reset()->from(['main_table' => $select]);

        $this->_isTableJoined = true;

        return $this;
    }

    /**
     * Filter collection by listed param
     */
    public function applyListedFilter(): static
    {
        if ($this->_isTableJoined) {
            $this->getSelect()->where('is_listed = ?', 1);
        }
        return $this;
    }

    /**
     * Apply sorting by sort_order param
     */
    public function applySortOrder(): static
    {
        if ($this->_isTableJoined) {
            $this->getSelect()->order('sort_order');
        }
        return $this;
    }

    /**
     * Convert collection to array for select options
     *
     * @return list<array{value: mixed, label: mixed}>
     */
    #[\Override]
    public function toOptionArray(bool $withEmpty = false): array
    {
        $result = $this->_toOptionArray('type_id', 'label');
        if ($withEmpty) {
            $result = array_merge([[
                'value' => '',
                'label' => Mage::helper('enterprise_giftregistry')->__('-- All --'),
            ]], $result);
        }
        return $result;
    }
}
