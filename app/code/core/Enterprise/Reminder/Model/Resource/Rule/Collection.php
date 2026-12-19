<?php

/**
 * SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
 * SPDX-FileCopyrightText: 2006-2020 Magento, Inc. <https://magento.com>
 * SPDX-License-Identifier: OSL-3.0
 * @package Enterprise_Reminder
 */

declare(strict_types=1);

/**
 * Reminder rules resource collection model
 */
class Enterprise_Reminder_Model_Resource_Rule_Collection extends Mage_Rule_Model_Resource_Rule_Collection_Abstract
{
    /**
     * Store associated with rule entities information map
     *
     * @var array<string, array{associations_table: string, rule_id_field: string, entity_id_field: string}>
     */
    #[\Override]
    protected array $_associatedEntitiesMap = [
        'website' => [
            'associations_table' => 'enterprise_reminder/website',
            'rule_id_field' => 'rule_id',
            'entity_id_field' => 'website_id',
        ],
    ];

    /**
     * Init collection.
     */
    #[\Override]
    protected function _construct(): void
    {
        $this->_init('enterprise_reminder/rule');
        $this->addFilterToMap('rule_id', 'main_table.rule_id');
    }

    /**
     * Limit rules collection by date columns.
     */
    public function addDateFilter(string $date): static
    {
        $this->getSelect()
            ->where('from_date IS NULL OR from_date <= ?', $date)
            ->where('to_date IS NULL OR to_date >= ?', $date);

        return $this;
    }

    /**
     * Limit rules collection by separate rule.
     */
    public function addRuleFilter(int $value): static
    {
        $this->getSelect()->where('main_table.rule_id = ?', $value);
        return $this;
    }
}
