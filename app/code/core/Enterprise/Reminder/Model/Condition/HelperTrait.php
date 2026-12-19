<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Shared helpers for reminder conditions.
 */
trait Enterprise_Reminder_Model_Condition_HelperTrait
{
    /**
     * @return array<string, list<string>>
     */
    public function getDefaultOperatorInputByType(): array
    {
        $inputTypes = parent::getDefaultOperatorInputByType();
        $inputTypes['numeric'] = ['==', '!=', '>=', '>', '<=', '<'];
        $inputTypes['string'] = ['==', '!=', '{}', '!{}'];
        return $inputTypes;
    }

    public function getResource(): Enterprise_Reminder_Model_Resource_Rule
    {
        $resource = Mage::getResourceSingleton('enterprise_reminder/rule');
        if (!$resource instanceof Enterprise_Reminder_Model_Resource_Rule) {
            throw new Mage_Core_Exception('Reminder rule resource model is unavailable.');
        }
        return $resource;
    }

    protected function _createCustomerFilter(mixed $customer, string $fieldName): string
    {
        return $fieldName . ' = root.entity_id';
    }

    protected function _limitByStoreWebsite(
        Maho\Db\Select $select,
        int|string|Maho\Db\Expr|null $website,
        string $storeIdField,
    ): static {
        $storeTable = $this->getResource()->getTable('core/store');
        $select->join(['store' => $storeTable], $storeIdField . ' = store.store_id', []);
        if ($website instanceof Maho\Db\Expr) {
            $select->where('store.website_id = ' . (string) $website);
        } else {
            $select->where('store.website_id = ?', (int) $website);
        }
        return $this;
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    protected function _getStoreViewValueOptions(): array
    {
        $options = [];
        foreach (Mage::app()->getStores() as $store) {
            if ($store instanceof Mage_Core_Model_Store) {
                $options[] = [
                    'value' => (int) $store->getId(),
                    'label' => (string) $store->getName(),
                ];
            }
        }
        return $options;
    }

    protected function _applyAggregatorWhere(Maho\Db\Select $select, string $condition): void
    {
        if ($this->getAggregator() === 'all') {
            $select->where($condition);
        } else {
            $select->orWhere($condition);
        }
    }
}
